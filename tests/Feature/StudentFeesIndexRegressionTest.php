<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentFeesIndexRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_fees_index_loads_and_details_endpoint_returns_grouped_fees(): void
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
            'name' => 'September Fee',
            'description' => 'Index regression fee type',
            'amount' => 500000,
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_code' => 'MN25PAGE01',
            'fullname' => 'Student Check',
            'birthdate' => '2020-09-01',
            'class_name' => 'Class A',
            'grade' => 'Grade 1',
            'school_level' => 'mam_non',
            'status' => true,
            'email' => 'student-fees@example.test',
            'parent_email' => 'parent-fees@example.test',
        ]);

        $collection = FeeCollection::create([
            'name' => 'September Collection',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(5)->toDateString(),
            'amount' => 500000,
            'is_active' => true,
        ]);

        $secondFeeType = FeeType::create([
            'name' => 'Second Fee',
            'description' => 'Second grouped fee',
            'amount' => 250000,
            'is_active' => true,
        ]);

        $secondCollection = FeeCollection::create([
            'name' => 'Second Collection',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $secondFeeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(15)->toDateString(),
            'amount' => 250000,
            'is_active' => true,
        ]);

        $studentFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $collection->id,
            'amount' => 500000,
            'paid_amount' => 200000,
            'status' => 'partial',
        ]);

        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $secondCollection->id,
            'amount' => 250000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'PAY-STUDENT-FEES-001',
            'amount' => 200000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->withCookie('ui_locale', 'vi')
            ->get(route('admin.tuition.student-fees.index'));

        $response->assertOk();
        $response->assertSeeText('Student Check');
        $response->assertSeeText('PAY-STUDENT-FEES-001');
        $response->assertSee(route('admin.tuition.student-fees.group-details', $student), false);

        $detailsResponse = $this
            ->actingAs($admin)
            ->withCookie('ui_locale', 'vi')
            ->get(route('admin.tuition.student-fees.group-details', $student));

        $detailsResponse->assertOk();
        $detailsResponse->assertSeeText('September Collection');
        $detailsResponse->assertSeeText('Second Collection');
    }
}
