<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_allows_setting_6_digit_recovery_pin_immediately(): void
    {
        $response = $this->post(route('register.post'), [
            'name' => 'pin_user_1',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'recovery_pin' => '048291',
        ]);

        $response->assertRedirect(route('home'));

        $user = User::where('name', 'pin_user_1')->firstOrFail();
        $this->assertTrue($user->hasRecoveryPin());
        $this->assertTrue(Hash::check('048291', $user->recovery_pin));
        $this->assertEquals('secret123', $user->getRecoverablePlainPassword());
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_allows_skipping_recovery_pin_and_rejects_invalid_pin_format(): void
    {
        // Reject non-6-digit formats when filled
        foreach (['12345', '1234567', 'abc123'] as $badPin) {
            $badResponse = $this->post(route('register.post'), [
                'name' => 'bad_pin_user',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'recovery_pin' => $badPin,
            ]);
            $badResponse->assertSessionHasErrors('recovery_pin');
            $this->assertDatabaseMissing('users', ['name' => 'bad_pin_user']);
        }

        // Skipping (empty string / omitted) succeeds cleanly
        $okResponse = $this->post(route('register.post'), [
            'name' => 'skip_pin_user',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'recovery_pin' => '',
        ]);

        $okResponse->assertRedirect(route('home'));
        $user = User::where('name', 'skip_pin_user')->firstOrFail();
        $this->assertFalse($user->hasRecoveryPin());
        $this->assertNull($user->recovery_pin);
        $this->assertEquals('secret123', $user->getRecoverablePlainPassword());
    }

    public function test_logged_in_user_can_set_or_update_recovery_pin_in_profile_only_with_valid_current_password(): void
    {
        // Legacy user created without recovery_pin or recoverable_password_encrypted
        $user = User::create([
            'name' => 'legacy_user',
            'password' => Hash::make('oldpass999'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        $this->actingAs($user);
        $this->get(route('profile.edit'))
            ->assertStatus(200)
            ->assertSee('Mã Bảo Mật 6 Chữ Số');

        // Wrong current password rejected
        $this->put(route('profile.recovery-pin.update'), [
            'current_password' => 'wrongpass',
            'recovery_pin' => '654321',
        ])->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertFalse($user->hasRecoveryPin());

        // Non-6-digit PIN rejected
        $this->put(route('profile.recovery-pin.update'), [
            'current_password' => 'oldpass999',
            'recovery_pin' => '999',
        ])->assertSessionHasErrors('recovery_pin');

        // Valid current password + 6 digits saves PIN and syncs recoverable password
        $this->put(route('profile.recovery-pin.update'), [
            'current_password' => 'oldpass999',
            'recovery_pin' => '654321',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->hasRecoveryPin());
        $this->assertTrue(Hash::check('654321', $user->recovery_pin));
        $this->assertEquals('oldpass999', $user->getRecoverablePlainPassword());
    }

    public function test_forgot_password_verifies_6_digit_pin_within_3_attempts_shows_current_password_and_allows_reset(): void
    {
        $user = User::create([
            'name' => 'recover_me',
            'password' => Hash::make('MySecret@2026'),
            'recoverable_password_encrypted' => Crypt::encryptString('MySecret@2026'),
            'recovery_pin' => Hash::make('778899'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('Quên mật khẩu?');

        $this->get(route('password.forgot'))
            ->assertStatus(200)
            ->assertSee('Khôi Phục Mật Khẩu');

        // Attempt 1 wrong -> warning shows 2 remaining
        $this->post(route('password.forgot.verify'), [
            'name' => 'recover_me',
            'recovery_pin' => '111111',
        ])->assertSessionHasErrors('recovery_pin')
            ->assertSessionHas('recovery_warning');

        $user->refresh();
        $this->assertEquals(1, $user->recovery_failed_attempts);
        $this->assertFalse($user->isRecoveryLocked());

        // Attempt 2 wrong -> warning shows 1 remaining
        $res2 = $this->post(route('password.forgot.verify'), [
            'name' => 'recover_me',
            'recovery_pin' => '222222',
        ]);
        $res2->assertSessionHasErrors('recovery_pin');
        $this->assertStringContainsString('1 lần thử', session('recovery_warning'));

        // Attempt 3 right -> succeeds! Resets attempts and displays current password + reset form
        $res3 = $this->post(route('password.forgot.verify'), [
            'name' => 'recover_me',
            'recovery_pin' => '778899',
        ]);
        $res3->assertRedirect(route('password.forgot'));
        $res3->assertSessionHas('success');

        $user->refresh();
        $this->assertEquals(0, $user->recovery_failed_attempts);
        $this->assertFalse($user->isRecoveryLocked());

        $verifiedPage = $this->get(route('password.forgot'));
        $verifiedPage->assertStatus(200);
        $verifiedPage->assertSee('MySecret@2026');
        $verifiedPage->assertSee('Đặt Lại Mật Khẩu Mới');

        // User can also reset password right below and log in with new password
        $resetRes = $this->post(route('password.forgot.reset'), [
            'password' => 'NewPass@2027',
            'password_confirmation' => 'NewPass@2027',
        ]);
        $resetRes->assertRedirect(route('login'));
        $resetRes->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewPass@2027', $user->password));
        $this->assertEquals('NewPass@2027', $user->getRecoverablePlainPassword());

        $this->post(route('login.post'), [
            'name' => 'recover_me',
            'password' => 'NewPass@2027',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_forgot_password_warns_and_locks_recovery_for_15_minutes_after_3_wrong_attempts(): void
    {
        $user = User::create([
            'name' => 'lock_test_user',
            'password' => Hash::make('LockPass123'),
            'recoverable_password_encrypted' => Crypt::encryptString('LockPass123'),
            'recovery_pin' => Hash::make('246810'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('password.forgot.verify'), [
                'name' => 'lock_test_user',
                'recovery_pin' => '000000',
            ])->assertSessionHasErrors('recovery_pin');
        }

        $user->refresh();
        $this->assertEquals(3, $user->recovery_failed_attempts);
        $this->assertTrue($user->isRecoveryLocked());

        // Even entering the CORRECT PIN while locked is blocked
        $blockedRes = $this->post(route('password.forgot.verify'), [
            'name' => 'lock_test_user',
            'recovery_pin' => '246810',
        ]);
        $blockedRes->assertSessionHasErrors('recovery_pin');
        $this->assertFalse(session()->has('password_recovery_verified'));

        // After 16 minutes lock expires and correct PIN works cleanly
        $this->travel(16)->minutes();

        $unblockedRes = $this->post(route('password.forgot.verify'), [
            'name' => 'lock_test_user',
            'recovery_pin' => '246810',
        ]);
        $unblockedRes->assertRedirect(route('password.forgot'));
        $unblockedRes->assertSessionHas('success');

        $this->get(route('password.forgot'))
            ->assertStatus(200)
            ->assertSee('LockPass123');
    }

    public function test_forgot_password_for_user_without_pin_returns_clear_error(): void
    {
        User::create([
            'name' => 'no_pin_user',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        $response = $this->post(route('password.forgot.verify'), [
            'name' => 'no_pin_user',
            'recovery_pin' => '123456',
        ]);

        $response->assertSessionHasErrors('recovery_pin');
    }

    public function test_changing_password_in_profile_keeps_recoverable_password_synced(): void
    {
        $user = User::create([
            'name' => 'sync_pw_user',
            'password' => Hash::make('InitialPass1'),
            'recoverable_password_encrypted' => Crypt::encryptString('InitialPass1'),
            'recovery_pin' => Hash::make('555666'),
            'role' => 'customer',
            'balance' => 0,
        ]);

        $this->actingAs($user);
        $this->put(route('profile.password.update'), [
            'current_password' => 'InitialPass1',
            'password' => 'ChangedPass2',
            'password_confirmation' => 'ChangedPass2',
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertEquals('ChangedPass2', $user->getRecoverablePlainPassword());
    }
}
