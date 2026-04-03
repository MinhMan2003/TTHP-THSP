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
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SmokeFlowRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_collection_generate_fee_record_payment_and_open_receipt(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();
        $student = $this->createStudent([
            'student_code' => 'SMOKE001',
            'fullname' => 'Smoke Student',
            'grade' => '12',
            'class_name' => '12A1',
        ]);

        $storeResponse = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.fee-collections.store'), [
                'name' => 'Smoke Collection',
                'school_year_id' => $schoolYear->id,
                'fee_type_id' => $feeType->id,
                'grade' => '12',
                'semester' => '1',
                'due_date' => '2025-10-15',
                'amount' => 1500000,
                'is_active' => 1,
            ]);

        $storeResponse->assertRedirect(route('admin.tuition.fee-collections.index'));

        $feeCollection = FeeCollection::query()->where('name', 'Smoke Collection')->first();

        $this->assertNotNull($feeCollection);

        $generateResponse = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.fee-collections.generate'), [
                'fee_collection_id' => $feeCollection->id,
            ]);

        $generateResponse->assertRedirect(route('admin.tuition.student-fees.index'));

        $studentFee = StudentFee::query()
            ->where('student_id', $student->id)
            ->where('fee_collection_id', $feeCollection->id)
            ->first();

        $this->assertNotNull($studentFee);

        $recordResponse = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.payments.record'), [
                'student_fee_id' => $studentFee->id,
                'amount' => 500000,
                'payment_method' => 'cash',
            ]);

        $recordResponse->assertRedirect(route('admin.tuition.payments.index'));

        $payment = TuitionPayment::query()->where('student_fee_id', $studentFee->id)->first();

        $this->assertNotNull($payment);
        $this->assertSame('completed', $payment->status);
        $this->assertSame(500000.0, (float) $payment->amount);
        $this->assertSame(500000.0, (float) $studentFee->fresh()->paid_amount);
        $this->assertSame('partial', $studentFee->fresh()->status);

        $receipt = PaymentReceipt::query()->where('payment_id', $payment->id)->first();

        $this->assertNotNull($receipt);

        $receiptResponse = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.receipts.show', $receipt->id));

        $receiptResponse->assertOk();
        $receiptResponse->assertSeeText($receipt->receipt_number);
        $receiptResponse->assertSeeText('Smoke Student');
    }

    public function test_admin_can_create_collection_with_inline_custom_fee_type_without_duplicates(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $existingFeeType = $this->createFeeType([
            'name' => 'Phí trải nghiệm STEM',
            'amount' => 120000,
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.fee-collections.store'), [
                'name' => 'Đợt STEM tháng 10',
                'school_year_id' => $schoolYear->id,
                'custom_fee_type_name' => 'Phí trải nghiệm STEM',
                'grade' => '12',
                'semester' => '1',
                'due_date' => '2025-10-15',
                'amount' => 275000,
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('admin.tuition.fee-collections.index'));

        $this->assertSame(1, FeeType::query()->where('name', 'Phí trải nghiệm STEM')->count());

        $feeCollection = FeeCollection::query()->where('name', 'Đợt STEM tháng 10')->first();

        $this->assertNotNull($feeCollection);
        $this->assertSame($existingFeeType->id, $feeCollection->fee_type_id);
        $this->assertSame(275000.0, (float) $feeCollection->amount);
    }

    public function test_admin_can_bulk_create_collections_from_custom_fee_item_lines(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.fee-collections.bulk-store'), [
                'school_year_id' => $schoolYear->id,
                'grade' => '12',
                'semester' => '1',
                'due_date' => '2025-10-15',
                'amount' => 300000,
                'custom_fee_items' => "Phí câu lạc bộ\nQuỹ dã ngoại|450000",
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('admin.tuition.fee-collections.index'));

        $clubFeeType = FeeType::query()->where('name', 'Phí câu lạc bộ')->first();
        $tripFeeType = FeeType::query()->where('name', 'Quỹ dã ngoại')->first();

        $this->assertNotNull($clubFeeType);
        $this->assertNotNull($tripFeeType);

        $this->assertDatabaseHas('fee_collections', [
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $clubFeeType->id,
            'grade' => '12',
            'semester' => '1',
            'amount' => 300000,
        ]);

        $this->assertDatabaseHas('fee_collections', [
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $tripFeeType->id,
            'grade' => '12',
            'semester' => '1',
            'amount' => 450000,
        ]);
    }

    public function test_admin_can_delete_student_and_related_records(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear([
            'name' => '2026-2027',
            'start_year' => 2026,
            'end_year' => 2027,
        ]);
        $feeType = $this->createFeeType([
            'name' => 'Delete Fee',
        ]);
        $student = $this->createStudent([
            'student_code' => 'DEL001',
            'fullname' => 'Delete Student',
        ]);
        $linkedUser = User::factory()->create([
            'student_id' => $student->id,
            'role' => User::ROLE_STUDENT,
            'name' => 'Delete Student Account',
            'email' => 'delete-student@example.test',
        ]);
        $feeCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Delete Collection',
            'grade' => $student->grade,
            'semester' => '1',
            'due_date' => '2026-09-15',
        ]);
        $studentFee = $this->createStudentFee($student, $feeCollection, [
            'amount' => 700000,
            'paid_amount' => 700000,
            'status' => 'paid',
        ]);
        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'DELETEPAY001',
            'amount' => 700000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);
        $receipt = PaymentReceipt::create([
            'payment_id' => $payment->id,
            'receipt_number' => 'RCPT-DEL-001',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => $feeType->name,
            'amount' => 700000,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->delete(route('admin.tuition.students.destroy', $student->id));

        $response->assertRedirect(route('admin.tuition.students.index'));
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('student_fees', ['id' => $studentFee->id]);
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertDatabaseMissing('payment_receipts', ['id' => $receipt->id]);
        $this->assertDatabaseMissing('users', ['id' => $linkedUser->id]);
    }

    public function test_signed_public_success_and_receipt_pages_render_for_completed_payment(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType([
            'name' => 'Public Fee',
        ]);
        $student = $this->createStudent([
            'student_code' => 'PUB001',
            'fullname' => 'Public Smoke Student',
        ]);
        $feeCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Public Collection',
            'grade' => $student->grade,
            'semester' => '1',
            'due_date' => '2025-09-20',
        ]);
        $studentFee = $this->createStudentFee($student, $feeCollection, [
            'amount' => 900000,
            'paid_amount' => 900000,
            'status' => 'paid',
        ]);
        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'payos',
            'transaction_id' => 'PUBLICPAY001',
            'amount' => 900000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);
        $receipt = PaymentReceipt::create([
            'payment_id' => $payment->id,
            'receipt_number' => 'RCPT-PUBLIC-001',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => $feeType->name,
            'amount' => 900000,
            'payment_date' => now()->toDateString(),
        ]);

        $successUrl = URL::temporarySignedRoute('tuition.success.public', now()->addMinutes(30), [
            'id' => $payment->id,
            'transaction' => $payment->transaction_id,
            'count' => 1,
        ]);

        $successResponse = $this->get($successUrl);
        $successResponse->assertOk();
        $successResponse->assertSeeText('Public Smoke Student');
        $successResponse->assertSeeText($payment->transaction_id);
        $successResponse->assertSee('/payos/history/' . $payment->id, false);

        $receiptUrl = URL::temporarySignedRoute('tuition.receipt.public', now()->addMinutes(30), [
            'id' => $receipt->id,
        ]);

        $receiptResponse = $this->get($receiptUrl);
        $receiptResponse->assertOk();
        $receiptResponse->assertSeeText('Public Smoke Student');
        $receiptResponse->assertSeeText('RCPT-PUBLIC-001');

        $historyUrl = URL::temporarySignedRoute('tuition.history.public', now()->addMinutes(30), [
            'id' => $payment->id,
            'transaction' => $payment->transaction_id,
        ]);

        $historyResponse = $this->get($historyUrl);
        $historyResponse->assertOk();
        $historyResponse->assertSeeText('Public Smoke Student');
        $historyResponse->assertSeeText('Public Fee');

        $transactionReceiptUrl = URL::temporarySignedRoute('tuition.receipt.transaction.public', now()->addMinutes(30), [
            'transactionId' => $payment->transaction_id,
        ]);

        $transactionReceiptResponse = $this->get($transactionReceiptUrl);
        $transactionReceiptResponse->assertOk();
        $transactionReceiptResponse->assertSeeText('Public Smoke Student');
    }

    public function test_portal_success_page_renders_history_link_for_completed_payment(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear([
            'name' => '2026-2027',
            'start_year' => 2026,
            'end_year' => 2027,
        ]);
        $feeType = $this->createFeeType([
            'name' => 'Portal Fee',
        ]);
        $student = $this->createStudent([
            'student_code' => 'PORTAL001',
            'fullname' => 'Portal Success Student',
        ]);
        $feeCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Portal Collection',
            'grade' => $student->grade,
            'semester' => '1',
            'due_date' => '2026-09-20',
        ]);
        $studentFee = $this->createStudentFee($student, $feeCollection, [
            'amount' => 500000,
            'paid_amount' => 500000,
            'status' => 'paid',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'payos',
            'transaction_id' => 'PORTALPAY001',
            'amount' => 500000,
            'status' => 'completed',
            'paid_at' => now(),
            'payer_name' => 'Portal Parent',
        ]);

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->get(route('tuition.success', [
                'id' => TuitionPayment::query()->where('transaction_id', 'PORTALPAY001')->value('id'),
                'transaction' => 'PORTALPAY001',
                'count' => 1,
            ]));

        $response->assertOk();
        $response->assertSeeText('Portal Success Student');
        $response->assertSee('/lich-su-dong-hoc-phi', false);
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
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ], $overrides));
    }

    protected function createFeeType(array $overrides = []): FeeType
    {
        static $sequence = 0;
        $sequence++;

        return FeeType::create(array_merge([
            'name' => 'Smoke Fee ' . $sequence,
            'description' => 'Smoke fee type',
            'amount' => 1500000,
            'is_active' => true,
        ], $overrides));
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'SMK' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Smoke Student ' . $sequence,
            'birthdate' => '2010-05-20',
            'gender' => 'male',
            'email' => 'smoke-student' . $sequence . '@example.test',
            'phone' => '090000' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'class_name' => '12A' . $sequence,
            'grade' => '12',
            'cohort' => '2025',
            'parent_name' => 'Smoke Parent ' . $sequence,
            'parent_phone' => '091100' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'parent_email' => 'smoke-parent' . $sequence . '@example.test',
            'portal_password' => '20052010',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'thpt',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createFeeCollection(SchoolYear $schoolYear, FeeType $feeType, array $overrides = []): FeeCollection
    {
        return FeeCollection::create(array_merge([
            'name' => 'Smoke Collection ' . $feeType->id,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => '12',
            'semester' => '1',
            'student_id' => null,
            'due_date' => '2025-10-15',
            'amount' => 1500000,
            'is_active' => true,
        ], $overrides));
    }

    protected function createStudentFee(Student $student, FeeCollection $feeCollection, array $overrides = []): StudentFee
    {
        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => (float) $feeCollection->amount,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }
}
