<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user();

        return view('profile.edit', compact('user'));
    }

    public function updateDisplayName(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'display_name' => ['nullable', 'string', 'max:50'],
        ], [
            'display_name.max' => 'Tên hiển thị tối đa 50 ký tự.',
        ]);

        $user = Auth::user();
        $user->update([
            'display_name' => $validated['display_name'] ?? null,
        ]);

        return redirect()->route('profile.edit')->with('success', 'Đã cập nhật tên hiển thị thành công!');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar_file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'avatar_file.required' => 'Vui lòng tải ảnh đại diện từ máy tính của bạn.',
            'avatar_file.image' => 'File tải lên phải là hình ảnh hợp lệ (jpg, jpeg, png, webp).',
            'avatar_file.mimes' => 'File tải lên phải là hình ảnh hợp lệ (jpg, jpeg, png, webp).',
            'avatar_file.max' => 'Kích thước ảnh không được vượt quá 5MB.',
        ]);

        $user = Auth::user();
        $user->deleteLocalAvatarFile();

        $avatarPath = $request->file('avatar_file')->store('users/avatars', 'public');
        $user->update(['avatar' => $avatarPath]);

        return redirect()->route('profile.edit')->with('success', 'Đã cập nhật ảnh đại diện thành công!');
    }

    public function destroyAvatar(): RedirectResponse
    {
        $user = Auth::user();
        $user->deleteLocalAvatarFile();
        $user->update(['avatar' => null]);

        return redirect()->route('profile.edit')->with('success', 'Đã gỡ ảnh đại diện và khôi phục ảnh chữ cái mặc định.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không trùng khớp.',
        ]);

        $user = Auth::user();
        $user->update([
            'password' => Hash::make($validated['password']),
            'recoverable_password_encrypted' => Crypt::encryptString($validated['password']),
        ]);

        return redirect()->route('profile.edit')->with('success', 'Đã đổi mật khẩu thành công!');
    }

    public function updateRecoveryPin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'recovery_pin' => ['required', 'digits:6'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại để xác nhận.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            'recovery_pin.required' => 'Vui lòng nhập mã bảo mật 6 chữ số.',
            'recovery_pin.digits' => 'Mã bảo mật phải gồm đúng 6 chữ số (0-9).',
        ]);

        $user = Auth::user();
        $hadPin = $user->hasRecoveryPin();

        $user->update([
            'recovery_pin' => Hash::make((string) $validated['recovery_pin']),
            'recoverable_password_encrypted' => Crypt::encryptString($validated['current_password']),
            'recovery_failed_attempts' => 0,
            'recovery_locked_until' => null,
        ]);

        $message = $hadPin
            ? 'Đã cập nhật mã bảo mật 6 chữ số mới thành công!'
            : 'Đã thiết lập mã bảo mật 6 chữ số cho tài khoản thành công!';

        return redirect()->route('profile.edit')->with('success', $message);
    }
}
