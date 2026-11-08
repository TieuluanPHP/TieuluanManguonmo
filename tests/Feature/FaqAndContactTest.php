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
    }

    public function test_faq_page_loads_successfully(): void
    {
        $response = $this->get(route('faq.index'));
        $response->assertStatus(200);
        $response->assertSee('Câu Hỏi Thường Gặp');
    }

    public function test_guest_can_submit_contact_form(): void
    {
        $response = $this->post(route('faq.contact.store'), [
            'name' => 'Khách Vãng Lai',
            'email' => 'guest@example.com',
            'subject' => 'Hỏi về việc thanh toán ví',
            'message' => 'Làm sao để nạp tiền vào ví Megatix khi dùng thẻ ngân hàng nội địa?',
        ]);

        $response->assertRedirect(route('faq.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Khách Vãng Lai',
            'email' => 'guest@example.com',
            'subject' => 'Hỏi về việc thanh toán ví',
            'status' => 'unread',
            'user_id' => null,
        ]);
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
}
