<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const RECOVERY_MAX_ATTEMPTS = 3;

    private const RECOVERY_LOCK_MINUTES = 15;

    private const RECOVERY_SESSION_TTL_SECONDS = 600;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'name' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'name.required' => 'Vui lòng nhập tên đăng nhập.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt(['name' => $credentials['name'], 'password' => $credentials['password']], $remember)) {
            $user = Auth::user();
            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'name' => 'Tài khoản này đã bị quản trị viên tạm khóa.',
                ])->onlyInput('name');
            }

            $user->syncRecoverablePassword($credentials['password']);
            $user->recovery_failed_attempts = 0;
            $user->recovery_locked_until = null;
            $user->save();

            $request->session()->forget('password_recovery_verified');
            $request->session()->regenerate();

            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))->with('success', 'Chào mừng Admin quay trở lại!');
            }
            if ($user->isOrganizer()) {
                return redirect()->intended(route('organizer.dashboard'))->with('success', 'Chào mừng Ban tổ chức quay trở lại!');
            }

            return redirect()->intended(route('home'))->with('success', "Chào mừng bạn {$user->name} đã đăng nhập thành công!");
        }

        return back()->withErrors([
            'name' => 'Tên đăng nhập hoặc mật khẩu không chính xác.',
        ])->onlyInput('name');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:50', 'unique:users,name'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'recovery_pin' => ['nullable', 'digits:6'],
        ], [
            'name.required' => 'Vui lòng nhập tên tài khoản.',
            'name.unique' => 'Tên tài khoản này đã được sử dụng.',
            'name.min' => 'Tên tài khoản phải có ít nhất 3 ký tự.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không trùng khớp.',
            'recovery_pin.digits' => 'Mã khôi phục phải gồm đúng 6 chữ số (0-9).',
        ]);

        $hasPin = filled($validated['recovery_pin'] ?? null);

        $user = User::create([
            'name' => $validated['name'],
            'password' => Hash::make($validated['password']),
            'recoverable_password_encrypted' => Crypt::encryptString($validated['password']),
            'recovery_pin' => $hasPin ? Hash::make((string) $validated['recovery_pin']) : null,
            'role' => 'customer',
            'balance' => 0,
        ]);

        Auth::login($user);

        $flash = $hasPin
            ? 'Đăng ký tài khoản và thiết lập mã bảo mật 6 chữ số thành công!'
            : 'Đăng ký tài khoản thành công! Bạn có thể thiết lập mã bảo mật 6 chữ số trong Trang cá nhân bất kỳ lúc nào.';

        return redirect()->route('home')->with('success', $flash);
    }

    public function showForgotPassword(Request $request): View
    {
        $verifiedUser = $this->resolveVerifiedRecoveryUser($request);
        $recoveredPassword = $verifiedUser?->getRecoverablePlainPassword();

        return view('auth.forgot-password', [
            'verifiedUser' => $verifiedUser,
            'recoveredPassword' => $recoveredPassword,
        ]);
    }

    public function verifyRecoveryPin(Request $request): RedirectResponse
    {
        $request->session()->forget('password_recovery_verified');

        $validated = $request->validate([
            'name' => ['required', 'string'],
            'recovery_pin' => ['required', 'digits:6'],
        ], [
            'name.required' => 'Vui lòng nhập tên đăng nhập.',
            'recovery_pin.required' => 'Vui lòng nhập mã khôi phục 6 chữ số.',
            'recovery_pin.digits' => 'Mã khôi phục phải gồm đúng 6 chữ số (0-9).',
        ]);

        $user = User::where('name', $validated['name'])->first();

        if (! $user) {
            return back()->withErrors([
                'name' => 'Không tìm thấy tài khoản với tên đăng nhập này.',
            ])->onlyInput('name');
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'name' => 'Tài khoản này đã bị quản trị viên tạm khóa.',
            ])->onlyInput('name');
        }

        if (! $user->hasRecoveryPin()) {
            return back()->withErrors([
                'recovery_pin' => 'Tài khoản này chưa thiết lập mã bảo mật 6 chữ số. Vui lòng đăng nhập và thiết lập trong Trang cá nhân.',
            ])->onlyInput('name');
        }

        if ($user->isRecoveryLocked()) {
            $minutes = $user->recoveryLockRemainingMinutes();
            $warning = "Cảnh báo: Tài khoản '{$user->name}' đã nhập sai quá 3 lần nên bị tạm khóa khôi phục. Vui lòng thử lại sau {$minutes} phút.";

            return back()
                ->withErrors(['recovery_pin' => $warning])
                ->with('recovery_warning', $warning)
                ->onlyInput('name');
        }

        // Previous lock expired cleanly; give the user a fresh 3-attempt window
        if ($user->recovery_locked_until !== null) {
            $user->forceFill([
                'recovery_failed_attempts' => 0,
                'recovery_locked_until' => null,
            ])->save();
        }

        if (! Hash::check($validated['recovery_pin'], (string) $user->recovery_pin)) {
            $attempts = ((int) $user->recovery_failed_attempts) + 1;

            if ($attempts >= self::RECOVERY_MAX_ATTEMPTS) {
                $user->forceFill([
                    'recovery_failed_attempts' => self::RECOVERY_MAX_ATTEMPTS,
                    'recovery_locked_until' => now()->addMinutes(self::RECOVERY_LOCK_MINUTES),
                ])->save();

                $warning = "Cảnh báo: Bạn đã nhập sai mã 6 chữ số 3/3 lần! Chức năng khôi phục của tài khoản '{$user->name}' đã bị tạm khóa trong ".self::RECOVERY_LOCK_MINUTES.' phút.';

                return back()
                    ->withErrors(['recovery_pin' => $warning])
                    ->with('recovery_warning', $warning)
                    ->onlyInput('name');
            }

            $remaining = self::RECOVERY_MAX_ATTEMPTS - $attempts;
            $user->forceFill([
                'recovery_failed_attempts' => $attempts,
            ])->save();

            $warning = "Cảnh báo lần {$attempts}/".self::RECOVERY_MAX_ATTEMPTS.": Mã 6 chữ số không chính xác! Bạn chỉ còn {$remaining} lần thử trước khi bị tạm khóa 15 phút.";

            return back()
                ->withErrors(['recovery_pin' => $warning])
                ->with('recovery_warning', $warning)
                ->onlyInput('name');
        }

        $user->forceFill([
            'recovery_failed_attempts' => 0,
            'recovery_locked_until' => null,
        ])->save();

        $request->session()->put('password_recovery_verified', [
            'user_id' => $user->id,
            'verified_at' => now()->timestamp,
        ]);

        return redirect()->route('password.forgot')
            ->with('success', 'Xác minh mã 6 chữ số thành công! Bạn có thể xem mật khẩu hiện tại hoặc đặt mật khẩu mới bên dưới.');
    }

    public function resetPasswordFromRecovery(Request $request): RedirectResponse
    {
        $verifiedUser = $this->resolveVerifiedRecoveryUser($request);
        if (! $verifiedUser) {
            return redirect()->route('password.forgot')
                ->withErrors(['recovery_pin' => 'Phiên khôi phục đã hết hạn hoặc không hợp lệ. Vui lòng nhập lại tên đăng nhập và mã 6 chữ số.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không trùng khớp.',
        ]);

        $verifiedUser->forceFill([
            'password' => Hash::make($validated['password']),
            'recoverable_password_encrypted' => Crypt::encryptString($validated['password']),
            'recovery_failed_attempts' => 0,
            'recovery_locked_until' => null,
        ])->save();

        $request->session()->forget('password_recovery_verified');

        return redirect()->route('login')
            ->with('success', "Đã đặt lại mật khẩu mới cho tài khoản '{$verifiedUser->name}'. Bạn có thể đăng nhập ngay!")
            ->with('recovered_username', $verifiedUser->name);
    }

    public function clearRecoverySession(Request $request): RedirectResponse
    {
        $request->session()->forget('password_recovery_verified');

        return redirect()->route('password.forgot');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đã đăng xuất tài khoản thành công.');
    }

    private function resolveVerifiedRecoveryUser(Request $request): ?User
    {
        $payload = $request->session()->get('password_recovery_verified');
        if (! is_array($payload) || empty($payload['user_id']) || empty($payload['verified_at'])) {
            return null;
        }

        if ((now()->timestamp - (int) $payload['verified_at']) > self::RECOVERY_SESSION_TTL_SECONDS) {
            $request->session()->forget('password_recovery_verified');

            return null;
        }

        $user = User::find((int) $payload['user_id']);
        if (! $user || ! $user->is_active) {
            $request->session()->forget('password_recovery_verified');

            return null;
        }

        return $user;
    }
}
