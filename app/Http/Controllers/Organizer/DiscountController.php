<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DiscountController extends Controller
{
    public function index(): View
    {
        $organizer = Auth::user();

        $discounts = Discount::with(['event', 'usages'])
            ->withCount('usages')
            ->where('organizer_id', $organizer->id)
            ->latest()
            ->paginate(15);

        return view('organizer.discounts.index', compact('discounts'));
    }

    public function create(): View
    {
        $organizer = Auth::user();

        $events = Event::where('organizer_id', $organizer->id)
            ->where('status', 'approved')
            ->latest()
            ->get();

        return view('organizer.discounts.create', compact('events'));
    }

    public function store(Request $request): RedirectResponse
    {
        $organizer = Auth::user();

        $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_num', 'unique:discounts,code'],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'discount_type' => ['required', 'in:first_time,min_tickets,sponsor'],
            'event_id' => ['nullable', 'exists:events,id'],
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.unique' => 'Mã giảm giá này đã tồn tại trong hệ thống.',
            'discount_percent.required' => 'Vui lòng nhập tỷ lệ % giảm giá.',
            'discount_percent.min' => 'Tỷ lệ giảm giá tối thiểu là 1%.',
            'discount_percent.max' => 'Tỷ lệ giảm giá tối đa là 100%.',
            'discount_type.required' => 'Vui lòng chọn loại mã giảm giá.',
            'discount_type.in' => 'Loại mã giảm giá không hợp lệ.',
        ]);

        if ($request->filled('event_id')) {
            Event::where('id', $request->event_id)->where('organizer_id', $organizer->id)->firstOrFail();
        }

        Discount::create([
            'organizer_id' => $organizer->id,
            'event_id' => $request->event_id,
            'code' => strtoupper(trim($request->code)),
            'discount_percent' => (int) $request->discount_percent,
            'discount_type' => $request->discount_type,
            'is_active' => true,
        ]);

        return redirect()->route('organizer.discounts.index')->with('success', 'Đã tạo mã giảm giá mới thành công!');
    }

    public function toggle(int $id): RedirectResponse
    {
        $organizer = Auth::user();
        $discount = Discount::where('organizer_id', $organizer->id)->findOrFail($id);

        $discount->update([
            'is_active' => ! $discount->is_active,
        ]);

        $statusText = $discount->is_active ? 'Kích hoạt' : 'Tạm khóa';

        return back()->with('success', "Đã {$statusText} mã giảm giá '{$discount->code}' thành công!");
    }
}
