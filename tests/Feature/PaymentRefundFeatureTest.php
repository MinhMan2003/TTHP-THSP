<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\PaymentReceipt;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentRefundFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_refund_completed_payment_and_void_receipt(): void
    {
        $admin = $this->createAdminUser();
        $studentFee = $this->createStudentFee([
            'amount' => 800000,
            'paid_amount' => 800000,
            'status' => 'paid',
        ]);

        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'REFUND-001',
            'amount' => 800000,
            'status' => 'completed',
            'paid_at' => now()->subHour(),
        ]);

        $receipt = PaymentReceipt::create([
            'payment_id' => $payment->id,
            'receipt_number' => 'RCPT-REFUND-001',
            'student_name' => $studentFee->student->fullname,
            'class_name' => $studentFee->student->class_name,
            'school_year' => $studentFee->feeCollection->schoolYear->name,
            'fee_type_name' => $studentFee->feeCollection->feeType->name,
            'amount' => 800000,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.payments.show', $payment->id))
            ->post(route('admin.tuition.payments.refund', $payment->id), [
                'reason' => 'Thu trùng học phí tháng 9',
            ]);

        $response->assertRedirect(route('admin.tuition.payments.show', $payment->id));
        $response->assertSessionDoesntHaveErrors();

        $payment->refresh();
        $receipt->refresh();
        $studentFee->refresh();

        $this->assertSame('refunded', $payment->status);
        $this->assertNotNull($payment->refunded_at);
        $this->assertSame('Thu trùng học phí tháng 9', $payment->refund_reason);
        $this->assertNotNull($receipt->voided_at);
        $this->assertSame('Thu trùng học phí tháng 9', $receipt->void_reason);
        $this->assertSame(0.0, (float) $studentFee->paid_amount);
        $this->assertSame('unpaid', $studentFee->status);
    }

    public function test_cannot_refund_payment_that_is_not_completed(): void
    {
        $admin = $this->createAdminUser();
        $studentFee = $this->createStudentFee();

        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'REFUND-INVALID-001',
            'amount' => 250000,
            'status' => 'pending',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.payments.show', $payment->id))
            ->post(route('admin.tuition.payments.refund', $payment->id), [
                'reason' => 'Không hợp lệ',
            ]);

        $response->assertRedirect(route('admin.tuition.payments.show', $payment->id));
        $response->assertSessionHasErrors('reason');
        $this->assertSame('pending', (string) $payment->fresh()->status);
    }

    public function test_voided_receipt_views_show_invalid_notice(): void
    {
        $admin = $this->createAdminUser();
        $studentFee = $this->createStudentFee([
            'amount' => 600000,
            'paid_amount' => 600000,
            'status' => 'paid',
        ]);

        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'REFUND-VIEW-001',
            'amount' => 600000,
            'status' => 'refunded',
            'paid_at' => now()->subDay(),
            'refunded_at' => now(),
            'refund_reason' => 'Trả lại do chuyển lớp',
        ]);

        $receipt = PaymentReceipt::create([
            'payment_id' => $payment->id,
            'receipt_number' => 'RCPT-REFUND-VIEW-001',
            'student_name' => $studentFee->student->fullname,
            'class_name' => $studentFee->student->class_name,
            'school_year' => $studentFee->feeCollection->schoolYear->name,
            'fee_type_name' => $studentFee->feeCollection->feeType->name,
            'amount' => 600000,
            'payment_date' => now()->subDay()->toDateString(),
            'voided_at' => now(),
            'void_reason' => 'Trả lại do chuyển lớp',
        ]);

        $adminReceiptResponse = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.receipts.show', $receipt->id));

        $adminReceiptResponse->assertOk();
        $adminReceiptResponse->assertSeeText('Biên lai này đã hết hiệu lực.');
        $adminReceiptResponse->assertSeeText('Trả lại do chuyển lớp');

        $portalReceiptResponse = $this
            ->actingAs($admin)
            ->get(route('tuition.receipt', $receipt->id));

        $portalReceiptResponse->assertOk();
        $portalReceiptResponse->assertSeeText('không còn hiệu lực');
        $portalReceiptResponse->assertSeeText('Trả lại do chuyển lớp');
    }

    protected function createAdminUser(): User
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
            'student_code' => 'REF' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'fullname' => 'Refund Student ' . $sequence,
            'birthdate' => '2011-02-14',
            'gender' => 'female',
            'email' => 'refund-student' . $sequence . '@example.test',
            'phone' => '0909000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '9A' . $sequence,
            'grade' => '9',
            'cohort' => '2024',
            'parent_name' => 'Refund Parent ' . $sequence,
            'parent_phone' => '0919000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'refund-parent' . $sequence . '@example.test',
            'portal_password' => '14022011',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'thcs',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createStudentFee(array $overrides = []): StudentFee
    {
        static $sequence = 0;
        $sequence++;

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-' . $sequence,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Refund Fee ' . $sequence,
            'description' => 'Refund feature fee type',
            'amount' => 800000,
            'is_active' => true,
        ]);

        $student = $this->createStudent();

        $feeCollection = FeeCollection::create([
            'name' => 'Refund Collection ' . $sequence,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(15)->toDateString(),
            'amount' => 800000,
            'is_active' => true,
        ]);

        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => 800000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }
}
