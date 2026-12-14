<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $organizer = Auth::user();

        // Overall Financial & Concert Summary (unaffected by table search filters)
        $allEventsBase = Event::where('organizer_id', $organizer->id);
        $totalEvents = (clone $allEventsBase)->count();
        $approvedEvents = (clone $allEventsBase)->where('status', 'approved')->count();
        $pendingEvents = (clone $allEventsBase)->where('status', 'pending')->count();

        $eventIds = (clone $allEventsBase)->pluck('id');
        $paidOrders = Order::whereIn('event_id', $eventIds)
            ->where('status', 'paid')
            ->withCount('tickets')
            ->get();
        $totalRevenue = $paidOrders->sum('total_amount');
        $totalTicketsSold = $paidOrders->sum('tickets_count');

        $withdrawals = Withdrawal::where('user_id', $organizer->id)->latest()->get();
        $withdrawnAmount = $withdrawals->whereIn('status', ['approved', 'pending'])->sum('amount');
        $availableBalance = max(0, $totalRevenue - $withdrawnAmount);

        // Filtered & Revenue-Sorted Concert Table
        $query = Event::with([
            'category',
            'venue',
            'ticketTypes.seats',
            'orders' => fn ($q) => $q->where('status', 'paid')->withCount('tickets'),
        ])
            ->where('organizer_id', $organizer->id)
            ->withCount([
                'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
                'seats as booked_seats_count' => fn ($q) => $q->where('status', 'booked'),
            ])
            ->withSum(['orders as paid_revenue' => function ($q) {
                $q->where('status', 'paid');
            }], 'total_amount');

        if ($request->filled('event_id')) {
            $query->where('id', $request->event_id);
        }

        if ($request->filled('search')) {
            $keyword = '%'.trim((string) $request->search).'%';
            $query->where('title', 'like', $keyword);
        }

        $status = $request->get('status', 'all');
        if ($status === 'approved') {
            $query->where('status', 'approved')->where('event_date', '>', now());
        } elseif ($status === 'ended') {
            $query->where(function ($q) {
                $q->where('status', 'ended')
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'approved')->where('event_date', '<=', now());
                    });
            });
        } elseif ($status === 'maintenance') {
            $query->where('status', 'approved')
                ->where('event_date', '>', now())
                ->where('is_under_maintenance', true);
        } elseif (in_array($status, ['pending', 'rejected', 'cancelled'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        $sort = $request->get('sort', 'revenue_desc');
        if ($sort === 'revenue_asc') {
            $query->orderBy('paid_revenue', 'asc')->latest();
        } elseif ($sort === 'latest') {
            $query->latest();
        } else {
            $sort = 'revenue_desc';
            $query->orderByDesc('paid_revenue')->latest();
        }

        $events = $query->paginate(10)->withQueryString();

        return view('organizer.dashboard', compact(
            'events',
            'totalEvents',
            'approvedEvents',
            'pendingEvents',
            'totalRevenue',
            'totalTicketsSold',
            'availableBalance',
            'withdrawals',
            'sort',
            'status'
        ));
    }
}
