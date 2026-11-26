<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeaturedEventTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Event $event1;

    private Event $event2;

    private Event $pendingEvent;

    private Event $pastEvent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);

        $organizer = User::create([
            'name' => 'organizer1',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        $category = Category::create(['name' => 'EDM', 'slug' => 'edm']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'DJ Test']);

        $this->event1 = Event::create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Show Nổi Bật Một',
            'slug' => 'show-noi-bat-mot',
            'description' => 'Mô tả show 1',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $this->event2 = Event::create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Show Nổi Bật Hai',
            'slug' => 'show-noi-bat-hai',
            'description' => 'Mô tả show 2',
            'event_date' => now()->addDays(20),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $this->pendingEvent = Event::create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Show Chờ Duyệt',
            'slug' => 'show-cho-duyet',
            'description' => 'Mô tả chờ duyệt',
            'event_date' => now()->addDays(30),
            'event_type' => 'standing',
            'status' => 'pending',
        ]);

        $this->pastEvent = Event::create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Show Đã Qua',
            'slug' => 'show-da-qua',
            'description' => 'Mô tả đã qua',
            'event_date' => now()->subDays(2),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
    }

    public function test_homepage_picks_eligible_event_when_none_pinned(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);

        $featured = $response->viewData('featuredEvent');
        $this->assertNotNull($featured);
        $this->assertContains($featured->id, [$this->event1->id, $this->event2->id]);
        $this->assertNotContains($featured->id, [$this->pendingEvent->id, $this->pastEvent->id]);
    }

    public function test_admin_can_pin_featured_event_via_modal_dropdown_and_only_one_stays_pinned(): void
    {
        $this->actingAs($this->admin);

        // Admin sees button and dropdown options in homepage popup
        $homeBefore = $this->get(route('home'));
        $homeBefore->assertStatus(200);
        $homeBefore->assertSee('Đổi sự kiện nổi bật');
        $homeBefore->assertSee('id="featuredEventModal"', false);
        $homeBefore->assertSee($this->event1->title);
        $homeBefore->assertSee($this->event2->title);

        // Pin event 1
        $res1 = $this->post(route('admin.events.featured'), [
            'event_id' => $this->event1->id,
        ]);
        $res1->assertRedirect();
        $res1->assertSessionHas('success');

        $this->assertTrue($this->event1->fresh()->is_featured);
        $this->assertFalse($this->event2->fresh()->is_featured);
        $this->assertEquals($this->event1->id, $this->get(route('home'))->viewData('featuredEvent')->id);

        // Switch pin to event 2 -> event 1 is automatically unpinned
        $res2 = $this->post(route('admin.events.featured'), [
            'event_id' => $this->event2->id,
        ]);
        $res2->assertRedirect();
        $res2->assertSessionHas('success');

        $this->assertFalse($this->event1->fresh()->is_featured);
        $this->assertTrue($this->event2->fresh()->is_featured);
        $this->assertEquals($this->event2->id, $this->get(route('home'))->viewData('featuredEvent')->id);
    }

    public function test_non_admin_cannot_pin_featured_event(): void
    {
        $this->actingAs($this->customer);

        $this->post(route('admin.events.featured'), [
            'event_id' => $this->event1->id,
        ])->assertStatus(403);

        $this->assertFalse($this->event1->fresh()->is_featured);
    }

    public function test_expired_or_cancelled_pinned_event_falls_back_to_random_eligible_event(): void
    {
        $this->event1->update(['is_featured' => true, 'status' => 'cancelled']);

        $response = $this->get(route('home'));
        $response->assertStatus(200);

        $featured = $response->viewData('featuredEvent');
        $this->assertNotNull($featured);
        $this->assertEquals($this->event2->id, $featured->id);
    }
}
