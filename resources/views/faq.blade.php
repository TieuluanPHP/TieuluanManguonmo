@extends('layouts.app', ['title' => 'Câu Hỏi Thường Gặp & Hỗ Trợ - MEGATIX'])

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Hero Title -->
    <div class="text-center max-w-2xl mx-auto mb-12">
        <div class="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/30 text-indigo-400 text-xs font-bold uppercase tracking-wider mb-4">
            <i class="fa-solid fa-circle-question"></i>
            <span>Trung Tâm Trợ Giúp MEGATIX</span>
        </div>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">
            Câu Hỏi Thường Gặp & Hỗ Trợ
        </h1>
        <p class="mt-3 text-sm text-slate-400">
            Tìm câu trả lời nhanh chóng cho các thắc mắc về nạp ví, đặt vé, chọn ghế ngồi và chính sách hoàn tiền tự động 100%.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left: FAQ Accordion (7 cols) -->
        <div class="lg:col-span-7 space-y-4">
            <h2 class="text-lg font-bold text-white flex items-center mb-4">
                <i class="fa-solid fa-lightbulb text-amber-400 mr-2.5"></i> Câu Hỏi Thường Gặp
            </h2>

            <!-- FAQ Item 1 -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800 p-5 space-y-2">
                <h3 class="text-sm font-bold text-white flex items-center justify-between">
                    <span>1. Làm sao để nạp tiền vào ví mua vé?</span>
                    <i class="fa-solid fa-wallet text-emerald-400"></i>
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Bạn chỉ cần đăng nhập, vào mục <strong>Ví nạp tiền</strong> trên thanh điều hướng, nhập số tiền muốn nạp và bấm <em>Nạp Tiền Vào Ví Ngay</em>. Trong môi trường Sandbox, số dư sẽ được cộng ngay lập tức vào tài khoản.
                </p>
            </div>

            <!-- FAQ Item 2 -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800 p-5 space-y-2">
                <h3 class="text-sm font-bold text-white flex items-center justify-between">
                    <span>2. Cách chọn vị trí ghế cho Concert ngồi (Seated)?</span>
                    <i class="fa-solid fa-chair text-indigo-400"></i>
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Tại trang chi tiết concert, bấm <strong>Mua Vé Ngay</strong>. Hệ thống mở popup trực quan cho phép bạn chọn Hạng vé $\rightarrow$ chọn Hàng ghế còn trống $\rightarrow$ chọn Số ghế và bấm <em>Thêm ghế</em>. Hệ thống áp dụng khóa bi quan chống trùng ghế 100%.
                </p>
            </div>

            <!-- FAQ Item 3 -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800 p-5 space-y-2">
                <h3 class="text-sm font-bold text-white flex items-center justify-between">
                    <span>3. Chính sách hoàn tiền khi concert bị hủy thế nào?</span>
                    <i class="fa-solid fa-rotate-left text-fuchsia-400"></i>
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Nếu sự kiện bị hủy vì lý do bất khả kháng, Admin sẽ kích hoạt lệnh hủy concert. Hệ thống MEGATIX tự động <strong>hoàn tiền 100% về ví</strong> của tất cả khách hàng đã thanh toán vé trong tích tắc.
                </p>
            </div>

            <!-- FAQ Item 4 -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800 p-5 space-y-2">
                <h3 class="text-sm font-bold text-white flex items-center justify-between">
                    <span>4. Cổng bán vé đóng vào lúc nào?</span>
                    <i class="fa-solid fa-clock text-rose-400"></i>
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Theo quy định, toàn bộ cổng bán vé trực tuyến sẽ <strong>tự động đóng trước giờ diễn 24 tiếng</strong> để Ban tổ chức chốt danh sách check-in. Vui lòng săn vé sớm để không bỏ lỡ.
                </p>
            </div>

            <!-- FAQ Item 5 -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800 p-5 space-y-2">
                <h3 class="text-sm font-bold text-white flex items-center justify-between">
                    <span>5. Mỗi tài khoản được dùng mã giảm giá mấy lần?</span>
                    <i class="fa-solid fa-tag text-amber-400"></i>
                </h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Mỗi tài khoản chỉ được sử dụng mỗi mã giảm giá <strong>đúng 1 lần duy nhất</strong>. Ban tổ chức có thể phát hành các loại mã giảm giá khi mua lần đầu, giảm khi mua từ 2 vé trở lên, hoặc mã tài trợ.
                </p>
            </div>
        </div>

        <!-- Right: Contact Form (5 cols) -->
        <div class="lg:col-span-5">
            <div class="bg-slate-900/90 rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-xl space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-white flex items-center">
                        <i class="fa-solid fa-paper-plane text-fuchsia-400 mr-2"></i> Gửi Tin Nhắn Cho Admin
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Chưa tìm thấy câu trả lời? Điền form bên dưới để gửi tin nhắn hỗ trợ trực tiếp tới Ban quản trị.
                    </p>
                </div>

                <form action="{{ route('faq.contact.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Họ và tên <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="name" name="name" required value="{{ old('name', Auth::check() ? Auth::user()->shown_name : '') }}"
                            placeholder="Nguyễn Văn A"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                        @error('name')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Địa chỉ email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" id="email" name="email" required value="{{ old('email', Auth::check() ? Auth::user()->email : '') }}"
                            placeholder="email@example.com"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                        @error('email')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Tiêu đề yêu cầu <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="subject" name="subject" required value="{{ old('subject') }}"
                            placeholder="Ví dụ: Cần hỗ trợ nạp tiền ví, thắc mắc sơ đồ ghế..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                        @error('subject')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="message" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Nội dung chi tiết <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="message" name="message" rows="4" required maxlength="3000"
                            placeholder="Mô tả cụ thể vấn đề hoặc câu hỏi của bạn..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-fuchsia-500">{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="w-full py-3 px-4 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-fuchsia-600 via-pink-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 shadow-lg shadow-fuchsia-600/30 transition-all flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Gửi Tin Nhắn Cho Admin</span>
                    </button>
                </form>
            </div>
        </div>

    </div>

    <!-- User Support History & Admin Replies -->
    <div class="mt-12 bg-slate-900/90 rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center">
                    <i class="fa-solid fa-comments text-emerald-400 mr-2.5"></i> Lịch Sử Yêu Cầu Hỗ Trợ &amp; Phản Hồi Từ Admin
                </h2>
                <p class="text-xs text-slate-400 mt-1">
                    Theo dõi trạng thái xử lý và đọc câu trả lời trực tiếp từ đội ngũ Quản trị viên MEGATIX.
                </p>
            </div>
            <span class="text-xs font-semibold text-slate-400">{{ $myMessages->count() }} yêu cầu đã gửi</span>
        </div>

        @if($myMessages->isEmpty())
            <div class="text-center py-10 text-xs text-slate-500">
                Bạn chưa gửi yêu cầu hỗ trợ nào. Nếu cần giải đáp, hãy điền biểu mẫu phía trên.
            </div>
        @else
            <div class="space-y-4">
                @foreach($myMessages as $msg)
                    @php
                        $isUnreadUpdate = $msg->hasUnreadUpdateForUser();
                        $isResponded = $msg->isResponded() || filled($msg->admin_reply);
                    @endphp
                    <div class="p-5 rounded-2xl bg-slate-950/70 border {{ $isUnreadUpdate ? 'border-emerald-500/50' : 'border-slate-800' }} space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-white">{{ $msg->subject }}</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">Gửi lúc {{ $msg->created_at->format('H:i - d/m/Y') }}</p>
                            </div>
                            <div class="flex items-center space-x-2">
                                @if($isUnreadUpdate)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500 text-slate-950">
                                        Mới phản hồi
                                    </span>
                                @endif

                                @if($isResponded)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        <i class="fa-solid fa-check mr-1"></i> Đã phản hồi
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                        <i class="fa-regular fa-clock mr-1"></i> Chờ xử lý
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-xs text-slate-300 whitespace-pre-line leading-relaxed">
                            {{ $msg->message }}
                        </div>

                        @if(filled($msg->admin_reply))
                            <div class="p-4 rounded-xl bg-emerald-950/30 border border-emerald-500/30 space-y-1.5">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-bold text-emerald-300 flex items-center">
                                        <i class="fa-solid fa-reply mr-1.5"></i>
                                        Phản hồi từ {{ $msg->replier?->shown_name ?? 'Admin MEGATIX' }}
                                    </span>
                                    @if($msg->replied_at)
                                        <span class="text-slate-400">{{ $msg->replied_at->format('H:i - d/m/Y') }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-100 whitespace-pre-line leading-relaxed">{{ $msg->admin_reply }}</p>
                            </div>
                        @elseif($isResponded)
                            <div class="p-3.5 rounded-xl bg-emerald-950/30 border border-emerald-500/30 text-xs text-emerald-200 flex items-center space-x-2">
                                <i class="fa-solid fa-circle-check text-emerald-400 shrink-0"></i>
                                <span>Quản trị viên đã hoàn tất xử lý yêu cầu này.</span>
                            </div>
                        @else
                            <div class="p-3.5 rounded-xl bg-amber-950/20 border border-amber-500/20 text-xs text-amber-200/90 flex items-center space-x-2">
                                <i class="fa-regular fa-hourglass-half text-amber-400 shrink-0"></i>
                                <span>Yêu cầu của bạn đang chờ Quản trị viên tiếp nhận và trả lời cụ thể.</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection

