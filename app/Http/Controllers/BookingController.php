<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Models\Event;
use App\Models\Order;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Generate unique 8-character code: 4 uppercase letters + 4 digits (e.g. TIXA-8392)
     */
    private function generateTicketCode(): string
    {
        do {
            // 4 uppercase letters
            $letters = '';
            for ($i = 0; $i < 4; $i++) {
                $letters .= chr(random_int(65, 90));
            }
            // 4 digits
            $digits = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $code = "{$letters}-{$digits}";
        } while (Ticket::where('ticket_code', $code)->exists());

        return $code;
    }

    /**
     * Validate a coupon code against the event, user, and ticket quantity.
     *
     * @throws Exception
     */
    private function resolveAndValidateDiscount(string $rawCode, Event $event, User $user, int $quantity): Discount
    {
        $code = strtoupper(trim($rawCode));
        $discountModel = Discount::where('code', $code)
            ->where('is_active', true)
            ->first();

        if (! $discountModel) {
            throw new Exception('Mã giảm giá không hợp lệ hoặc đã bị tạm khóa.');
        }

        if (! $discountModel->isGlobal()) {
            if ($discountModel->organizer_id !== $event->organizer_id) {
                $discountModel->loadMissing('organizer.organizerProfile');
                $event->loadMissing('organizer.organizerProfile');
                $discountOrgName = $discountModel->organizer?->organizerProfile?->company_name ?? $discountModel->organizer?->shown_name ?? 'Ban tổ chức khác';
                $eventOrgName = $event->organizer?->organizerProfile?->company_name ?? $event->organizer?->shown_name ?? 'Ban tổ chức hiện tại';

                throw new Exception("Mã giảm giá '{$discountModel->code}' do {$discountOrgName} phát hành, không áp dụng cho sự kiện của {$eventOrgName}.");
            }

            if ($discountModel->event_id && $discountModel->event_id !== $event->id) {
                throw new Exception("Mã giảm giá '{$discountModel->code}' chỉ áp dụng riêng cho một sự kiện khác.");
            }
        }

        if (DiscountUsage::where('discount_id', $discountModel->id)->where('user_id', $user->id)->exists()) {
            throw new Exception('Bạn đã sử dụng mã giảm giá này rồi. Mỗi tài khoản chỉ được sử dụng 1 lần.');
        }

        if ($discountModel->isFirstTime()) {
            $hasPaidOrder = Order::where('user_id', $user->id)->where('status', 'paid')->exists();
            if ($hasPaidOrder) {
                throw new Exception('Mã giảm giá này chỉ dành cho khách hàng mua vé lần đầu tiên.');
            }
        } elseif ($discountModel->isMinTickets() && $quantity < 2) {
            throw new Exception('Mã giảm giá này chỉ áp dụng khi bạn mua từ 2 vé trở lên.');
        }

        return $discountModel;
    }

    /**
     * AJAX preview endpoint to test if a discount code applies and return reduced total.
     */
    public function checkDiscount(Request $request): JsonResponse
    {
        $this->forbidNonCustomerAction();

        $validated = $request->validate([
            'event_id' => ['required', 'exists:events,id'],
            'discount_code' => ['required', 'string', 'max:50'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'original_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $event = Event::findOrFail($validated['event_id']);
        if ($event->isUnderMaintenance()) {
            return response()->json([
                'valid' => false,
                'message' => 'Sự kiện đang bảo trì sơ đồ ghế, tạm ngưng đặt vé.',
            ], 422);
        }

        $quantity = (int) ($validated['quantity'] ?? 0);
        $originalAmount = (float) ($validated['original_amount'] ?? 0);

        try {
            $discount = $this->resolveAndValidateDiscount(
                $validated['discount_code'],
                $event,
                Auth::user(),
                $quantity
            );
        } catch (Exception $e) {
            return response()->json([
                'valid' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $discountAmount = round($originalAmount * ($discount->discount_percent / 100));
        $finalAmount = max(0, $originalAmount - $discountAmount);

        return response()->json([
            'valid' => true,
            'code' => $discount->code,
            'discount_percent' => $discount->discount_percent,
            'discount_type' => $discount->discount_type,
            'discount_amount' => $discountAmount,
            'final_amount' => $finalAmount,
            'message' => "Mã {$discount->code} hợp lệ — Giảm {$discount->discount_percent}% trên tổng tiền vé!",
        ]);
    }

    public function checkout(Request $request): RedirectResponse
    {
        $this->forbidNonCustomerAction();

        $user = Auth::user();

        $request->validate([
            'event_id' => ['required', 'exists:events,id'],
        ]);

        $event = Event::findOrFail($request->event_id);
        if ($event->isUnderMaintenance()) {
            return back()->with('error', 'Sự kiện đang trong thời gian bảo trì để cập nhật sơ đồ ghế. Vui lòng quay lại sau!')->withInput();
        }
        if (! $event->canBeBooked()) {
            return back()->with('error', 'Sự kiện này đã kết thúc hoặc không còn mở bán vé.')->withInput();
        }

        $ticketType = null;
        if (! $event->isSeated()) {
            $request->validate([
                'ticket_type_id' => ['required', 'exists:ticket_types,id'],
            ]);
            $ticketType = TicketType::where('event_id', $event->id)->findOrFail($request->ticket_type_id);
        }

        try {
            $order = DB::transaction(function () use ($user, $event, $ticketType, $request) {

                $seatIds = [];
                $seats = collect();
                $seatsByType = collect();
                $lockedTypes = collect();
                $quantity = 1;
                $originalAmount = 0;
                $discountAmount = 0;
                $discountModel = null;

                // 1. Lock inventory & calculate original amount by Event Type
                if ($event->isSeated()) {
                    $rawSeatIds = $request->input('seat_ids', []);
                    if (! is_array($rawSeatIds) || empty($rawSeatIds)) {
                        throw new Exception('Vui lòng chọn ít nhất một ghế ngồi hợp lệ.');
                    }

                    $seatIds = array_values(array_unique(array_map('intval', $rawSeatIds)));

                    $seats = Seat::with('ticketType')
                        ->where('event_id', $event->id)
                        ->whereIn('id', $seatIds)
                        ->where('status', 'available')
                        ->lockForUpdate()
                        ->get();

                    if ($seats->count() !== count($seatIds)) {
                        throw new Exception('Một hoặc nhiều ghế bạn chọn vừa có người khác đặt trước hoặc không hợp lệ. Vui lòng chọn lại!');
                    }

                    $seatsByType = $seats->groupBy('ticket_type_id');
                    $lockedTypes = TicketType::where('event_id', $event->id)
                        ->whereIn('id', $seatsByType->keys())
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($seatsByType as $typeId => $typeSeats) {
                        $lockedType = $lockedTypes->get($typeId);
                        if (! $lockedType || $lockedType->remaining_quantity < $typeSeats->count()) {
                            throw new Exception('Số lượng vé khu vực này vừa hết hoặc không đủ cho yêu cầu của bạn.');
                        }
                    }

                    $quantity = $seats->count();
                    $originalAmount = $seats->sum(fn ($seat) => (float) $seat->ticketType->price);
                } else {
                    // Standing
                    $quantity = (int) $request->input('quantity', 1);
                    if ($quantity < 1 || $quantity > 10) {
                        throw new Exception('Số lượng vé đứng phải từ 1 đến 10 vé mỗi lượt mua.');
                    }

                    $lockedType = TicketType::where('id', $ticketType->id)->lockForUpdate()->firstOrFail();
                    if ($lockedType->remaining_quantity < $quantity) {
                        throw new Exception('Số lượng vé loại này vừa hết hoặc không đủ cho yêu cầu của bạn.');
                    }
                    $lockedTypes = collect([$lockedType->id => $lockedType]);
                    $originalAmount = (float) $lockedType->price * $quantity;
                }

                // 2. Validate Discount Code (if provided)
                if ($request->filled('discount_code')) {
                    $discountModel = $this->resolveAndValidateDiscount(
                        (string) $request->discount_code,
                        $event,
                        $user,
                        $quantity
                    );

                    $discountAmount = round($originalAmount * ($discountModel->discount_percent / 100));
                }

                $totalAmount = max(0, $originalAmount - $discountAmount);

                // 3. Lock & Check User Balance
                $lockedUser = DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
                if ((float) $lockedUser->balance < $totalAmount) {
                    $missing = $totalAmount - (float) $lockedUser->balance;
                    throw new Exception('Số dư ví không đủ. Bạn cần nạp thêm ít nhất '.number_format($missing, 0, ',', '.').' VNĐ để hoàn tất đơn hàng.');
                }

                // 4. Commit Seat / Ticket Stock Updates
                if ($event->isSeated()) {
                    Seat::whereIn('id', $seatIds)->update(['status' => 'booked']);
                    foreach ($seatsByType as $typeId => $typeSeats) {
                        $lockedTypes->get($typeId)->decrement('remaining_quantity', $typeSeats->count());
                    }
                } else {
                    $lockedTypes->get($ticketType->id)->decrement('remaining_quantity', $quantity);
                }

                // 5. Deduct User Wallet Balance & Record Transaction
                DB::table('users')->where('id', $user->id)->decrement('balance', $totalAmount);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => -$totalAmount,
                    'type' => 'payment',
                    'description' => "Thanh toán mua {$quantity} vé xem concert: {$event->title}",
                ]);

                // 6. Create Order
                $createdOrder = Order::create([
                    'user_id' => $user->id,
                    'event_id' => $event->id,
                    'original_amount' => $originalAmount,
                    'discount_amount' => $discountAmount,
                    'discount_id' => $discountModel?->id,
                    'total_amount' => $totalAmount,
                    'status' => 'paid',
                ]);

                // Record Discount Usage
                if ($discountModel) {
                    DiscountUsage::create([
                        'discount_id' => $discountModel->id,
                        'user_id' => $user->id,
                        'order_id' => $createdOrder->id,
                        'discount_amount' => $discountAmount,
                    ]);
                }

                // 7. Issue Tickets (with 8-character unique code)
                if ($event->isSeated()) {
                    foreach ($seats as $seat) {
                        Ticket::create([
                            'order_id' => $createdOrder->id,
                            'user_id' => $user->id,
                            'ticket_type_id' => $seat->ticket_type_id,
                            'seat_id' => $seat->id,
                            'ticket_code' => $this->generateTicketCode(),
                            'price' => $seat->ticketType->price,
                            'status' => 'valid',
                        ]);
                    }
                } else {
                    for ($i = 0; $i < $quantity; $i++) {
                        Ticket::create([
                            'order_id' => $createdOrder->id,
                            'user_id' => $user->id,
                            'ticket_type_id' => $ticketType->id,
                            'seat_id' => null,
                            'ticket_code' => $this->generateTicketCode(),
                            'price' => $ticketType->price,
                            'status' => 'valid',
                        ]);
                    }
                }

                return $createdOrder;
            });

            return redirect()->route('tickets.my')->with('success', 'Chúc mừng bạn! Mua vé thành công. Mã vé điện tử đã được cấp trong mục Vé của tôi.');

        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
