<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUiAndGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $organizer;

    private User $customer;

    private Event $event;

    private TicketType $ticketType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'admin',
            'email' => 'admin@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 10000000,
        ]);

        $this->organizer = User::create([
            'name' => 'organizer1',
            'email' => 'organizer@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'email' => 'customer@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 5000000,
        ]);

        $category = Category::create(['name' => 'Pop Music', 'slug' => 'pop-music']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Sơn Tùng M-TP']);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Concert Rực Rỡ 2026',
            'slug' => 'concert-ruc-ro-2026',
            'description' => 'Mô tả sự kiện',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $this->ticketType = TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'GA Standard',
            'zone_code' => 'GA',
            'price' => 500000,
            'total_quantity' => 100,
            'remaining_quantity' => 100,
        ]);
    }

    public function test_admin_does_not_see_tickets_wallet_or_buy_buttons_on_homepage_and_event_detail(): void
    {
        $this->actingAs($this->admin);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('Vé của tôi');
        $homeResponse->assertDontSee('Ví nạp tiền');
        $homeResponse->assertDontSee('Số dư ví:');
        $homeResponse->assertDontSee('Mua Vé Ngay Bây Giờ');
        $homeResponse->assertDontSee('Xem & Đặt vé');
        $homeResponse->assertSee('Đổi sự kiện nổi bật');
        $homeResponse->assertSee('Xem chi tiết');

        $detailResponse = $this->get(route('events.show', $this->event->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertDontSee('Mua Vé Đứng Ngay');
        $detailResponse->assertDontSee('Chọn Ghế & Mua Vé Ngay');
        $detailResponse->assertDontSee('Số dư ví của bạn:');
        $detailResponse->assertDontSee('id="bookingModal"', false);
        $detailResponse->assertSee('Quản trị viên');
    }

    public function test_customer_still_sees_tickets_wallet_and_buy_buttons(): void
    {
        $this->actingAs($this->customer);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Vé của tôi');
        $homeResponse->assertSee('Ví nạp tiền');
        $homeResponse->assertSee('Mua Vé Ngay Bây Giờ');
        $homeResponse->assertSee('Xem & Đặt vé');
        $homeResponse->assertDontSee('Đổi sự kiện nổi bật');

        $detailResponse = $this->get(route('events.show', $this->event->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Mua Vé Đứng Ngay');
        $detailResponse->assertSee('id="bookingModal"', false);
    }

    public function test_admin_accessing_wallet_my_tickets_or_checkout_directly_sees_funny_guard_message(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('wallet.index'))
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');

        $this->post(route('wallet.deposit'), ['amount' => 100000])
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');

        $this->get(route('tickets.my'))
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');

        $this->post(route('booking.checkout'), [
            'event_id' => $this->event->id,
            'ticket_type_id' => $this->ticketType->id,
            'quantity' => 1,
        ])
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');
    }

    public function test_organizer_does_not_see_tickets_wallet_or_buy_buttons_on_homepage_and_event_detail(): void
    {
        $this->actingAs($this->organizer);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('Vé của tôi');
        $homeResponse->assertDontSee('Ví nạp tiền');
        $homeResponse->assertDontSee('Ví & Nạp tiền');
        $homeResponse->assertDontSee('Số dư ví:');
        $homeResponse->assertDontSee('Mua Vé Ngay Bây Giờ');
        $homeResponse->assertDontSee('Xem & Đặt vé');
        $homeResponse->assertSee('Xem chi tiết');
        $homeResponse->assertSee('Ban tổ chức');

        $detailResponse = $this->get(route('events.show', $this->event->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertDontSee('Mua Vé Đứng Ngay');
        $detailResponse->assertDontSee('Chọn Ghế & Mua Vé Ngay');
        $detailResponse->assertDontSee('Số dư ví của bạn:');
        $detailResponse->assertDontSee('id="bookingModal"', false);
        $detailResponse->assertSee('Chế độ Ban tổ chức');
    }

    public function test_organizer_accessing_wallet_my_tickets_or_checkout_directly_is_forbidden(): void
    {
        $this->actingAs($this->organizer);

        $this->get(route('wallet.index'))
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');

        $this->post(route('wallet.deposit'), ['amount' => 100000])
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');

        $this->get(route('tickets.my'))
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');

        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'TEST',
            'quantity' => 1,
            'original_amount' => 500000,
        ])->assertStatus(403);

        $this->post(route('booking.checkout'), [
            'event_id' => $this->event->id,
            'ticket_type_id' => $this->ticketType->id,
            'quantity' => 1,
        ])
            ->assertStatus(403)
            ->assertSee('Anh tính làm gì');
    }
}
