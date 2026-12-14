<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $organizer;

    private User $customer;

    private Category $rockCategory;

    private Category $popCategory;

    private Venue $venue;

    private Artist $artist;

    private Event $activeRockEvent;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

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
            'phone' => '0912345678',
            'status' => 'approved',
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 2000000,
        ]);

        $this->rockCategory = Category::create(['name' => 'Rock Fest', 'slug' => 'rock-fest']);
        $this->popCategory = Category::create(['name' => 'Pop Ballad', 'slug' => 'pop-ballad']);
        $this->venue = Venue::create(['name' => 'Nhà Thi Đấu', 'address' => 'Q1', 'city' => 'TP.HCM']);
        $this->artist = Artist::create(['name' => 'Rock Band']);

        $this->activeRockEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->rockCategory->id,
            'venue_id' => $this->venue->id,
            'artist_id' => $this->artist->id,
            'title' => 'Rock Storm đang bán',
            'slug' => 'rock-storm-dang-ban',
            'description' => 'Sự kiện rock đang bán vé',
            'poster_image' => 'https://example.com/rock.jpg',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        TicketType::create([
            'event_id' => $this->activeRockEvent->id,
            'name' => 'Vé Đứng Rock',
            'price' => 500000,
            'total_quantity' => 50,
            'remaining_quantity' => 50,
        ]);
    }

    public function test_admin_can_delete_category_without_affecting_selling_events(): void
    {
        $this->actingAs($this->admin);

        $response = $this->delete(route('admin.taxonomies.category.destroy', $this->rockCategory->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('categories', ['id' => $this->rockCategory->id]);
        $this->assertDatabaseHas('events', ['id' => $this->activeRockEvent->id]);

        // Selling event remains visible with its original category name on homepage & detail page
        $this->actingAs($this->customer);

        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('Rock Storm đang bán');
        $home->assertSee('Rock Fest');

        $detail = $this->get(route('events.show', $this->activeRockEvent->slug));
        $detail->assertStatus(200);
        $detail->assertSee('Rock Storm đang bán');
        $detail->assertSee('Rock Fest');

        // Customer can still purchase tickets for that existing event
        $checkout = $this->post(route('booking.checkout'), [
            'event_id' => $this->activeRockEvent->id,
            'ticket_type_id' => $this->activeRockEvent->ticketTypes->first()->id,
            'quantity' => 1,
        ]);
        $checkout->assertRedirect(route('tickets.my'));
    }

    public function test_cannot_create_new_event_with_deleted_category_while_recreating_category_name_restores_cleanly(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.taxonomies.category.destroy', $this->rockCategory->id));

        $this->post(route('logout'));
        $this->app['session']->flush();
        $this->actingAs($this->organizer);

        $createPage = $this->get(route('organizer.events.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee('Pop Ballad');
        $createPage->assertDontSee('Rock Fest');

        preg_match('/<select id="category_id".*?<\/select>/s', $createPage->getContent(), $categorySelectMatch);
        $this->assertNotEmpty($categorySelectMatch);
        $this->assertStringContainsString('Pop Ballad', $categorySelectMatch[0]);
        $this->assertStringNotContainsString('value="'.$this->rockCategory->id.'"', $categorySelectMatch[0]);

        $storeRes = $this->post(route('organizer.events.store'), [
            'title' => 'Concert Rock Mới',
            'category_id' => $this->rockCategory->id,
            'venue_id' => $this->venue->id,
            'event_date' => now()->addDays(15)->format('Y-m-d H:i:s'),
            'event_type' => 'standing',
            'description' => 'Mô tả sự kiện mới',
            'poster_file' => UploadedFile::fake()->image('poster.jpg', 800, 600),
            'standing_tickets' => [
                ['name' => 'GA', 'price' => 300000, 'quantity' => 100],
            ],
        ]);

        $storeRes->assertSessionHasErrors('category_id');
        $this->assertDatabaseMissing('events', ['title' => 'Concert Rock Mới']);

        // Admin re-adding the deleted category name restores it without SQL unique collision
        $this->actingAs($this->admin)
            ->post(route('admin.taxonomies.category.store'), ['name' => 'Rock Fest'])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'id' => $this->rockCategory->id,
            'deleted_at' => null,
        ]);
    }

    public function test_admin_can_delete_venue_and_artist_without_affecting_selling_events(): void
    {
        $this->actingAs($this->admin);

        $venueRes = $this->delete(route('admin.taxonomies.venue.destroy', $this->venue->id));
        $venueRes->assertRedirect();
        $venueRes->assertSessionHas('success');

        $artistRes = $this->delete(route('admin.taxonomies.artist.destroy', $this->artist->id));
        $artistRes->assertRedirect();
        $artistRes->assertSessionHas('success');

        $this->assertSoftDeleted('venues', ['id' => $this->venue->id]);
        $this->assertSoftDeleted('artists', ['id' => $this->artist->id]);
        $this->assertDatabaseHas('events', ['id' => $this->activeRockEvent->id]);

        // Existing selling event keeps displaying venue & artist and allows checkout
        $this->actingAs($this->customer);

        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('Nhà Thi Đấu');
        $home->assertSee('Rock Band');

        $detail = $this->get(route('events.show', $this->activeRockEvent->slug));
        $detail->assertStatus(200);
        $detail->assertSee('Nhà Thi Đấu');
        $detail->assertSee('Rock Band');

        $this->post(route('booking.checkout'), [
            'event_id' => $this->activeRockEvent->id,
            'ticket_type_id' => $this->activeRockEvent->ticketTypes->first()->id,
            'quantity' => 1,
        ])->assertRedirect(route('tickets.my'));
    }

    public function test_cannot_create_new_event_with_deleted_venue_or_artist_and_non_admin_cannot_delete(): void
    {
        $activeVenue = Venue::create(['name' => 'SVĐ Mới', 'address' => 'Q7', 'city' => 'TP.HCM']);
        $activeArtist = Artist::create(['name' => 'Ca Sĩ Mới']);

        // Non-admin forbidden
        $this->actingAs($this->organizer)
            ->delete(route('admin.taxonomies.venue.destroy', $this->venue->id))
            ->assertStatus(403);
        $this->actingAs($this->organizer)
            ->delete(route('admin.taxonomies.artist.destroy', $this->artist->id))
            ->assertStatus(403);

        // Admin deletes venue & artist
        $this->actingAs($this->admin);
        $this->delete(route('admin.taxonomies.venue.destroy', $this->venue->id));
        $this->delete(route('admin.taxonomies.artist.destroy', $this->artist->id));

        $this->post(route('logout'));
        $this->app['session']->flush();
        $this->actingAs($this->organizer);

        $createPage = $this->get(route('organizer.events.create'));
        $createPage->assertStatus(200);

        preg_match('/<select id="venue_id".*?<\/select>/s', $createPage->getContent(), $venueSelect);
        $this->assertNotEmpty($venueSelect);
        $this->assertStringContainsString('SVĐ Mới', $venueSelect[0]);
        $this->assertStringNotContainsString('Nhà Thi Đấu', $venueSelect[0]);

        preg_match('/<select id="artist_id".*?<\/select>/s', $createPage->getContent(), $artistSelect);
        $this->assertNotEmpty($artistSelect);
        $this->assertStringContainsString('Ca Sĩ Mới', $artistSelect[0]);
        $this->assertStringNotContainsString('Rock Band', $artistSelect[0]);

        // Submitting deleted venue_id fails validation
        $badVenueRes = $this->post(route('organizer.events.store'), [
            'title' => 'Show Địa Điểm Đã Xóa',
            'category_id' => $this->popCategory->id,
            'venue_id' => $this->venue->id,
            'artist_id' => $activeArtist->id,
            'event_date' => now()->addDays(12)->format('Y-m-d H:i:s'),
            'event_type' => 'standing',
            'description' => 'Mô tả',
            'poster_file' => UploadedFile::fake()->image('poster.jpg', 800, 600),
            'standing_tickets' => [['name' => 'GA', 'price' => 300000, 'quantity' => 50]],
        ]);
        $badVenueRes->assertSessionHasErrors('venue_id');

        // Submitting deleted artist_id fails validation
        $badArtistRes = $this->post(route('organizer.events.store'), [
            'title' => 'Show Nghệ Sĩ Đã Xóa',
            'category_id' => $this->popCategory->id,
            'venue_id' => $activeVenue->id,
            'artist_id' => $this->artist->id,
            'event_date' => now()->addDays(12)->format('Y-m-d H:i:s'),
            'event_type' => 'standing',
            'description' => 'Mô tả',
            'poster_file' => UploadedFile::fake()->image('poster.jpg', 800, 600),
            'standing_tickets' => [['name' => 'GA', 'price' => 300000, 'quantity' => 50]],
        ]);
        $badArtistRes->assertSessionHasErrors('artist_id');
    }
}
