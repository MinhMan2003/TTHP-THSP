<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditLogFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_creation_writes_admin_audit_log(): void
    {
        $admin = $this->createAdminUser();

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.store'), [
                'student_code' => 'PT26A001',
                'fullname' => 'Audit Student',
                'birthdate' => '2010-09-15',
                'gender' => 'female',
                'school_level' => 'thpt',
                'grade' => '10',
                'class_name' => '10A1',
                'cohort' => '2026',
                'email' => 'audit-student@example.test',
                'phone' => '0901001001',
                'parent_name' => 'Audit Parent',
                'parent_phone' => '0911001001',
                'parent_email' => 'audit-parent@example.test',
                'address' => 'Tra Vinh',
                'enrollment_status' => 'studying',
                'portal_password' => '15092010',
                'tuition_policy' => 'standard',
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'student.created',
            'subject_type' => 'Student',
        ]);

        $auditLog = AdminAuditLog::query()->latest('id')->first();

        $this->assertNotNull($auditLog);
        $this->assertSame('PT26A001', data_get($auditLog->metadata, 'student_code'));
        $this->assertSame($admin->id, $auditLog->user_id);
    }

    public function test_transaction_status_update_writes_admin_audit_log(): void
    {
        $admin = $this->createAdminUser();
        $studentFee = $this->createStudentFee();
        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'AUDIT-TX-001',
            'amount' => 500000,
            'status' => 'pending',
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.transactions.update-status', $payment->id), [
                'status' => 'completed',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'transaction.status_updated',
            'subject_type' => 'TuitionPayment',
            'subject_id' => $payment->id,
        ]);

        $auditLog = AdminAuditLog::query()
            ->where('action', 'transaction.status_updated')
            ->latest('id')
            ->first();

        $this->assertSame('pending', data_get($auditLog?->metadata, 'old_status'));
        $this->assertSame('completed', data_get($auditLog?->metadata, 'new_status'));
    }

    public function test_accountant_can_view_audit_log_page(): void
    {
        $admin = $this->createAdminUser();
        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);

        AdminAuditLog::create([
            'user_id' => $admin->id,
            'action' => 'student.created',
            'subject_type' => 'Student',
            'subject_id' => 1,
            'subject_label' => 'AUD002 - Student Audit',
            'description' => 'Tạo hồ sơ học sinh mới.',
            'metadata' => [
                'student_code' => 'AUD002',
            ],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ]);

        $response = $this
            ->actingAs($accountant)
            ->get(route('admin.tuition.audit-logs.index'));

        $response->assertOk();
        $response->assertSeeText('AUD002 - Student Audit');
        $response->assertSeeText('student.created');
    }

    public function test_manual_transaction_status_update_recalculates_student_fee_balance(): void
    {
        $admin = $this->createAdminUser();
        $studentFee = $this->createStudentFee([
            'amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $payment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'AUDIT-TX-BALANCE-001',
            'amount' => 500000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tuition.transactions.update-status', $payment->id), [
                'status' => 'completed',
            ])
            ->assertRedirect();

        $studentFee->refresh();
        $payment->refresh();

        $this->assertSame('completed', $payment->status);
        $this->assertSame(500000.0, (float) $studentFee->paid_amount);
        $this->assertSame('paid', $studentFee->status);

        $this->actingAs($admin)
            ->post(route('admin.tuition.transactions.update-status', $payment->id), [
                'status' => 'cancelled',
            ])
            ->assertRedirect();

        $studentFee->refresh();
        $payment->refresh();

        $this->assertSame('cancelled', $payment->status);
        $this->assertSame(0.0, (float) $studentFee->paid_amount);
        $this->assertSame('unpaid', $studentFee->status);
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
            'student_code' => 'AUDST' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Student ' . $sequence,
            'birthdate' => '2010-03-10',
            'gender' => 'female',
            'email' => 'student' . $sequence . '@example.test',
            'phone' => '0900000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '10A' . $sequence,
            'grade' => '10',
            'cohort' => '2026',
            'parent_name' => 'Parent ' . $sequence,
            'parent_phone' => '0911000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'parent' . $sequence . '@example.test',
            'portal_password' => '10032010',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'thpt',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createStudentFee(array $overrides = []): StudentFee
    {
        static $sequence = 0;
        $sequence++;

        $student = $this->createStudent([
            'student_code' => 'AUDFEE' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2026-2027-' . $sequence,
            'start_year' => 2026,
            'end_year' => 2027,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Audit Fee ' . $sequence,
            'description' => 'Audit fee',
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $feeCollection = FeeCollection::create([
            'name' => 'Audit Collection ' . $sequence,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(7)->toDateString(),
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
}
