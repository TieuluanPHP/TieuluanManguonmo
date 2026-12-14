<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DiscountPreviewTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $admin;

    private User $organizer;

    private User $otherOrganizer;

    private Event $event;

    private Event $otherEvent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'customer1',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 5000000,
        ]);

        $this->admin = User::create([
            'name' => 'admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);

        $this->organizer = User::create([
            'name' => 'organizer1',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $this->otherOrganizer = User::create([
            'name' => 'organizer2',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $cat = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'HN', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Ca sĩ Demo']);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Discount Preview Concert',
            'slug' => 'discount-preview-concert',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'GA',
            'price' => 1000000,
            'total_quantity' => 50,
            'remaining_quantity' => 50,
        ]);

        $this->otherEvent = Event::create([
            'organizer_id' => $this->otherOrganizer->id,
            'category_id' => $cat->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Other Org Concert',
            'slug' => 'other-org-concert',
            'event_date' => now()->addDays(12),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
    }

    public function test_valid_sponsor_discount_preview_returns_discounted_amounts(): void
    {
        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => null,
            'code' => 'SPONSOR20',
            'discount_percent' => 20,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        $response = $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'sponsor20',
            'quantity' => 2,
            'original_amount' => 2000000,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'valid' => true,
                'code' => 'SPONSOR20',
                'discount_percent' => 20,
                'discount_type' => 'sponsor',
                'discount_amount' => 400000,
                'final_amount' => 1600000,
            ]);
    }

    public function test_min_tickets_discount_preview_checks_quantity(): void
    {
        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => $this->event->id,
            'code' => 'DUO15',
            'discount_percent' => 15,
            'discount_type' => 'min_tickets',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        // Quantity 1 rejected
        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'DUO15',
            'quantity' => 1,
            'original_amount' => 1000000,
        ])->assertStatus(422)
            ->assertJson(['valid' => false]);

        // Quantity 2 accepted
        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'DUO15',
            'quantity' => 2,
            'original_amount' => 2000000,
        ])->assertStatus(200)
            ->assertJson([
                'valid' => true,
                'discount_amount' => 300000,
                'final_amount' => 1700000,
            ]);
    }

    public function test_discount_preview_rejects_already_used_and_wrong_organizer_codes(): void
    {
        $usedDiscount = Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => null,
            'code' => 'ONCE10',
            'discount_percent' => 10,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $this->customer->id,
            'event_id' => $this->event->id,
            'total_amount' => 900000,
            'status' => 'paid',
        ]);

        DiscountUsage::create([
            'discount_id' => $usedDiscount->id,
            'user_id' => $this->customer->id,
            'order_id' => $order->id,
            'discount_amount' => 100000,
        ]);

        Discount::create([
            'organizer_id' => $this->otherOrganizer->id,
            'event_id' => $this->otherEvent->id,
            'code' => 'OTHER50',
            'discount_percent' => 50,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer);

        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'ONCE10',
            'quantity' => 1,
            'original_amount' => 1000000,
        ])->assertStatus(422)->assertJson(['valid' => false]);

        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'OTHER50',
            'quantity' => 1,
            'original_amount' => 1000000,
        ])->assertStatus(422)->assertJson(['valid' => false]);
    }

    public function test_admin_is_blocked_from_check_discount_endpoint_and_ui_has_check_button(): void
    {
        Discount::create([
            'organizer_id' => $this->organizer->id,
            'event_id' => null,
            'code' => 'ORGCODE20',
            'discount_percent' => 20,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);
        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'TEST',
        ])->assertStatus(403);

        $this->actingAs($this->customer);
        $page = $this->get(route('events.show', $this->event->slug));
        $page->assertStatus(200);
        $page->assertSee('id="btnCheckDiscount"', false);
        $page->assertSee('id="discountRow"', false);
        $page->assertSee('Kiểm tra');
        $page->assertSee('Ban tổ chức:');
        // Customers must find/enter voucher codes themselves without UI hints
        $page->assertDontSee('ORGCODE20');
    }

    public function test_global_test_discount_applies_to_concerts_from_any_organizer(): void
    {
        Discount::create([
            'organizer_id' => $this->admin->id,
            'event_id' => null,
            'code' => 'TEST',
            'discount_percent' => 20,
            'discount_type' => 'sponsor',
            'is_active' => true,
        ]);

        TicketType::create([
            'event_id' => $this->otherEvent->id,
            'name' => 'GA Other',
            'price' => 1000000,
            'total_quantity' => 50,
            'remaining_quantity' => 50,
        ]);

        $this->actingAs($this->customer);

        // Works on organizer1's concert
        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->event->id,
            'discount_code' => 'test',
            'quantity' => 1,
            'original_amount' => 1000000,
        ])->assertStatus(200)->assertJson([
            'valid' => true,
            'code' => 'TEST',
            'discount_percent' => 20,
            'final_amount' => 800000,
        ]);

        // Also works on organizer2's concert and completes checkout
        $this->postJson(route('api.booking.check-discount'), [
            'event_id' => $this->otherEvent->id,
            'discount_code' => 'TEST',
            'quantity' => 1,
            'original_amount' => 1000000,
        ])->assertStatus(200)->assertJson([
            'valid' => true,
            'code' => 'TEST',
            'discount_percent' => 20,
            'final_amount' => 800000,
        ]);

        $ticketType = TicketType::where('event_id', $this->otherEvent->id)->first();
        $checkout = $this->post(route('booking.checkout'), [
            'event_id' => $this->otherEvent->id,
            'ticket_type_id' => $ticketType->id,
            'quantity' => 1,
            'discount_code' => 'test',
        ]);
        $checkout->assertRedirect(route('tickets.my'));
        $this->assertEquals(4200000, (float) $this->customer->fresh()->balance);
    }
}
