<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\Review;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Database\Seeders\DemoEventsSeeder;
use Database\Seeders\DemoReviewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EventStatusesAndSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;

    private Category $category;

    private Venue $venue;

    private Artist $artist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::create([
            'name' => 'organizer1',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $this->category = Category::create(['name' => 'Indie', 'slug' => 'indie']);
        $this->venue = Venue::create(['name' => 'Nhà Hát Lớn', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $this->artist = Artist::create(['name' => 'Mỹ Tâm']);
    }

    public function test_event_lifecycle_helpers_and_homepage_badges(): void
    {
        $closingSoon = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'artist_id' => $this->artist->id,
            'title' => 'Concert Sắp Đóng Cổng',
            'slug' => 'concert-sap-dong-cong',
            'event_date' => now()->addHours(30),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
        TicketType::create([
            'event_id' => $closingSoon->id,
            'name' => 'GA',
            'price' => 500000,
            'total_quantity' => 50,
            'remaining_quantity' => 10,
        ]);

        $soldOut = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'artist_id' => $this->artist->id,
            'title' => 'Concert Đã Hết Vé',
            'slug' => 'concert-da-het-ve',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
        TicketType::create([
            'event_id' => $soldOut->id,
            'name' => 'GA',
            'price' => 500000,
            'total_quantity' => 50,
            'remaining_quantity' => 0,
        ]);

        $alreadyClosed = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'artist_id' => $this->artist->id,
            'title' => 'Concert Đóng Trước 24h',
            'slug' => 'concert-dong-truoc-24h',
            'event_date' => now()->addHours(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $this->assertTrue($closingSoon->isClosingSoon());
        $this->assertFalse($alreadyClosed->isClosingSoon());
        $this->assertTrue($soldOut->isSoldOut());
        $this->assertFalse($closingSoon->isSoldOut());

        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('Sắp đóng cổng');
        $response->assertSee('Hết vé');
        $response->assertSee('Đóng cổng (Trước 24h)');
    }

    public function test_homepage_search_matches_artist_name(): void
    {
        Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'artist_id' => $this->artist->id,
            'title' => 'Tri Âm Live Showcase',
            'slug' => 'tri-am-live-showcase',
            'description' => 'Đêm nhạc đặc biệt',
            'event_date' => now()->addDays(15),
            'event_type' => 'seated',
            'status' => 'approved',
        ]);

        $response = $this->get(route('home', ['search' => 'Mỹ Tâm']));
        $response->assertStatus(200);
        $response->assertSee('Tri Âm Live Showcase');
    }

    public function test_demo_events_seeder_is_idempotent_and_creates_diverse_events(): void
    {
        $this->seed(DemoEventsSeeder::class);
        $firstCount = Event::count();
        $this->assertGreaterThanOrEqual(17, $firstCount);

        // Running again must not duplicate events
        $this->seed(DemoEventsSeeder::class);
        $this->assertEquals($firstCount, Event::count());

        $this->assertTrue(Event::where('status', 'pending')->exists());
        $this->assertTrue(Event::where('status', 'rejected')->exists());
        $this->assertTrue(Event::where('status', 'cancelled')->exists());
        $this->assertTrue(Event::where('event_type', 'seated')->where('status', 'approved')->exists());
        $this->assertTrue(Event::where('event_type', 'standing')->where('status', 'approved')->exists());

        // Simulate Dec 15 presentation morning, afternoon & evening and verify ALL states show up
        if (now()->between('2026-12-14 00:00:00', '2026-12-15 23:59:59')) {
            foreach (['2026-12-15 08:30:00', '2026-12-15 14:00:00', '2026-12-15 19:00:00'] as $timePoint) {
                $this->travelTo(Carbon::parse($timePoint));

                $res = $this->get(route('home'));
                $res->assertStatus(200);
                $res->assertSee('Đóng cổng (Trước 24h)');
                $res->assertSee('Sắp đóng cổng');
                $res->assertSee('Hết vé');
                $res->assertSee('Chillies: Trên Những Đám Mây Concert Tour');
                $res->assertSee('SOOBIN: All-Rounder Arena Tour 2027');

                $this->travelBack();
            }
        }
    }

    public function test_demo_reviews_seeder_creates_five_customers_and_realistic_reviews(): void
    {
        $this->seed(DemoEventsSeeder::class);
        $this->seed(DemoReviewsSeeder::class);

        $this->assertEquals(5, Review::count());

        // Re-running seeder must be idempotent
        $this->seed(DemoReviewsSeeder::class);
        $this->assertEquals(5, Review::count());

        foreach (['customer2', 'customer3', 'customer4', 'customer5', 'customer6'] as $username) {
            $user = User::where('name', $username)->first();
            $this->assertNotNull($user);
            $this->assertTrue(Hash::check('password123', $user->password));
            $this->assertNotEmpty($user->display_name);
            $this->assertTrue($user->tickets()->exists());
            $this->assertTrue($user->reviews()->exists());
        }

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('4.8');
        $homeResponse->assertSee('Nguyễn Minh Quân');
        $homeResponse->assertSee('Trần Phương Linh');
        $homeResponse->assertSee('Lê Hoàng Nam');
    }
}
