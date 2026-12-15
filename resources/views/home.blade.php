@extends('layouts.app', ['title' => 'MEGATIX - Đặt Vé Concert & Live Music Hàng Đầu'])

@section('content')
<!-- Hero Featured Banner -->
@if($featuredEvent)
<div class="relative overflow-hidden bg-slate-950 py-12 lg:py-20 border-b border-slate-900">
    <div class="absolute inset-0 z-0">
        <img src="{{ $featuredEvent->poster_url }}" alt="{{ $featuredEvent->title }}" class="w-full h-full object-cover opacity-20 filter blur-xl scale-110">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/80 to-transparent"></div>
    </div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            
            <div class="lg:col-span-7 space-y-6">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full bg-fuchsia-500/10 border border-fuchsia-500/30 text-fuchsia-400 text-xs font-bold uppercase tracking-wider">
                        <span class="w-2 h-2 rounded-full bg-fuchsia-400 animate-ping"></span>
                        <span>Sự Kiện Âm Nhạc Nổi Bật 2026</span>
                    </div>
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight leading-tight">
                    {{ $featuredEvent->title }}
                </h1>

                <p class="text-base sm:text-lg text-slate-300 line-clamp-3">
                    {{ $featuredEvent->description }}
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 text-sm text-slate-300">
                    <div class="flex items-center space-x-3 p-3 rounded-2xl bg-slate-900/60 border border-slate-800">
                        <div class="w-10 h-10 rounded-xl bg-fuchsia-500/20 text-fuchsia-400 flex items-center justify-center text-lg">
                            <i class="fa-solid fa-calendar-day"></i>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400 font-semibold uppercase">Thời gian biểu diễn</p>
                            <p class="font-bold text-white">{{ $featuredEvent->event_date->format('H:i - d/m/Y') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3 p-3 rounded-2xl bg-slate-900/60 border border-slate-800">
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-lg">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400 font-semibold uppercase">Địa điểm tổ chức</p>
                            <p class="font-bold text-white truncate max-w-[200px]" title="{{ $featuredEvent->venue->name }}">{{ $featuredEvent->venue->name }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 pt-4">
                    @if(Auth::check() && Auth::user()->isAdmin())
                        <a href="{{ route('events.show', $featuredEvent->slug) }}" class="px-6 py-4 rounded-2xl text-sm font-extrabold text-slate-200 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-all">
                            <i class="fa-solid fa-eye mr-2"></i> Xem chi tiết
                        </a>
                        <button type="button" onclick="openFeaturedModal()" class="px-7 py-4 rounded-2xl text-sm font-extrabold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-400 shadow-xl shadow-orange-600/30 transition-all duration-300 transform hover:-translate-y-0.5 flex items-center">
                            <i class="fa-solid fa-star mr-2"></i> Đổi sự kiện nổi bật
                        </button>
                    @elseif(Auth::check() && Auth::user()->isOrganizer())
                        <a href="{{ route('events.show', $featuredEvent->slug) }}" class="px-6 py-4 rounded-2xl text-sm font-extrabold text-slate-200 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-all">
                            <i class="fa-solid fa-eye mr-2"></i> Xem chi tiết
                        </a>
                    @elseif($featuredEvent->isUnderMaintenance())
                        <a href="{{ route('events.show', $featuredEvent->slug) }}" class="px-7 py-4 rounded-2xl text-base font-extrabold text-amber-200 bg-amber-950/70 border border-amber-500/40 hover:bg-amber-900/70 transition-all">
                            <i class="fa-solid fa-screwdriver-wrench mr-2 text-amber-400"></i> Đang Bảo Trì Sơ Đồ Ghế
                        </a>
                    @else
                        <a href="{{ route('events.show', $featuredEvent->slug) }}" class="px-8 py-4 rounded-2xl text-base font-extrabold text-white bg-gradient-to-r from-fuchsia-600 via-pink-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 shadow-xl shadow-fuchsia-600/30 hover:shadow-fuchsia-600/50 transition-all duration-300 transform hover:-translate-y-0.5">
                            <i class="fa-solid fa-ticket mr-2"></i> Mua Vé Ngay Bây Giờ
                        </a>
                        <span class="text-xs font-semibold uppercase text-slate-400 flex items-center">
                            <i class="fa-solid fa-bolt text-amber-400 mr-1.5"></i> Chọn ghế trực tiếp qua Popup siêu tốc
                        </span>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5 hidden lg:block">
                <div class="relative rounded-3xl overflow-hidden border-2 border-slate-800 shadow-2xl group">
                    <img src="{{ $featuredEvent->poster_url }}" alt="{{ $featuredEvent->title }}" class="w-full h-[450px] object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-transparent to-transparent opacity-80"></div>
                    <div class="absolute bottom-6 left-6 right-6">
                        <span class="inline-block px-3 py-1 rounded-lg text-xs font-extrabold uppercase bg-fuchsia-600 text-white shadow">
                            {{ $featuredEvent->isSeated() ? 'Concert Ngồi (Sơ đồ ghế)' : 'Concert Đứng (GA Pass)' }}
                        </span>
                        <p class="text-xl font-bold text-white mt-2">{{ $featuredEvent->artist->name ?? 'Nghệ sĩ đình đám' }}</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endif

<!-- Search & Filters Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="bg-slate-900/80 backdrop-blur-md rounded-3xl p-6 border border-slate-800 shadow-xl mb-12">
        <form action="{{ route('home') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            
            <!-- Search Keyword -->
            <div>
                <label for="search" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                    Tìm kiếm concert
                </label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-slate-500"></i>
                    <input type="text" id="search" name="search" value="{{ request('search') }}"
                        placeholder="Nhập tên show, nghệ sĩ..."
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                </div>
            </div>

            <!-- Category Filter -->
            <div>
                <label for="category" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                    Thể loại âm nhạc
                </label>
                <select id="category" name="category" class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                    <option value="">Tất cả thể loại</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Venue Filter -->
            <div>
                <label for="venue" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                    Địa điểm / Sân vận động
                </label>
                <select id="venue" name="venue" class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                    <option value="">Tất cả địa điểm</option>
                    @foreach($venues as $v)
                        <option value="{{ $v->id }}" {{ request('venue') == $v->id ? 'selected' : '' }}>
                            {{ $v->name }} ({{ $v->city }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Sale Status Filter -->
            <div>
                <label for="sale_status" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                    Trạng thái mở bán
                </label>
                <select id="sale_status" name="sale_status" class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                    <option value="">Tất cả trạng thái</option>
                    <option value="open" {{ $saleStatus === 'open' ? 'selected' : '' }}>Đang mở bán</option>
                    <option value="closed" {{ $saleStatus === 'closed' ? 'selected' : '' }}>Đã đóng cổng</option>
                </select>
            </div>

            <!-- Submit Filter -->
            <div class="sm:col-span-2 lg:col-span-1 flex items-end space-x-2">
                <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-fuchsia-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 shadow-lg shadow-fuchsia-600/20 transition-all">
                    <i class="fa-solid fa-filter mr-1.5"></i> Lọc Sự Kiện
                </button>
                @if(request()->hasAny(['search', 'category', 'venue', 'artist', 'sale_status']))
                    <a href="{{ route('home') }}" class="py-2.5 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold" title="Xóa bộ lọc">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- Concert Grid -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center">
                @if($saleStatus === 'closed')
                    <i class="fa-solid fa-lock text-amber-400 mr-2.5"></i> Danh Sách Sự Kiện Đã Đóng Cổng
                @elseif($saleStatus === 'open')
                    <i class="fa-solid fa-bolt text-amber-400 mr-2.5"></i> Danh Sách Sự Kiện Đang Mở Bán
                @else
                    <i class="fa-solid fa-bolt text-amber-400 mr-2.5"></i> Danh Sách Sự Kiện Sắp Diễn Ra
                @endif
            </h2>
            <p class="text-xs text-slate-400 mt-1">
                @if($saleStatus === 'closed')
                    Các sự kiện đã đóng cổng đặt vé online trước giờ diễn 24 giờ
                @elseif($saleStatus === 'open')
                    Các concert đang mở bán vé trực tuyến sẵn sàng đặt chỗ ngay
                @else
                    Cập nhật thời gian thực các concert và đại nhạc hội sắp diễn ra
                @endif
            </p>
        </div>
        <span class="text-xs text-slate-400 font-medium">Tìm thấy {{ $events->total() }} sự kiện</span>
    </div>

    @if($events->isEmpty())
        <div class="text-center py-20 bg-slate-900/50 rounded-3xl border border-slate-800">
            <i class="fa-solid fa-calendar-xmark text-5xl text-slate-600 mb-4"></i>
            <h3 class="text-lg font-bold text-white">Không tìm thấy sự kiện phù hợp</h3>
            <p class="text-sm text-slate-400 mt-1">Vui lòng thử tìm kiếm với từ khóa hoặc bộ lọc khác.</p>
            <a href="{{ route('home') }}" class="inline-block mt-4 px-6 py-2.5 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-700">
                Xóa tất cả bộ lọc
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($events as $event)
                <div class="bg-slate-900 rounded-3xl overflow-hidden border border-slate-800 hover:border-fuchsia-500/50 transition-all duration-300 hover:shadow-2xl hover:shadow-fuchsia-500/10 flex flex-col group">
                    
                    <!-- Poster Image -->
                    <div class="relative h-56 overflow-hidden">
                        <img src="{{ $event->poster_url }}" alt="{{ $event->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-transparent to-transparent"></div>
                        
                        <!-- Event Type & Past Badges -->
                        <div class="absolute top-4 left-4 flex flex-col space-y-1.5 items-start">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider backdrop-blur-md {{ $event->isSeated() ? 'bg-indigo-600/90 text-white' : 'bg-emerald-600/90 text-white' }}">
                                <i class="fa-solid {{ $event->isSeated() ? 'fa-chair' : 'fa-users' }} mr-1.5"></i>
                                {{ $event->isSeated() ? 'Vé Ghế Ngồi' : 'Vé Đứng (GA)' }}
                            </span>
                            @if($event->isUnderMaintenance())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider backdrop-blur-md bg-amber-600/90 text-white border border-amber-400/60 shadow-md">
                                    <i class="fa-solid fa-screwdriver-wrench mr-1"></i> Đang bảo trì
                                </span>
                            @elseif($event->isBookingClosed())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider backdrop-blur-md bg-amber-950/90 text-amber-300 border border-amber-500/50 shadow-md">
                                    <i class="fa-solid fa-lock mr-1"></i> Đóng cổng (Trước 24h)
                                </span>
                            @elseif($event->isSoldOut())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider backdrop-blur-md bg-rose-950/90 text-rose-300 border border-rose-500/50 shadow-md">
                                    <i class="fa-solid fa-fire-flame-curved mr-1"></i> Hết vé
                                </span>
                            @elseif($event->isClosingSoon())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider backdrop-blur-md bg-orange-600/90 text-white border border-orange-400/50 shadow-md">
                                    <i class="fa-solid fa-hourglass-half mr-1"></i> Sắp đóng cổng
                                </span>
                            @endif
                        </div>

                        <!-- Category Badge -->
                        <div class="absolute top-4 right-4">
                            <span class="inline-block px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase bg-slate-900/80 text-fuchsia-400 border border-slate-700 backdrop-blur-md">
                                {{ $event->category->name }}
                            </span>
                        </div>
                    </div>

                    <!-- Event Content -->
                    <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div>
                            <div class="flex items-center text-xs font-semibold text-fuchsia-400 mb-2">
                                <i class="fa-solid fa-microphone-lines mr-1.5"></i>
                                <span>{{ $event->artist->name ?? 'Nghệ sĩ biểu diễn' }}</span>
                            </div>

                            <h3 class="text-xl font-bold text-white group-hover:text-fuchsia-400 transition-colors line-clamp-2">
                                <a href="{{ route('events.show', $event->slug) }}">
                                    {{ $event->title }}
                                </a>
                            </h3>

                            <div class="mt-4 space-y-2 text-xs text-slate-300">
                                <p class="flex items-center">
                                    <i class="fa-solid fa-calendar w-5 text-indigo-400"></i>
                                    <span>{{ $event->event_date->format('H:i, d/m/Y') }}</span>
                                </p>
                                <p class="flex items-center truncate">
                                    <i class="fa-solid fa-location-dot w-5 text-rose-400"></i>
                                    <span class="truncate" title="{{ $event->venue->name }}">{{ $event->venue->name }}</span>
                                </p>
                            </div>
                        </div>

                        <!-- Footer & Price -->
                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                            <div>
                                <p class="text-[10px] uppercase font-semibold text-slate-500">Giá chỉ từ</p>
                                <p class="text-base font-extrabold text-emerald-400">
                                    {{ number_format($event->ticketTypes->min('price') ?? 0, 0, ',', '.') }} đ
                                </p>
                            </div>
                            @if($event->isUnderMaintenance())
                                <a href="{{ route('events.show', $event->slug) }}" class="px-4 py-2.5 rounded-xl text-xs font-bold text-amber-300 bg-amber-950/60 border border-amber-500/40 hover:bg-amber-900/60 transition-all flex items-center space-x-1.5">
                                    <i class="fa-solid fa-screwdriver-wrench text-amber-400"></i>
                                    <span>Đang bảo trì</span>
                                </a>
                            @elseif($event->canBeBooked())
                                <a href="{{ route('events.show', $event->slug) }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-fuchsia-600 to-indigo-600 hover:from-fuchsia-500 hover:to-indigo-500 shadow-md shadow-fuchsia-600/20 transition-all">
                                    {{ Auth::check() && ! Auth::user()->isCustomer() ? 'Xem chi tiết' : 'Xem & Đặt vé' }}
                                </a>
                            @else
                                <a href="{{ route('events.show', $event->slug) }}" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-300 bg-slate-800 hover:bg-slate-700 hover:text-white transition-all flex items-center space-x-1.5">
                                    <i class="fa-solid fa-calendar-xmark text-rose-400"></i>
                                    <span>Đã đóng cổng</span>
                                </a>
                            @endif
                        </div>
                    </div>

                </div>
            @endforeach
        </div>

        <div class="mt-10">
            {{ $events->links() }}
        </div>
    @endif
</div>

<!-- Customer Reviews Section (Khách Hàng Nói Gì Về MEGATIX) -->
<section class="border-t border-slate-800/80 bg-slate-950/70 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-6">
            <div>
                <span class="text-xs font-extrabold tracking-widest text-fuchsia-400 uppercase">Trải Nghiệm Mua Vé</span>
                <h2 class="text-2xl sm:text-3xl font-black text-white mt-1 tracking-tight flex items-center">
                    <i class="fa-solid fa-quote-left text-fuchsia-500 mr-3"></i> Khách Hàng Nói Gì Về MEGATIX
                </h2>
                <p class="text-slate-400 text-sm mt-1">Đánh giá trải nghiệm mua vé và dịch vụ từ khách hàng trên MEGATIX</p>
            </div>

            <!-- Overall platform rating summary box -->
            <div class="flex items-center space-x-4 bg-slate-900/90 border border-slate-800 rounded-2xl px-5 py-3 shadow-lg self-start md:self-auto">
                <div class="text-center">
                    <span class="text-3xl font-black text-amber-400 leading-none">{{ $averageRatingFormatted }}</span>
                    <span class="text-xs text-slate-400 block font-semibold mt-0.5">/ 5.0</span>
                </div>
                <div class="h-8 w-px bg-slate-800"></div>
                <div>
                    <div class="flex text-amber-400 text-xs space-x-0.5">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star-half-stroke"></i>
                    </div>
                    <p class="text-xs text-slate-300 font-semibold mt-1">
                        {{ $totalReviews }} đánh giá từ người mua vé
                    </p>
                </div>
            </div>
        </div>

        @if($featuredReviews->isEmpty())
            <div class="text-center py-12 bg-slate-900/40 rounded-2xl border border-slate-800/60 text-slate-400 text-sm">
                <i class="fa-regular fa-comment-dots text-3xl mb-2 text-slate-600 block"></i>
                Chưa có đánh giá nào được gửi. Hãy đặt vé và chia sẻ cảm nhận đầu tiên của bạn!
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($featuredReviews as $review)
                    <div class="bg-slate-900/80 border border-slate-800 hover:border-slate-700 rounded-3xl p-6 flex flex-col justify-between transition-all duration-300 hover:shadow-xl hover:shadow-fuchsia-500/5">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-1 text-amber-400 text-xs">
                                    @for($i = 1; $i <= 5; $i++)
                                        @if($review->rating >= $i)
                                            <i class="fa-solid fa-star"></i>
                                        @elseif($review->rating >= $i - 0.5)
                                            <i class="fa-solid fa-star-half-stroke"></i>
                                        @else
                                            <i class="fa-regular fa-star text-slate-600"></i>
                                        @endif
                                    @endfor
                                    <span class="text-white font-extrabold text-xs ml-1.5">{{ number_format($review->rating, 1) }}</span>
                                </div>
                                <span class="text-[11px] text-slate-500 font-medium">
                                    {{ $review->created_at->diffForHumans() }}
                                </span>
                            </div>

                            <p class="text-slate-300 text-sm leading-relaxed italic">
                                "{{ $review->comment }}"
                            </p>
                        </div>

                        <div class="pt-4 mt-4 border-t border-slate-800/80 flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <x-user-avatar :user="$review->user" size="w-9 h-9" rounded="rounded-full" text-size="text-xs" fallback-name="K" class="font-black shadow" />
                                <div>
                                    <h4 class="text-xs font-bold text-white">{{ $review->user->shown_name ?? 'Khách hàng' }}</h4>
                                    <p class="text-[10px] text-slate-400 font-medium">
                                        Đã mua vé
                                    </p>
                                </div>
                            </div>
                            @if(optional($review->order)->event)
                                <span class="text-[10px] font-semibold text-slate-400 max-w-[120px] truncate" title="{{ $review->order->event->title }}">
                                    {{ $review->order->event->title }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

@if(Auth::check() && Auth::user()->isAdmin() && $featureableEvents->isNotEmpty())
<!-- Admin Switch Featured Event Popup Modal -->
<div id="featuredEventModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4">
    <div class="relative w-full max-w-lg bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-800 bg-slate-950/60">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-star"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Đổi Sự Kiện Nổi Bật</h3>
                    <p class="text-xs text-slate-400">Chọn 1 sự kiện đang mở bán để ghim lên Hero Banner</p>
                </div>
            </div>
            <button type="button" onclick="closeFeaturedModal()" class="w-8 h-8 rounded-lg bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="{{ route('admin.events.featured') }}" method="POST" class="p-6 space-y-5">
            @csrf

            <div>
                <label for="featured_event_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">
                    Danh sách sự kiện đang có <span class="text-rose-500">*</span>
                </label>
                <select id="featured_event_id" name="event_id" required
                    class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    @foreach($featureableEvents as $item)
                        <option value="{{ $item->id }}" {{ ($featuredEvent && $featuredEvent->id === $item->id) ? 'selected' : '' }}>
                            {{ $item->title }} ({{ $item->event_date->format('d/m/Y') }}){{ $item->is_featured ? ' ★ Đang ghim' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center justify-end space-x-3 pt-2">
                <button type="button" onclick="closeFeaturedModal()" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-colors">
                    Hủy
                </button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-rose-500 hover:from-amber-400 hover:to-rose-400 text-white text-xs font-extrabold shadow-lg shadow-orange-600/20 transition-all">
                    <i class="fa-solid fa-thumbtack mr-1.5"></i> Lưu Sự Kiện Nổi Bật
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openFeaturedModal() {
        const modal = document.getElementById('featuredEventModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeFeaturedModal() {
        const modal = document.getElementById('featuredEventModal');
        if (modal) modal.classList.add('hidden');
    }
</script>
@endpush
@endif
@endsection
