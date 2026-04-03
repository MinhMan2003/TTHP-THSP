<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReceiptEmailJob;
use App\Mail\PaymentReceiptMail;
use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\PaymentReceipt;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Services\PaymentReceiptEmailService;
use App\Services\PayOSService;
use App\Services\ReceiptPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class PaymentReceiptEmailFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_manual_payment_queues_receipt_email_to_parent_after_completion(): void
    {
        Queue::fake();

        $admin = $this->createAdminUser();
        $student = $this->createStudent([
            'student_code' => 'RCPT001',
            'parent_email' => 'receipt-parent@example.test',
            'email' => 'receipt-student@example.test',
        ]);
        $schoolYear = $this->createSchoolYear();
        $studentFee = $this->createStudentFeeForStudent($student, $schoolYear, 'Thu hoc phi thang 9', 450000);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.payments.record'), [
                'student_fee_id' => $studentFee->id,
                'amount' => 450000,
                'payment_method' => 'cash',
            ]);

        $payment = TuitionPayment::query()->first();

        $response->assertRedirect(route('admin.tuition.payments.index'));
        $this->assertNotNull($payment);
        $this->assertSame('completed', $payment->status);
        $this->assertDatabaseHas('payment_receipts', [
            'payment_id' => $payment->id,
        ]);

        Queue::assertPushed(SendPaymentReceiptEmailJob::class, function (SendPaymentReceiptEmailJob $job) use ($payment) {
            return $job->paymentId === $payment->id
                && ($job->options['source'] ?? null) === 'admin_manual_payment'
                && ($job->options['recipient_email'] ?? null) === 'receipt-parent@example.test';
        });

        $payload = json_decode((string) $payment->fresh()->payment_data, true);

        $this->assertSame('receipt-parent@example.test', data_get($payload, 'receipt_email.recipient_email'));
        $this->assertTrue(str_starts_with((string) data_get($payload, 'receipt_email.group_key'), 'transaction:CASH'));
        $this->assertNotNull(data_get($payload, 'receipt_email.queued_at'));
    }

    public function test_payos_return_queues_single_receipt_email_for_completed_payment_group(): void
    {
        Queue::fake();

        $student = $this->createStudent([
            'student_code' => 'RCPT002',
            'parent_email' => 'group-parent@example.test',
        ]);
        $schoolYear = $this->createSchoolYear();
        $feeA = $this->createStudentFeeForStudent($student, $schoolYear, 'Khoan A', 300000);
        $feeB = $this->createStudentFeeForStudent($student, $schoolYear, 'Khoan B', 250000);

        $paymentA = TuitionPayment::create([
            'student_fee_id' => $feeA->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => '900009999',
            'order_code' => '900009999',
            'amount' => 300000,
            'status' => 'pending',
        ]);
        TuitionPayment::create([
            'student_fee_id' => $feeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => '900009999',
            'order_code' => '900009999',
            'amount' => 250000,
            'status' => 'pending',
        ]);

        $payOSService = Mockery::mock(PayOSService::class);
        $payOSService->shouldReceive('getPaymentInfo')
            ->once()
            ->with('900009999')
            ->andReturn([
                'success' => true,
                'data' => [
                    'status' => 'PAID',
                    'code' => '00',
                ],
            ]);
        $this->app->instance(PayOSService::class, $payOSService);

        $response = $this->get(route('tuition.payos.return', [
            'orderCode' => '900009999',
        ]));

        $response->assertRedirect();
        $this->assertDatabaseCount('payment_receipts', 2);
        $this->assertDatabaseHas('payments', [
            'id' => $paymentA->id,
            'status' => 'completed',
        ]);

        Queue::assertPushed(SendPaymentReceiptEmailJob::class, 1);
        Queue::assertPushed(SendPaymentReceiptEmailJob::class, function (SendPaymentReceiptEmailJob $job) use ($paymentA) {
            return $job->paymentId === $paymentA->id
                && ($job->options['group_key'] ?? null) === 'transaction:900009999'
                && ($job->options['recipient_email'] ?? null) === 'group-parent@example.test';
        });

        $payload = json_decode((string) $paymentA->fresh()->payment_data, true);

        $this->assertSame('transaction:900009999', data_get($payload, 'receipt_email.group_key'));
        $this->assertNotNull(data_get($payload, 'receipt_email.queued_at'));
    }

    public function test_receipt_email_job_sends_grouped_receipts_to_parent(): void
    {
        Mail::fake();

        $student = $this->createStudent([
            'student_code' => 'RCPT003',
            'parent_email' => 'sent-parent@example.test',
        ]);
        $schoolYear = $this->createSchoolYear();
        $feeA = $this->createStudentFeeForStudent($student, $schoolYear, 'Khoan gui A', 350000, [
            'paid_amount' => 350000,
            'status' => 'paid',
        ]);
        $feeB = $this->createStudentFeeForStudent($student, $schoolYear, 'Khoan gui B', 150000, [
            'paid_amount' => 150000,
            'status' => 'paid',
        ]);

        $paymentA = TuitionPayment::create([
            'student_fee_id' => $feeA->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'RCPTGROUP001',
            'order_code' => 'RCPTGROUP001',
            'amount' => 350000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);
        $paymentB = TuitionPayment::create([
            'student_fee_id' => $feeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'RCPTGROUP001',
            'order_code' => 'RCPTGROUP001',
            'amount' => 150000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        PaymentReceipt::create([
            'payment_id' => $paymentA->id,
            'receipt_number' => 'RCPT-GROUP-001',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => 'Khoan gui A',
            'amount' => 350000,
            'payment_date' => now()->toDateString(),
        ]);
        PaymentReceipt::create([
            'payment_id' => $paymentB->id,
            'receipt_number' => 'RCPT-GROUP-002',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => 'Khoan gui B',
            'amount' => 150000,
            'payment_date' => now()->toDateString(),
        ]);

        $receiptPdfService = Mockery::mock(ReceiptPdfService::class);
        $receiptPdfService->shouldReceive('render')
            ->once()
            ->andReturn('%PDF-group-receipt%');
        $this->app->instance(ReceiptPdfService::class, $receiptPdfService);

        $job = new SendPaymentReceiptEmailJob($paymentA->id, [
            'recipient_email' => 'sent-parent@example.test',
            'group_key' => 'transaction:RCPTGROUP001',
        ]);

        $job->handle(app(PaymentReceiptEmailService::class));

        Mail::assertSent(PaymentReceiptMail::class, 1);
        Mail::assertSent(PaymentReceiptMail::class, function (PaymentReceiptMail $mail) {
            return $mail->hasTo('sent-parent@example.test')
                && count($mail->receipts) === 2
                && count($mail->attachmentsData) === 1
                && (($mail->attachmentsData[0]['filename'] ?? null) === 'bien-lai-giao-dich-RCPTGROUP001.pdf')
                && ($mail->meta['transaction_id'] ?? null) === 'RCPTGROUP001';
        });

        $payload = json_decode((string) $paymentA->fresh()->payment_data, true);

        $this->assertNotNull(data_get($payload, 'receipt_email.sent_at'));
        $this->assertSame([
            'RCPT-GROUP-001',
            'RCPT-GROUP-002',
        ], data_get($payload, 'receipt_email.receipt_numbers'));
    }

    public function test_grouped_receipt_email_for_multiple_students_lists_all_students(): void
    {
        Mail::fake();

        $schoolYear = $this->createSchoolYear();
        $studentA = $this->createStudent([
            'student_code' => 'RCPTM001',
            'fullname' => 'Receipt Multi Student A',
            'class_name' => 'Chồi A',
            'parent_email' => 'multi-parent@example.test',
        ]);
        $studentB = $this->createStudent([
            'student_code' => 'RCPTM002',
            'fullname' => 'Receipt Multi Student B',
            'class_name' => 'Chồi B',
            'parent_email' => 'multi-parent@example.test',
        ]);
        $feeA = $this->createStudentFeeForStudent($studentA, $schoolYear, 'Khoan multi A', 210000, [
            'paid_amount' => 210000,
            'status' => 'paid',
        ]);
        $feeB = $this->createStudentFeeForStudent($studentB, $schoolYear, 'Khoan multi B', 310000, [
            'paid_amount' => 310000,
            'status' => 'paid',
        ]);

        $paymentA = TuitionPayment::create([
            'student_fee_id' => $feeA->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'RCPTMULTI001',
            'order_code' => 'RCPTMULTI001',
            'amount' => 210000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);
        $paymentB = TuitionPayment::create([
            'student_fee_id' => $feeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'RCPTMULTI001',
            'order_code' => 'RCPTMULTI001',
            'amount' => 310000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        PaymentReceipt::create([
            'payment_id' => $paymentA->id,
            'receipt_number' => 'RCPT-MULTI-001',
            'student_name' => $studentA->fullname,
            'class_name' => $studentA->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => 'Khoan multi A',
            'amount' => 210000,
            'payment_date' => now()->toDateString(),
        ]);
        PaymentReceipt::create([
            'payment_id' => $paymentB->id,
            'receipt_number' => 'RCPT-MULTI-002',
            'student_name' => $studentB->fullname,
            'class_name' => $studentB->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => 'Khoan multi B',
            'amount' => 310000,
            'payment_date' => now()->toDateString(),
        ]);

        $receiptPdfService = Mockery::mock(ReceiptPdfService::class);
        $receiptPdfService->shouldReceive('render')
            ->once()
            ->andReturn('%PDF-multi-student-receipt%');
        $this->app->instance(ReceiptPdfService::class, $receiptPdfService);

        $job = new SendPaymentReceiptEmailJob($paymentA->id, [
            'recipient_email' => 'multi-parent@example.test',
            'group_key' => 'transaction:RCPTMULTI001',
        ]);

        $job->handle(app(PaymentReceiptEmailService::class));

        Mail::assertSent(PaymentReceiptMail::class, function (PaymentReceiptMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('multi-parent@example.test')
                && (($mail->meta['transaction_id'] ?? null) === 'RCPTMULTI001')
                && count($mail->studentData['students'] ?? []) === 2
                && str_contains($mail->envelope()->subject, '2 học sinh')
                && str_contains($html, 'Receipt Multi Student A')
                && str_contains($html, 'Receipt Multi Student B')
                && str_contains($html, 'RCPTM001')
                && str_contains($html, 'RCPTM002');
        });
    }

    public function test_receipt_email_queue_skips_placeholder_local_email(): void
    {
        Queue::fake();

        $student = $this->createStudent([
            'student_code' => 'RCPT004',
            'parent_email' => 'phuhuynh.rcpt004@thsptravinh.local',
            'email' => null,
        ]);
        $schoolYear = $this->createSchoolYear();
        $studentFee = $this->createStudentFeeForStudent($student, $schoolYear, 'Khoan local email', 280000, [
            'paid_amount' => 280000,
            'status' => 'paid',
        ]);

        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => null,
            'payment_method' => 'cash',
            'transaction_id' => 'RCPTLOCAL001',
            'order_code' => 'RCPTLOCAL001',
            'amount' => 280000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        PaymentReceipt::create([
            'payment_id' => $payment->id,
            'receipt_number' => 'RCPT-LOCAL-001',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => 'Khoan local email',
            'amount' => 280000,
            'payment_date' => now()->toDateString(),
        ]);

        $result = app(PaymentReceiptEmailService::class)->queueForPayment($payment);

        $this->assertSame('skipped_missing_email', $result['status']);
        Queue::assertNothingPushed();
    }

    protected function createAdminUser(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
    }

    protected function createSchoolYear(): SchoolYear
    {
        static $sequence = 0;
        $sequence++;

        return SchoolYear::create([
            'name' => '2025-2026-receipt-' . $sequence,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'REMAIL' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Receipt Student ' . $sequence,
            'birthdate' => '2014-05-10',
            'gender' => 'female',
            'email' => 'receipt-student-' . $sequence . '@example.test',
            'phone' => '0909333' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '4A' . $sequence,
            'grade' => '4',
            'cohort' => '2026',
            'parent_name' => 'Receipt Parent ' . $sequence,
            'parent_phone' => '0919444' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'receipt-parent-' . $sequence . '@example.test',
            'portal_password' => '10052014',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'tieu_hoc',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createStudentFeeForStudent(
        Student $student,
        SchoolYear $schoolYear,
        string $feeTypeName,
        float $amount,
        array $overrides = []
    ): StudentFee {
        static $sequence = 0;
        $sequence++;

        $feeType = FeeType::create([
            'name' => $feeTypeName,
            'description' => 'Receipt email test fee type ' . $sequence,
            'amount' => $amount,
            'is_active' => true,
        ]);

        $collection = FeeCollection::create([
            'name' => 'Receipt Collection ' . $sequence,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => $amount,
            'is_active' => true,
        ]);

        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $collection->id,
            'amount' => $amount,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }
}
