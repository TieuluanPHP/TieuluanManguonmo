<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Seat;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrganizerEventManageTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;

    private User $otherOrganizer;

    private User $customer;

    private Event $seatedEvent;

    private TicketType $zoneA;

    private Seat $seatA1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::create([
            'name' => 'organizer1',
            'email' => 'organizer1@megatix.local',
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

        $this->otherOrganizer = User::create([
            'name' => 'organizer2',
            'email' => 'organizer2@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        OrganizerProfile::create([
            'user_id' => $this->otherOrganizer->id,
            'company_name' => 'Other Stage',
            'phone' => '0907654321',
            'status' => 'approved',
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 10000000,
        ]);

        $category = Category::create(['name' => 'Pop Music', 'slug' => 'pop-music']);
        $venue = Venue::create(['name' => 'Nhà Hát Lớn', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Mỹ Tâm']);

        $this->seatedEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Tri Âm Live 2026',
            'slug' => 'tri-am-live-2026',
            'description' => 'Mô tả đêm diễn.',
            'event_date' => now()->addDays(10),
            'event_type' => 'seated',
            'status' => 'approved',
            'is_featured' => true,
        ]);

        $this->zoneA = TicketType::create([
            'event_id' => $this->seatedEvent->id,
            'name' => 'VIP A',
            'zone_code' => 'A',
            'price' => 1500000,
            'total_quantity' => 2,
            'remaining_quantity' => 2,
        ]);

        $this->seatA1 = Seat::create([
            'event_id' => $this->seatedEvent->id,
            'ticket_type_id' => $this->zoneA->id,
            'row_number' => 1,
            'seat_number' => 1,
            'seat_code' => 'A-1-01',
            'status' => 'available',
        ]);

        Seat::create([
            'event_id' => $this->seatedEvent->id,
            'ticket_type_id' => $this->zoneA->id,
            'row_number' => 1,
            'seat_number' => 2,
            'seat_code' => 'A-1-02',
            'status' => 'available',
        ]);
    }

    public function test_organizer_can_edit_seat_map_before_any_ticket_is_sold(): void
    {
        $this->actingAs($this->organizer);

        $editPage = $this->get(route('organizer.events.edit', $this->seatedEvent->id));
        $editPage->assertStatus(200);
        $editPage->assertSee('seated_zones[0][zone_code]', false);
        $editPage->assertSee('Hủy Sự Kiện Này');

        $response = $this->put(route('organizer.events.update', $this->seatedEvent->id), [
            'title' => 'Tri Âm Live 2026 (Updated)',
            'description' => 'Sơ đồ mới mở rộng thêm khu B.',
            'seated_zones' => [
                [
                    'name' => 'SVIP Kim Cương',
                    'zone_code' => 'V',
                    'total_rows' => 2,
                    'seats_per_row' => 3,
                    'price' => 2500000,
                ],
                [
                    'name' => 'Khán Đài B',
                    'zone_code' => 'B',
                    'total_rows' => 2,
                    'seats_per_row' => 4,
                    'price' => 900000,
                ],
            ],
        ]);

        $response->assertRedirect(route('organizer.dashboard'));
        $response->assertSessionHas('success');

        $this->seatedEvent->refresh();
        $this->assertEquals('Tri Âm Live 2026 (Updated)', $this->seatedEvent->title);
        $this->assertCount(2, $this->seatedEvent->ticketTypes);
        $this->assertEquals(14, $this->seatedEvent->seats()->count());

        $this->assertDatabaseMissing('ticket_types', ['id' => $this->zoneA->id]);
        $this->assertDatabaseHas('seats', [
            'event_id' => $this->seatedEvent->id,
            'seat_code' => 'V-2-03',
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('seats', [
            'event_id' => $this->seatedEvent->id,
            'seat_code' => 'B-2-04',
            'status' => 'available',
        ]);
    }

    public function test_organizer_cannot_edit_seat_map_after_customer_buys_a_ticket(): void
    {
        $this->actingAs($this->customer)->post(route('booking.checkout'), [
            'event_id' => $this->seatedEvent->id,
            'seat_ids' => [$this->seatA1->id],
        ])->assertRedirect(route('tickets.my'));

        $this->actingAs($this->organizer);

        $editPage = $this->get(route('organizer.events.edit', $this->seatedEvent->id));
        $editPage->assertStatus(200);
        $editPage->assertSee('Sơ đồ vé & ghế ngồi đã được khóa bảo vệ!');
        $editPage->assertDontSee('seated_zones[0][zone_code]', false);

        $response = $this->put(route('organizer.events.update', $this->seatedEvent->id), [
            'title' => 'Tri Âm Live 2026',
            'description' => 'Cố tình đổi sơ đồ ghế sau khi đã bán.',
            'seated_zones' => [
                [
                    'name' => 'Khu Mới',
                    'zone_code' => 'Z',
                    'total_rows' => 3,
                    'seats_per_row' => 5,
                    'price' => 500000,
                ],
            ],
        ]);

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('ticket_types', [
            'id' => $this->zoneA->id,
            'zone_code' => 'A',
        ]);
        $this->assertDatabaseHas('seats', [
            'id' => $this->seatA1->id,
            'seat_code' => 'A-1-01',
            'status' => 'booked',
        ]);
    }

    public function test_organizer_rejects_duplicate_zone_codes_when_updating_seat_map(): void
    {
        $this->actingAs($this->organizer);

        $response = $this->put(route('organizer.events.update', $this->seatedEvent->id), [
            'title' => 'Tri Âm Live 2026',
            'description' => 'Mô tả',
            'seated_zones' => [
                [
                    'name' => 'Khu 1',
                    'zone_code' => 'A',
                    'total_rows' => 2,
                    'seats_per_row' => 2,
                    'price' => 1000000,
                ],
                [
                    'name' => 'Khu 2',
                    'zone_code' => 'a',
                    'total_rows' => 2,
                    'seats_per_row' => 2,
                    'price' => 800000,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('seated_zones');
        $this->assertDatabaseHas('ticket_types', ['id' => $this->zoneA->id]);
    }

    public function test_organizer_can_cancel_event_before_any_ticket_is_sold(): void
    {
        $this->actingAs($this->organizer);

        $dashboard = $this->get(route('organizer.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee(route('organizer.events.cancel', $this->seatedEvent->id));

        $response = $this->post(route('organizer.events.cancel', $this->seatedEvent->id));
        $response->assertRedirect(route('organizer.dashboard'));
        $response->assertSessionHas('success');

        $this->seatedEvent->refresh();
        $this->assertEquals('cancelled', $this->seatedEvent->status);
        $this->assertFalse($this->seatedEvent->is_featured);

        // Cancelled event must no longer appear on public homepage
        $this->app['session']->flush();
        $home = $this->get(route('home'));
        $home->assertDontSee('Tri Âm Live 2026');
        $home->assertDontSee($this->seatedEvent->slug);
    }

    public function test_organizer_cannot_cancel_event_after_customer_buys_a_ticket(): void
    {
        $this->actingAs($this->customer)->post(route('booking.checkout'), [
            'event_id' => $this->seatedEvent->id,
            'seat_ids' => [$this->seatA1->id],
        ]);

        $this->actingAs($this->organizer);

        $response = $this->post(route('organizer.events.cancel', $this->seatedEvent->id));
        $response->assertSessionHas('error');

        $this->seatedEvent->refresh();
        $this->assertEquals('approved', $this->seatedEvent->status);
    }

    public function test_organizer_cannot_edit_or_cancel_another_organizers_event(): void
    {
        $this->actingAs($this->otherOrganizer);

        $this->put(route('organizer.events.update', $this->seatedEvent->id), [
            'title' => 'Hijack',
            'description' => 'Hijack',
        ])->assertStatus(404);

        $this->post(route('organizer.events.cancel', $this->seatedEvent->id))
            ->assertStatus(404);
    }
}
