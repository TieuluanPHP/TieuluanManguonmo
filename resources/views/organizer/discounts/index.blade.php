@extends('layouts.app', ['title' => 'Quản Lý Mã Giảm Giá - MEGATIX'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold text-slate-400 mb-1">
                <a href="{{ route('organizer.dashboard') }}" class="hover:text-white transition-colors">Organizer</a>
                <span>/</span>
                <span class="text-fuchsia-400">Mã Giảm Giá</span>
            </div>
            <h1 class="text-3xl font-extrabold text-white tracking-tight flex items-center">
                <i class="fa-solid fa-tags text-fuchsia-400 mr-3"></i> Quản Lý Mã Giảm Giá
            </h1>
            <p class="mt-1 text-sm text-slate-400">
                Tạo mã khuyến mãi kích cầu mua vé lần đầu, mua vé nhóm hoặc do ban tổ chức tài trợ.
            </p>
        </div>

        <a href="{{ route('organizer.discounts.create') }}" class="px-5 py-3 rounded-2xl bg-gradient-to-r from-fuchsia-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 text-white text-xs font-extrabold shadow-lg shadow-fuchsia-600/30 transition-all flex items-center space-x-2">
            <i class="fa-solid fa-plus"></i>
            <span>Tạo Mã Giảm Giá Mới</span>
        </a>
    </div>

    @if($discounts->isEmpty())
        <div class="text-center py-20 bg-slate-900/60 rounded-3xl border border-slate-800">
            <div class="w-16 h-16 rounded-2xl bg-slate-800 text-slate-500 flex items-center justify-center mx-auto text-2xl mb-4">
                <i class="fa-solid fa-ticket-simple"></i>
            </div>
            <h3 class="text-lg font-bold text-white">Chưa có mã giảm giá nào</h3>
            <p class="text-sm text-slate-400 mt-1 max-w-sm mx-auto">
                Hãy tạo mã giảm giá đầu tiên để thu hút khán giả mua vé xem concert của bạn!
            </p>
            <a href="{{ route('organizer.discounts.create') }}" class="inline-block mt-6 px-6 py-3 rounded-2xl bg-gradient-to-r from-fuchsia-600 to-indigo-600 text-white text-xs font-bold shadow-lg shadow-fuchsia-600/30 transition-all">
                Tạo Mã Ngay
            </a>
        </div>
    @else
        <div class="bg-slate-900/80 rounded-3xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-300">
                    <thead class="bg-slate-950/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="py-4 px-6">Mã Code</th>
                            <th class="py-4 px-6">Mức Giảm</th>
                            <th class="py-4 px-6">Điều Kiện Áp Dụng</th>
                            <th class="py-4 px-6">Sự Kiện Áp Dụng</th>
                            <th class="py-4 px-6 text-center">Lượt Đã Dùng</th>
                            <th class="py-4 px-6 text-center">Trạng Thái</th>
                            <th class="py-4 px-6 text-right">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach($discounts as $discount)
                            <tr class="hover:bg-slate-850/50 transition-colors">
                                <td class="py-4 px-6 font-mono font-bold text-white">
                                    <span class="px-3 py-1.5 rounded-xl bg-slate-950 border border-fuchsia-500/30 text-fuchsia-400 text-sm tracking-wider">
                                        {{ $discount->code }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 font-black text-emerald-400 text-base">
                                    -{{ $discount->discount_percent }}%
                                </td>
                                <td class="py-4 px-6 text-xs">
                                    @if($discount->isFirstTime())
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                                            <i class="fa-solid fa-user-plus mr-1.5 text-xs"></i> Mua lần đầu
                                        </span>
                                    @elseif($discount->isMinTickets())
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-300 border border-amber-500/20">
                                            <i class="fa-solid fa-users mr-1.5 text-xs"></i> Từ 2 vé trở lên
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-300 border border-emerald-500/20">
                                            <i class="fa-solid fa-hand-holding-dollar mr-1.5 text-xs"></i> Do BTC tài trợ
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-xs font-semibold text-slate-300">
                                    {{ $discount->event ? $discount->event->title : 'Tất cả concert của tôi' }}
                                </td>
                                <td class="py-4 px-6 text-center text-xs font-bold text-white">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800">
                                        {{ $discount->usages_count }} lượt
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    @if($discount->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                            ĐANG BẬT
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-slate-800 text-slate-400 border border-slate-700">
                                            TẠM KHÓA
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <form action="{{ route('organizer.discounts.toggle', $discount->id) }}" method="POST" class="inline-block">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold {{ $discount->is_active ? 'bg-rose-500/10 text-rose-300 hover:bg-rose-500/20 border border-rose-500/30' : 'bg-emerald-500/10 text-emerald-300 hover:bg-emerald-500/20 border border-emerald-500/30' }} transition-colors">
                                            {{ $discount->is_active ? 'Khóa mã' : 'Kích hoạt' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-6 border-t border-slate-800">
                {{ $discounts->links() }}
            </div>
        </div>
    @endif

</div>
@endsection

