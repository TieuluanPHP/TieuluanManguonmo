<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $organizer;

    private User $admin;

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

        $this->admin = User::create([
            'name' => 'admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);
    }

    public function test_all_three_roles_can_view_profile_with_readonly_login_name(): void
    {
        foreach ([$this->customer, $this->organizer, $this->admin] as $user) {
            $this->actingAs($user);

            $response = $this->get(route('profile.edit'));
            $response->assertStatus(200);
            $response->assertSee($user->name);
            $response->assertSee('Tên đăng nhập');
            $response->assertSee('Lưu tên hiển thị');
            $response->assertSee('Lưu mật khẩu');
        }
    }

    public function test_user_can_update_display_name_without_changing_login_name_and_duplicates_allowed(): void
    {
        $this->actingAs($this->customer);

        $response = $this->put(route('profile.display-name.update'), [
            'name' => 'hacked_login_name',
            'display_name' => 'Khán Giả Nhiệt Tình',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertEquals('customer1', $this->customer->name);
        $this->assertEquals('Khán Giả Nhiệt Tình', $this->customer->display_name);

        // Another user can set the exact same display_name
        $this->actingAs($this->organizer);
        $response2 = $this->put(route('profile.display-name.update'), [
            'display_name' => 'Khán Giả Nhiệt Tình',
        ]);
        $response2->assertRedirect(route('profile.edit'));
        $response2->assertSessionHas('success');

        $this->organizer->refresh();
        $this->assertEquals('Khán Giả Nhiệt Tình', $this->organizer->display_name);
    }

    public function test_user_can_change_password_only_with_valid_current_password(): void
    {
        $this->actingAs($this->customer);

        // Wrong current password fails
        $badResponse = $this->put(route('profile.password.update'), [
            'current_password' => 'wrongpass',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);
        $badResponse->assertSessionHasErrors('current_password');
        $this->customer->refresh();
        $this->assertTrue(Hash::check('password123', $this->customer->password));

        // Valid current password succeeds
        $goodResponse = $this->put(route('profile.password.update'), [
            'current_password' => 'password123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);
        $goodResponse->assertRedirect(route('profile.edit'));
        $goodResponse->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertTrue(Hash::check('newpass123', $this->customer->password));
    }

    public function test_display_name_is_used_in_header_reviews_tickets_and_booking_while_login_uses_username(): void
    {
        $this->customer->update(['display_name' => 'Minh Quân VIP']);

        $category = Category::create(['name' => 'V-Pop', 'slug' => 'v-pop']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Sơn Tùng M-TP']);

        $event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Sky Tour Live',
            'slug' => 'sky-tour-live',
            'event_date' => now()->addDays(5),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $ticketType = TicketType::create([
            'event_id' => $event->id,
            'name' => 'VIP',
            'zone_code' => 'VIP',
            'price' => 1000000,
            'total_quantity' => 50,
            'remaining_quantity' => 50,
        ]);

        $order = Order::create([
            'user_id' => $this->customer->id,
            'event_id' => $event->id,
            'total_amount' => 1000000,
            'status' => 'paid',
        ]);

        Ticket::create([
            'order_id' => $order->id,
            'user_id' => $this->customer->id,
            'ticket_type_id' => $ticketType->id,
            'ticket_code' => 'TEST-1234',
            'price' => 1000000,
            'status' => 'valid',
        ]);

        Review::create([
            'user_id' => $this->customer->id,
            'order_id' => $order->id,
            'rating' => 5.0,
            'comment' => 'Đặt vé siêu mượt!',
        ]);

        $this->actingAs($this->customer);

        // Homepage review & header show display_name instead of login username
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Minh Quân VIP');

        // Tickets page shows display_name
        $ticketsResponse = $this->get(route('tickets.my'));
        $ticketsResponse->assertStatus(200);
        $ticketsResponse->assertSee('Minh Quân VIP');

        // Event detail booking modal shows display_name
        $detailResponse = $this->get(route('events.show', $event->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Minh Quân VIP');

        // Login only accepts username 'customer1', NOT display_name 'Minh Quân VIP'
        $this->post(route('logout'));

        $failLogin = $this->post(route('login.post'), [
            'name' => 'Minh Quân VIP',
            'password' => 'password123',
        ]);
        $failLogin->assertSessionHasErrors('name');
        $this->assertGuest();

        $okLogin = $this->post(route('login.post'), [
            'name' => 'customer1',
            'password' => 'password123',
        ]);
        $okLogin->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($this->customer);
    }
}
