@extends('layouts.app', ['title' => 'Quản Lý Người Dùng - MEGATIX Admin'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="text-xs font-bold text-slate-400 hover:text-white flex items-center mb-2">
                <i class="fa-solid fa-arrow-left mr-1.5"></i> Quay lại Admin Dashboard
            </a>
            <h1 class="text-3xl font-extrabold text-white tracking-tight flex items-center">
                <i class="fa-solid fa-users-gear text-sky-400 mr-3"></i> Quản Lý Người Dùng
            </h1>
            <p class="mt-1 text-sm text-slate-400">
                Tra cứu tài khoản, phân quyền vai trò (Khách hàng / Ban tổ chức / Admin) và khóa hoặc xóa tài khoản vi phạm.
            </p>
        </div>
    </div>

    <!-- Stats Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="p-5 rounded-2xl bg-slate-900/90 border border-slate-800 shadow">
            <p class="text-xs font-semibold text-slate-400">Tổng tài khoản</p>
            <p class="text-2xl font-black text-white mt-1">{{ $totalUsers }}</p>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900/90 border border-slate-800 shadow">
            <p class="text-xs font-semibold text-slate-400">Khách hàng</p>
            <p class="text-2xl font-black text-indigo-400 mt-1">{{ $customerCount }}</p>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900/90 border border-slate-800 shadow">
            <p class="text-xs font-semibold text-slate-400">Ban tổ chức</p>
            <p class="text-2xl font-black text-purple-400 mt-1">{{ $organizerCount }}</p>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900/90 border border-slate-800 shadow">
            <p class="text-xs font-semibold text-slate-400">Đang tạm khóa</p>
            <p class="text-2xl font-black text-rose-400 mt-1">{{ $lockedCount }}</p>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <form action="{{ route('admin.users.index') }}" method="GET" class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 mb-6 grid grid-cols-1 sm:grid-cols-12 gap-3 shadow-lg">
        <div class="sm:col-span-5">
            <label for="search" class="block text-[11px] font-semibold text-slate-400 mb-1">Tìm kiếm tài khoản</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-500 text-xs"></i>
                <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Tên đăng nhập, tên hiển thị, email..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
        </div>

        <div class="sm:col-span-3">
            <label for="role" class="block text-[11px] font-semibold text-slate-400 mb-1">Vai trò</label>
            <select id="role" name="role" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500">
                <option value="all" {{ $role === 'all' ? 'selected' : '' }}>Tất cả vai trò</option>
                <option value="customer" {{ $role === 'customer' ? 'selected' : '' }}>Khách hàng (customer)</option>
                <option value="organizer" {{ $role === 'organizer' ? 'selected' : '' }}>Ban tổ chức (organizer)</option>
                <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Quản trị viên (admin)</option>
            </select>
        </div>

        <div class="sm:col-span-2">
            <label for="status" class="block text-[11px] font-semibold text-slate-400 mb-1">Trạng thái</label>
            <select id="status" name="status" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tất cả</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Đang hoạt động</option>
                <option value="locked" {{ $status === 'locked' ? 'selected' : '' }}>Đã khóa</option>
            </select>
        </div>

        <div class="sm:col-span-2 flex items-end space-x-1.5">
            <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition-colors flex items-center justify-center">
                <i class="fa-solid fa-filter mr-1"></i> Lọc
            </button>
            @if($search !== '' || $role !== 'all' || $status !== 'all')
                <a href="{{ route('admin.users.index') }}" class="py-2 px-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-colors" title="Đặt lại">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
        </div>
    </form>

    <!-- Users Table -->
    <div class="bg-slate-900/90 rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-xl">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <p class="text-xs text-slate-400">
                <i class="fa-solid fa-key text-emerald-400 mr-1.5"></i>
                Hiển thị {{ $users->count() }} tài khoản (bấm biểu tượng con mắt để xem hoặc sao chép mật khẩu).
            </p>
            @if(! $users->isEmpty())
                <button type="button" id="toggleAllPasswordsBtn" onclick="toggleAllAdminPasswords()"
                    class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-slate-200 transition-colors inline-flex items-center space-x-1.5 self-start sm:self-auto">
                    <i class="fa-regular fa-eye"></i>
                    <span>Hiện tất cả mật khẩu</span>
                </button>
            @endif
        </div>

        @if($users->isEmpty())
            <div class="text-center py-12 text-slate-500 text-xs">
                Không tìm thấy người dùng nào phù hợp với bộ lọc hiện tại.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-300">
                    <thead class="text-xs uppercase bg-slate-950/60 text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3 px-4">Tài khoản & Hiển thị</th>
                            <th class="py-3 px-4">Mật khẩu</th>
                            <th class="py-3 px-4">Vai trò</th>
                            <th class="py-3 px-4">Dữ liệu & Số dư ví</th>
                            <th class="py-3 px-4 text-center">Trạng thái</th>
                            <th class="py-3 px-4 text-right">Thao tác quản trị</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @foreach($users as $u)
                            <tr class="hover:bg-slate-800/40 transition-colors">
                                <td class="py-4 px-4 font-mono text-xs font-bold text-slate-400 whitespace-nowrap">
                                    #{{ $u->id }}
                                </td>
                                <td class="py-4 px-4">
                                    <div class="flex items-center space-x-3">
                                        <x-user-avatar :user="$u" size="w-10 h-10" rounded="rounded-xl" text-size="text-sm" />
                                        <div class="min-w-0">
                                            <p class="font-bold text-white">{{ $u->shown_name }}</p>
                                            <p class="text-xs text-slate-400 font-mono">
                                                {{ '@' . $u->name }}
                                                @if($u->email)
                                                    <span class="text-slate-500 font-sans"> • {{ $u->email }}</span>
                                                @endif
                                            </p>
                                            @if($u->organizerProfile)
                                                <p class="text-[11px] text-purple-300 mt-0.5">Đơn vị: {{ $u->organizerProfile->company_name }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-xs whitespace-nowrap">
                                    @php
                                        $plainPassword = $u->getRecoverablePlainPassword();
                                    @endphp
                                    @if($plainPassword !== null)
                                        <div class="inline-flex items-center space-x-1.5 bg-slate-950/90 border border-slate-800 rounded-xl px-2.5 py-1.5">
                                            <code id="pw-text-{{ $u->id }}" data-password="{{ $plainPassword }}" data-visible="0" class="admin-pw-code font-mono text-emerald-300 text-xs">••••••••</code>
                                            <button type="button" onclick="toggleAdminUserPassword({{ $u->id }}, this)"
                                                class="admin-pw-toggle-btn text-slate-400 hover:text-white transition-colors px-1" title="Hiện / Ẩn mật khẩu">
                                                <i class="fa-regular fa-eye"></i>
                                            </button>
                                            <button type="button" onclick="copyAdminUserPassword({{ $u->id }})"
                                                class="text-slate-400 hover:text-sky-300 transition-colors px-1" title="Sao chép mật khẩu">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-500 italic" title="Tài khoản cũ cần đăng nhập lại 1 lần để đồng bộ bản xem lại">
                                            Chưa đồng bộ
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider
                                        {{ $u->isAdmin() ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : ($u->isOrganizer() ? 'bg-purple-500/20 text-purple-300 border border-purple-500/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/30') }}">
                                        {{ $u->role }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-xs whitespace-nowrap">
                                    @if($u->isCustomer())
                                        <p class="font-bold text-emerald-400">Ví: {{ number_format($u->balance, 0, ',', '.') }} đ</p>
                                        <p class="text-slate-400">{{ $u->orders_count }} đơn hàng</p>
                                    @elseif($u->isOrganizer())
                                        <p class="text-purple-300 font-semibold">{{ $u->events_count }} concert đã tạo</p>
                                        <p class="text-slate-500">Tài khoản Ban tổ chức</p>
                                    @else
                                        <p class="text-rose-300 font-semibold">Quản trị viên</p>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    @if($u->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                            Hoạt động
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                            <i class="fa-solid fa-lock mr-1"></i> Đã khóa
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    @if($u->id === Auth::id())
                                        <span class="text-xs text-slate-500 italic">Tài khoản hiện tại</span>
                                    @else
                                        <div class="inline-flex items-center gap-2">
                                            <!-- Change Role -->
                                            <form action="{{ route('admin.users.role', $u->id) }}" method="POST" class="inline-flex items-center space-x-1">
                                                @csrf
                                                <select name="role" class="px-2 py-1 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-200 focus:outline-none focus:ring-1 focus:ring-sky-500">
                                                    <option value="customer" {{ $u->role === 'customer' ? 'selected' : '' }}>Customer</option>
                                                    <option value="organizer" {{ $u->role === 'organizer' ? 'selected' : '' }}>Organizer</option>
                                                    <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                                </select>
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition-colors">
                                                    Lưu
                                                </button>
                                            </form>

                                            <!-- Toggle Lock -->
                                            <form action="{{ route('admin.users.toggle-status', $u->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg text-xs font-bold transition-colors {{ $u->is_active ? 'bg-amber-950/60 border border-amber-500/40 text-amber-300 hover:bg-amber-900/60' : 'bg-emerald-600 hover:bg-emerald-500 text-white' }}">
                                                    {{ $u->is_active ? 'Khóa' : 'Mở khóa' }}
                                                </button>
                                            </form>

                                            <!-- Safe Delete -->
                                            <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" class="inline"
                                                onsubmit="return confirm('Xóa vĩnh viễn tài khoản \'{{ addslashes($u->name) }}\'?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-950/60 border border-rose-500/40 text-rose-300 hover:bg-rose-900/60 text-xs font-bold transition-colors" title="Xóa tài khoản">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>

@push('scripts')
<script>
    let allAdminPasswordsVisible = false;

    function toggleAdminUserPassword(userId, btn) {
        const codeEl = document.getElementById(`pw-text-${userId}`);
        if (!codeEl) return;

        const isVisible = codeEl.dataset.visible === '1';
        if (isVisible) {
            codeEl.textContent = '••••••••';
            codeEl.dataset.visible = '0';
            if (btn) btn.innerHTML = '<i class="fa-regular fa-eye"></i>';
        } else {
            codeEl.textContent = codeEl.dataset.password || '';
            codeEl.dataset.visible = '1';
            if (btn) btn.innerHTML = '<i class="fa-regular fa-eye-slash text-amber-300"></i>';
        }
    }

    function toggleAllAdminPasswords() {
        allAdminPasswordsVisible = !allAdminPasswordsVisible;
        const btnAll = document.getElementById('toggleAllPasswordsBtn');

        document.querySelectorAll('.admin-pw-code').forEach((codeEl) => {
            const container = codeEl.closest('div');
            const toggleBtn = container ? container.querySelector('.admin-pw-toggle-btn') : null;
            if (allAdminPasswordsVisible) {
                codeEl.textContent = codeEl.dataset.password || '';
                codeEl.dataset.visible = '1';
                if (toggleBtn) toggleBtn.innerHTML = '<i class="fa-regular fa-eye-slash text-amber-300"></i>';
            } else {
                codeEl.textContent = '••••••••';
                codeEl.dataset.visible = '0';
                if (toggleBtn) toggleBtn.innerHTML = '<i class="fa-regular fa-eye"></i>';
            }
        });

        if (btnAll) {
            btnAll.innerHTML = allAdminPasswordsVisible
                ? '<i class="fa-regular fa-eye-slash text-amber-300"></i><span>Ẩn tất cả mật khẩu</span>'
                : '<i class="fa-regular fa-eye"></i><span>Hiện tất cả mật khẩu</span>';
        }
    }

    function copyAdminUserPassword(userId) {
        const codeEl = document.getElementById(`pw-text-${userId}`);
        if (!codeEl) return;
        const pw = codeEl.dataset.password || '';
        navigator.clipboard?.writeText(pw).then(() => {
            alert('Đã sao chép mật khẩu tài khoản!');
        });
    }
</script>
@endpush
@endsection
