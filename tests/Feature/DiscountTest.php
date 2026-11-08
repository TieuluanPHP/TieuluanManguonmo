<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrganizerProfile;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;

    private User $customer;

    private Event $standingEvent;

    private TicketType $standingTicketType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::create([
            'name' => 'organizer1',
            'email' => 'organizer@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        OrganizerProfile::create([
            'user_id' => $this->organizer->id,
            'company_name' => 'Mega Music JSC',
            'phone' => '0901234567',
            'status' => 'approved',
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 5000000,
        ]);

        $category = Category::create(['name' => 'V-Pop', 'slug' => 'v-pop']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Sơn Tùng M-TP']);

        $this->standingEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Sky Tour Live 2026',
            'slug' => 'sky-tour-live-2026',
            'description' => 'Mô tả concert',
            'poster_image' => 'https://example.com/poster.jpg',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $this->standingTicketType = TicketType::create([
            'event_id' => $this->standingEvent->id,
            'name' => 'Vé Đứng GA',
            'zone_code' => null,
            'price' => 500000,
            'total_quantity' => 100,
            'remaining_quantity' => 100,
        ]);
    }

    public function test_organizer_can_create_discounts(): void
    {
        $this->actingAs($this->organizer);

        $response = $this->post(route('organizer.discounts.store'), [
            'code' => 'first10',
            'discount_percent' => 10,
            'discount_type' => 'first_time',
            'event_id' => $this->standingEvent->id,
        ]);

        $response->assertRedirect(route('organizer.discounts.index'));
        $this->assertDatabaseHas('discounts', [
            'organizer_id' => $this->organizer->id,
            'code' => 'FIRST10', // Automatically uppercased
            'discount_percent' => 10,
            'discount_type' => 'first_time',
        ]);
    }

    public function test_organizer_can_create_event_with_initial_launch_voucher(): void
    {
        Storage::fake('public');
        $this->actingAs($this->organizer);

        $category = Category::first();
        $venue = Venue::first();

        $response = $this->post(route('organizer.events.store'), [
            'title' => 'Concert Ra Mat Kem Voucher',
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'event_date' => now()->addDays(20)->format('Y-m-d H:i:s'),
            'event_type' => 'standing',
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
            'description' => 'Mô tả concert kèm mã giảm giá',
            'standing_tickets' => [
                [
                    'name' => 'Khu GA',
                    'price' => 300000,
                    'quantity' => 50,
                ],
            ],
            // Initial Launch Voucher
            'voucher_code' => 'launch25',
            'voucher_percent' => 25,
            'voucher_type' => 'min_tickets',
        ]);

        $response->assertRedirect(route('organizer.dashboard'));
        $response->assertSessionHas('success');

        $createdEvent = Event::where('title', 'Concert Ra Mat Kem Voucher')->first();
        $this->assertNotNull($createdEvent);

        $this->assertDatabaseHas('discounts', [
            'organizer_id' => $this->organizer->id,
            'event_id' => $createdEvent->id,
            'code' => 'LAUNCH25',
            'discount_percent' => 25,
            'discount_type' => 'min_tickets',
            'is_active' => true,
        ]);
    }

    public function test_customer_can_use_first_time_discount_on_first_purchase(): void
    {
        $discount = Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->standingEvent->id,
            'code' => 'WELCOME20',
            'discount_percent' => 20,
            'discount_type' => 'first_time',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        // Buy 1 standing ticket: price 500k -> 20% off = 400k
        $response = $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 1,
            'discount_code' => 'welcome20', // Case-insensitive
        ]);

        $response->assertRedirect(route('tickets.my'));
        $response->assertSessionHas('success');

        $this->customer->refresh();
        // 5,000,000 - 400,000 = 4,600,000
        $this->assertEquals(4600000, (float) $this->customer->balance);

        $order = Order::where('user_id', $this->customer->id)->first();
        $this->assertNotNull($order);
        $this->assertEquals(500000, (float) $order->original_amount);
        $this->assertEquals(100000, (float) $order->discount_amount);
        $this->assertEquals(400000, (float) $order->total_amount);
        $this->assertEquals($discount->id, $order->discount_id);

        $this->assertDatabaseHas('discount_usages', [
            'discount_id' => $discount->id,
            'user_id' => $this->customer->id,
            'order_id' => $order->id,
        ]);
    }

    public function test_customer_cannot_use_first_time_discount_if_already_purchased(): void
    {
        // Existing paid order for this customer
        Order::create([
            'user_id' => $this->customer->id,
            'event_id' => $this->standingEvent->id,
            'total_amount' => 500000,
            'status' => 'paid',
        ]);

        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->standingEvent->id,
            'code' => 'WELCOME20',
            'discount_percent' => 20,
            'discount_type' => 'first_time',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        $response = $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 1,
            'discount_code' => 'WELCOME20',
        ]);

        $response->assertSessionHas('error');
        // Balance remains unchanged
        $this->customer->refresh();
        $this->assertEquals(5000000, (float) $this->customer->balance);
    }

    public function test_customer_cannot_use_min_tickets_discount_when_buying_only_one_ticket(): void
    {
        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->standingEvent->id,
            'code' => 'COMBO15',
            'discount_percent' => 15,
            'discount_type' => 'min_tickets',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        // Buy only 1 ticket
        $response = $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 1,
            'discount_code' => 'COMBO15',
        ]);

        $response->assertSessionHas('error');
    }

    public function test_customer_can_use_min_tickets_discount_when_buying_two_or_more_tickets(): void
    {
        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->standingEvent->id,
            'code' => 'COMBO15',
            'discount_percent' => 15,
            'discount_type' => 'min_tickets',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        // Buy 2 tickets: 2 * 500k = 1,000,000 -> 15% off = 850,000
        $response = $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 2,
            'discount_code' => 'COMBO15',
        ]);

        $response->assertRedirect(route('tickets.my'));
        $this->customer->refresh();
        $this->assertEquals(4150000, (float) $this->customer->balance);
    }

    public function test_customer_can_use_sponsor_discount(): void
    {
        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->standingEvent->id,
            'code' => 'SPONSOR30',
            'discount_percent' => 30,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        // Buy 1 ticket: 500k -> 30% off = 350,000
        $response = $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 1,
            'discount_code' => 'SPONSOR30',
        ]);

        $response->assertRedirect(route('tickets.my'));
        $this->customer->refresh();
        $this->assertEquals(4650000, (float) $this->customer->balance);
    }

    public function test_customer_cannot_use_same_discount_code_twice(): void
    {
        $discount = Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->standingEvent->id,
            'code' => 'SPONSOR30',
            'discount_percent' => 30,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        // First purchase: successful
        $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 1,
            'discount_code' => 'SPONSOR30',
        ]);

        // Second purchase with same code: must fail
        $secondResponse = $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 1,
            'discount_code' => 'SPONSOR30',
        ]);

        $secondResponse->assertSessionHas('error');
        $this->assertEquals(1, DiscountUsage::where('discount_id', $discount->id)->where('user_id', $this->customer->id)->count());
    }

    public function test_discount_cannot_be_used_on_different_organizers_event(): void
    {
        $otherOrganizer = User::create([
            'name' => 'organizer2',
            'email' => 'other_org@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        // Discount belongs to other organizer
        Discount::create([
            'organizer_id' => $otherOrganizer->id,
            'event_id' => null,
            'code' => 'OTHERORG50',
            'discount_percent' => 50,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        $response = $this->post('/booking/checkout', [
            'event_id' => $this->standingEvent->id,
            'ticket_type_id' => $this->standingTicketType->id,
            'quantity' => 1,
            'discount_code' => 'OTHERORG50',
        ]);

        $response->assertSessionHas('error');
    }
}
