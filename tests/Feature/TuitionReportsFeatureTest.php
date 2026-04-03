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

class TuitionReportsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_page_summarizes_debt_by_school_level_and_student(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();

        $studentA = $this->createStudent([
            'student_code' => 'REP001',
            'fullname' => 'Report Student A',
            'school_level' => 'thpt',
            'grade' => '10',
            'class_name' => '10A1',
        ]);
        $studentB = $this->createStudent([
            'student_code' => 'REP002',
            'fullname' => 'Report Student B',
            'school_level' => 'thpt',
            'grade' => '10',
            'class_name' => '10A2',
        ]);
        $studentC = $this->createStudent([
            'student_code' => 'REP003',
            'fullname' => 'Report Student C',
            'school_level' => 'tieu_hoc',
            'grade' => '3',
            'class_name' => '3A',
        ]);

        $collectionA = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Collection A',
            'grade' => '10',
            'due_date' => now()->subDays(5)->toDateString(),
        ]);
        $collectionB = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Collection B',
            'grade' => '10',
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
        $collectionC = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Collection C',
            'grade' => '3',
            'due_date' => now()->subDays(3)->toDateString(),
        ]);

        $this->createStudentFee($studentA, $collectionA, [
            'amount' => 1000000,
            'paid_amount' => 300000,
            'status' => 'partial',
        ]);
        $this->createStudentFee($studentB, $collectionB, [
            'amount' => 1500000,
            'paid_amount' => 1500000,
            'status' => 'paid',
        ]);
        $this->createStudentFee($studentC, $collectionC, [
            'amount' => 800000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.reports.index', [
                'school_year' => $schoolYear->id,
            ]));

        $response->assertOk();
        $response->assertViewHas('overview', function (array $overview) {
            return (int) $overview['students_count'] === 3
                && (int) $overview['fee_items'] === 3
                && (float) $overview['expected_total'] === 3300000.0
                && (float) $overview['paid_total'] === 1800000.0
                && (float) $overview['remaining_total'] === 1500000.0
                && (int) $overview['overdue_students'] === 2
                && (int) $overview['overdue_items'] === 2
                && (int) $overview['collection_rate'] === 55;
        });
        $response->assertViewHas('schoolLevelBreakdown', function ($breakdown) {
            $breakdown = collect($breakdown);
            $thpt = $breakdown->firstWhere('school_level', 'thpt');
            $tieuHoc = $breakdown->firstWhere('school_level', 'tieu_hoc');

            return $thpt !== null
                && $tieuHoc !== null
                && (float) $thpt['remaining_total'] === 700000.0
                && (float) $tieuHoc['remaining_total'] === 800000.0;
        });
        $response->assertViewHas('topDebtors', function ($topDebtors) {
            $topDebtors = collect($topDebtors);
            $first = $topDebtors->first();

            return $first !== null
                && ($first['student_code'] ?? null) === 'REP003'
                && (float) ($first['remaining_total'] ?? 0) === 800000.0;
        });

        $response->assertSeeText('10A1');
        $response->assertSeeText('3A');
        $response->assertSeeText('REP003');
    }

    protected function createAdminUser(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
    }

    protected function createSchoolYear(array $overrides = []): SchoolYear
    {
        return SchoolYear::create(array_merge([
            'name' => '2026-2027',
            'start_year' => 2026,
            'end_year' => 2027,
            'is_active' => true,
        ], $overrides));
    }

    protected function createFeeType(array $overrides = []): FeeType
    {
        return FeeType::create(array_merge([
            'name' => 'Report Fee',
            'description' => 'Report fee type',
            'amount' => 1000000,
            'is_active' => true,
        ], $overrides));
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'REPST' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Student ' . $sequence,
            'birthdate' => '2014-01-10',
            'gender' => 'female',
            'email' => 'report-student' . $sequence . '@example.test',
            'phone' => '0902000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '1A' . $sequence,
            'grade' => '1',
            'cohort' => '2026',
            'parent_name' => 'Parent ' . $sequence,
            'parent_phone' => '0912000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'report-parent' . $sequence . '@example.test',
            'portal_password' => '10012014',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'tieu_hoc',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createFeeCollection(SchoolYear $schoolYear, FeeType $feeType, array $overrides = []): FeeCollection
    {
        static $sequence = 0;
        $sequence++;

        return FeeCollection::create(array_merge([
            'name' => 'Report Collection ' . $sequence,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => null,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => 1000000,
            'is_active' => true,
        ], $overrides));
    }

    protected function createStudentFee(Student $student, FeeCollection $feeCollection, array $overrides = []): StudentFee
    {
        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => 1000000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }
}
