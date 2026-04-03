<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_student_can_open_profile_page(): void
    {
        $student = $this->createPortalStudent();

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->get(route('profile.show'));

        $response->assertOk();
        $response->assertSeeText(__('profile.page_title'));
        $response->assertSee($student->fullname);
        $response->assertSee($student->student_code);
        $response->assertSeeText(__('profile.avatar_title'));
        $response->assertSeeText(__('profile.password_title'));
        $response->assertDontSeeText(__('layout.tuition_lookup'));
        $response->assertDontSeeText(__('layout.pay_now'));
    }

    public function test_portal_student_can_change_portal_password_from_profile(): void
    {
        $student = $this->createPortalStudent([
            'portal_password' => Hash::make('old-password'),
        ]);

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->from(route('profile.show'))
            ->put(route('profile.password.update'), [
                'current_password' => 'old-password',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHas('success_modal');
        $this->assertTrue(Hash::check('NewPassword123', (string) $student->fresh()->portal_password));
    }

    public function test_portal_student_can_change_avatar_from_profile(): void
    {
        $student = $this->createPortalStudent();

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->from(route('profile.show'))
            ->put(route('profile.avatar.update'), [
                'avatar' => UploadedFile::fake()->createWithContent(
                    'avatar.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9sX7mO8AAAAASUVORK5CYII=')
                ),
            ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHas('success_modal');

        $student->refresh();

        $this->assertNotNull($student->avatar);
        $this->assertFileExists(public_path('storage/' . $student->avatar));
        $this->assertFileExists(storage_path('app/public/' . $student->avatar));

        $this->deleteAvatarCopies((string) $student->avatar);
    }

    public function test_tuition_lookup_shows_profile_link_for_portal_student(): void
    {
        $student = $this->createPortalStudent();

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->get(route('tuition.lookup'));

        $response->assertOk();
        $response->assertSee(route('profile.show'));
        $response->assertSeeText(__('layout.profile'));
    }

    public function test_portal_student_profile_localizes_known_tuition_policy_values_in_english(): void
    {
        $student = $this->createPortalStudent([
            'tuition_policy' => 'discount',
            'tuition_exemption_category' => 'Hộ cận nghèo',
            'tuition_discount_percent' => 20,
            'tuition_discount_amount' => 0,
            'tuition_policy_note' => 'Giảm học phí theo diện hỗ trợ an sinh xã hội của địa phương.',
        ]);

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('profile.show'));

        $response->assertOk();
        $response->assertSeeText('Near-poor household');
        $response->assertSeeText('Tuition discount under the local social support policy.');
        $response->assertSeeText('Tuition discount applies (category Near-poor household, discount 20%).');
    }

    public function test_payment_history_page_uses_cookie_backed_english_translations(): void
    {
        $student = $this->createPortalStudent();

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('tuition.history'));

        $response->assertOk();
        $response->assertSeeText('Tuition payment history');
        $response->assertSeeText('No payment history yet');
        $response->assertSeeText('Pay now');
    }

    protected function createPortalStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'PT' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'fullname' => 'Học sinh Test ' . $sequence,
            'birthdate' => '2010-03-10',
            'gender' => 'female',
            'email' => 'student' . $sequence . '@example.test',
            'phone' => '0900000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '12A' . $sequence,
            'grade' => '12',
            'cohort' => '2023',
            'parent_name' => 'Phụ huynh Test ' . $sequence,
            'parent_phone' => '0911000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'parent' . $sequence . '@example.test',
            'portal_password' => '10032010',
            'address' => 'Trà Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'thpt',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function deleteAvatarCopies(string $avatarPath): void
    {
        foreach ([
            public_path('storage/' . $avatarPath),
            storage_path('app/public/' . $avatarPath),
        ] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
