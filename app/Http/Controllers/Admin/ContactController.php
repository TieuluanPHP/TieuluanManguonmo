<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->get('status', 'all');

        $query = ContactMessage::with(['user', 'replier'])->latest();

        if ($status === 'unread') {
            $query->where('status', '!=', 'responded');
        } elseif ($status === 'responded') {
            $query->where('status', 'responded');
        } else {
            $status = 'all';
        }

        $messages = $query->paginate(15)->withQueryString();

        $unreadCount = ContactMessage::where('status', '!=', 'responded')->count();

        return view('admin.contacts.index', compact('messages', 'status', 'unreadCount'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:3000'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'admin_reply.required' => 'Vui lòng nhập nội dung phản hồi cụ thể cho người dùng trước khi gửi.',
            'admin_reply.max' => 'Nội dung phản hồi tối đa 3000 ký tự.',
        ]);

        $message = ContactMessage::findOrFail($id);

        $replyText = trim((string) $validated['admin_reply']);
        $hasNewReply = $replyText !== $message->admin_reply || ! $message->isResponded();

        $message->update([
            'status' => 'responded',
            'admin_notes' => $request->has('admin_notes') ? $validated['admin_notes'] : $message->admin_notes,
            'admin_reply' => $replyText,
            'replied_at' => $hasNewReply ? now() : $message->replied_at,
            'replied_by' => $hasNewReply ? Auth::id() : $message->replied_by,
            'user_read_at' => $hasNewReply ? null : $message->user_read_at,
        ]);

        return back()->with('success', 'Đã gửi phản hồi trực tiếp tới người dùng thành công!');
    }
}
