@extends('layouts.app', ['title' => 'Trang Cá Nhân - MEGATIX'])

@section('content')
@php
    $currentAvatarUrl = $user->avatar_url;
    $avatarInitial = strtoupper(mb_substr($user->shown_name, 0, 1));
@endphp
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    <!-- Header Summary -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="relative w-16 h-16 shrink-0">
                <img id="profileHeaderAvatarImg" src="{{ $currentAvatarUrl ?? '#' }}" alt="{{ $user->shown_name }}"
                    class="{{ $currentAvatarUrl ? '' : 'hidden' }} w-16 h-16 rounded-2xl object-cover border border-slate-700 shadow-lg shadow-fuchsia-500/20">
                <div id="profileHeaderAvatarFallback"
                    class="{{ $currentAvatarUrl ? 'hidden' : '' }} w-16 h-16 rounded-2xl bg-gradient-to-tr from-fuchsia-600 via-purple-600 to-indigo-600 flex items-center justify-center text-white font-black text-2xl shadow-lg shadow-fuchsia-500/20">
                    {{ $avatarInitial }}
                </div>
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
                    Quản lý ảnh đại diện, tên hiển thị công khai và bảo mật tài khoản MEGATIX của bạn
                </p>
            </div>
        </div>
    </div>

    <!-- Card 0: Avatar Upload (Concert Poster Style Drag & Drop + Live Mockup Preview) -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center">
                    <i class="fa-solid fa-camera-retro text-fuchsia-400 mr-2.5"></i> Ảnh Đại Diện Tài Khoản
                </h2>
                <p class="text-xs text-slate-400 mt-1">
                    Tải ảnh đại diện trực tiếp từ máy tính giống ảnh Concert (JPG, JPEG, PNG, WEBP — tối đa 5MB).
                </p>
            </div>

            @if($currentAvatarUrl)
                <form action="{{ route('profile.avatar.destroy') }}" method="POST"
                    onsubmit="return confirm('Bạn muốn gỡ ảnh đại diện hiện tại và quay lại chữ cái mặc định?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-950/60 border border-rose-500/40 text-rose-300 hover:bg-rose-900/60 text-xs font-bold transition-colors flex items-center space-x-1.5">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Gỡ ảnh hiện tại</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Current Avatar Preview -->
        <div class="flex items-center space-x-4 p-4 rounded-2xl bg-slate-950/80 border border-slate-800">
            <x-user-avatar :user="$user" size="w-16 h-16" rounded="rounded-2xl" text-size="text-2xl" border="border border-slate-700 shadow-md" />
            <div class="text-xs space-y-1">
                <span class="font-bold text-white block">
                    {{ $currentAvatarUrl ? 'Ảnh Đại Diện Hiện Tại' : 'Chưa Có Ảnh Đại Diện' }}
                </span>
                <p class="text-slate-400">
                    {{ $currentAvatarUrl
                        ? 'Nếu bạn không tải ảnh mới lên, hệ thống sẽ giữ nguyên ảnh đại diện này.'
                        : 'Hệ thống đang hiển thị chữ cái viết tắt từ tên hiển thị của bạn.' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Upload Form -->
            <form id="avatarForm" action="{{ route('profile.avatar.update') }}" method="POST" enctype="multipart/form-data" class="lg:col-span-7 space-y-4">
                @csrf
                @method('PUT')

                <!-- Drag & Drop Upload Container -->
                <div id="avatarDropZone" onclick="document.getElementById('avatar_file').click()"
                    class="relative border-2 border-dashed border-slate-700 hover:border-purple-500/80 bg-slate-950/60 hover:bg-slate-950/90 rounded-2xl p-6 text-center cursor-pointer transition-all duration-300 group">

                    <input type="file" id="avatar_file" name="avatar_file" accept="image/png,image/jpeg,image/jpg,image/webp" class="hidden" onchange="handleAvatarFileSelect(event)">

                    <!-- Default State -->
                    <div id="avatarUploadPrompt" class="space-y-3">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-purple-600/10 text-purple-400 flex items-center justify-center text-2xl group-hover:scale-110 group-hover:bg-purple-600/20 transition-all duration-300">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-white">
                                Kéo &amp; thả ảnh đại diện vào đây, hoặc <span class="text-purple-400 underline decoration-purple-500/50">chọn từ máy tính</span>
                            </p>
                            <p class="text-xs text-slate-400 mt-1">Định dạng hỗ trợ: JPG, JPEG, PNG, WEBP (Tối đa 5MB)</p>
                        </div>
                    </div>

                    <!-- Instant Preview State -->
                    <div id="avatarPreviewContainer" class="hidden space-y-4">
                        <div class="relative inline-block rounded-2xl overflow-hidden border border-purple-500/70 shadow-2xl">
                            <img id="avatarImagePreview" src="#" alt="Avatar Preview" class="w-44 h-44 object-cover rounded-2xl">
                            <div class="bg-slate-950/90 px-3 py-2 flex items-center justify-between gap-2 border-t border-slate-800">
                                <span id="avatarFileName" class="text-xs font-bold text-white truncate max-w-[140px]"></span>
                                <span id="avatarFileSize" class="text-[11px] font-semibold text-purple-300 bg-purple-950/80 px-2 py-0.5 rounded-full border border-purple-800 shrink-0"></span>
                            </div>
                        </div>
                        <div>
                            <button type="button" onclick="event.stopPropagation(); removeSelectedAvatarFile()"
                                class="px-4 py-1.5 rounded-xl bg-rose-500/20 text-rose-400 hover:bg-rose-500/30 border border-rose-500/30 text-xs font-bold transition-all">
                                <i class="fa-solid fa-trash mr-1"></i> Xóa &amp; Chọn lại
                            </button>
                        </div>
                    </div>
                </div>

                @error('avatar_file')
                    <p class="text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1.5"></i> {{ $message }}</p>
                @enderror

                <button type="submit"
                    class="w-full py-3 px-5 rounded-xl text-sm font-extrabold text-white bg-gradient-to-r from-purple-600 via-fuchsia-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 shadow-lg shadow-fuchsia-600/20 transition-all flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <span>Lưu ảnh đại diện</span>
                </button>
            </form>

            <!-- Live Mockup Preview (Exact style as Concert Create/Edit) -->
            <div class="lg:col-span-5 p-5 rounded-2xl bg-slate-950/90 border border-slate-800 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-300">
                            Mô Phỏng Hiển Thị Thực Tế
                        </span>
                    </div>
                    <span class="text-[10px] font-bold text-fuchsia-400 bg-fuchsia-950/60 px-2 py-0.5 rounded-full border border-fuchsia-800/60">
                        Realtime Sync
                    </span>
                </div>

                <!-- 1. Navbar Pill Mockup -->
                <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Thanh Header</span>
                    <div class="flex items-center space-x-2.5 px-2.5 py-1.5 rounded-xl bg-slate-800/70 border border-slate-700/70">
                        <img id="mockupAvatarNavImg" src="{{ $currentAvatarUrl ?? '#' }}" alt="Preview Nav"
                            class="{{ $currentAvatarUrl ? '' : 'hidden' }} w-8 h-8 rounded-lg object-cover border border-slate-600">
                        <div id="mockupAvatarNavFallback"
                            class="{{ $currentAvatarUrl ? 'hidden' : '' }} w-8 h-8 rounded-lg bg-gradient-to-tr from-fuchsia-600 to-indigo-600 flex items-center justify-center font-bold text-white text-xs">
                            {{ $avatarInitial }}
                        </div>
                        <span class="text-xs font-semibold text-slate-200 max-w-[110px] truncate">{{ $user->shown_name }}</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                    </div>
                </div>

                <!-- 2. Circle Review / Comment Mockup -->
                <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 space-y-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Hiển thị Đánh giá / Bình luận</span>
                    <div class="flex items-center space-x-3">
                        <img id="mockupAvatarCircleImg" src="{{ $currentAvatarUrl ?? '#' }}" alt="Preview Circle"
                            class="{{ $currentAvatarUrl ? '' : 'hidden' }} w-10 h-10 rounded-full object-cover border-2 border-fuchsia-500/60 shadow">
                        <div id="mockupAvatarCircleFallback"
                            class="{{ $currentAvatarUrl ? 'hidden' : '' }} w-10 h-10 rounded-full bg-gradient-to-tr from-fuchsia-600 to-indigo-600 flex items-center justify-center font-black text-white text-xs">
                            {{ $avatarInitial }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white truncate">{{ $user->shown_name }}</p>
                            <p class="text-[10px] text-slate-400">Đã mua vé • 5.0 <i class="fa-solid fa-star text-amber-400"></i></p>
                        </div>
                    </div>
                </div>

                <!-- 3. Large Rounded Square Mockup -->
                <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 space-y-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Hồ sơ &amp; Quản trị</span>
                    <div class="flex items-center space-x-3">
                        <img id="mockupAvatarSquareImg" src="{{ $currentAvatarUrl ?? '#' }}" alt="Preview Square"
                            class="{{ $currentAvatarUrl ? '' : 'hidden' }} w-12 h-12 rounded-xl object-cover border border-slate-700">
                        <div id="mockupAvatarSquareFallback"
                            class="{{ $currentAvatarUrl ? 'hidden' : '' }} w-12 h-12 rounded-xl bg-gradient-to-tr from-fuchsia-600 to-indigo-600 flex items-center justify-center font-bold text-white text-base">
                            {{ $avatarInitial }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white truncate">{{ $user->shown_name }}</p>
                            <p class="text-[11px] font-mono text-slate-400 truncate">{{ '@' . $user->name }}</p>
                        </div>
                    </div>
                </div>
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
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border {{ $errors->has('current_password') && old('recovery_pin') === null ? 'border-rose-500' : 'border-slate-800' }} text-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        placeholder="Nhập mật khẩu cũ">
                    @if($errors->has('current_password') && old('recovery_pin') === null)
                        <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $errors->first('current_password') }}</p>
                    @endif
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

    <!-- Card 3: 6-Digit Security PIN for Password Recovery -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center">
                    <i class="fa-solid fa-unlock-keyhole text-amber-400 mr-2.5"></i> Mã Bảo Mật 6 Chữ Số (Quên Mật Khẩu)
                </h2>
                <p class="text-xs text-slate-400 mt-1">
                    {{ $user->hasRecoveryPin()
                        ? 'Tài khoản đã kích hoạt mã 6 chữ số. Nhập mật khẩu hiện tại để thay đổi mã mới nếu muốn.'
                        : 'Bạn đã bỏ qua bước tạo mã khi đăng ký. Nhập mật khẩu hiện tại và chọn mã 6 chữ số để bật khôi phục khi quên mật khẩu.' }}
                </p>
            </div>
            @if($user->hasRecoveryPin())
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 shrink-0">
                    <i class="fa-solid fa-circle-check mr-1.5"></i> Đã thiết lập
                </span>
            @else
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 shrink-0">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5"></i> Chưa thiết lập
                </span>
            @endif
        </div>

        <form id="recoveryPinForm" action="{{ route('profile.recovery-pin.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            @method('PUT')

            <div class="md:col-span-5">
                <label for="recovery_current_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Mật khẩu hiện tại <span class="text-rose-500">*</span>
                </label>
                <input id="recovery_current_password" name="current_password" type="password" required autocomplete="current-password"
                    class="w-full px-4 py-3 rounded-xl bg-slate-950 border {{ $errors->has('current_password') && old('recovery_pin') !== null ? 'border-rose-500' : 'border-slate-800' }} text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500"
                    placeholder="Nhập mật khẩu để xác nhận">
                @if($errors->has('current_password') && old('recovery_pin') !== null)
                    <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $errors->first('current_password') }}</p>
                @endif
            </div>

            <div class="md:col-span-4">
                <label for="recovery_pin" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Mã 6 chữ số <span class="text-rose-500">*</span>
                </label>
                <input id="recovery_pin" name="recovery_pin" type="text" inputmode="numeric" maxlength="6" pattern="\d{6}" required
                    value="{{ old('recovery_pin') }}"
                    oninput="this.value = this.value.replace(/\D/g, '').slice(0, 6)"
                    class="w-full px-4 py-3 rounded-xl bg-slate-950 border {{ $errors->has('recovery_pin') ? 'border-rose-500' : 'border-slate-800' }} text-white font-mono tracking-[0.25em] text-sm focus:outline-none focus:ring-2 focus:ring-amber-500"
                    placeholder="6 chữ số (vd: 123456)">
                @error('recovery_pin')
                    <p class="mt-1.5 text-xs text-rose-400 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-3">
                <button type="submit"
                    class="w-full py-3 px-5 rounded-xl text-sm font-extrabold text-slate-950 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 shadow-lg shadow-amber-500/20 transition-all flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-shield-check"></i>
                    <span>{{ $user->hasRecoveryPin() ? 'Cập nhật mã 6 số' : 'Tạo mã 6 số' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const avatarDropZone = document.getElementById('avatarDropZone');
    const avatarFileInput = document.getElementById('avatar_file');
    const avatarUploadPrompt = document.getElementById('avatarUploadPrompt');
    const avatarPreviewContainer = document.getElementById('avatarPreviewContainer');
    const avatarImagePreview = document.getElementById('avatarImagePreview');
    const avatarFileName = document.getElementById('avatarFileName');
    const avatarFileSize = document.getElementById('avatarFileSize');
    const originalAvatarUrl = @json($currentAvatarUrl);

    const mockupTargets = [
        { img: 'profileHeaderAvatarImg', fallback: 'profileHeaderAvatarFallback' },
        { img: 'mockupAvatarNavImg', fallback: 'mockupAvatarNavFallback' },
        { img: 'mockupAvatarCircleImg', fallback: 'mockupAvatarCircleFallback' },
        { img: 'mockupAvatarSquareImg', fallback: 'mockupAvatarSquareFallback' },
    ];

    function syncAvatarMockups(src) {
        mockupTargets.forEach(({ img, fallback }) => {
            const imgEl = document.getElementById(img);
            const fallbackEl = document.getElementById(fallback);
            if (!imgEl || !fallbackEl) return;

            if (src) {
                imgEl.src = src;
                imgEl.classList.remove('hidden');
                fallbackEl.classList.add('hidden');
            } else {
                imgEl.src = '#';
                imgEl.classList.add('hidden');
                fallbackEl.classList.remove('hidden');
            }
        });
    }

    if (avatarDropZone) {
        ['dragenter', 'dragover'].forEach((eventName) => {
            avatarDropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                avatarDropZone.classList.add('border-purple-500', 'bg-purple-950/20');
            }, false);
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            avatarDropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                avatarDropZone.classList.remove('border-purple-500', 'bg-purple-950/20');
            }, false);
        });

        avatarDropZone.addEventListener('drop', (e) => {
            const files = e.dataTransfer?.files;
            if (files && files.length > 0 && avatarFileInput) {
                avatarFileInput.files = files;
                showAvatarPreview(files[0]);
            }
        });
    }

    function handleAvatarFileSelect(e) {
        const files = e.target.files;
        if (files && files.length > 0) {
            showAvatarPreview(files[0]);
        }
    }

    function showAvatarPreview(file) {
        if (!file.type.startsWith('image/')) {
            alert('Vui lòng chọn file hình ảnh hợp lệ (JPG, PNG, WEBP).');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            alert('Dung lượng ảnh vượt quá 5MB. Vui lòng chọn ảnh nhỏ hơn.');
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            avatarImagePreview.src = e.target.result;
            avatarFileName.textContent = file.name;
            avatarFileSize.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            avatarUploadPrompt.classList.add('hidden');
            avatarPreviewContainer.classList.remove('hidden');
            syncAvatarMockups(e.target.result);
        };
        reader.readAsDataURL(file);
    }

    function removeSelectedAvatarFile() {
        if (avatarFileInput) avatarFileInput.value = '';
        if (avatarImagePreview) avatarImagePreview.src = '#';
        if (avatarPreviewContainer) avatarPreviewContainer.classList.add('hidden');
        if (avatarUploadPrompt) avatarUploadPrompt.classList.remove('hidden');
        syncAvatarMockups(originalAvatarUrl);
    }
</script>
@endpush
@endsection
