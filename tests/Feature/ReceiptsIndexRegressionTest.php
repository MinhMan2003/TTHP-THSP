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

class ReceiptsIndexRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipts_index_renders_with_dark_mode_styling_changes(): void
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
            'name' => 'Phí học liệu',
            'description' => 'Khoản thu kiểm tra biên lai',
            'amount' => 2600000,
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_code' => 'MN25RCPT01',
            'fullname' => 'Học sinh biên lai',
            'birthdate' => '2020-03-10',
            'class_name' => 'Lá B',
            'grade' => 'Lá',
            'school_level' => 'mam_non',
            'status' => true,
        ]);

        $collection = FeeCollection::create([
            'name' => 'Đợt thu học liệu',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '2',
            'student_id' => null,
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => 2600000,
            'is_active' => true,
        ]);

        $studentFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $collection->id,
            'amount' => 2600000,
            'paid_amount' => 2600000,
            'status' => 'paid',
        ]);

        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'RCPT-TEST-001',
            'amount' => 2600000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        PaymentReceipt::create([
            'payment_id' => $payment->id,
            'receipt_number' => 'BL-TEST-001',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => $feeType->name,
            'amount' => 2600000,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->withCookie('ui_theme', 'dark')
            ->get(route('admin.tuition.receipts.index'));

        $response->assertOk();
        $response->assertSeeText('Danh sách biên lai gộp');
        $response->assertSeeText('BL-TEST-001');
        $response->assertSeeText('Học sinh biên lai');
        $response->assertSee('receipts-page', false);
        $response->assertSee('receipts-table-card', false);
    }

    public function test_receipts_index_groups_receipts_of_same_student_and_transaction(): void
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

        $feeTypeOne = FeeType::create([
            'name' => 'Học phí học kỳ 2',
            'description' => 'Khoản thu 1',
            'amount' => 3400000,
            'is_active' => true,
        ]);

        $feeTypeTwo = FeeType::create([
            'name' => 'Quỹ hoạt động giáo dục',
            'description' => 'Khoản thu 2',
            'amount' => 1300000,
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_code' => 'TH25GROUP01',
            'fullname' => 'Trần Thanh Như',
            'birthdate' => '2019-05-10',
            'class_name' => '1B',
            'grade' => '1',
            'school_level' => 'tieu_hoc',
            'status' => true,
        ]);

        $collectionOne = FeeCollection::create([
            'name' => 'Đợt thu học phí học kỳ 2',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeTypeOne->id,
            'grade' => $student->grade,
            'semester' => '2',
            'student_id' => null,
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => 3400000,
            'is_active' => true,
        ]);

        $collectionTwo = FeeCollection::create([
            'name' => 'Đợt thu quỹ hoạt động',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeTypeTwo->id,
            'grade' => $student->grade,
            'semester' => '2',
            'student_id' => null,
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => 1300000,
            'is_active' => true,
        ]);

        $studentFeeOne = StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $collectionOne->id,
            'amount' => 3400000,
            'paid_amount' => 3400000,
            'status' => 'paid',
        ]);

        $studentFeeTwo = StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $collectionTwo->id,
            'amount' => 1300000,
            'paid_amount' => 1300000,
            'status' => 'paid',
        ]);

        $transactionId = 'PAYOS260325203148919';

        $paymentOne = TuitionPayment::create([
            'student_fee_id' => $studentFeeOne->id,
            'user_id' => $admin->id,
            'payment_method' => 'payos',
            'transaction_id' => $transactionId,
            'amount' => 3400000,
            'status' => 'completed',
            'paid_at' => now()->subMinute(),
        ]);

        $paymentTwo = TuitionPayment::create([
            'student_fee_id' => $studentFeeTwo->id,
            'user_id' => $admin->id,
            'payment_method' => 'payos',
            'transaction_id' => $transactionId,
            'amount' => 1300000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        PaymentReceipt::create([
            'payment_id' => $paymentOne->id,
            'receipt_number' => 'RCPT-TEST-001',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => $feeTypeOne->name,
            'amount' => 3400000,
            'payment_date' => now()->toDateString(),
        ]);

        PaymentReceipt::create([
            'payment_id' => $paymentTwo->id,
            'receipt_number' => 'RCPT-TEST-002',
            'student_name' => $student->fullname,
            'class_name' => $student->class_name,
            'school_year' => $schoolYear->name,
            'fee_type_name' => $feeTypeTwo->name,
            'amount' => 1300000,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.receipts.index'));

        $response->assertOk();
        $response->assertSeeText('Danh sách biên lai gộp');
        $response->assertSeeText('Trần Thanh Như');
        $response->assertSeeText('GD-' . $transactionId);
        $response->assertSeeText('2 biên lai gốc');
        $response->assertSeeText('2 khoản thu');
        $response->assertSeeText('4.700.000đ');
        $response->assertSee(route('tuition.receipt.transaction', $transactionId), false);
    }
}
