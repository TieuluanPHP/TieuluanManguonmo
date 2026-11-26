@extends('layouts.app', ['title' => 'Trang Cá Nhân - MEGATIX'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    <!-- Header Summary -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-fuchsia-600 via-purple-600 to-indigo-600 flex items-center justify-center text-white font-black text-2xl shadow-lg shadow-fuchsia-500/20">
                {{ strtoupper(mb_substr($user->shown_name, 0, 1)) }}
            </div>
            <div>
                <div class="flex items-center space-x-2.5">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        {{ $user->shown_name }}
                    </h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider
                        {{ $user->isAdmin() ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : ($user->isOrganizer() ? 'bg-purple-500/20 text-purple-300 border border-purple-500/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/30') }}">
                        {{ $user->role }}
                    </span>
                </div>
                <p class="text-xs text-slate-400 mt-1">
                    Quản lý tên hiển thị công khai và bảo mật tài khoản MEGATIX của bạn
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

        <!-- Card 1: Account Username (Read-only) & Display Name -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl flex flex-col justify-between space-y-6">
            <div class="space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-white flex items-center">
                        <i class="fa-solid fa-id-card text-fuchsia-400 mr-2.5"></i> Thông Tin Hiển Thị
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Tên hiển thị dùng khi bình luận, đánh giá và mua vé. Không ảnh hưởng đến tên đăng nhập.
                    </p>
                </div>

                <!-- Read-only Login Username -->
                <div>
                    <label for="login_username" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                        Tên đăng nhập (Không thể thay đổi)
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-user-lock absolute left-3.5 top-3.5 text-slate-500"></i>
                        <input id="login_username" type="text" value="{{ $user->name }}" disabled readonly
                            class="w-full pl-10 pr-4 py-3 rounded-xl bg-slate-950/50 border border-slate-800 text-slate-400 text-sm font-mono cursor-not-allowed">
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Bạn luôn dùng tên đăng nhập này để truy cập vào hệ thống.
                    </p>
                </div>

                <!-- Display Name Form -->
                <form id="displayNameForm" action="{{ route('profile.display-name.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="display_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Tên hiển thị
                        </label>
                        <div class="relative">
                            <i class="fa-solid fa-signature absolute left-3.5 top-3.5 text-fuchsia-400"></i>
                            <input id="display_name" name="display_name" type="text" maxlength="50"
                                value="{{ old('display_name', $user->display_name) }}"
                                placeholder="{{ $user->name }}"
                                class="w-full pl-10 pr-4 py-3 rounded-xl bg-slate-950 border {{ $errors->has('display_name') ? 'border-rose-500' : 'border-slate-800' }} text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                        </div>
                        @error('display_name')
                            <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-500 mt-1">
                            Có thể trùng với người dùng khác. Để trống nếu muốn dùng lại tên đăng nhập mặc định.
                        </p>
                    </div>

                    <button type="submit"
                        class="w-full py-3 px-5 rounded-xl text-sm font-extrabold text-white bg-gradient-to-r from-fuchsia-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 shadow-lg shadow-fuchsia-600/20 transition-all flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Lưu tên hiển thị</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Card 2: Change Password -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl space-y-5">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center">
                    <i class="fa-solid fa-shield-halved text-emerald-400 mr-2.5"></i> Đổi Mật Khẩu
                </h2>
                <p class="text-xs text-slate-400 mt-1">
                    Nhập mật khẩu hiện tại và mật khẩu mới (tối thiểu 6 ký tự) để bảo vệ tài khoản.
                </p>
            </div>

            <form id="passwordForm" action="{{ route('profile.password.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Mật khẩu hiện tại <span class="text-rose-500">*</span>
                    </label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border {{ $errors->has('current_password') ? 'border-rose-500' : 'border-slate-800' }} text-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        placeholder="Nhập mật khẩu cũ">
                    @error('current_password')
                        <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Mật khẩu mới <span class="text-rose-500">*</span>
                    </label>
                    <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password"
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border {{ $errors->has('password') ? 'border-rose-500' : 'border-slate-800' }} text-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        placeholder="Tối thiểu 6 ký tự">
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Xác nhận mật khẩu mới <span class="text-rose-500">*</span>
                    </label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password"
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        placeholder="Nhập lại mật khẩu mới">
                </div>

                <button type="submit"
                    class="w-full py-3 px-5 rounded-xl text-sm font-extrabold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 shadow-lg shadow-emerald-600/20 transition-all flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-key"></i>
                    <span>Lưu mật khẩu</span>
                </button>
            </form>
        </div>

    </div>
</div>
@endsection
