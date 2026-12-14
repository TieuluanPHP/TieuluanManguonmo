<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Event;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiZoneBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $organizer;

    private Event $event;

    private Event $otherEvent;

    private TicketType $vipZone;

    private TicketType $stdZone;

    private Seat $vipRow1Seat;

    private Seat $vipRow2Seat;

    private Seat $stdRow4Seat;

    private Seat $otherEventSeat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'customer1',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 5000000,
        ]);

        $this->organizer = User::create([
            'name' => 'organizer1',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $cat = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'HN', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Ca sĩ Demo']);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Multi Zone Concert',
            'slug' => 'multi-zone-concert',
            'event_date' => now()->addDays(10),
            'event_type' => 'seated',
            'status' => 'approved',
        ]);

        $this->vipZone = TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'Khu VIP A',
            'zone_code' => 'A',
            'price' => 1500000,
            'total_quantity' => 10,
            'remaining_quantity' => 10,
        ]);

        $this->stdZone = TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'Khán Đài B',
            'zone_code' => 'B',
            'price' => 800000,
            'total_quantity' => 20,
            'remaining_quantity' => 20,
        ]);

        $this->vipRow1Seat = Seat::create([
            'event_id' => $this->event->id,
            'ticket_type_id' => $this->vipZone->id,
            'row_number' => 1,
            'seat_number' => 1,
            'seat_code' => 'A-1-01',
            'status' => 'available',
        ]);

        $this->vipRow2Seat = Seat::create([
            'event_id' => $this->event->id,
            'ticket_type_id' => $this->vipZone->id,
            'row_number' => 2,
            'seat_number' => 5,
            'seat_code' => 'A-2-05',
            'status' => 'available',
        ]);

        $this->stdRow4Seat = Seat::create([
            'event_id' => $this->event->id,
            'ticket_type_id' => $this->stdZone->id,
            'row_number' => 4,
            'seat_number' => 8,
            'seat_code' => 'B-4-08',
            'status' => 'available',
        ]);

        $this->otherEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Other Concert',
            'slug' => 'other-concert',
            'event_date' => now()->addDays(15),
            'event_type' => 'seated',
            'status' => 'approved',
        ]);

        $otherZone = TicketType::create([
            'event_id' => $this->otherEvent->id,
            'name' => 'Zone X',
            'zone_code' => 'X',
            'price' => 500000,
            'total_quantity' => 5,
            'remaining_quantity' => 5,
        ]);

        $this->otherEventSeat = Seat::create([
            'event_id' => $this->otherEvent->id,
            'ticket_type_id' => $otherZone->id,
            'row_number' => 1,
            'seat_number' => 1,
            'seat_code' => 'X-1-01',
            'status' => 'available',
        ]);
    }

    public function test_customer_can_book_seats_from_multiple_zones_and_rows_in_single_order(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post(route('booking.checkout'), [
            'event_id' => $this->event->id,
            'ticket_type_id' => $this->stdZone->id,
            'seat_ids' => [
                $this->vipRow1Seat->id,
                $this->vipRow2Seat->id,
                $this->stdRow4Seat->id,
            ],
        ]);

        $response->assertRedirect(route('tickets.my'));
        $response->assertSessionHas('success');

        // 1,500,000 + 1,500,000 + 800,000 = 3,800,000 deducted from 5,000,000 -> 1,200,000
        $this->assertEquals(1200000, (float) $this->customer->fresh()->balance);

        $this->assertEquals(8, $this->vipZone->fresh()->remaining_quantity);
        $this->assertEquals(19, $this->stdZone->fresh()->remaining_quantity);

        $this->assertEquals('booked', $this->vipRow1Seat->fresh()->status);
        $this->assertEquals('booked', $this->vipRow2Seat->fresh()->status);
        $this->assertEquals('booked', $this->stdRow4Seat->fresh()->status);

        $this->assertDatabaseHas('tickets', [
            'user_id' => $this->customer->id,
            'seat_id' => $this->vipRow1Seat->id,
            'ticket_type_id' => $this->vipZone->id,
            'price' => 1500000,
        ]);

        $this->assertDatabaseHas('tickets', [
            'user_id' => $this->customer->id,
            'seat_id' => $this->stdRow4Seat->id,
            'ticket_type_id' => $this->stdZone->id,
            'price' => 800000,
        ]);
    }

    public function test_multi_zone_booking_applies_min_tickets_discount_across_zones(): void
    {
        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->event->id,
            'code' => 'MIX20',
            'discount_percent' => 10,
            'discount_type' => 'min_tickets',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        // 1 VIP (1.5M) + 1 Std (0.8M) = 2.3M -> 10% off (230k) -> 2,070,000 paid
        $response = $this->post(route('booking.checkout'), [
            'event_id' => $this->event->id,
            'seat_ids' => [
                $this->vipRow1Seat->id,
                $this->stdRow4Seat->id,
            ],
            'discount_code' => 'MIX20',
        ]);

        $response->assertRedirect(route('tickets.my'));
        $this->assertEquals(2930000, (float) $this->customer->fresh()->balance);
        $this->assertEquals(2, Ticket::where('user_id', $this->customer->id)->count());
    }

    public function test_multi_zone_booking_rejects_seat_from_another_event(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post(route('booking.checkout'), [
            'event_id' => $this->event->id,
            'seat_ids' => [
                $this->vipRow1Seat->id,
                $this->otherEventSeat->id,
            ],
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(5000000, (float) $this->customer->fresh()->balance);
        $this->assertEquals('available', $this->vipRow1Seat->fresh()->status);
        $this->assertEquals('available', $this->otherEventSeat->fresh()->status);
    }

    public function test_event_detail_modal_allows_selecting_seats_across_zones_without_clearing(): void
    {
        $this->actingAs($this->customer);

        $response = $this->get(route('events.show', $this->event->slug));
        $response->assertStatus(200);
        $response->assertSee('data-name="Khu VIP A"', false);
        $response->assertSee('data-name="Khán Đài B"', false);
        $response->assertDontSee('selectedSeatsMap.clear()', false);
    }
}
