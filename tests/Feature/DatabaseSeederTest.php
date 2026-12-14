<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\Event;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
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

        // Universal & concert vouchers exist
        $this->assertNotNull(Discount::where('code', 'TEST')->first());
        $this->assertNotNull(Discount::where('code', 'MEGATIX20')->first());
        $this->assertGreaterThanOrEqual(10, Event::count());
        $this->assertGreaterThanOrEqual(5, Review::count());

        // Core pages render cleanly after seeding
        $this->get(route('home'))->assertStatus(200);
        $this->get(route('login'))->assertStatus(200);
        $this->get(route('register'))->assertStatus(200);
        $this->get(route('password.forgot'))->assertStatus(200);
    }
}
