<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->forbidNonCustomerAction();

        $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'rating' => ['required', 'numeric', 'in:1,1.0,1.5,2,2.0,2.5,3,3.0,3.5,4,4.0,4.5,5,5.0'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'order_id.required' => 'Mã đơn hàng không hợp lệ.',
            'rating.required' => 'Vui lòng chọn số sao đánh giá (1 đến 5 sao).',
            'rating.in' => 'Số sao đánh giá phải từ 1.0 đến 5.0 (bước nhảy 0.5 sao).',
            'comment.max' => 'Nội dung nhận xét tối đa 1000 ký tự.',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->user_id !== Auth::id()) {
            abort(403, 'Bạn không có quyền đánh giá đơn hàng của người khác.');
        }

        if ($order->status !== 'paid') {
            abort(400, 'Chỉ có thể đánh giá những đơn hàng đã thanh toán thành công.');
        }

        if ($order->review()->exists()) {
            abort(400, 'Đơn hàng này đã được đánh giá trước đó.');
        }

        Review::create([
            'user_id' => Auth::id(),
            'order_id' => $order->id,
            'rating' => (float) $request->rating,
            'comment' => $request->comment,
        ]);

        return back()->with('success', 'Cảm ơn bạn đã gửi đánh giá và nhận xét dịch vụ!');
    }
}
