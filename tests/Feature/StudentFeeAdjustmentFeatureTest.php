<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeAdjustment;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentFeeAdjustmentFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_apply_discount_adjustment_to_student_fee(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $studentFee = $this->createStudentFee([
            'amount' => 1000000,
            'paid_amount' => 200000,
            'status' => 'partial',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'ADJUST-FEE-001',
            'amount' => 200000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->post(route('admin.tuition.student-fees.adjustments.store', $studentFee->id), [
                'adjustment_type' => 'discount',
                'amount' => 100000,
                'note' => 'Extra discount for updated policy',
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $response->assertSessionDoesntHaveErrors();

        $studentFee->refresh();

        $this->assertSame(900000.0, (float) $studentFee->amount);
        $this->assertSame(200000.0, (float) $studentFee->paid_amount);
        $this->assertSame('partial', $studentFee->status);
        $this->assertDatabaseHas('student_fee_adjustments', [
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'amount' => 100000.0,
            'amount_delta' => -100000.0,
            'previous_amount' => 1000000.0,
            'resulting_amount' => 900000.0,
            'note' => 'Extra discount for updated policy',
        ]);
    }

    public function test_adjustment_cannot_reduce_student_fee_below_completed_payments(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $studentFee = $this->createStudentFee([
            'amount' => 500000,
            'paid_amount' => 400000,
            'status' => 'partial',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'ADJUST-FEE-002',
            'amount' => 400000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->post(route('admin.tuition.student-fees.adjustments.store', $studentFee->id), [
                'adjustment_type' => 'discount',
                'amount' => 150000,
                'note' => 'Discount exceeds collected amount',
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $response->assertSessionHasErrors('amount');
        $this->assertSame(500000.0, (float) $studentFee->fresh()->amount);
        $this->assertDatabaseCount('student_fee_adjustments', 0);
    }

    public function test_student_fee_group_details_render_latest_adjustment_summary(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $studentFee = $this->createStudentFee([
            'amount' => 700000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        StudentFeeAdjustment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'amount' => 50000,
            'amount_delta' => -50000,
            'previous_amount' => 750000,
            'resulting_amount' => 700000,
            'note' => 'Direct discount for transfer student',
            'applied_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.student-fees.group-details', $studentFee->student));

        $response->assertOk();
        $response->assertSeeText('50.000');
        $response->assertSee('Direct discount for transfer student', false);
    }

    protected function createStudentFee(array $overrides = []): StudentFee
    {
        static $sequence = 0;
        $sequence++;

        $student = Student::create([
            'student_code' => 'ADJ' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'fullname' => 'Adjustment Student ' . $sequence,
            'birthdate' => '2013-01-20',
            'gender' => 'female',
            'email' => 'adjustment-student' . $sequence . '@example.test',
            'phone' => '0907000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '5A' . $sequence,
            'grade' => '5',
            'cohort' => '2025',
            'parent_name' => 'Adjustment Parent ' . $sequence,
            'parent_phone' => '0917000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'adjustment-parent' . $sequence . '@example.test',
            'portal_password' => '20012013',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'tieu_hoc',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-' . $sequence,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Adjustment Fee ' . $sequence,
            'description' => 'Adjustment feature fee',
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $collection = FeeCollection::create([
            'name' => 'Adjustment Collection ' . $sequence,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => 1000000,
            'is_active' => true,
        ]);

        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $collection->id,
            'amount' => 1000000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }
}
