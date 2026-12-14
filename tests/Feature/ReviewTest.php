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

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $otherCustomer;

    private Order $paidOrder;

    private Order $cancelledOrder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'customer1',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 5000000,
        ]);

        $this->otherCustomer = User::create([
            'name' => 'customer2',
            'email' => 'customer2@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 5000000,
        ]);

        $organizer = User::create([
            'name' => 'organizer1',
            'email' => 'organizer@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $category = Category::create(['name' => 'V-Pop', 'slug' => 'v-pop']);
        $venue = Venue::create(['name' => 'SVĐ Mỹ Đình', 'address' => 'Hà Nội', 'city' => 'Hà Nội']);
        $artist = Artist::create(['name' => 'Sơn Tùng M-TP']);

        $event = Event::create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'artist_id' => $artist->id,
            'title' => 'Sky Tour Live',
            'slug' => 'sky-tour-live',
            'description' => 'Mô tả',
            'poster_image' => 'https://example.com/poster.jpg',
            'event_date' => now()->addDays(5),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);

        $this->paidOrder = Order::create([
            'user_id' => $this->customer->id,
            'event_id' => $event->id,
            'total_amount' => 500000,
            'status' => 'paid',
        ]);

        $this->cancelledOrder = Order::create([
            'user_id' => $this->customer->id,
            'event_id' => $event->id,
            'total_amount' => 500000,
            'status' => 'cancelled',
        ]);
    }

    public function test_customer_can_submit_review_with_half_star_rating(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post(route('reviews.store'), [
            'order_id' => $this->paidOrder->id,
            'rating' => 4.5,
            'comment' => 'Dịch vụ mua vé rất mượt mà, chọn vé nhanh!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->customer->id,
            'order_id' => $this->paidOrder->id,
            'rating' => 4.5,
            'comment' => 'Dịch vụ mua vé rất mượt mà, chọn vé nhanh!',
        ]);
    }

    public function test_customer_cannot_review_another_users_order(): void
    {
        $this->actingAs($this->otherCustomer);

        $response = $this->post(route('reviews.store'), [
            'order_id' => $this->paidOrder->id,
            'rating' => 5.0,
            'comment' => 'Hacker comment',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('reviews', [
            'order_id' => $this->paidOrder->id,
        ]);
    }

    public function test_customer_cannot_review_cancelled_order(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post(route('reviews.store'), [
            'order_id' => $this->cancelledOrder->id,
            'rating' => 5.0,
            'comment' => 'Đơn đã hủy sao review được',
        ]);

        $response->assertStatus(400);
        $this->assertDatabaseMissing('reviews', [
            'order_id' => $this->cancelledOrder->id,
        ]);
    }

    public function test_customer_cannot_review_same_order_twice(): void
    {
        $this->actingAs($this->customer);

        Review::create([
            'user_id' => $this->customer->id,
            'order_id' => $this->paidOrder->id,
            'rating' => 5.0,
            'comment' => 'Lần 1',
        ]);

        $response = $this->post(route('reviews.store'), [
            'order_id' => $this->paidOrder->id,
            'rating' => 4.0,
            'comment' => 'Lần 2',
        ]);

        $response->assertStatus(400);
        $this->assertEquals(1, Review::where('order_id', $this->paidOrder->id)->count());
    }

    public function test_rating_must_be_between_1_and_5_with_half_step(): void
    {
        $this->actingAs($this->customer);

        // Invalid: 3.2 is not in 0.5 increments
        $response = $this->post(route('reviews.store'), [
            'order_id' => $this->paidOrder->id,
            'rating' => 3.2,
        ]);
        $response->assertSessionHasErrors('rating');

        // Invalid: 5.5 exceeds 5.0
        $response2 = $this->post(route('reviews.store'), [
            'order_id' => $this->paidOrder->id,
            'rating' => 5.5,
        ]);
        $response2->assertSessionHasErrors('rating');

        // Invalid: 0.5 is less than 1.0
        $response3 = $this->post(route('reviews.store'), [
            'order_id' => $this->paidOrder->id,
            'rating' => 0.5,
        ]);
        $response3->assertSessionHasErrors('rating');
    }

    public function test_homepage_displays_average_rating_and_review_count(): void
    {
        Review::create([
            'user_id' => $this->customer->id,
            'order_id' => $this->paidOrder->id,
            'rating' => 4.5,
            'comment' => 'Tuyệt vời',
        ]);

        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('4.5');
    }

    public function test_customer_can_submit_whole_number_string_ratings_from_html_form_and_review_button_closes(): void
    {
        $ticketType = TicketType::create([
            'event_id' => $this->paidOrder->event_id,
            'name' => 'GA Standard',
            'price' => 500000,
            'total_quantity' => 100,
            'remaining_quantity' => 99,
        ]);

        Ticket::create([
            'order_id' => $this->paidOrder->id,
            'user_id' => $this->customer->id,
            'ticket_type_id' => $ticketType->id,
            'ticket_code' => 'MGT-REVIEW-50',
            'price' => 500000,
            'status' => 'valid',
        ]);

        $beforePage = $this->actingAs($this->customer)->get(route('tickets.my'));
        $beforePage->assertStatus(200);
        $beforePage->assertSee('Đánh giá đơn hàng');

        $response = $this->actingAs($this->customer)
            ->from(route('tickets.my'))
            ->post(route('reviews.store'), [
                'order_id' => $this->paidOrder->id,
                'rating' => '5.0',
                'comment' => 'Mua vé rất nhanh gọn',
            ]);

        $response->assertRedirect(route('tickets.my'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reviews', [
            'order_id' => $this->paidOrder->id,
            'user_id' => $this->customer->id,
            'rating' => 5.0,
        ]);

        $afterPage = $this->actingAs($this->customer)->get(route('tickets.my'));
        $afterPage->assertStatus(200);
        $afterPage->assertDontSee('Đánh giá đơn hàng');
        $afterPage->assertSee('5.0 / 5.0');
        $afterPage->assertSee('Đã đánh giá');

        foreach (['1.0', '2.0', '3.0', '4.0'] as $wholeRating) {
            $order = Order::create([
                'user_id' => $this->otherCustomer->id,
                'event_id' => $this->paidOrder->event_id,
                'total_amount' => 500000,
                'status' => 'paid',
            ]);

            $otherResponse = $this->actingAs($this->otherCustomer)
                ->post(route('reviews.store'), [
                    'order_id' => $order->id,
                    'rating' => $wholeRating,
                ]);

            $otherResponse->assertSessionHasNoErrors();
            $this->assertDatabaseHas('reviews', [
                'order_id' => $order->id,
                'rating' => (float) $wholeRating,
            ]);
        }
    }
}
