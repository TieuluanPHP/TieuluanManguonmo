<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->get('status', 'all');

        $query = ContactMessage::with('user')->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $messages = $query->paginate(15)->withQueryString();

        $unreadCount = ContactMessage::where('status', 'unread')->count();

        return view('admin.contacts.index', compact('messages', 'status', 'unreadCount'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:unread,read,responded'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $message = ContactMessage::findOrFail($id);
        $message->update([
            'status' => $request->status,
            'admin_notes' => $request->admin_notes,
        ]);

        return back()->with('success', 'Đã cập nhật trạng thái tin nhắn thành công!');
    }
}
