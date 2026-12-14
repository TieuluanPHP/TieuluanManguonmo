<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Event;
use App\Models\Seat;
use App\Models\TicketType;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventController extends Controller
{
    public function create(): View
    {
        $categories = Category::all();
        $venues = Venue::all();
        $artists = Artist::all();

        return view('organizer.events.create', compact('categories', 'venues', 'artists'));
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'venue_id' => ['required', Rule::exists('venues', 'id')->whereNull('deleted_at')],
            'artist_id' => ['nullable', Rule::exists('artists', 'id')->whereNull('deleted_at')],
            'event_date' => ['required', 'date', 'after:today'],
            'event_type' => ['required', 'in:standing,seated'],
            'poster_file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['required', 'string'],
        ];

        if ($request->filled('voucher_code')) {
            $rules['voucher_code'] = ['required', 'string', 'max:50', 'alpha_num', 'unique:discounts,code'];
            $rules['voucher_percent'] = ['required', 'integer', 'min:1', 'max:100'];
            $rules['voucher_type'] = ['required', 'in:first_time,min_tickets,sponsor'];
        }

        $request->validate($rules, [
            'title.required' => 'Vui lòng nhập tên concert.',
            'category_id.exists' => 'Thể loại được chọn không tồn tại hoặc đã ngừng sử dụng.',
            'venue_id.exists' => 'Địa điểm được chọn không tồn tại hoặc đã ngừng sử dụng.',
            'artist_id.exists' => 'Nghệ sĩ được chọn không tồn tại hoặc đã ngừng sử dụng.',
            'event_date.after' => 'Thời gian biểu diễn phải diễn ra trong tương lai.',
            'poster_file.required' => 'Vui lòng tải ảnh Poster từ máy tính của bạn.',
            'poster_file.image' => 'File tải lên phải là hình ảnh hợp lệ (jpg, jpeg, png, webp).',
            'poster_file.max' => 'Kích thước ảnh không được vượt quá 5MB.',
            'voucher_code.unique' => 'Mã giảm giá này đã tồn tại trong hệ thống.',
            'voucher_percent.min' => 'Tỷ lệ giảm giá phải từ 1% đến 100%.',
            'voucher_percent.max' => 'Tỷ lệ giảm giá phải từ 1% đến 100%.',
            'voucher_type.in' => 'Loại mã giảm giá không hợp lệ.',
        ]);

        if ($request->event_type === 'seated') {
            $this->ensureUniqueZoneCodes($request->input('seated_zones', []));
        }

        $posterPath = $request->file('poster_file')->store('events/posters', 'public');

        $organizer = Auth::user();

        DB::transaction(function () use ($request, $organizer, $posterPath) {
            $slug = Str::slug($request->title).'-'.Str::lower(Str::random(5));
            $event = Event::create([
                'organizer_id' => $organizer->id,
                'category_id' => $request->category_id,
                'venue_id' => $request->venue_id,
                'artist_id' => $request->artist_id,
                'title' => $request->title,
                'slug' => $slug,
                'description' => $request->description,
                'poster_image' => $posterPath,
                'event_date' => $request->event_date,
                'event_type' => $request->event_type,
                'status' => 'pending',
            ]);

            if ($request->event_type === 'standing') {
                $standingTickets = $request->input('standing_tickets', []);
                if (empty($standingTickets)) {
                    throw new \Exception('Vui lòng cấu hình ít nhất một hạng vé đứng.');
                }
                $this->createStandingTickets($event, $standingTickets);
            } else {
                $seatedZones = $request->input('seated_zones', []);
                if (empty($seatedZones)) {
                    throw new \Exception('Vui lòng cấu hình ít nhất một khu vực ghế ngồi.');
                }
                $this->createSeatedZonesAndSeats($event, $seatedZones);
            }

            if ($request->filled('voucher_code')) {
                Discount::create([
                    'organizer_id' => $organizer->id,
                    'event_id' => $event->id,
                    'code' => strtoupper(trim((string) $request->voucher_code)),
                    'discount_percent' => (int) $request->voucher_percent,
                    'discount_type' => $request->voucher_type,
                    'is_active' => true,
                ]);
            }
        });

        return redirect()->route('organizer.dashboard')->with('success', 'Sự kiện đã được tạo thành công và gửi đến Quản trị viên (Admin) để xét duyệt mở bán!');
    }

    public function edit(int $id): View|RedirectResponse
    {
        $event = Event::with(['ticketTypes.seats'])->where('organizer_id', Auth::id())->findOrFail($id);

        if ($event->isEnded()) {
            return redirect()->route('organizer.dashboard')->with('error', 'Sự kiện đã kết thúc, không thể chỉnh sửa.');
        }

        $categories = Category::all();
        $venues = Venue::all();
        $artists = Artist::all();

        $hasSoldTickets = $event->hasSoldTickets();
        $canEditLayout = $event->canOrganizerEditLayout();

        // Automatically put unsold open event into maintenance mode while editing seat map/details
        if ($canEditLayout && $event->isApproved() && ! $event->is_under_maintenance) {
            $event->update(['is_under_maintenance' => true]);
            $event->refresh();
        }

        return view('organizer.events.edit', compact('event', 'categories', 'venues', 'artists', 'hasSoldTickets', 'canEditLayout'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $event = Event::with('ticketTypes')->where('organizer_id', Auth::id())->findOrFail($id);

        if ($event->isEnded()) {
            return redirect()->route('organizer.dashboard')->with('error', 'Sự kiện đã kết thúc, không thể chỉnh sửa.');
        }

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'poster_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['required', 'string'],
        ];

        $wantsLayoutUpdate = ($event->isSeated() && $request->has('seated_zones'))
            || ($event->isStanding() && $request->has('standing_tickets'));

        if ($wantsLayoutUpdate && $event->status === 'cancelled') {
            return back()->with('error', 'Sự kiện đã bị hủy, không thể chỉnh sửa sơ đồ vé hoặc ghế ngồi.')->withInput();
        }

        if ($wantsLayoutUpdate && ($event->hasSoldTickets() || $event->orders()->exists())) {
            return back()->with('error', 'Sự kiện đã phát sinh người mua vé nên sơ đồ vé & ghế ngồi đã được khóa bảo vệ.')->withInput();
        }

        if ($wantsLayoutUpdate && $event->isSeated()) {
            $rules['seated_zones'] = ['required', 'array', 'min:1'];
            $rules['seated_zones.*.name'] = ['required', 'string', 'max:100'];
            $rules['seated_zones.*.zone_code'] = ['required', 'string', 'max:4'];
            $rules['seated_zones.*.total_rows'] = ['required', 'integer', 'min:1', 'max:50'];
            $rules['seated_zones.*.seats_per_row'] = ['required', 'integer', 'min:1', 'max:100'];
            $rules['seated_zones.*.price'] = ['required', 'numeric', 'min:10000'];
        } elseif ($wantsLayoutUpdate && $event->isStanding()) {
            $rules['standing_tickets'] = ['required', 'array', 'min:1'];
            $rules['standing_tickets.*.name'] = ['required', 'string', 'max:100'];
            $rules['standing_tickets.*.price'] = ['required', 'numeric', 'min:10000'];
            $rules['standing_tickets.*.quantity'] = ['required', 'integer', 'min:1'];
        }

        $request->validate($rules, [
            'poster_file.image' => 'File tải lên phải là hình ảnh hợp lệ (jpg, jpeg, png, webp).',
            'poster_file.max' => 'Kích thước ảnh không được vượt quá 5MB.',
            'seated_zones.required' => 'Vui lòng cấu hình ít nhất một khu vực ghế ngồi.',
            'standing_tickets.required' => 'Vui lòng cấu hình ít nhất một hạng vé đứng.',
        ]);

        if ($wantsLayoutUpdate && $event->isSeated()) {
            $this->ensureUniqueZoneCodes($request->input('seated_zones', []));
        }

        $newPosterPath = null;
        if ($request->hasFile('poster_file')) {
            if ($event->poster_image && ! str_starts_with($event->poster_image, 'http')) {
                Storage::disk('public')->delete($event->poster_image);
            }
            $newPosterPath = $request->file('poster_file')->store('events/posters', 'public');
        }

        $abortReason = null;
        $keepMaintenance = $request->boolean('keep_maintenance');

        DB::transaction(function () use ($request, $id, $newPosterPath, $wantsLayoutUpdate, $keepMaintenance, &$abortReason) {
            $lockedEvent = Event::where('organizer_id', Auth::id())->lockForUpdate()->findOrFail($id);

            if ($lockedEvent->isEnded()) {
                $abortReason = 'Sự kiện đã kết thúc, không thể chỉnh sửa.';

                return;
            }

            if ($wantsLayoutUpdate && ($lockedEvent->status === 'cancelled' || $lockedEvent->hasSoldTickets() || $lockedEvent->orders()->exists())) {
                $abortReason = 'Sự kiện đã có người mua vé hoặc đã bị hủy, không thể thay đổi sơ đồ vé.';

                return;
            }

            $allowKeepMaintenance = $keepMaintenance
                && $lockedEvent->isApproved()
                && ! $lockedEvent->hasSoldTickets()
                && ! $lockedEvent->orders()->exists();

            $updateData = [
                'title' => $request->title,
                'description' => $request->description,
                'is_under_maintenance' => $allowKeepMaintenance,
            ];
            if ($newPosterPath !== null) {
                $updateData['poster_image'] = $newPosterPath;
            }

            $lockedEvent->update($updateData);

            if ($wantsLayoutUpdate && $lockedEvent->isSeated()) {
                Seat::where('event_id', $lockedEvent->id)->delete();
                TicketType::where('event_id', $lockedEvent->id)->delete();
                $this->createSeatedZonesAndSeats($lockedEvent, $request->input('seated_zones', []));
            } elseif ($wantsLayoutUpdate && $lockedEvent->isStanding()) {
                TicketType::where('event_id', $lockedEvent->id)->delete();
                $this->createStandingTickets($lockedEvent, $request->input('standing_tickets', []));
            }
        });

        if ($abortReason !== null) {
            return back()->with('error', $abortReason)->withInput();
        }

        return redirect()->route('organizer.dashboard')->with('success', 'Thông tin sự kiện đã được cập nhật thành công!');
    }

    public function cancel(int $id): RedirectResponse
    {
        $errorMessage = null;
        $cancelledTitle = '';

        DB::transaction(function () use ($id, &$errorMessage, &$cancelledTitle) {
            $event = Event::where('organizer_id', Auth::id())->lockForUpdate()->findOrFail($id);
            $cancelledTitle = $event->title;

            if ($event->isEnded()) {
                $errorMessage = 'Sự kiện đã kết thúc, không thể hủy.';

                return;
            }

            if ($event->status === 'cancelled') {
                $errorMessage = 'Sự kiện này đã được hủy trước đó.';

                return;
            }

            if ($event->hasSoldTickets() || $event->orders()->exists()) {
                $errorMessage = 'Sự kiện đã có khách hàng mua vé nên Ban tổ chức không thể tự hủy. Vui lòng liên hệ Admin để hỗ trợ hủy và hoàn tiền 100% cho khán giả!';

                return;
            }

            $event->update([
                'status' => 'cancelled',
                'is_featured' => false,
                'is_under_maintenance' => false,
            ]);
        });

        if ($errorMessage !== null) {
            return redirect()->back()->with('error', $errorMessage);
        }

        return redirect()->route('organizer.dashboard')->with('success', "Đã hủy sự kiện '{$cancelledTitle}' thành công!");
    }

    public function toggleMaintenance(Request $request, int $id): RedirectResponse
    {
        $errorMessage = null;
        $newState = false;
        $eventTitle = '';

        DB::transaction(function () use ($request, $id, &$errorMessage, &$newState, &$eventTitle) {
            $event = Event::where('organizer_id', Auth::id())->lockForUpdate()->findOrFail($id);
            $eventTitle = $event->title;

            if ($event->isEnded()) {
                $errorMessage = 'Sự kiện đã kết thúc, không thể thao tác chế độ bảo trì.';

                return;
            }

            if ($event->status !== 'approved') {
                $errorMessage = 'Chỉ sự kiện đang mở bán mới hỗ trợ chế độ bảo trì.';

                return;
            }

            if ($event->hasSoldTickets() || $event->orders()->exists()) {
                $errorMessage = 'Sự kiện đã phát sinh người mua vé, không thể chuyển sang trạng thái bảo trì.';

                return;
            }

            $newState = $request->has('enabled')
                ? $request->boolean('enabled')
                : ! $event->is_under_maintenance;

            $event->update(['is_under_maintenance' => $newState]);
        });

        if ($errorMessage !== null) {
            return redirect()->back()->with('error', $errorMessage);
        }

        $msg = $newState
            ? "Đã bật chế độ Đang bảo trì cho sự kiện '{$eventTitle}'."
            : "Đã tắt chế độ bảo trì — sự kiện '{$eventTitle}' đã mở bán trở lại!";

        return redirect()->route('organizer.dashboard')->with('success', $msg);
    }

    /**
     * Ensure zone codes are unique across the seated event configuration.
     *
     * @param  array<int, array<string, mixed>>  $seatedZones
     */
    private function ensureUniqueZoneCodes(array $seatedZones): void
    {
        $codes = [];
        foreach ($seatedZones as $zone) {
            if (empty($zone['zone_code'])) {
                continue;
            }
            $code = strtoupper(trim((string) $zone['zone_code']));
            if (in_array($code, $codes, true)) {
                throw ValidationException::withMessages([
                    'seated_zones' => "Mã dãy '{$code}' bị trùng giữa các khu ghế. Vui lòng đặt mã dãy khác nhau cho từng khu.",
                ]);
            }
            $codes[] = $code;
        }
    }

    /**
     * Persist seated ticket zones and bulk insert seats for an event.
     *
     * @param  array<int, array<string, mixed>>  $seatedZones
     */
    private function createSeatedZonesAndSeats(Event $event, array $seatedZones): void
    {
        foreach ($seatedZones as $zone) {
            if (empty($zone['name']) || empty($zone['zone_code']) || empty($zone['price']) || empty($zone['total_rows']) || empty($zone['seats_per_row'])) {
                continue;
            }

            $totalRows = (int) $zone['total_rows'];
            $seatsPerRow = (int) $zone['seats_per_row'];
            $totalZoneSeats = $totalRows * $seatsPerRow;
            $zoneCode = strtoupper(trim((string) $zone['zone_code']));

            $ticketType = TicketType::create([
                'event_id' => $event->id,
                'name' => $zone['name'],
                'zone_code' => $zoneCode,
                'price' => (float) $zone['price'],
                'total_quantity' => $totalZoneSeats,
                'remaining_quantity' => $totalZoneSeats,
            ]);

            $seatsData = [];
            $now = now();
            for ($row = 1; $row <= $totalRows; $row++) {
                for ($seat = 1; $seat <= $seatsPerRow; $seat++) {
                    $seatPad = str_pad((string) $seat, 2, '0', STR_PAD_LEFT);
                    $seatsData[] = [
                        'event_id' => $event->id,
                        'ticket_type_id' => $ticketType->id,
                        'row_number' => $row,
                        'seat_number' => $seat,
                        'seat_code' => "{$zoneCode}-{$row}-{$seatPad}",
                        'status' => 'available',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            Seat::insert($seatsData);
        }
    }

    /**
     * Persist standing ticket tiers for an event.
     *
     * @param  array<int, array<string, mixed>>  $standingTickets
     */
    private function createStandingTickets(Event $event, array $standingTickets): void
    {
        foreach ($standingTickets as $st) {
            if (empty($st['name']) || empty($st['price']) || empty($st['quantity'])) {
                continue;
            }

            TicketType::create([
                'event_id' => $event->id,
                'name' => $st['name'],
                'zone_code' => null,
                'price' => (float) $st['price'],
                'total_quantity' => (int) $st['quantity'],
                'remaining_quantity' => (int) $st['quantity'],
            ]);
        }
    }
}
