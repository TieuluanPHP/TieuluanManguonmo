@extends('layouts.app', ['title' => 'Tạo Mã Giảm Giá Mới - MEGATIX'])

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="mb-8">
        <a href="{{ route('organizer.discounts.index') }}" class="text-xs font-bold text-slate-400 hover:text-white flex items-center mb-2">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Quay lại danh sách mã giảm giá
        </a>
        <h1 class="text-3xl font-extrabold text-white tracking-tight">Tạo Mã Giảm Giá Mới</h1>
        <p class="mt-1 text-sm text-slate-400">
            Cấu hình mã khuyến mãi để kích thích người mua vé lần đầu hoặc mua theo nhóm.
        </p>
    </div>

    <form action="{{ route('organizer.discounts.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="bg-slate-900/90 rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-xl space-y-6">
            
            <!-- Code -->
            <div>
                <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Mã Giảm Giá (Code) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="text" id="code" name="code" required value="{{ old('code') }}"
                        placeholder="Ví dụ: WELCOME20, COMBO15, VIPSALE..."
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono font-bold uppercase tracking-wider text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Chỉ chứa chữ cái và chữ số (Hệ thống tự động chuyển thành chữ hoa).</p>
                @error('code')
                    <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Discount Percentage -->
            <div>
                <label for="discount_percent" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Tỷ Lệ Giảm Giá (%) <span class="text-rose-500">*</span>
                </label>
                <div class="relative flex items-center">
                    <input type="number" id="discount_percent" name="discount_percent" min="1" max="100" required value="{{ old('discount_percent', 10) }}"
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white font-extrabold text-base focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                    <span class="absolute right-4 text-slate-400 font-bold">%</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Nhập giá trị từ 1% đến 100%.</p>
                @error('discount_percent')
                    <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Discount Type Selection (3 options) -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-3">
                    Điều Kiện Áp Dụng Mã <span class="text-rose-500">*</span>
                </label>
                <div class="space-y-3">
                    <!-- 1. First Time -->
                    <label class="flex items-start p-4 rounded-2xl border border-slate-800 bg-slate-950 hover:border-slate-700 cursor-pointer transition-colors">
                        <input type="radio" name="discount_type" value="first_time" {{ old('discount_type') === 'first_time' ? 'checked' : '' }} required
                            class="mt-1 text-fuchsia-600 focus:ring-fuchsia-500">
                        <div class="ml-3">
                            <span class="block text-sm font-bold text-white flex items-center">
                                <i class="fa-solid fa-user-plus text-indigo-400 mr-2"></i> Giảm giá khi mua lần đầu
                            </span>
                            <span class="block text-xs text-slate-400 mt-0.5">
                                Chỉ áp dụng cho khách hàng chưa từng mua vé bất kỳ concert nào trên hệ thống.
                            </span>
                        </div>
                    </label>

                    <!-- 2. Min Tickets >= 2 -->
                    <label class="flex items-start p-4 rounded-2xl border border-slate-800 bg-slate-950 hover:border-slate-700 cursor-pointer transition-colors">
                        <input type="radio" name="discount_type" value="min_tickets" {{ old('discount_type') === 'min_tickets' ? 'checked' : '' }}
                            class="mt-1 text-fuchsia-600 focus:ring-fuchsia-500">
                        <div class="ml-3">
                            <span class="block text-sm font-bold text-white flex items-center">
                                <i class="fa-solid fa-users text-amber-400 mr-2"></i> Giảm giá khi mua từ 2 vé trở lên
                            </span>
                            <span class="block text-xs text-slate-400 mt-0.5">
                                Kích thích mua vé cặp đôi hoặc mua theo nhóm (tổng số vé trong 1 lần đặt $\ge 2$).
                            </span>
                        </div>
                    </label>

                    <!-- 3. Sponsor -->
                    <label class="flex items-start p-4 rounded-2xl border border-slate-800 bg-slate-950 hover:border-slate-700 cursor-pointer transition-colors">
                        <input type="radio" name="discount_type" value="sponsor" {{ old('discount_type', 'sponsor') === 'sponsor' ? 'checked' : '' }}
                            class="mt-1 text-fuchsia-600 focus:ring-fuchsia-500">
                        <div class="ml-3">
                            <span class="block text-sm font-bold text-white flex items-center">
                                <i class="fa-solid fa-hand-holding-dollar text-emerald-400 mr-2"></i> Giảm giá do bên tổ chức tài trợ
                            </span>
                            <span class="block text-xs text-slate-400 mt-0.5">
                                Chương trình khuyến mãi tự do do ban tổ chức tài trợ ngân sách, áp dụng cho mọi người mua hợp lệ.
                            </span>
                        </div>
                    </label>
                </div>
                @error('discount_type')
                    <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Event Scope -->
            <div>
                <label for="event_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Phạm Vi Sự Kiện Áp Dụng
                </label>
                <select id="event_id" name="event_id"
                    class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                    <option value="">-- Tất cả concert của tôi --</option>
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}" {{ old('event_id') == $ev->id ? 'selected' : '' }}>
                            {{ $ev->title }} ({{ $ev->event_date->format('d/m/Y') }})
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Để trống nếu muốn áp dụng mã này cho tất cả concert do bạn tổ chức.</p>
                @error('event_id')
                    <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 flex items-center space-x-3 text-xs text-slate-400">
                <i class="fa-solid fa-circle-info text-fuchsia-400 text-base"></i>
                <span>Theo quy định hệ thống: <strong>Mỗi tài khoản chỉ được sử dụng mỗi mã giảm giá đúng 1 lần duy nhất</strong>.</span>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-4">
                <a href="{{ route('organizer.discounts.index') }}" class="px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-colors">
                    Hủy bỏ
                </a>
                <button type="submit" class="px-8 py-3 rounded-xl bg-gradient-to-r from-fuchsia-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 text-white text-xs font-extrabold shadow-lg shadow-fuchsia-600/30 transition-all">
                    Tạo Mã Giảm Giá
                </button>
            </div>

        </div>
    </form>

</div>
@endsection

