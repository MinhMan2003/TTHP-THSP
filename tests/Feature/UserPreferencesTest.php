<?php

namespace Tests\Feature;

use App\Mail\ProfilePasswordVerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_preferences_are_saved_to_session_and_cookie(): void
    {
        $response = $this->from(route('login'))->post(route('preferences.update'), [
            'locale' => 'en',
            'theme' => 'dark',
            'redirect_to' => route('login', [], false),
        ]);

        $response->assertRedirect(route('login', [], false));
        $response->assertSessionHas('ui_locale', 'en');
        $response->assertSessionHas('ui_theme', 'dark');
        $response->assertSessionHas('ui_guest_locale_persisted', true);
        $response->assertCookie('ui_locale', 'en');
        $response->assertCookie('ui_theme', 'dark');
        $response->assertCookie('ui_guest_locale_persisted', '1');
    }

    public function test_first_guest_visit_defaults_to_vietnamese_even_with_legacy_english_cookie(): void
    {
        $response = $this
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_theme', 'dark')
            ->get(route('login'));

        $response->assertOk();
        $response->assertSee('lang="vi"', false);
        $response->assertSee('data-theme-preference="dark"', false);
        $response->assertSeeText('Đăng nhập hệ thống');
        $response->assertSeeText('Về trang chủ');
    }

    public function test_login_page_uses_cookie_backed_preferences_after_guest_locale_is_persisted(): void
    {
        $response = $this
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->withCookie('ui_theme', 'dark')
            ->get(route('login'));

        $response->assertOk();
        $response->assertSee('lang="en"', false);
        $response->assertSee('data-theme-preference="dark"', false);
        $response->assertSeeText('System Login');
        $response->assertSeeText('Back to home');
    }

    public function test_legacy_system_theme_cookie_falls_back_to_light_and_option_is_hidden(): void
    {
        $response = $this
            ->withCookie('ui_theme', 'system')
            ->get(route('login'));

        $response->assertOk();
        $response->assertSee('data-theme-preference="light"', false);
        $response->assertDontSee('value="system"', false);
        $response->assertSee('value="light"', false);
        $response->assertSee('value="dark"', false);
    }

    public function test_authenticated_user_preference_changes_are_persisted(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->post(route('preferences.update'), [
                'locale' => 'en',
                'theme' => 'dark',
                'redirect_to' => route('profile.show', [], false),
            ]);

        $response->assertRedirect(route('profile.show', [], false));
        $this->assertSame('en', $user->fresh()->locale);
        $this->assertSame('dark', $user->fresh()->theme);
    }

    public function test_profile_page_uses_cookie_backed_english_translations(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($user)
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_theme', 'dark')
            ->get(route('profile.show'));

        $response->assertOk();
        $response->assertSee('lang="en"', false);
        $response->assertSeeText('Personal Profile');
        $response->assertSeeText('Change password');
        $response->assertSeeText('Save changes');
        $response->assertSeeText('Email verification');
        $response->assertSee('class="admin-shell"', false);
        $response->assertSee(route('admin.tuition.dashboard'));
        $response->assertSee(route('profile.update'));
        $response->assertSee(route('profile.update.code.send'));
        $response->assertSee(route('profile.avatar.update'));
        $response->assertSee(route('profile.password.update'));
        $response->assertSee(route('profile.password.code.send'));
        $response->assertSee('data-password-verification-form', false);
        $response->assertSee('data-email-verification-form', false);
        $response->assertSeeText('Navigation');
        $response->assertSeeText('Students');
        $response->assertDontSee("\u{FEFF}", false);
    }

    public function test_profile_password_validation_uses_cookie_backed_english_messages(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($user)
            ->withCookie('ui_locale', 'en')
            ->from(route('profile.show'))
            ->put(route('profile.password.update'), [
                'current_password' => '',
                'password' => 'NewPassword123',
                'password_confirmation' => 'Mismatch123',
            ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHasErrors([
            'current_password' => 'Please enter the current password.',
            'password' => 'Password confirmation does not match.',
            'password_verification_code' => 'Please enter the verification code sent to your email.',
        ]);
    }
    public function test_profile_update_accepts_full_email_identifier(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'admin',
            'recovery_email' => 'admin@example.test',
        ]);

        $requestResponse = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->post(route('profile.update.code.send'), [
                'name' => 'Admin Updated',
                'email' => 'admin.updated@example.test',
                'recovery_email' => 'recovery.updated@example.test',
            ]);

        $requestResponse->assertRedirect(route('profile.show'));

        $sentCode = null;

        Mail::assertSent(ProfilePasswordVerificationCodeMail::class, function (ProfilePasswordVerificationCodeMail $mail) use (&$sentCode) {
            $sentCode = $mail->verificationCode;

            return $mail->hasTo('recovery.updated@example.test');
        });

        $this->assertNotNull($sentCode);

        $response = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->put(route('profile.update'), [
                'name' => 'Admin Updated',
                'email' => 'admin.updated@example.test',
                'recovery_email' => 'recovery.updated@example.test',
                'profile_verification_code' => $sentCode,
            ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHas('success_modal');

        $user->refresh();

        $this->assertSame('admin.updated@example.test', $user->email);
        $this->assertSame('recovery.updated@example.test', $user->recovery_email);
    }
}
