<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.contacts.index');
        }

        $myMessages = ContactMessage::with('replier')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $unreadReplyIds = $myMessages
            ->filter(fn ($m) => filled($m->admin_reply) && $m->user_read_at === null)
            ->pluck('id');

        if ($unreadReplyIds->isNotEmpty()) {
            ContactMessage::whereIn('id', $unreadReplyIds)->update(['user_read_at' => now()]);
        }

        return view('faq', compact('myMessages'));
    }

    public function submitContact(Request $request): RedirectResponse
    {
        if (Auth::user()->isAdmin()) {
            abort(403, 'Tài khoản Admin không gửi yêu cầu hỗ trợ. Vui lòng trả lời trong Hộp Thư Hỗ Trợ.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên của bạn.',
            'email.required' => 'Vui lòng nhập địa chỉ email liên hệ.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'subject.required' => 'Vui lòng nhập chủ đề / tiêu đề cần hỗ trợ.',
            'message.required' => 'Vui lòng nhập nội dung câu hỏi hoặc phản hồi.',
        ]);

        ContactMessage::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'email' => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
            'status' => 'unread',
        ]);

        return redirect()->route('faq.index')->with('success', 'Gửi thông tin thành công! Tin nhắn đã được gửi tới Admin và hiển thị trong lịch sử hỗ trợ bên dưới.');
    }
}
