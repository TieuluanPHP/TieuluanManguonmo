<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserAvatarTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $organizer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->customer = User::create([
            'name' => 'customer_avatar',
            'display_name' => 'Khán Giả Avatar',
            'email' => 'customer_avatar@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 2000000,
        ]);

        $this->organizer = User::create([
            'name' => 'organizer_avatar',
            'display_name' => 'BTC Avatar',
            'email' => 'organizer_avatar@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'admin_avatar',
            'display_name' => 'Admin Avatar',
            'email' => 'admin_avatar@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);
    }

    public function test_all_roles_can_upload_and_replace_avatar_with_old_local_file_cleanup(): void
    {
        foreach ([$this->customer, $this->organizer, $this->admin] as $user) {
            $this->actingAs($user);

            $firstAvatar = UploadedFile::fake()->image('avatar1.jpg', 600, 600)->size(800);
            $response1 = $this->put(route('profile.avatar.update'), [
                'avatar_file' => $firstAvatar,
            ]);

            $response1->assertRedirect(route('profile.edit'));
            $response1->assertSessionHas('success');

            $user->refresh();
            $firstPath = $user->avatar;
            $this->assertNotNull($firstPath);
            $this->assertStringStartsWith('users/avatars/', $firstPath);
            Storage::disk('public')->assertExists($firstPath);
            $this->assertEquals(asset('storage/'.$firstPath), $user->avatar_url);

            // Uploading replacement avatar removes the previous local file
            $secondAvatar = UploadedFile::fake()->image('avatar2.png', 500, 500)->size(600);
            $response2 = $this->put(route('profile.avatar.update'), [
                'avatar_file' => $secondAvatar,
            ]);

            $response2->assertRedirect(route('profile.edit'));
            $user->refresh();
            $this->assertNotEquals($firstPath, $user->avatar);
            Storage::disk('public')->assertMissing($firstPath);
            Storage::disk('public')->assertExists($user->avatar);
        }
    }

    public function test_avatar_validation_matches_concert_poster_rules(): void
    {
        $this->actingAs($this->customer);

        // Missing file fails
        $this->put(route('profile.avatar.update'), [])
            ->assertSessionHasErrors('avatar_file');

        // Non-image file fails
        $nonImage = UploadedFile::fake()->create('script.txt', 50, 'text/plain');
        $this->put(route('profile.avatar.update'), ['avatar_file' => $nonImage])
            ->assertSessionHasErrors('avatar_file');

        // Oversized (> 5MB) file fails
        $tooBig = UploadedFile::fake()->image('huge.jpg', 1000, 1000)->size(6000);
        $this->put(route('profile.avatar.update'), ['avatar_file' => $tooBig])
            ->assertSessionHasErrors('avatar_file');
    }

    public function test_user_can_remove_uploaded_avatar_back_to_default(): void
    {
        $this->actingAs($this->customer);

        $file = UploadedFile::fake()->image('avatar.webp', 400, 400);
        $this->put(route('profile.avatar.update'), ['avatar_file' => $file]);

        $this->customer->refresh();
        $storedPath = $this->customer->avatar;
        Storage::disk('public')->assertExists($storedPath);

        $response = $this->delete(route('profile.avatar.destroy'));
        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertNull($this->customer->avatar);
        $this->assertNull($this->customer->avatar_url);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_avatar_url_accessor_supports_external_urls_and_local_paths(): void
    {
        $this->assertNull($this->customer->avatar_url);

        $this->customer->update(['avatar' => 'https://example.com/custom-avatar.jpg']);
        $this->assertEquals('https://example.com/custom-avatar.jpg', $this->customer->avatar_url);

        $this->customer->update(['avatar' => 'users/avatars/sample.png']);
        $this->assertEquals(asset('storage/users/avatars/sample.png'), $this->customer->avatar_url);
    }

    public function test_uploaded_avatar_renders_across_profile_header_reviews_and_admin_views(): void
    {
        $this->actingAs($this->customer);

        $file = UploadedFile::fake()->image('face.jpg', 400, 400);
        $this->put(route('profile.avatar.update'), ['avatar_file' => $file]);
        $this->customer->refresh();
        $avatarUrl = $this->customer->avatar_url;

        // Profile page shows Concert-style upload dropzone, mockup preview, and uploaded avatar
        $profileResponse = $this->get(route('profile.edit'));
        $profileResponse->assertStatus(200);
        $profileResponse->assertSee($avatarUrl);
        $profileResponse->assertSee('Mô Phỏng Hiển Thị Thực Tế');
        $profileResponse->assertSee('Lưu ảnh đại diện');

        // Homepage review & top navbar header show the uploaded avatar
        $category = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        $venue = Venue::create(['name' => 'SVĐ Quốc Gia', 'address' => 'HN', 'city' => 'Hà Nội']);
        $event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'title' => 'Concert Test Avatar',
            'slug' => 'concert-test-avatar',
            'event_date' => now()->addDays(10),
            'event_type' => 'standing',
            'status' => 'approved',
        ]);
        $order = Order::create([
            'user_id' => $this->customer->id,
            'event_id' => $event->id,
            'total_amount' => 500000,
            'status' => 'paid',
        ]);
        Review::create([
            'user_id' => $this->customer->id,
            'order_id' => $order->id,
            'rating' => 5.0,
            'comment' => 'Avatar hiển thị đẹp!',
        ]);
        ContactMessage::create([
            'user_id' => $this->customer->id,
            'name' => $this->customer->shown_name,
            'email' => $this->customer->email,
            'subject' => 'Hỏi về vé',
            'message' => 'Xin hỗ trợ kiểm tra vé.',
            'status' => 'unread',
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee($avatarUrl);

        // Organizer avatar renders on Event detail page & Admin event moderation list
        $this->actingAs($this->organizer);
        $orgAvatarFile = UploadedFile::fake()->image('org_logo.png', 400, 400);
        $this->put(route('profile.avatar.update'), ['avatar_file' => $orgAvatarFile]);
        $this->organizer->refresh();
        $orgAvatarUrl = $this->organizer->avatar_url;

        $this->get(route('events.show', $event->slug))
            ->assertStatus(200)
            ->assertSee($orgAvatarUrl);

        // Admin Users table, Admin Support Inbox & Admin Events table show user/organizer avatars
        $this->actingAs($this->admin);
        $this->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee($avatarUrl);

        $this->get(route('admin.contacts.index'))
            ->assertStatus(200)
            ->assertSee($avatarUrl);

        $this->get(route('admin.events.index'))
            ->assertStatus(200)
            ->assertSee($orgAvatarUrl);
    }

    public function test_deleting_user_cleans_up_local_avatar_file(): void
    {
        $avatarPath = UploadedFile::fake()->image('orphan.jpg', 300, 300)->store('users/avatars', 'public');
        $this->customer->update(['avatar' => $avatarPath]);
        Storage::disk('public')->assertExists($avatarPath);

        $this->actingAs($this->admin);
        $this->delete(route('admin.users.destroy', $this->customer->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $this->customer->id]);
        Storage::disk('public')->assertMissing($avatarPath);
    }
}
