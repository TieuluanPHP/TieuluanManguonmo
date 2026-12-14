<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RevenueFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;

    private Event $lowRevenueEvent;

    private Event $highRevenueEvent;

    private Event $zeroRevenueEvent;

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
            'company_name' => 'Stage Entertainment',
            'phone' => '0901234567',
            'status' => 'approved',
        ]);

        $customer = User::create([
            'name' => 'customer1',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 10000000,
        ]);

        $cat = Category::create(['name' => 'V-Pop', 'slug' => 'v-pop']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'SOOBIN']);

        // Event A: Low revenue = 1,000,000
        $this->lowRevenueEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Acoustic Night',
            'slug' => 'acoustic-night',
            'description' => 'Mô tả',
            'poster_image' => 'https://example.com/poster.jpg',
            'event_date' => now()->addDays(5),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
        Order::create([
            'user_id' => $customer->id,
            'event_id' => $this->lowRevenueEvent->id,
            'total_amount' => 1000000,
            'status' => 'paid',
        ]);

        // Event B: High revenue = 5,000,000
        $this->highRevenueEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Mega Stadium Live',
            'slug' => 'mega-stadium-live',
            'description' => 'Mô tả',
            'poster_image' => 'https://example.com/poster.jpg',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
        Order::create([
            'user_id' => $customer->id,
            'event_id' => $this->highRevenueEvent->id,
            'total_amount' => 5000000,
            'status' => 'paid',
        ]);

        // Event C: Zero revenue = 0
        $this->zeroRevenueEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Indie Discovery',
            'slug' => 'indie-discovery',
            'description' => 'Mô tả',
            'poster_image' => 'https://example.com/poster.jpg',
            'event_date' => now()->addDays(15),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
    }

    public function test_organizer_dashboard_orders_revenue_top_to_bottom_by_default(): void
    {
        $this->actingAs($this->organizer);

        $response = $this->get(route('organizer.dashboard'));
        $response->assertStatus(200);

        // High revenue event must appear before low revenue event in the content
        $content = $response->getContent();
        $posHigh = strpos($content, 'Mega Stadium Live');
        $posLow = strpos($content, 'Acoustic Night');
        $posZero = strpos($content, 'Indie Discovery');

        $this->assertNotFalse($posHigh);
        $this->assertNotFalse($posLow);
        $this->assertNotFalse($posZero);

        $this->assertTrue($posHigh < $posLow, 'High revenue event should appear before low revenue event');
        $this->assertTrue($posLow < $posZero, 'Low revenue event should appear before zero revenue event');
    }

    public function test_dashboard_filter_by_event_name(): void
    {
        $this->actingAs($this->organizer);

        $response = $this->get(route('organizer.dashboard', ['search' => 'Acoustic']));
        $response->assertStatus(200);
        $response->assertSee('Acoustic Night');
        $response->assertDontSee('Mega Stadium Live');
    }

    public function test_dashboard_filter_by_event_id(): void
    {
        $this->actingAs($this->organizer);

        $response = $this->get(route('organizer.dashboard', ['event_id' => $this->highRevenueEvent->id]));
        $response->assertStatus(200);
        $response->assertSee('Mega Stadium Live');
        $response->assertDontSee('Acoustic Night');
    }

    public function test_dashboard_total_revenue_card_is_not_corrupted_by_filters(): void
    {
        $this->actingAs($this->organizer);

        // Filter for low revenue event only
        $response = $this->get(route('organizer.dashboard', ['event_id' => $this->lowRevenueEvent->id]));
        $response->assertStatus(200);

        // Total revenue must still be 1,000,000 + 5,000,000 = 6,000,000
        $response->assertSee('6.000.000');
    }

    public function test_finance_page_focuses_on_withdrawals_without_event_filter_toolbar(): void
    {
        $this->actingAs($this->organizer);

        $response = $this->get(route('organizer.finance'));
        $response->assertStatus(200);
        $response->assertSee('Lịch Sử Yêu Cầu Rút Tiền');
        $response->assertDontSee('Báo Cáo Doanh Thu Từng Concert');
    }
}
