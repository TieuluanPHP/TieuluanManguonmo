<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Discount;
use App\Models\Event;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoEventsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_database_seed_creates_working_demo_environment(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Demo accounts exist across all 3 roles with default password & 6-digit recovery PIN
        foreach (['admin', 'organizer1', 'organizer5', 'customer1', 'customer2', 'customer6'] as $username) {
            $user = User::where('name', $username)->first();
            $this->assertNotNull($user, "Missing seeded user {$username}");
            $this->assertTrue(Hash::check('password123', $user->password));
            $this->assertTrue($user->hasRecoveryPin(), "Missing recovery PIN for {$username}");
            $this->assertTrue(Hash::check('123456', (string) $user->recovery_pin));
            $this->assertEquals('password123', $user->getRecoverablePlainPassword());
        }

        // Universal & concert vouchers exist and TEST2..TEST10 work for any customer on any concert
        $this->assertNotNull(Discount::where('code', 'TEST')->first());
        $this->assertNotNull(Discount::where('code', 'MEGATIX20')->first());

        $anyCustomer = User::where('name', 'customer2')->firstOrFail();
        $otherOrgEvent = Event::where('slug', 'son-tung-mtp-sky-symphony-gala')->firstOrFail();
        $this->actingAs($anyCustomer);

        for ($i = 2; $i <= 10; $i++) {
            $code = "TEST{$i}";
            $discount = Discount::where('code', $code)->first();
            $this->assertNotNull($discount, "Missing showcase discount {$code}");
            $this->assertTrue($discount->isGlobal());
            $this->assertTrue($discount->is_active);
            $this->assertEquals(20, $discount->discount_percent);

            $this->postJson(route('api.booking.check-discount'), [
                'event_id' => $otherOrgEvent->id,
                'discount_code' => $code,
                'quantity' => 1,
                'original_amount' => 1000000,
            ])->assertStatus(200)->assertJson([
                'valid' => true,
                'code' => $code,
                'discount_percent' => 20,
                'final_amount' => 800000,
            ]);
        }
        $this->assertGreaterThanOrEqual(10, Event::count());
        $this->assertGreaterThanOrEqual(5, Review::count());

        // All 15 artists and 23 seeded concerts map to existing local artist portraits and *cc concert posters
        $catalog = DemoEventsSeeder::artistCatalog();
        $this->assertCount(15, $catalog);

        foreach ($catalog as $info) {
            $artist = Artist::where('name', $info['name'])->first();
            $this->assertNotNull($artist, "Missing seeded artist {$info['name']}");
            $this->assertEquals($info['image'], $artist->image);
            $this->assertFileExists(storage_path('app/public/'.$artist->image));
            $this->assertEquals(asset('storage/'.$info['image']), $artist->image_url);
            $this->assertFileExists(storage_path('app/public/'.$info['concert_poster']));
        }

        foreach (DemoEventsSeeder::eventArtistMapping() as $slug => $artistKey) {
            $event = Event::with('artist')->where('slug', $slug)->first();
            $this->assertNotNull($event, "Missing seeded event {$slug}");
            $this->assertEquals($catalog[$artistKey]['name'], $event->artist?->name);
            $this->assertEquals($catalog[$artistKey]['concert_poster'], $event->poster_image);
            $this->assertFileExists(storage_path('app/public/'.$event->poster_image));
            $this->assertEquals(asset('storage/'.$catalog[$artistKey]['concert_poster']), $event->poster_url);
        }

        $this->post(route('logout'));

        // Core pages render cleanly after seeding
        $this->get(route('home'))->assertStatus(200);
        $this->get(route('login'))->assertStatus(200);
        $this->get(route('register'))->assertStatus(200);
        $this->get(route('password.forgot'))->assertStatus(200);
    }
}
