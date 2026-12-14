@extends('layouts.app', ['title' => 'Quên Mật Khẩu - MEGATIX'])

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-6 bg-slate-900/90 backdrop-blur-xl p-8 sm:p-10 rounded-3xl border border-slate-800 shadow-2xl">
        <div class="text-center">
            <div class="inline-flex w-14 h-14 rounded-2xl bg-gradient-to-tr from-amber-500 via-fuchsia-600 to-indigo-600 items-center justify-center shadow-lg shadow-amber-500/20 mb-4">
                <i class="fa-solid fa-unlock-keyhole text-white text-2xl"></i>
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Khôi Phục Mật Khẩu</h2>
            <p class="mt-2 text-xs sm:text-sm text-slate-400">
                Nhập tên đăng nhập và mã bảo mật 6 chữ số để xem lại mật khẩu hoặc đặt mật khẩu mới.
            </p>
        </div>

        @if(session('recovery_warning'))
            <div class="p-4 rounded-2xl bg-amber-950/60 border border-amber-500/50 text-amber-200 text-xs font-medium flex items-start space-x-2.5">
                <i class="fa-solid fa-triangle-exclamation text-amber-400 text-base shrink-0 mt-0.5"></i>
                <span>{{ session('recovery_warning') }}</span>
            </div>
        @endif

        @if($verifiedUser)
            <!-- Step 2: Verified - Show Current Password + Optional Reset -->
            <div class="space-y-6">
                <div class="p-4 rounded-2xl bg-emerald-950/40 border border-emerald-500/40 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-300 flex items-center">
                            <i class="fa-solid fa-circle-check mr-1.5"></i> Đã xác minh tài khoản
                        </span>
                        <span class="text-xs font-mono text-slate-300">{{ '@' . $verifiedUser->name }}</span>
                    </div>

                    @if($recoveredPassword !== null)
                        <div>
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-slate-400 mb-1.5">
                                Mật khẩu hiện tại của bạn:
                            </p>
                            <div class="flex items-center justify-between gap-2 px-4 py-3 rounded-xl bg-slate-950 border border-emerald-500/40">
                                <code id="recoveredPasswordText" class="text-base font-extrabold text-emerald-300 tracking-wide break-all">{{ $recoveredPassword }}</code>
                                <button type="button" onclick="copyRecoveredPassword()"
                                    class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 shrink-0 transition-colors">
                                    <i class="fa-regular fa-copy mr-1"></i> Sao chép
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800 text-xs text-amber-300 leading-relaxed">
                            <i class="fa-solid fa-circle-info mr-1"></i>
                            Tài khoản này chưa có bản lưu mật khẩu gốc trước khi nâng cấp. Vui lòng đặt mật khẩu mới ngay bên dưới.
                        </div>
                    @endif

                    <a href="{{ route('login') }}"
                        class="w-full py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold flex items-center justify-center space-x-2 transition-colors">
                        <i class="fa-solid fa-right-to-bracket text-emerald-400"></i>
                        <span>Quay lại Đăng nhập ngay</span>
                    </a>
                </div>

                <!-- Optional New Password Reset Form -->
                <form action="{{ route('password.forgot.reset') }}" method="POST" class="space-y-4 pt-4 border-t border-slate-800">
                    @csrf

                    <div>
                        <h3 class="text-sm font-bold text-white flex items-center">
                            <i class="fa-solid fa-key text-fuchsia-400 mr-2"></i> Đặt Lại Mật Khẩu Mới (Tùy chọn)
                        </h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            Nếu muốn đổi sang mật khẩu mới ngay bây giờ, nhập mật khẩu tối thiểu 6 ký tự bên dưới.
                        </p>
                    </div>

                    <div>
                        <label for="new_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Mật khẩu mới <span class="text-rose-500">*</span>
                        </label>
                        <input id="new_password" name="password" type="password" required minlength="6" autocomplete="new-password"
                            class="w-full px-4 py-3 rounded-xl bg-slate-950/80 border {{ $errors->has('password') ? 'border-rose-500' : 'border-slate-800' }} text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                            placeholder="Tối thiểu 6 ký tự">
                        @error('password')
                            <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new_password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Xác nhận mật khẩu mới <span class="text-rose-500">*</span>
                        </label>
                        <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password"
                            class="w-full px-4 py-3 rounded-xl bg-slate-950/80 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                            placeholder="Nhập lại mật khẩu mới">
                    </div>

                    <button type="submit"
                        class="w-full py-3 px-4 rounded-xl text-sm font-extrabold text-white bg-gradient-to-r from-fuchsia-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 shadow-lg shadow-fuchsia-600/20 transition-all flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Đặt lại mật khẩu mới</span>
                    </button>
                </form>

                <form action="{{ route('password.forgot.clear') }}" method="POST" class="text-center">
                    @csrf
                    <button type="submit" class="text-xs text-slate-400 hover:text-white transition-colors underline">
                        Kiểm tra tài khoản khác
                    </button>
                </form>
            </div>
        @else
            <!-- Step 1: Enter Username + 6-Digit PIN -->
            <form action="{{ route('password.forgot.verify') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Tên đăng nhập <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <input id="name" name="name" type="text" required value="{{ old('name') }}"
                            class="block w-full pl-10 pr-4 py-3 bg-slate-950/80 border {{ $errors->has('name') ? 'border-rose-500' : 'border-slate-800' }} rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500 text-sm transition-all"
                            placeholder="Nhập tên đăng nhập cần khôi phục">
                    </div>
                    @error('name')
                        <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="recovery_pin" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Mã bảo mật 6 chữ số <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-amber-400">
                            <i class="fa-solid fa-hashtag"></i>
                        </div>
                        <input id="recovery_pin" name="recovery_pin" type="text" inputmode="numeric" maxlength="6" pattern="\d{6}" required
                            oninput="this.value = this.value.replace(/\D/g, '').slice(0, 6)"
                            class="block w-full pl-10 pr-4 py-3 bg-slate-950/80 border {{ $errors->has('recovery_pin') ? 'border-rose-500' : 'border-slate-800' }} rounded-xl text-white placeholder-slate-500 font-mono tracking-[0.25em] focus:outline-none focus:ring-2 focus:ring-amber-500 text-sm transition-all"
                            placeholder="••••••">
                    </div>
                    @error('recovery_pin')
                        <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}</p>
                    @enderror
                </div>

                <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 text-[11px] text-slate-400 space-y-1">
                    <p class="text-slate-300 font-semibold flex items-center">
                        <i class="fa-solid fa-shield-halved text-amber-400 mr-1.5"></i> Bảo vệ giới hạn thử mã:
                    </p>
                    <p>• Mỗi tài khoản được phép nhập tối đa <strong class="text-white">3 lần</strong>.</p>
                    <p>• Nhập sai sẽ có cảnh báo; sai quá 3 lần sẽ tạm khóa khôi phục trong <strong class="text-amber-300">15 phút</strong>.</p>
                </div>

                <button type="submit"
                    class="w-full py-3.5 px-4 rounded-xl text-sm font-extrabold text-white bg-gradient-to-r from-amber-500 via-fuchsia-600 to-indigo-600 hover:from-amber-400 hover:to-indigo-500 shadow-lg shadow-fuchsia-600/20 transition-all flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-key"></i>
                    <span>Xác nhận mã 6 chữ số</span>
                </button>
            </form>
        @endif

        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
            <a href="{{ route('login') }}" class="hover:text-white transition-colors">
                <i class="fa-solid fa-arrow-left mr-1"></i> Quay lại Đăng nhập
            </a>
            <a href="{{ route('register') }}" class="text-fuchsia-400 hover:text-fuchsia-300 font-semibold transition-colors">
                Đăng ký tài khoản mới
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function copyRecoveredPassword() {
        const el = document.getElementById('recoveredPasswordText');
        if (!el) return;
        navigator.clipboard?.writeText(el.textContent.trim()).then(() => {
            alert('Đã sao chép mật khẩu hiện tại!');
        });
    }
</script>
@endpush
@endsection
