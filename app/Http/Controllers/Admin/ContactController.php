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

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $messages = $query->paginate(15)->withQueryString();

        $unreadCount = ContactMessage::where('status', 'unread')->count();

        return view('admin.contacts.index', compact('messages', 'status', 'unreadCount'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:unread,read,responded'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'admin_reply' => ['nullable', 'string', 'max:3000'],
        ], [
            'admin_reply.max' => 'Nội dung phản hồi tối đa 3000 ký tự.',
        ]);

        $message = ContactMessage::findOrFail($id);

        $rawReply = $request->has('admin_reply') ? trim((string) ($validated['admin_reply'] ?? '')) : null;
        $hasNewReply = $rawReply !== null && $rawReply !== '' && $rawReply !== $message->admin_reply;

        $message->update([
            'status' => $hasNewReply ? 'responded' : $validated['status'],
            'admin_notes' => $request->has('admin_notes') ? $validated['admin_notes'] : $message->admin_notes,
            'admin_reply' => $rawReply !== null ? ($rawReply !== '' ? $rawReply : null) : $message->admin_reply,
            'replied_at' => $hasNewReply ? now() : $message->replied_at,
            'replied_by' => $hasNewReply ? Auth::id() : $message->replied_by,
            'user_read_at' => $hasNewReply ? null : $message->user_read_at,
        ]);

        $feedback = $hasNewReply
            ? 'Đã gửi phản hồi trực tiếp tới người dùng thành công!'
            : 'Đã cập nhật trạng thái tin nhắn thành công!';

        return back()->with('success', $feedback);
    }
}
