<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrganizerProfile;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\DemoEventsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EndedEventAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $organizer;

    private User $customer;

    private Event $openUnsoldEvent;

    private Event $endedEvent;

    private TicketType $openZone;

    private Seat $openSeat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'admin',
            'email' => 'admin@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);

        $this->organizer = User::create([
            'name' => 'organizer1',
            'email' => 'organizer@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        OrganizerProfile::create([
            'user_id' => $this->organizer->id,
            'company_name' => 'Mega Stage',
            'phone' => '0901234567',
            'status' => 'approved',
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 10000000,
        ]);

        $category = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        $venue = Venue::create(['name' => 'SVĐ', 'address' => 'HN', 'city' => 'HN']);
        $artist = Artist::create(['name' => 'Mỹ Tâm']);

        $this->openUnsoldEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Đêm Nhạc Đang Bán Chưa Có Khách',
            'slug' => 'dem-nhac-dang-ban-chua-co-khach',
            'description' => 'Mô tả',
            'event_date' => now()->addDays(10),
            'event_type' => 'seated',
            'status' => 'approved',
        ]);

        $this->openZone = TicketType::create([
            'event_id' => $this->openUnsoldEvent->id,
            'name' => 'VIP A',
            'zone_code' => 'A',
            'price' => 1000000,
            'total_quantity' => 2,
            'remaining_quantity' => 2,
        ]);

        $this->openSeat = Seat::create([
            'event_id' => $this->openUnsoldEvent->id,
            'ticket_type_id' => $this->openZone->id,
            'row_number' => 1,
            'seat_number' => 1,
            'seat_code' => 'A-1-01',
            'status' => 'available',
        ]);

        $this->endedEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Show Đã Diễn Ra Tuần Trước',
            'slug' => 'show-da-dien-ra-tuan-truoc',
            'description' => 'Đã kết thúc',
            'event_date' => now()->subDays(5),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        TicketType::create([
            'event_id' => $this->endedEvent->id,
            'name' => 'GA',
            'price' => 500000,
            'total_quantity' => 50,
            'remaining_quantity' => 50,
        ]);
    }

    public function test_admin_separates_selling_from_ended_events_and_disallows_actions_on_ended_events(): void
    {
        $this->actingAs($this->admin);

        // Approved/selling tab must NOT contain ended event
        $approvedTab = $this->get(route('admin.events.index', ['status' => 'approved']));
        $approvedTab->assertStatus(200);
        $approvedTab->assertSee('Đêm Nhạc Đang Bán Chưa Có Khách');
        $approvedTab->assertDontSee('Show Đã Diễn Ra Tuần Trước');

        // Ended tab shows ended event and locks actions
        $endedTab = $this->get(route('admin.events.index', ['status' => 'ended']));
        $endedTab->assertStatus(200);
        $endedTab->assertSee('Show Đã Diễn Ra Tuần Trước');
        $endedTab->assertDontSee('Đêm Nhạc Đang Bán Chưa Có Khách');
        $endedTab->assertSee('Đã kết thúc');
        $endedTab->assertDontSee(route('admin.events.cancel', $this->endedEvent->id));
        $endedTab->assertDontSee('Hủy & Hoàn Tiền');

        // Backend actions blocked for ended events
        $this->post(route('admin.events.cancel', $this->endedEvent->id))
            ->assertSessionHas('error');
        $this->post(route('admin.events.approve', $this->endedEvent->id))
            ->assertSessionHas('error');
        $this->post(route('admin.events.reject', $this->endedEvent->id), ['reason' => 'Test'])
            ->assertSessionHas('error');

        $this->endedEvent->refresh();
        $this->assertEquals('approved', $this->endedEvent->status);
    }

    public function test_organizer_cannot_edit_cancel_or_toggle_maintenance_on_ended_events(): void
    {
        $this->actingAs($this->organizer);

        // Ended filter on organizer dashboard
        $endedList = $this->get(route('organizer.dashboard', ['status' => 'ended']));
        $endedList->assertStatus(200);
        $endedList->assertSee('Show Đã Diễn Ra Tuần Trước');
        $endedList->assertDontSee('Đêm Nhạc Đang Bán Chưa Có Khách');
        $endedList->assertDontSee(route('organizer.events.edit', $this->endedEvent->id));
        $endedList->assertDontSee(route('organizer.events.cancel', $this->endedEvent->id));

        // Approved filter excludes ended event
        $openList = $this->get(route('organizer.dashboard', ['status' => 'approved']));
        $openList->assertStatus(200);
        $openList->assertSee('Đêm Nhạc Đang Bán Chưa Có Khách');
        $openList->assertDontSee('Show Đã Diễn Ra Tuần Trước');

        // Direct actions blocked
        $this->get(route('organizer.events.edit', $this->endedEvent->id))
            ->assertRedirect(route('organizer.dashboard'))
            ->assertSessionHas('error');

        $this->put(route('organizer.events.update', $this->endedEvent->id), [
            'title' => 'Đổi tên show cũ',
            'description' => 'Test',
        ])->assertRedirect(route('organizer.dashboard'))->assertSessionHas('error');

        $this->post(route('organizer.events.cancel', $this->endedEvent->id))
            ->assertSessionHas('error');

        $this->post(route('organizer.events.maintenance', $this->endedEvent->id))
            ->assertSessionHas('error');
    }

    public function test_editing_unsold_open_concert_keeps_selling_until_organizer_enables_maintenance(): void
    {
        $this->actingAs($this->organizer);

        // Opening edit page on unsold open event does NOT automatically enable maintenance mode
        $editPage = $this->get(route('organizer.events.edit', $this->openUnsoldEvent->id));
        $editPage->assertStatus(200);
        $editPage->assertSee('Bật Bảo Trì');

        $this->openUnsoldEvent->refresh();
        $this->assertFalse($this->openUnsoldEvent->isUnderMaintenance());

        // When organizer explicitly turns on maintenance mode, customer booking is blocked via UI, API, and checkout
        $this->from(route('organizer.events.edit', $this->openUnsoldEvent->id))
            ->post(route('organizer.events.maintenance', $this->openUnsoldEvent->id), ['enabled' => 1])
            ->assertRedirect(route('organizer.events.edit', $this->openUnsoldEvent->id))
            ->assertSessionHas('success');

        $this->openUnsoldEvent->refresh();
        $this->assertTrue($this->openUnsoldEvent->isUnderMaintenance());

        $this->actingAs($this->customer);

        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('Đêm Nhạc Đang Bán Chưa Có Khách');
        $home->assertSee('Đang bảo trì');

        $detail = $this->get(route('events.show', $this->openUnsoldEvent->slug));
        $detail->assertStatus(200);
        $detail->assertSee('ĐANG BẢO TRÌ');
        $detail->assertDontSee('id="bookingModal"', false);

        $this->getJson(route('api.ticket-types', $this->openUnsoldEvent->id))->assertStatus(403);
        $this->getJson(route('api.available-rows', $this->openZone->id))->assertStatus(403);
        $this->getJson(route('api.available-seats', [$this->openZone->id, 1]))->assertStatus(403);

        $this->post(route('booking.checkout'), [
            'event_id' => $this->openUnsoldEvent->id,
            'seat_ids' => [$this->openSeat->id],
        ])->assertSessionHas('error');

        // Saving updated seat map clears maintenance mode and re-enables booking
        $this->actingAs($this->organizer);
        $saveRes = $this->put(route('organizer.events.update', $this->openUnsoldEvent->id), [
            'title' => 'Đêm Nhạc Đang Bán Chưa Có Khách',
            'description' => 'Đã chỉnh lại sơ đồ ghế xong.',
            'seated_zones' => [
                [
                    'name' => 'SVIP Mới',
                    'zone_code' => 'V',
                    'total_rows' => 2,
                    'seats_per_row' => 2,
                    'price' => 1200000,
                ],
            ],
        ]);
        $saveRes->assertRedirect(route('organizer.dashboard'));

        $this->openUnsoldEvent->refresh();
        $this->assertFalse($this->openUnsoldEvent->isUnderMaintenance());

        // Customer can now load updated seats and buy ticket
        $newSeat = Seat::where('event_id', $this->openUnsoldEvent->id)->first();
        $this->actingAs($this->customer)
            ->post(route('booking.checkout'), [
                'event_id' => $this->openUnsoldEvent->id,
                'seat_ids' => [$newSeat->id],
            ])->assertRedirect(route('tickets.my'));

        // Once ticket is sold, organizer cannot enable maintenance mode or edit seat map anymore
        $this->actingAs($this->organizer)
            ->post(route('organizer.events.maintenance', $this->openUnsoldEvent->id))
            ->assertSessionHas('error');

        $this->openUnsoldEvent->refresh();
        $this->assertFalse($this->openUnsoldEvent->isUnderMaintenance());
    }

    public function test_demo_events_seeder_produces_diverse_real_sales_and_unsold_open_concerts(): void
    {
        $this->seed(DemoEventsSeeder::class);

        $openEvents = Event::where('status', 'approved')
            ->where('event_date', '>', now())
            ->get();

        $highSalesCount = 0;
        $lowSalesCount = 0;
        $unsoldSeatedCount = 0;

        foreach ($openEvents as $event) {
            $soldTickets = Ticket::whereHas('order', function ($q) use ($event) {
                $q->where('event_id', $event->id)->where('status', 'paid');
            })->count();

            $paidOrdersCount = Order::where('event_id', $event->id)->where('status', 'paid')->count();

            if ($soldTickets === 0) {
                $this->assertEquals(0, $paidOrdersCount);
                $this->assertFalse($event->hasSoldTickets(), "Unsold event {$event->slug} should allow layout edit");
                if ($event->isSeated()) {
                    $unsoldSeatedCount++;
                }
            } elseif ($soldTickets >= 15) {
                $highSalesCount++;
            } else {
                $lowSalesCount++;
            }
        }

        $this->assertGreaterThanOrEqual(2, $highSalesCount, 'Need multiple high-sales concerts');
        $this->assertGreaterThanOrEqual(2, $lowSalesCount, 'Need multiple low-sales concerts');
        $this->assertGreaterThanOrEqual(1, $unsoldSeatedCount, 'Need at least one open unsold seated concert');
    }
}
