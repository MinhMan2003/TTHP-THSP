<?php

namespace Tests\Feature;

use App\Models\ParentAccount;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentParentEmailImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_index_can_filter_students_missing_parent_email(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $missingEmailStudent = $this->createStudent([
            'student_code' => 'PEM001',
            'fullname' => 'Missing Email Student',
            'parent_email' => null,
        ]);

        $filledEmailStudent = $this->createStudent([
            'student_code' => 'PEM002',
            'fullname' => 'Filled Email Student',
            'parent_email' => 'filled-parent@example.test',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.index', [
                'parent_email_status' => 'missing',
            ]));

        $response->assertOk();
        $response->assertSee($missingEmailStudent->student_code);
        $response->assertSeeText('Chưa có email phụ huynh');
        $response->assertDontSee($filledEmailStudent->student_code);
    }

    public function test_parent_email_worklist_export_defaults_to_missing_parent_email_students(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $missingEmailStudent = $this->createStudent([
            'student_code' => 'PEW001',
            'fullname' => 'Missing Worklist Student',
            'parent_email' => null,
        ]);

        $this->createStudent([
            'student_code' => 'PEW002',
            'fullname' => 'Filled Worklist Student',
            'parent_email' => 'filled-worklist@example.test',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.export-parent-email-worklist'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertSee('student_code');
        $response->assertSee('new_parent_email');
        $response->assertSee($missingEmailStudent->student_code);
        $response->assertDontSee('PEW002');
    }

    public function test_parent_email_import_updates_student_and_syncs_parent_account(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $student = $this->createStudent([
            'student_code' => 'PEI001',
            'fullname' => 'Import Parent Email Student',
            'parent_email' => null,
            'parent_phone' => '0911000001',
        ]);

        $file = UploadedFile::fake()->createWithContent('parent-emails.csv', implode("\n", [
            'student_code,new_parent_email,new_parent_phone',
            'PEI001,new-parent@example.test,0988777666',
        ]));

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import-parent-emails'), [
                'parent_email_file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'parent_email' => 'new-parent@example.test',
            'parent_phone' => '0988777666',
        ]);
        $this->assertDatabaseHas('parent_accounts', [
            'email' => 'new-parent@example.test',
        ]);
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'PE' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Parent Email Student ' . $sequence,
            'birthdate' => '2015-05-10',
            'gender' => 'female',
            'email' => 'student-parent-email-' . $sequence . '@example.test',
            'phone' => '0900000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '1A' . $sequence,
            'grade' => '1',
            'school_level' => 'tieu_hoc',
            'cohort' => '2026',
            'parent_name' => 'Parent Email Guardian ' . $sequence,
            'parent_phone' => '0911000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'parent-email-' . $sequence . '@example.test',
            'portal_password' => '10052015',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }
}
