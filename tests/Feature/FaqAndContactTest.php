<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaqAndContactTest extends TestCase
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
            'email' => 'admin@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);

        $this->customer = User::create([
            'name' => 'customer1',
            'email' => 'customer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        $this->organizer = User::create([
            'name' => 'organizer1',
            'email' => 'organizer1@megatix.local',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
            'balance' => 0,
        ]);
    }

    public function test_guest_cannot_see_faq_or_access_support_routes(): void
    {
        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertDontSee('Hỏi đáp & Hỗ trợ');
        $home->assertDontSee('Hỗ Trợ Khách Hàng');
        $home->assertDontSee(route('faq.index'));

        $this->get(route('faq.index'))->assertRedirect(route('login'));

        $this->post(route('faq.contact.store'), [
            'name' => 'Khách Vãng Lai',
            'email' => 'guest@example.com',
            'subject' => 'Hỏi về việc thanh toán ví',
            'message' => 'Làm sao để nạp tiền vào ví Megatix?',
        ])->assertRedirect(route('login'));

        $this->assertEquals(0, ContactMessage::count());
    }

    public function test_authenticated_user_sees_faq_tab_on_right_not_next_to_logo_and_loads_page(): void
    {
        $this->actingAs($this->customer);

        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('Hỏi đáp & Hỗ trợ');

        // FAQ link must NOT sit inside left <nav> next to Logo anymore
        preg_match('/<nav\b[^>]*>(.*?)<\/nav>/s', $home->getContent(), $leftNavMatch);
        $this->assertNotEmpty($leftNavMatch);
        $this->assertStringNotContainsString(route('faq.index'), $leftNavMatch[0]);

        $response = $this->get(route('faq.index'));
        $response->assertStatus(200);
        $response->assertSee('Câu Hỏi Thường Gặp');

        // Organizer also sees the right-side Hỏi đáp & Hỗ trợ tab
        $this->actingAs($this->organizer)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Hỏi đáp & Hỗ trợ');
    }

    public function test_authenticated_customer_submits_contact_with_auto_linked_user_id(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post(route('faq.contact.store'), [
            'name' => $this->customer->name,
            'email' => $this->customer->email,
            'subject' => 'Yêu cầu hỗ trợ mã vé',
            'message' => 'Tôi mua vé nhưng chưa thấy mã vé hiện trong tài khoản.',
        ]);

        $response->assertRedirect(route('faq.index'));
        $this->assertDatabaseHas('contact_messages', [
            'user_id' => $this->customer->id,
            'email' => $this->customer->email,
            'status' => 'unread',
        ]);
    }

    public function test_contact_form_validates_required_fields(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post(route('faq.contact.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'subject' => '',
            'message' => '',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
        $this->assertEquals(0, ContactMessage::count());
    }

    public function test_admin_can_view_contact_messages_list(): void
    {
        ContactMessage::create([
            'name' => 'Khách Hàng',
            'email' => 'customer@example.com',
            'subject' => 'Thắc mắc sơ đồ ghế',
            'message' => 'Nội dung câu hỏi',
            'status' => 'unread',
        ]);

        $this->actingAs($this->admin);

        $response = $this->get(route('admin.contacts.index'));
        $response->assertStatus(200);
        $response->assertSee('Thắc mắc sơ đồ ghế');
    }

    public function test_regular_customer_cannot_access_admin_contacts(): void
    {
        $this->actingAs($this->customer);

        $response = $this->get(route('admin.contacts.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_update_contact_message_status(): void
    {
        $contact = ContactMessage::create([
            'name' => 'Khách Hàng',
            'email' => 'customer@example.com',
            'subject' => 'Cần hỗ trợ',
            'message' => 'Chi tiết cần hỗ trợ',
            'status' => 'unread',
        ]);

        $this->actingAs($this->admin);

        $response = $this->post(route('admin.contacts.status', $contact->id), [
            'status' => 'read',
            'admin_notes' => 'Đã xem và liên hệ qua điện thoại',
        ]);

        $response->assertRedirect();
        $contact->refresh();
        $this->assertEquals('read', $contact->status);
        $this->assertEquals('Đã xem và liên hệ qua điện thoại', $contact->admin_notes);
    }

    public function test_admin_does_not_see_send_support_and_is_redirected_to_inbox(): void
    {
        $this->actingAs($this->admin);

        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertDontSee('Hỏi đáp & Hỗ trợ');
        $home->assertDontSee(route('faq.index'));
        $home->assertSee('Hộp thư hỗ trợ');

        $this->get(route('faq.index'))
            ->assertRedirect(route('admin.contacts.index'));

        $this->post(route('faq.contact.store'), [
            'name' => 'Admin',
            'email' => 'admin@megatix.local',
            'subject' => 'Test',
            'message' => 'Test message',
        ])->assertStatus(403);
    }

    public function test_admin_can_reply_to_contact_message_and_user_can_read_reply(): void
    {
        $this->actingAs($this->customer);

        $this->post(route('faq.contact.store'), [
            'name' => 'Nguyễn Văn A',
            'email' => 'customer1@megatix.local',
            'subject' => 'Hỏi về hoàn tiền vé',
            'message' => 'Khi nào tôi nhận được tiền hoàn về ví?',
        ])->assertRedirect(route('faq.index'));

        $contact = ContactMessage::firstOrFail();

        // Admin replies to the user's message
        $this->actingAs($this->admin);
        $this->post(route('admin.contacts.status', $contact->id), [
            'status' => 'unread',
            'admin_reply' => 'Hệ thống hoàn tiền tự động trong vòng 5 giây sau khi Admin xác nhận hủy show nhé bạn!',
        ])->assertRedirect();

        $contact->refresh();
        $this->assertEquals('responded', $contact->status);
        $this->assertEquals('Hệ thống hoàn tiền tự động trong vòng 5 giây sau khi Admin xác nhận hủy show nhé bạn!', $contact->admin_reply);
        $this->assertNotNull($contact->replied_at);
        $this->assertEquals($this->admin->id, $contact->replied_by);
        $this->assertNull($contact->user_read_at);

        // User opens /faq and reads Admin's reply, then reply is marked as read
        $this->actingAs($this->customer);
        $faqPage = $this->get(route('faq.index'));
        $faqPage->assertStatus(200);
        $faqPage->assertSee('Hỏi về hoàn tiền vé');
        $faqPage->assertSee('Hệ thống hoàn tiền tự động trong vòng 5 giây sau khi Admin xác nhận hủy show nhé bạn!');
        $faqPage->assertSee('Mới phản hồi');

        $contact->refresh();
        $this->assertNotNull($contact->user_read_at);
    }
}
