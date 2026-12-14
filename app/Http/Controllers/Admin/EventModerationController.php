<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventModerationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->get('status', 'all');
        $categoryId = (string) $request->get('category_id', '');
        $search = trim((string) $request->get('search', ''));

        $categories = Category::withTrashed()
            ->where(function ($q) {
                $q->whereNull('deleted_at')->orWhereHas('events');
            })
            ->orderBy('name')
            ->get();

        $query = Event::with(['organizer.organizerProfile', 'category', 'venue', 'ticketTypes'])
            ->latest();

        if ($status === 'approved') {
            $query->where('status', 'approved')->where('event_date', '>', now());
        } elseif ($status === 'maintenance') {
            $query->where('status', 'approved')
                ->where('event_date', '>', now())
                ->where('is_under_maintenance', true);
        } elseif ($status === 'ended') {
            $query->where(function ($q) {
                $q->where('status', 'ended')
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'approved')->where('event_date', '<=', now());
                    });
            });
        } elseif (in_array($status, ['pending', 'rejected', 'cancelled'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        if ($categoryId !== '') {
            $query->where('category_id', $categoryId);
        }

        if ($search !== '') {
            $keyword = '%'.$search.'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', $keyword)
                    ->orWhereHas('organizer', function ($orgQuery) use ($keyword) {
                        $orgQuery->where('name', 'like', $keyword)
                            ->orWhere('display_name', 'like', $keyword)
                            ->orWhereHas('organizerProfile', function ($profileQuery) use ($keyword) {
                                $profileQuery->where('company_name', 'like', $keyword);
                            });
                    });
            });
        }

        $events = $query->paginate(15)->withQueryString();

        return view('admin.events.index', compact('events', 'categories', 'status', 'categoryId', 'search'));
    }

    public function preview(int $id): View
    {
        $event = Event::with(['organizer.organizerProfile', 'category', 'venue', 'artist', 'ticketTypes.seats'])
            ->findOrFail($id);

        return view('admin.events.preview', compact('event'));
    }

    public function approve(int $id): RedirectResponse
    {
        $event = Event::findOrFail($id);
        if ($event->isEnded()) {
            return redirect()->back()->with('error', 'Sự kiện đã kết thúc, không thể thay đổi trạng thái phê duyệt.');
        }

        $event->update([
            'status' => 'approved',
            'admin_rejection_reason' => null,
        ]);

        return redirect()->route('admin.events.index')->with('success', "Đã phê duyệt concert '{$event->title}'. Sự kiện hiện đã được mở bán công khai!");
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $event = Event::findOrFail($id);
        if ($event->isEnded()) {
            return redirect()->back()->with('error', 'Sự kiện đã kết thúc, không thể từ chối duyệt.');
        }

        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $event->update([
            'status' => 'rejected',
            'admin_rejection_reason' => $request->reason,
        ]);

        return redirect()->route('admin.events.index')->with('success', "Đã từ chối duyệt concert '{$event->title}'. Lý do đã được gửi tới Ban tổ chức.");
    }

    /**
     * Cancel event and automatically refund 100% to customers' internal wallets
     */
    public function cancel(Request $request, int $id): RedirectResponse
    {
        $event = Event::with('orders.user', 'orders.tickets')->findOrFail($id);
        if ($event->isEnded()) {
            return redirect()->back()->with('error', 'Sự kiện đã kết thúc, không thể hủy hay hoàn tiền.');
        }

        DB::transaction(function () use ($event) {
            // 1. Mark event as cancelled
            $event->update([
                'status' => 'cancelled',
                'is_featured' => false,
                'is_under_maintenance' => false,
            ]);

            // 2. Loop through all paid orders and refund 100%
            $paidOrders = Order::where('event_id', $event->id)->where('status', 'paid')->get();

            foreach ($paidOrders as $order) {
                $user = $order->user;
                $refundAmount = $order->total_amount;

                // Refund balance to user
                $user->increment('balance', $refundAmount);

                // Create wallet refund transaction
                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $refundAmount,
                    'type' => 'refund',
                    'description' => "Hoàn tiền tự động 100% do sự kiện bị hủy: {$event->title}",
                ]);

                // Mark order as cancelled
                $order->update(['status' => 'cancelled']);

                // Mark tickets as refunded
                Ticket::where('order_id', $order->id)->update(['status' => 'refunded']);
            }

            // 3. Release seats back to available
            if ($event->isSeated()) {
                Seat::where('event_id', $event->id)->update(['status' => 'available']);
            }
        });

        return redirect()->back()->with('success', "Đã hủy concert '{$event->title}' thành công. Hệ thống đã tự động hoàn tiền 100% về ví của tất cả khách hàng đã mua vé!");
    }

    /**
     * Pin a single approved upcoming event as the homepage featured event.
     */
    public function setFeatured(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
        ], [
            'event_id.required' => 'Vui lòng chọn sự kiện nổi bật.',
            'event_id.exists' => 'Sự kiện được chọn không tồn tại.',
        ]);

        $event = Event::where('status', 'approved')
            ->where('event_date', '>=', now())
            ->find($validated['event_id']);

        if (! $event) {
            return redirect()->back()->with('error', 'Chỉ có thể chọn sự kiện đã duyệt và chưa diễn ra làm sự kiện nổi bật.');
        }

        DB::transaction(function () use ($event) {
            Event::where('is_featured', true)->update(['is_featured' => false]);
            $event->update(['is_featured' => true]);
        });

        return redirect()->back()->with('success', "Đã đổi sự kiện nổi bật thành '{$event->title}'!");
    }
}
