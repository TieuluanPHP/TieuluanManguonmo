<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\DemoEventsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminEventSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $org1;

    private User $org2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);

        $this->org1 = User::create([
            'name' => 'organizer1',
            'display_name' => 'Mega Stage',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);
        OrganizerProfile::create([
            'user_id' => $this->org1->id,
            'company_name' => 'Mega Stage Entertainment',
            'phone' => '0911111111',
            'status' => 'approved',
        ]);

        $this->org2 = User::create([
            'name' => 'organizer2',
            'display_name' => 'Saigon Beat',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);
        OrganizerProfile::create([
            'user_id' => $this->org2->id,
            'company_name' => 'Saigon Beat Production',
            'phone' => '0922222222',
            'status' => 'approved',
        ]);

        $cat = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'HN', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Ca sĩ Demo']);

        Event::create([
            'organizer_id' => $this->org1->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Concert Ánh Trăng',
            'slug' => 'concert-anh-trang',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'pending',
        ]);

        Event::create([
            'organizer_id' => $this->org2->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Sóng Nhạc Sài Gòn',
            'slug' => 'song-nhac-sai-gon',
            'event_date' => now()->addDays(12),
            'event_type' => 'seated',
            'status' => 'approved',
        ]);
    }

    public function test_admin_can_search_events_by_event_title_and_status(): void
    {
        $this->actingAs($this->admin);

        $res = $this->get(route('admin.events.index', ['search' => 'Ánh Trăng']));
        $res->assertStatus(200);
        $res->assertSee('Concert Ánh Trăng');
        $res->assertDontSee('Sóng Nhạc Sài Gòn');

        // Combine status and search
        $resCombined = $this->get(route('admin.events.index', ['status' => 'approved', 'search' => 'Ánh Trăng']));
        $resCombined->assertStatus(200);
        $resCombined->assertDontSee('Concert Ánh Trăng');
    }

    public function test_admin_can_search_events_by_organizer_name_or_company(): void
    {
        $this->actingAs($this->admin);

        $resByUsername = $this->get(route('admin.events.index', ['search' => 'organizer2']));
        $resByUsername->assertStatus(200);
        $resByUsername->assertSee('Sóng Nhạc Sài Gòn');
        $resByUsername->assertDontSee('Concert Ánh Trăng');

        $resByCompany = $this->get(route('admin.events.index', ['search' => 'Mega Stage']));
        $resByCompany->assertStatus(200);
        $resByCompany->assertSee('Concert Ánh Trăng');
        $resByCompany->assertDontSee('Sóng Nhạc Sài Gòn');
    }

    public function test_demo_events_seeder_creates_organizer_two_through_five_and_distributes_events(): void
    {
        $this->seed(DemoEventsSeeder::class);

        foreach (['organizer1', 'organizer2', 'organizer3', 'organizer4', 'organizer5'] as $orgName) {
            $org = User::where('name', $orgName)->where('role', 'organizer')->first();
            $this->assertNotNull($org, "Missing {$orgName}");
            $this->assertTrue(Hash::check('password123', $org->password));
            $this->assertNotNull($org->organizerProfile);
            $this->assertEquals('approved', $org->organizerProfile->status);
            $this->assertGreaterThan(0, $org->events()->count(), "{$orgName} should own events");
        }

        foreach (Event::all() as $event) {
            $this->assertStringNotContainsString('(Sắp Đóng Cổng)', $event->title);
            $this->assertStringNotContainsString('(Đã Cháy Vé)', $event->title);
            $this->assertStringNotContainsString('(Chờ Duyệt)', $event->title);
            $this->assertStringNotContainsString('(Đã Kết Thúc)', $event->title);
            $this->assertStringNotContainsString('(Đã Hủy', $event->title);
        }
    }

    public function test_admin_can_filter_events_by_category_and_status_and_deleted_category_concerts_remain_visible(): void
    {
        $rockCat = Category::create(['name' => 'Rock Metal', 'slug' => 'rock-metal']);
        $venue = Venue::first();
        $artist = Artist::first();

        $rockEvent = Event::create([
            'organizer_id' => $this->org1->id,
            'category_id' => $rockCat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Đêm Nhạc Rock Huyền Thoại',
            'slug' => 'dem-nhac-rock-huyen-thoai',
            'event_date' => now()->addDays(15),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin);

        // Filter by category_id
        $byCat = $this->get(route('admin.events.index', ['category_id' => $rockCat->id]));
        $byCat->assertStatus(200);
        $byCat->assertSee('Đêm Nhạc Rock Huyền Thoại');
        $byCat->assertDontSee('Sóng Nhạc Sài Gòn');
        $byCat->assertDontSee('Concert Ánh Trăng');

        // Combine category_id + status (and verify duplicate status dropdown is removed)
        $byCatPending = $this->get(route('admin.events.index', [
            'category_id' => $rockCat->id,
            'status' => 'pending',
        ]));
        $byCatPending->assertStatus(200);
        $byCatPending->assertDontSee('Đêm Nhạc Rock Huyền Thoại');
        $byCatPending->assertDontSee('id="status"', false);
        $byCatPending->assertSee('type="hidden" name="status" value="pending"', false);

        // Delete Rock category -> existing concert remains unaffected & filterable in Admin
        $this->delete(route('admin.taxonomies.category.destroy', $rockCat->id))
            ->assertSessionHas('success');

        $this->app['session']->flush();

        $afterDelete = $this->get(route('admin.events.index', ['category_id' => $rockCat->id]));
        $afterDelete->assertStatus(200);
        $afterDelete->assertSee('Đêm Nhạc Rock Huyền Thoại');
        $afterDelete->assertSee('Rock Metal');
        $afterDelete->assertSee('Đã ngừng tạo mới');

        $this->assertDatabaseHas('events', ['id' => $rockEvent->id]);
    }
}
