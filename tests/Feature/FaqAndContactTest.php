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

    public function test_admin_must_provide_concrete_reply_and_user_sees_two_clear_states(): void
    {
        $this->actingAs($this->customer);

        $this->post(route('faq.contact.store'), [
            'name' => 'Nguyễn Văn B',
            'email' => 'customer1@megatix.local',
            'subject' => 'Yêu cầu kiểm tra giao dịch',
            'message' => 'Nhờ Admin kiểm tra giúp đơn vừa thanh toán.',
        ])->assertRedirect(route('faq.index'));

        $contact = ContactMessage::firstOrFail();

        // Customer starts with Chờ xử lý and no notification badge
        $this->get(route('faq.index'))
            ->assertStatus(200)
            ->assertSee('Chờ xử lý')
            ->assertDontSee('Đã đọc')
            ->assertDontSee('Đang xử lý');

        // Admin cannot change status without writing a real reply for the user
        $this->actingAs($this->admin);
        $this->post(route('admin.contacts.status', $contact->id), [
            'admin_reply' => '   ',
            'admin_notes' => 'Thử bỏ trống phản hồi',
        ])->assertSessionHasErrors('admin_reply');

        $contact->refresh();
        $this->assertEquals('unread', $contact->status);
        $this->assertNull($contact->admin_reply);

        // Admin inbox only shows Chờ xử lý / Đã phản hồi (no Đã đọc or Đang xử lý)
        $inbox = $this->get(route('admin.contacts.index'));
        $inbox->assertStatus(200);
        $inbox->assertSee('Chờ xử lý');
        $inbox->assertSee('Đã phản hồi');
        $inbox->assertDontSee('Đang xử lý');
        $inbox->assertDontSee('<option value="read"', false);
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

        // Admin replies directly with concrete answer
        $this->actingAs($this->admin);
        $this->post(route('admin.contacts.status', $contact->id), [
            'admin_reply' => 'Hệ thống hoàn tiền tự động trong vòng 5 giây sau khi Admin xác nhận hủy show nhé bạn!',
            'admin_notes' => 'Đã hướng dẫn qua hộp thư',
        ])->assertRedirect();

        $contact->refresh();
        $this->assertEquals('responded', $contact->status);
        $this->assertEquals('Hệ thống hoàn tiền tự động trong vòng 5 giây sau khi Admin xác nhận hủy show nhé bạn!', $contact->admin_reply);
        $this->assertEquals('Đã hướng dẫn qua hộp thư', $contact->admin_notes);
        $this->assertNotNull($contact->replied_at);
        $this->assertEquals($this->admin->id, $contact->replied_by);
        $this->assertNull($contact->user_read_at);

        // Customer sees notification badge on header, then reads Admin's concrete reply in /faq
        $this->actingAs($this->customer);
        $homeWithBadge = $this->get(route('home'));
        $homeWithBadge->assertStatus(200);
        $this->assertMatchesRegularExpression('/bg-emerald-500 text-slate-950">\s*1\s*<\/span>/', $homeWithBadge->getContent());

        $faqPage = $this->get(route('faq.index'));
        $faqPage->assertStatus(200);
        $faqPage->assertSee('Hỏi về hoàn tiền vé');
        $faqPage->assertSee('Hệ thống hoàn tiền tự động trong vòng 5 giây sau khi Admin xác nhận hủy show nhé bạn!');
        $faqPage->assertSee('Mới phản hồi');
        $faqPage->assertSee('Đã phản hồi');

        $contact->refresh();
        $this->assertNotNull($contact->user_read_at);

        // Badge clears once read
        $this->get(route('home'))->assertDontSee('bg-emerald-500 text-slate-950', false);
    }
}
