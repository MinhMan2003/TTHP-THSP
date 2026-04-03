<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Services\StudentFeeCreditTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentFeeCreditTransferFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_transfer_credit_between_student_fees(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        $schoolYear = $this->createSchoolYear();

        $sourceFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 600000,
            'paid_amount' => 400000,
            'status' => 'partial',
        ], 'Nguon');
        $destinationFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], 'Dich');

        $this->recordCompletedPayment($sourceFee, $admin, 400000, 'TRANSFER-CREDIT-001');

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->post(route('admin.tuition.student-fees.credit-transfers.store', $sourceFee->id), [
                'destination_student_fee_id' => $destinationFee->id,
                'amount' => 250000,
                'note' => 'Chuyển nhầm khoản thu',
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $response->assertSessionDoesntHaveErrors();

        $this->assertSame(150000.0, (float) $sourceFee->fresh()->paid_amount);
        $this->assertSame('partial', $sourceFee->fresh()->status);
        $this->assertSame(250000.0, (float) $destinationFee->fresh()->paid_amount);
        $this->assertSame('partial', $destinationFee->fresh()->status);
        $this->assertDatabaseHas('student_fee_credit_transfers', [
            'source_student_fee_id' => $sourceFee->id,
            'destination_student_fee_id' => $destinationFee->id,
            'user_id' => $admin->id,
            'amount' => 250000.0,
            'note' => 'Chuyển nhầm khoản thu',
        ]);
    }

    public function test_credit_transfer_cannot_exceed_destination_remaining_amount(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        $schoolYear = $this->createSchoolYear();

        $sourceFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 600000,
            'paid_amount' => 200000,
            'status' => 'partial',
        ], 'Nguon');
        $destinationFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 300000,
            'paid_amount' => 250000,
            'status' => 'partial',
        ], 'Dich');

        $this->recordCompletedPayment($sourceFee, $admin, 200000, 'TRANSFER-CREDIT-002');
        $this->recordCompletedPayment($destinationFee, $admin, 250000, 'TRANSFER-CREDIT-003');

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->post(route('admin.tuition.student-fees.credit-transfers.store', $sourceFee->id), [
                'destination_student_fee_id' => $destinationFee->id,
                'amount' => 100000,
                'note' => 'Chuyển vượt phần còn thiếu',
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('student_fee_credit_transfers', 0);
        $this->assertSame(200000.0, (float) $sourceFee->fresh()->paid_amount);
        $this->assertSame(250000.0, (float) $destinationFee->fresh()->paid_amount);
    }

    public function test_student_fee_update_uses_effective_paid_amount_after_credit_transfer_out(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        $schoolYear = $this->createSchoolYear();

        $sourceFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 600000,
            'paid_amount' => 400000,
            'status' => 'partial',
        ], 'Nguon');
        $destinationFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], 'Dich');

        $this->recordCompletedPayment($sourceFee, $admin, 400000, 'TRANSFER-CREDIT-004');

        app(StudentFeeCreditTransferService::class)->transfer(
            $sourceFee->fresh(),
            $destinationFee->fresh(),
            300000,
            'Chuyển để kiểm tra cập nhật',
            $admin->id
        );

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->put(route('admin.tuition.student-fees.update', $sourceFee->id), [
                'amount' => 150000,
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $response->assertSessionDoesntHaveErrors();

        $sourceFee->refresh();

        $this->assertSame(150000.0, (float) $sourceFee->amount);
        $this->assertSame(100000.0, (float) $sourceFee->paid_amount);
        $this->assertSame('partial', $sourceFee->status);
    }

    public function test_student_fee_delete_is_blocked_when_credit_transfer_history_exists(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        $schoolYear = $this->createSchoolYear();

        $sourceFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 600000,
            'paid_amount' => 250000,
            'status' => 'partial',
        ], 'Nguon');
        $destinationFee = $this->createStudentFeeForStudent($student, $schoolYear, [
            'amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], 'Dich');

        $this->recordCompletedPayment($sourceFee, $admin, 250000, 'TRANSFER-CREDIT-005');

        app(StudentFeeCreditTransferService::class)->transfer(
            $sourceFee->fresh(),
            $destinationFee->fresh(),
            150000,
            'Giữ lại lịch sử bù trừ',
            $admin->id
        );

        $response = $this
            ->actingAs($admin)
            ->delete(route('admin.tuition.student-fees.destroy', $sourceFee->id));

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $this->assertDatabaseHas('student_fees', [
            'id' => $sourceFee->id,
        ]);
    }

    protected function createAdmin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'CT' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'fullname' => 'Credit Transfer Student ' . $sequence,
            'birthdate' => '2014-04-15',
            'gender' => 'male',
            'email' => 'credit-transfer-student' . $sequence . '@example.test',
            'phone' => '0909000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '4A' . $sequence,
            'grade' => '4',
            'cohort' => '2025',
            'parent_name' => 'Credit Transfer Parent ' . $sequence,
            'parent_phone' => '0919000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'credit-transfer-parent' . $sequence . '@example.test',
            'portal_password' => '15042014',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'tieu_hoc',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createSchoolYear(): SchoolYear
    {
        static $sequence = 0;
        $sequence++;

        return SchoolYear::create([
            'name' => '2025-2026-transfer-' . $sequence,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);
    }

    protected function createStudentFeeForStudent(Student $student, SchoolYear $schoolYear, array $overrides = [], string $label = 'HocPhi'): StudentFee
    {
        static $sequence = 0;
        $sequence++;

        $feeType = FeeType::create([
            'name' => $label . ' Fee ' . $sequence,
            'description' => 'Credit transfer fee',
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $feeCollection = FeeCollection::create([
            'name' => $label . ' Collection ' . $sequence,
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
            'fee_collection_id' => $feeCollection->id,
            'amount' => 1000000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }

    protected function recordCompletedPayment(StudentFee $studentFee, User $user, float $amount, string $transactionId): TuitionPayment
    {
        return TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $user->id,
            'payment_method' => 'cash',
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'status' => 'completed',
            'paid_at' => now(),
        ]);
    }
}
