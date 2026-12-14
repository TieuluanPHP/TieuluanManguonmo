<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('search', ''));
        $role = $request->get('role', 'all');
        $status = $request->get('status', 'all');

        $totalUsers = User::count();
        $customerCount = User::where('role', 'customer')->count();
        $organizerCount = User::where('role', 'organizer')->count();
        $lockedCount = User::where('is_active', false)->count();

        $query = User::with('organizerProfile')
            ->withCount(['orders', 'events'])
            ->latest();

        if ($search !== '') {
            $keyword = '%'.$search.'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', $keyword)
                    ->orWhere('display_name', 'like', $keyword)
                    ->orWhere('email', 'like', $keyword);
            });
        }

        if (in_array($role, ['customer', 'organizer', 'admin'], true)) {
            $query->where('role', $role);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'locked') {
            $query->where('is_active', false);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact(
            'users',
            'search',
            'role',
            'status',
            'totalUsers',
            'customerCount',
            'organizerCount',
            'lockedCount'
        ));
    }

    public function updateRole(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:customer,organizer,admin'],
        ], [
            'role.in' => 'Vai trò được chọn không hợp lệ.',
        ]);

        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'Không thể tự thay đổi vai trò của tài khoản Admin đang đăng nhập.');
        }

        DB::transaction(function () use ($user, $validated) {
            $user->update(['role' => $validated['role']]);

            if ($validated['role'] === 'organizer') {
                $profile = OrganizerProfile::where('user_id', $user->id)->first();
                if ($profile) {
                    $profile->update(['status' => 'approved']);
                } else {
                    OrganizerProfile::create([
                        'user_id' => $user->id,
                        'company_name' => $user->shown_name,
                        'phone' => 'Chưa cập nhật',
                        'status' => 'approved',
                    ]);
                }
            }
        });

        return redirect()->back()->with('success', "Đã cập nhật vai trò của '{$user->name}' thành '{$validated['role']}'.");
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'Không thể tự khóa tài khoản đang đăng nhập.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $actionText = $user->is_active ? 'mở khóa' : 'tạm khóa';

        return redirect()->back()->with('success', "Đã {$actionText} tài khoản '{$user->name}'.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'Không thể tự xóa tài khoản Admin đang đăng nhập.');
        }

        if ($user->orders()->exists() || $user->events()->exists() || $user->tickets()->exists() || $user->withdrawals()->exists()) {
            return redirect()->back()->with('error', 'Không thể xóa tài khoản đã phát sinh đơn hàng, vé, sự kiện hoặc rút tiền. Vui lòng sử dụng nút Tạm khóa tài khoản!');
        }

        $username = $user->name;
        $user->deleteLocalAvatarFile();
        $user->delete();

        return redirect()->back()->with('success', "Đã xóa tài khoản '{$username}' khỏi hệ thống.");
    }
}
