<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private User $organizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'admin',
            'display_name' => 'Quản trị viên',
            'email' => 'admin@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'display_name' => 'Nguyễn Minh Anh',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 2500000,
        ]);

        $this->organizer = User::create([
            'name' => 'organizer1',
            'display_name' => 'Mega Sound Live',
            'email' => 'organizer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);
    }

    public function test_non_admin_cannot_access_admin_user_management(): void
    {
        $this->actingAs($this->customer)
            ->get(route('admin.users.index'))
            ->assertStatus(403);

        $this->actingAs($this->organizer)
            ->get(route('admin.users.index'))
            ->assertStatus(403);
    }

    public function test_admin_can_view_search_and_filter_users_by_role(): void
    {
        $this->actingAs($this->admin);

        $index = $this->get(route('admin.users.index'));
        $index->assertStatus(200);
        $index->assertSee('Nguyễn Minh Anh');
        $index->assertSee('Mega Sound Live');

        $searchRes = $this->get(route('admin.users.index', ['search' => 'Minh Anh']));
        $searchRes->assertStatus(200);
        $searchRes->assertSee('customer1');
        $searchRes->assertDontSee('organizer1');

        $roleRes = $this->get(route('admin.users.index', ['role' => 'organizer']));
        $roleRes->assertStatus(200);
        $roleRes->assertSee('organizer1');
        $roleRes->assertDontSee('customer1');
    }

    public function test_admin_can_change_user_role_and_auto_create_organizer_profile(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.users.role', $this->customer->id), [
            'role' => 'organizer',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertEquals('organizer', $this->customer->role);
        $this->assertDatabaseHas('organizer_profiles', [
            'user_id' => $this->customer->id,
            'status' => 'approved',
        ]);
    }

    public function test_admin_can_lock_and_unlock_user_and_locked_user_cannot_login(): void
    {
        $this->actingAs($this->admin);

        $lockResponse = $this->post(route('admin.users.toggle-status', $this->customer->id));
        $lockResponse->assertRedirect();

        $this->customer->refresh();
        $this->assertFalse($this->customer->is_active);

        $this->post(route('logout'));

        $loginAttempt = $this->post(route('login.post'), [
            'name' => 'customer1',
            'password' => 'password123',
        ]);
        $loginAttempt->assertSessionHasErrors('name');
        $this->assertGuest();

        $this->actingAs($this->admin);
        $this->post(route('admin.users.toggle-status', $this->customer->id));
        $this->customer->refresh();
        $this->assertTrue($this->customer->is_active);
    }

    public function test_admin_cannot_modify_or_delete_own_account(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.users.role', $this->admin->id), ['role' => 'customer'])
            ->assertSessionHas('error');

        $this->post(route('admin.users.toggle-status', $this->admin->id))
            ->assertSessionHas('error');

        $this->delete(route('admin.users.destroy', $this->admin->id))
            ->assertSessionHas('error');

        $this->admin->refresh();
        $this->assertEquals('admin', $this->admin->role);
        $this->assertTrue($this->admin->is_active);
    }

    public function test_admin_can_delete_idle_user_but_cannot_delete_user_with_orders_or_events(): void
    {
        $idleUser = User::create([
            'name' => 'idle_user',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        $cat = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        $venue = Venue::create(['name' => 'SVĐ', 'address' => 'HN', 'city' => 'HN']);
        $artist = Artist::create(['name' => 'Artist']);

        $event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Live Concert',
            'slug' => 'live-concert',
            'description' => 'Desc',
            'event_date' => now()->addDays(5),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        Order::create([
            'user_id' => $this->customer->id,
            'event_id' => $event->id,
            'total_amount' => 500000,
            'status' => 'paid',
        ]);

        $this->actingAs($this->admin);

        $this->delete(route('admin.users.destroy', $idleUser->id))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $idleUser->id]);

        $this->delete(route('admin.users.destroy', $this->customer->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->customer->id]);

        $this->delete(route('admin.users.destroy', $this->organizer->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->organizer->id]);
    }

    public function test_admin_can_view_synced_user_passwords_and_legacy_fallback_in_user_management(): void
    {
        $syncedUser = User::create([
            'name' => 'synced_customer',
            'display_name' => 'Khách Đã Đồng Bộ',
            'password' => Hash::make('MyAdminSeePass99'),
            'recoverable_password_encrypted' => Crypt::encryptString('MyAdminSeePass99'),
            'role' => 'customer',
            'balance' => 100000,
        ]);

        // customer1 from setUp has no recoverable_password_encrypted
        $this->actingAs($this->admin);

        $response = $this->get(route('admin.users.index'));
        $response->assertStatus(200);
        $response->assertSee('Mật khẩu');
        $response->assertSee($syncedUser->name);
        $response->assertSee('MyAdminSeePass99');
        $response->assertSee('Chưa đồng bộ');

        // Ensure non-admins never get access to user password listing
        $this->actingAs($syncedUser)
            ->get(route('admin.users.index'))
            ->assertStatus(403);
    }
}
