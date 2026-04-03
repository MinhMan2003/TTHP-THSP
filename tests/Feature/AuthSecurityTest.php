<?php

namespace Tests\Feature;

use App\Mail\ProfilePasswordVerificationCodeMail;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_includes_security_headers(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_expired_login_session_redirects_back_with_message_instead_of_rendering_419_page(): void
    {
        Route::post('/__test/token-mismatch', function () {
            throw new TokenMismatchException();
        });

        $response = $this
            ->from(route('login'))
            ->post('/__test/token-mismatch', [
                'login_type' => 'staff',
                'email' => 'admin@example.test',
                'password' => 'Secret123',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('session');
        $response->assertSessionHasInput('email', 'admin@example.test');
        $response->assertSessionMissing('password');
    }

    public function test_portal_login_is_rate_limited_after_repeated_failures(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login'), [
                'login_type' => 'portal',
                'identifier' => 'HS-RATE-LOGIN',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->from(route('login'))->post(route('login'), [
            'login_type' => 'portal',
            'identifier' => 'HS-RATE-LOGIN',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('identifier');
    }

    public function test_portal_login_accepts_legacy_plaintext_student_password(): void
    {
        $student = $this->createPortalStudent([
            'student_code' => 'MN25A003',
            'birthdate' => '2021-07-13',
            'portal_password' => '13072021',
        ]);

        $response = $this->post(route('login'), [
            'login_type' => 'portal',
            'identifier' => 'MN25A003',
            'password' => '13072021',
            'redirect_to' => '/tra-cuu-hoc-phi',
        ]);

        $response->assertRedirect('/tra-cuu-hoc-phi');
        $response->assertSessionHas('portal_student_id', $student->id);
    }

    public function test_failed_portal_login_uses_readable_vietnamese_error_message(): void
    {
        $this->createPortalStudent([
            'student_code' => 'MN25A003',
            'portal_password' => '13072021',
        ]);

        $response = $this
            ->from(route('login'))
            ->post(route('login'), [
                'login_type' => 'portal',
                'identifier' => 'MN25A003',
                'password' => 'sai-mat-khau',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'identifier' => 'Thông tin đăng nhập không chính xác.',
        ]);
    }

    public function test_portal_password_reset_supports_shared_parent_email_with_student_code(): void
    {
        Mail::fake();
        Str::createRandomStringsUsing(fn () => 'PortalResetToken123');

        try {
            $studentA = $this->createPortalStudent([
                'student_code' => 'HSMUL001',
                'email' => 'student-a@example.test',
                'parent_email' => 'shared.parent@example.test',
                'portal_password' => Hash::make('OldPassword123'),
            ]);
            $studentB = $this->createPortalStudent([
                'student_code' => 'HSMUL002',
                'email' => 'student-b@example.test',
                'parent_email' => 'shared.parent@example.test',
                'portal_password' => Hash::make('OtherPassword123'),
            ]);

            $response = $this->from(route('password.request', ['source' => 'portal']))->post(route('password.email'), [
                'source' => 'portal',
                'email' => 'shared.parent@example.test',
            ]);

            $response->assertRedirect(route('password.request', ['source' => 'portal']));
            $response->assertSessionHas('status');

            $this->assertTrue(DB::table('password_reset_tokens')->where('email', 'portal::shared.parent@example.test::HSMUL001')->exists());
            $this->assertTrue(DB::table('password_reset_tokens')->where('email', 'portal::shared.parent@example.test::HSMUL002')->exists());

            $resetResponse = $this->post(route('password.update'), [
                'source' => 'portal',
                'token' => 'PortalResetToken123',
                'email' => 'shared.parent@example.test',
                'student_code' => 'HSMUL001',
                'password' => 'SecurePass123',
                'password_confirmation' => 'SecurePass123',
            ]);

            $resetResponse->assertRedirect(route('login', ['tab' => 'portal']));
            $this->assertTrue(Hash::check('SecurePass123', (string) $studentA->fresh()->portal_password));
            $this->assertTrue(Hash::check('OtherPassword123', (string) $studentB->fresh()->portal_password));
        } finally {
            Str::createRandomStringsNormally();
        }
    }

    public function test_password_reset_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->from(route('password.request', ['source' => 'portal']))->post(route('password.email'), [
                'source' => 'portal',
                'email' => 'rate.limit@example.test',
            ]);
        }

        $response = $this->from(route('password.request', ['source' => 'portal']))->post(route('password.email'), [
            'source' => 'portal',
            'email' => 'rate.limit@example.test',
        ]);

        $response->assertRedirect(route('password.request', ['source' => 'portal']));
        $response->assertSessionHasErrors('email');
    }

    public function test_portal_profile_password_update_requires_strong_password(): void
    {
        $student = $this->createPortalStudent([
            'portal_password' => Hash::make('OldPassword123'),
        ]);

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->from(route('profile.show'))
            ->put(route('profile.password.update'), [
                'current_password' => 'OldPassword123',
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('OldPassword123', (string) $student->fresh()->portal_password));
    }

    public function test_staff_profile_password_update_requires_email_verification_code(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('OldPassword123'),
            'recovery_email' => 'admin.security@example.test',
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->put(route('profile.password.update'), [
                'current_password' => 'OldPassword123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHasErrors('password_verification_code');
        $this->assertTrue(Hash::check('OldPassword123', (string) $user->fresh()->password));
    }

    public function test_staff_profile_update_requires_email_verification_code(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'admin',
            'recovery_email' => 'admin.security@example.test',
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->put(route('profile.update'), [
                'name' => 'Admin Updated',
                'email' => 'admin.updated@example.test',
                'recovery_email' => 'admin.updated.recovery@example.test',
            ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHasErrors('profile_verification_code');
        $this->assertSame('admin', $user->fresh()->email);
    }

    public function test_staff_can_request_email_code_and_update_profile_from_profile(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'admin',
            'recovery_email' => 'admin.security@example.test',
        ]);

        $requestResponse = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->post(route('profile.update.code.send'), [
                'name' => 'Admin Updated',
                'email' => 'admin.updated@example.test',
                'recovery_email' => 'admin.updated.recovery@example.test',
            ]);

        $requestResponse->assertRedirect(route('profile.show'));

        $sentCode = null;

        Mail::assertSent(ProfilePasswordVerificationCodeMail::class, function (ProfilePasswordVerificationCodeMail $mail) use (&$sentCode) {
            $sentCode = $mail->verificationCode;

            return $mail->hasTo('admin.updated.recovery@example.test');
        });

        $this->assertNotNull($sentCode);

        $updateResponse = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->put(route('profile.update'), [
                'name' => 'Admin Updated',
                'email' => 'admin.updated@example.test',
                'recovery_email' => 'admin.updated.recovery@example.test',
                'profile_verification_code' => $sentCode,
            ]);

        $updateResponse->assertRedirect(route('profile.show'));
        $updateResponse->assertSessionHas('success_modal');
        $this->assertSame('admin.updated@example.test', $user->fresh()->email);
    }

    public function test_staff_can_request_email_code_and_change_password_from_profile(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('OldPassword123'),
            'recovery_email' => 'admin.security@example.test',
        ]);

        $requestResponse = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->post(route('profile.password.code.send'));

        $requestResponse->assertRedirect(route('profile.show'));

        $sentCode = null;

        Mail::assertSent(ProfilePasswordVerificationCodeMail::class, function (ProfilePasswordVerificationCodeMail $mail) use (&$sentCode) {
            $sentCode = $mail->verificationCode;

            return $mail->hasTo('admin.security@example.test');
        });

        $this->assertNotNull($sentCode);

        $updateResponse = $this
            ->actingAs($user)
            ->from(route('profile.show'))
            ->put(route('profile.password.update'), [
                'current_password' => 'OldPassword123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
                'password_verification_code' => $sentCode,
            ]);

        $updateResponse->assertRedirect(route('profile.show'));
        $updateResponse->assertSessionHas('success_modal');
        $this->assertTrue(Hash::check('NewPassword123', (string) $user->fresh()->password));
    }

    public function test_staff_can_request_email_code_via_ajax_after_password_validation(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('OldPassword123'),
            'recovery_email' => 'admin.security@example.test',
        ]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('profile.password.code.send'), [
                'current_password' => 'OldPassword123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('masked_email', 'a************y@example.test');

        Mail::assertSent(ProfilePasswordVerificationCodeMail::class, function (ProfilePasswordVerificationCodeMail $mail) {
            return $mail->hasTo('admin.security@example.test');
        });
    }

    public function test_staff_login_defaults_to_admin_dashboard_when_no_intended_url_exists(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('AdminPass123'),
        ]);

        $response = $this->post(route('login'), [
            'login_type' => 'staff',
            'email' => $user->email,
            'password' => 'AdminPass123',
        ]);

        $response->assertRedirect(route('admin.tuition.dashboard'));
        $response->assertSessionHas('show_welcome_screen', true);
    }

    public function test_portal_login_renders_welcome_feedback_on_home_after_redirect(): void
    {
        $this->createPortalStudent([
            'student_code' => 'FLASH001',
            'birthdate' => '2021-07-13',
            'portal_password' => '13072021',
        ]);

        $response = $this->followingRedirects()->post(route('login'), [
            'login_type' => 'portal',
            'identifier' => 'FLASH001',
            'password' => '13072021',
        ]);

        $response->assertOk();
        $response->assertSee('Đăng nhập thành công.', false);
        $response->assertSee('showWelcomeScreen', false);
    }

    public function test_staff_login_renders_welcome_feedback_on_dashboard_after_redirect(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('AdminPass123'),
        ]);

        $response = $this->followingRedirects()->post(route('login'), [
            'login_type' => 'staff',
            'email' => $user->email,
            'password' => 'AdminPass123',
        ]);

        $response->assertOk();
        $response->assertSee('Đăng nhập thành công.', false);
        $response->assertSee('showWelcomeScreen', false);
    }

    public function test_staff_login_prefers_exact_identifier_match_before_role_alias_fallback(): void
    {
        User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'legacy-admin@example.test',
            'password' => Hash::make('LegacyAdmin123'),
        ]);

        $namedAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'admin',
            'password' => Hash::make('123123'),
        ]);

        $response = $this->post(route('login'), [
            'login_type' => 'staff',
            'email' => 'admin',
            'password' => '123123',
        ]);

        $response->assertRedirect(route('admin.tuition.dashboard'));
        $this->assertAuthenticatedAs($namedAdmin);
    }

    public function test_accountant_login_defaults_to_admin_dashboard_when_no_intended_url_exists(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
            'password' => Hash::make('AccountantPass123'),
        ]);

        $response = $this->post(route('login'), [
            'login_type' => 'staff',
            'email' => $user->email,
            'password' => 'AccountantPass123',
        ]);

        $response->assertRedirect(route('admin.tuition.dashboard'));
        $response->assertSessionHas('show_welcome_screen', true);
    }

    public function test_accountant_can_request_staff_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
            'email' => 'accountant@example.test',
            'recovery_email' => 'accountant.recovery@example.test',
        ]);
        $response = $this
            ->from(route('password.request', ['source' => 'staff']))
            ->post(route('password.email'), [
                'source' => 'staff',
                'email' => 'accountant@example.test',
            ]);
        $response->assertRedirect(route('password.request', ['source' => 'staff']));
        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'accountant@example.test',
        ]);
    }

    public function test_staff_login_always_redirects_to_admin_dashboard_even_when_intended_url_exists(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('AdminPass123'),
        ]);

        $response = $this
            ->from(route('login'))
            ->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));

        $loginResponse = $this->post(route('login'), [
            'login_type' => 'staff',
            'email' => $user->email,
            'password' => 'AdminPass123',
        ]);

        $loginResponse->assertRedirect(route('admin.tuition.dashboard'));
    }

    protected function createPortalStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'PT' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'fullname' => 'Hoc sinh Test ' . $sequence,
            'birthdate' => '2010-03-10',
            'gender' => 'female',
            'email' => 'student' . $sequence . '@example.test',
            'phone' => '0900000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '12A' . $sequence,
            'grade' => '12',
            'cohort' => '2023',
            'parent_name' => 'Phu huynh Test ' . $sequence,
            'parent_phone' => '0911000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'parent' . $sequence . '@example.test',
            'portal_password' => '10032010',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'thpt',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }
}
