<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentManagementIndexFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_index_can_filter_by_tuition_status(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Hoc phi',
            'description' => 'Khoan thu kiem tra bo loc hoc phi',
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $debtStudent = $this->createStudent([
            'student_code' => 'SMI001',
            'fullname' => 'Debt Student',
        ]);

        $settledStudent = $this->createStudent([
            'student_code' => 'SMI002',
            'fullname' => 'Settled Student',
        ]);

        $noFeesStudent = $this->createStudent([
            'student_code' => 'SMI003',
            'fullname' => 'No Fees Student',
        ]);

        $debtCollection = FeeCollection::create([
            'name' => 'Dot thu no',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => '1',
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $settledCollection = FeeCollection::create([
            'name' => 'Dot thu da dong',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => '1',
            'semester' => '2',
            'student_id' => null,
            'due_date' => now()->addDays(14)->toDateString(),
            'amount' => 1000000,
            'is_active' => true,
        ]);

        StudentFee::create([
            'student_id' => $debtStudent->id,
            'fee_collection_id' => $debtCollection->id,
            'amount' => 1000000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        StudentFee::create([
            'student_id' => $settledStudent->id,
            'fee_collection_id' => $settledCollection->id,
            'amount' => 1000000,
            'paid_amount' => 1000000,
            'status' => 'paid',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.index', [
                'tuition_status' => 'debt',
            ]));

        $response->assertOk();
        $response->assertSee($debtStudent->student_code);
        $response->assertSeeText('Còn công nợ');
        $response->assertDontSee($settledStudent->student_code);
        $response->assertDontSee($noFeesStudent->student_code);
    }

    public function test_students_index_shows_quick_links_for_student_tuition_management(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $student = $this->createStudent([
            'student_code' => 'SMI010',
            'fullname' => 'Quick Link Student',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.index', [
                'search' => $student->student_code,
            ]));

        $response->assertOk();
        $response->assertSeeText('Học phí');
        $response->assertSeeText('Giao dịch');
        $response->assertSee(route('admin.tuition.student-fees.index', [
            'search' => $student->student_code,
        ]), false);
        $response->assertSee(route('admin.tuition.transactions.index', [
            'search' => $student->student_code,
        ]), false);
        $response->assertSeeText('Import học sinh');
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'SM' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Student Management ' . $sequence,
            'birthdate' => '2018-05-10',
            'gender' => 'female',
            'email' => 'student-management-' . $sequence . '@example.test',
            'phone' => '0901000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '1A',
            'grade' => '1',
            'school_level' => 'tieu_hoc',
            'cohort' => '2026',
            'parent_name' => 'Parent ' . $sequence,
            'parent_phone' => '0911000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'parent-management-' . $sequence . '@example.test',
            'portal_password' => '10052018',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }
}
