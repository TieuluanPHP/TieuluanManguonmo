@extends('layouts.app', ['title' => 'Hộp Thư Hỗ Trợ - Admin MEGATIX'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold text-slate-400 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition-colors">Admin Panel</a>
                <span>/</span>
                <span class="text-rose-400">Hộp Thư Hỗ Trợ</span>
            </div>
            <h1 class="text-3xl font-extrabold text-white tracking-tight flex items-center">
                <i class="fa-solid fa-inbox text-rose-400 mr-3"></i> Hộp Thư Hỗ Trợ Khách Hàng
            </h1>
            <p class="mt-1 text-sm text-slate-400">
                Toàn bộ tin nhắn liên hệ gửi trực tiếp từ trang FAQ (Lưu trữ cục bộ an toàn, không phụ thuộc API).
            </p>
        </div>

        @if($unreadCount > 0)
            <div class="px-4 py-2 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-bold flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                <span>{{ $unreadCount }} tin nhắn mới chưa đọc</span>
            </div>
        @endif
    </div>

    <!-- Status Tabs Filter -->
    <div class="flex items-center space-x-2 mb-6 border-b border-slate-800 pb-4">
        <a href="{{ route('admin.contacts.index', ['status' => 'all']) }}"
            class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $status === 'all' ? 'bg-slate-800 text-white border border-slate-700' : 'text-slate-400 hover:text-white' }}">
            Tất cả
        </a>
        <a href="{{ route('admin.contacts.index', ['status' => 'unread']) }}"
            class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $status === 'unread' ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'text-slate-400 hover:text-white' }}">
            Chưa đọc ({{ $unreadCount }})
        </a>
        <a href="{{ route('admin.contacts.index', ['status' => 'read']) }}"
            class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $status === 'read' ? 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/30' : 'text-slate-400 hover:text-white' }}">
            Đã đọc
        </a>
        <a href="{{ route('admin.contacts.index', ['status' => 'responded']) }}"
            class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $status === 'responded' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'text-slate-400 hover:text-white' }}">
            Đã xử lý
        </a>
    </div>

    @if($messages->isEmpty())
        <div class="text-center py-20 bg-slate-900/60 rounded-3xl border border-slate-800">
            <div class="w-16 h-16 rounded-2xl bg-slate-800 text-slate-500 flex items-center justify-center mx-auto text-2xl mb-4">
                <i class="fa-solid fa-envelope-open"></i>
            </div>
            <h3 class="text-lg font-bold text-white">Không có tin nhắn nào</h3>
            <p class="text-sm text-slate-400 mt-1 max-w-sm mx-auto">
                Hiện tại không có tin nhắn hỗ trợ nào trong trạng thái này.
            </p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($messages as $msg)
                <div class="p-6 rounded-3xl bg-slate-900/80 border {{ $msg->isUnread() ? 'border-rose-500/40 bg-slate-900' : 'border-slate-800' }} shadow-xl space-y-4 transition-all">
                    
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 border-b border-slate-800/80 pb-3">
                        <div class="flex items-center space-x-3">
                            @if($msg->user?->avatar_url)
                                <x-user-avatar :user="$msg->user" size="w-9 h-9" rounded="rounded-xl" />
                            @else
                                <div class="w-9 h-9 rounded-xl {{ $msg->isUnread() ? 'bg-rose-500/20 text-rose-400' : 'bg-slate-800 text-slate-400' }} flex items-center justify-center text-sm font-bold shrink-0">
                                    {{ strtoupper(mb_substr($msg->user?->shown_name ?? $msg->name, 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <h3 class="text-sm font-bold text-white flex items-center">
                                    <span>{{ $msg->name }}</span>
                                    @if($msg->user)
                                        <span class="ml-2 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">User #{{ $msg->user_id }}</span>
                                    @else
                                        <span class="ml-2 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase bg-slate-800 text-slate-400">Khách vãng lai</span>
                                    @endif
                                </h3>
                                <p class="text-xs text-slate-400">{{ $msg->email }} · {{ $msg->created_at->format('H:i - d/m/Y') }}</p>
                            </div>
                        </div>

                        <div>
                            @if($msg->isUnread())
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5 animate-ping"></span> MỚI / CHƯA ĐỌC
                                </span>
                            @elseif($msg->isRead())
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                    ĐÃ ĐỌC
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    <i class="fa-solid fa-check mr-1.5"></i> ĐÃ XỬ LÝ
                                </span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-fuchsia-400">Tiêu đề:</span>
                        <h4 class="text-base font-bold text-white mt-0.5">{{ $msg->subject }}</h4>
                        <div class="mt-2 p-4 rounded-2xl bg-slate-950/70 border border-slate-800/80 text-xs text-slate-300 leading-relaxed whitespace-pre-line">
                            {{ $msg->message }}
                        </div>
                    </div>

                    @if(filled($msg->admin_reply))
                        <div class="p-4 rounded-2xl bg-emerald-950/30 border border-emerald-500/30 text-xs space-y-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-emerald-300">
                                    <i class="fa-solid fa-reply mr-1.5"></i> Phản hồi đã gửi cho người dùng ({{ $msg->replier?->shown_name ?? 'Admin' }})
                                </span>
                                @if($msg->replied_at)
                                    <span class="text-slate-400">{{ $msg->replied_at->format('H:i - d/m/Y') }}</span>
                                @endif
                            </div>
                            <p class="text-slate-200 whitespace-pre-line">{{ $msg->admin_reply }}</p>
                        </div>
                    @endif

                    @if($msg->admin_notes)
                        <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-400">
                            <span class="font-bold text-slate-300">Ghi chú nội bộ của Admin:</span> {{ $msg->admin_notes }}
                        </div>
                    @endif

                    <!-- Reply & Status Action Form -->
                    <form action="{{ route('admin.contacts.status', $msg->id) }}" method="POST" class="pt-3 border-t border-slate-800/80 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-emerald-300 mb-1">
                                <i class="fa-solid fa-paper-plane mr-1"></i> Trả lời trực tiếp cho người dùng (User sẽ đọc được trong Hỏi đáp &amp; Hỗ trợ)
                            </label>
                            <textarea name="admin_reply" rows="2" maxlength="3000"
                                placeholder="Nhập nội dung phản hồi gửi tới người dùng..."
                                class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">{{ $msg->admin_reply }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs text-slate-400">Trạng thái:</span>
                                <select name="status" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-rose-500">
                                    <option value="unread" {{ $msg->status === 'unread' ? 'selected' : '' }}>Chưa đọc</option>
                                    <option value="read" {{ $msg->status === 'read' ? 'selected' : '' }}>Đã đọc</option>
                                    <option value="responded" {{ $msg->status === 'responded' ? 'selected' : '' }}>Đã xử lý</option>
                                </select>
                                <input type="text" name="admin_notes" value="{{ $msg->admin_notes }}" placeholder="Ghi chú nội bộ..." class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-xs focus:outline-none focus:ring-2 focus:ring-rose-500">
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-colors">
                                <i class="fa-solid fa-reply mr-1.5"></i> Gửi Phản Hồi &amp; Lưu
                            </button>
                        </div>
                    </form>

                </div>
            @endforeach

            <div class="mt-6">
                {{ $messages->links() }}
            </div>
        </div>
    @endif

</div>
@endsection

