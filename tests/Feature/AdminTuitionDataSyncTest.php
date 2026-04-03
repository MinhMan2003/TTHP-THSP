<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\ParentAccount;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTuitionDataSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_student_keeps_existing_linked_user_account(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $student = $this->createStudent([
            'student_code' => 'PT23A001',
            'fullname' => 'Student Before',
            'email' => 'student-before@example.test',
        ]);

        $linkedUser = User::factory()->create([
            'student_id' => $student->id,
            'role' => User::ROLE_STUDENT,
            'name' => 'Linked Student Account',
            'email' => 'linked-student@example.test',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.students.show', $student->id))
            ->put(route('admin.tuition.students.update', $student->id), $this->studentPayload($student, [
                'fullname' => 'Student After',
            ]));

        $response->assertRedirect(route('admin.tuition.students.show', $student->id));
        $response->assertSessionHas('success_modal');
        $this->assertDatabaseHas('users', [
            'id' => $linkedUser->id,
            'student_id' => $student->id,
            'email' => 'linked-student@example.test',
        ]);
    }

    public function test_student_fee_update_rejects_amount_lower_than_completed_payments(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $studentFee = $this->createStudentFee();

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'SYNC-FEE-001',
            'amount' => 500000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $studentFee->update([
            'paid_amount' => 500000,
            'status' => 'partial',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->put(route('admin.tuition.student-fees.update', $studentFee->id), [
                'amount' => 400000,
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $response->assertSessionHasErrors('amount');
        $this->assertSame(1000000.0, (float) $studentFee->fresh()->amount);
        $this->assertSame(500000.0, (float) $studentFee->fresh()->paid_amount);
    }

    public function test_student_fee_delete_is_blocked_when_payments_exist(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $studentFee = $this->createStudentFee();

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'SYNC-FEE-DELETE-001',
            'amount' => 100000,
            'status' => 'pending',
        ]);

        $response = $this
            ->actingAs($admin)
            ->delete(route('admin.tuition.student-fees.destroy', $studentFee->id));

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $this->assertDatabaseHas('student_fees', [
            'id' => $studentFee->id,
        ]);
    }

    public function test_payment_delete_recalculates_fee_from_remaining_completed_payments(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $studentFee = $this->createStudentFee([
            'amount' => 1000000,
            'paid_amount' => 700000,
            'status' => 'partial',
        ]);

        $deletedPayment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'SYNC-PAYMENT-DELETE-001',
            'amount' => 400000,
            'status' => 'completed',
            'paid_at' => now()->subDay(),
        ]);

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'SYNC-PAYMENT-DELETE-002',
            'amount' => 300000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->delete(route('admin.tuition.payments.destroy', $deletedPayment->id));

        $response->assertRedirect(route('admin.tuition.payments.index'));
        $this->assertDatabaseMissing('payments', [
            'id' => $deletedPayment->id,
        ]);
        $this->assertSame(300000.0, (float) $studentFee->fresh()->paid_amount);
        $this->assertSame('partial', $studentFee->fresh()->status);
    }

    public function test_updating_parent_email_syncs_parent_portal_account(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $student = $this->createStudent([
            'student_code' => 'PT23A002',
            'parent_phone' => '0911999888',
            'parent_email' => 'old.parent@example.test',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.students.show', $student->id))
            ->put(route('admin.tuition.students.update', $student->id), $this->studentPayload($student, [
                'parent_email' => 'new.parent@example.test',
            ]));

        $response->assertRedirect(route('admin.tuition.students.show', $student->id));
        $response->assertSessionHas('success_modal');
        $this->assertDatabaseHas('parent_accounts', [
            'email' => 'new.parent@example.test',
        ]);
        $this->assertDatabaseMissing('parent_accounts', [
            'email' => 'old.parent@example.test',
        ]);
    }

    public function test_updating_parent_email_does_not_auto_assign_historical_fee_collections(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $student = $this->createStudent([
            'student_code' => 'MN26A012',
            'school_level' => 'mam_non',
            'grade' => 'Chồi',
            'class_name' => 'Chồi 1',
            'cohort' => '2026',
            'parent_email' => 'old.history@example.test',
        ]);

        $historicalCollection = $this->createFeeCollectionForStudentGrade($student, 2024, true, 'Historical fee');
        $currentCollection = $this->createFeeCollectionForStudentGrade($student, 2025, true, 'Current fee');

        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $currentCollection->id,
            'amount' => 100000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.students.show', $student->id))
            ->put(route('admin.tuition.students.update', $student->id), $this->studentPayload($student, [
                'parent_email' => 'new.history@example.test',
            ]));

        $response->assertRedirect(route('admin.tuition.students.show', $student->id));
        $response->assertSessionHas('success_modal');
        $this->assertDatabaseMissing('student_fees', [
            'student_id' => $student->id,
            'fee_collection_id' => $historicalCollection->id,
        ]);
        $this->assertDatabaseHas('student_fees', [
            'student_id' => $student->id,
            'fee_collection_id' => $currentCollection->id,
        ]);
    }

    public function test_new_student_only_auto_assigns_current_active_school_year_fees(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $historicalCollection = $this->createFeeCollection([
            'name' => 'Historical collection',
            'school_year_name' => '2024-2025',
            'start_year' => 2024,
            'end_year' => 2025,
            'grade' => '12',
            'is_active' => true,
        ]);
        $currentCollection = $this->createFeeCollection([
            'name' => 'Current collection',
            'school_year_name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'grade' => '12',
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.store'), [
                'student_code' => 'PT26A050',
                'fullname' => 'Fresh Student',
                'birthdate' => '2010-03-10',
                'gender' => 'female',
                'school_level' => 'thpt',
                'grade' => '12',
                'class_name' => '12A1',
                'cohort' => '2026',
                'email' => 'fresh-student@example.test',
                'phone' => '0900123456',
                'parent_name' => 'Fresh Parent',
                'parent_phone' => '0911123456',
                'parent_email' => 'fresh-parent@example.test',
                'address' => 'Tra Vinh',
                'enrollment_status' => 'studying',
                'portal_password' => '10032010',
                'tuition_policy' => 'standard',
                'tuition_discount_percent' => 0,
                'tuition_discount_amount' => 0,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));

        $student = Student::query()->where('student_code', 'PT26A050')->firstOrFail();

        $this->assertDatabaseMissing('student_fees', [
            'student_id' => $student->id,
            'fee_collection_id' => $historicalCollection->id,
        ]);
        $this->assertDatabaseHas('student_fees', [
            'student_id' => $student->id,
            'fee_collection_id' => $currentCollection->id,
        ]);
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'PT23A' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'fullname' => 'Student ' . $sequence,
            'birthdate' => '2010-03-10',
            'gender' => 'female',
            'email' => 'student' . $sequence . '@example.test',
            'phone' => '0900000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '12A' . $sequence,
            'grade' => '12',
            'cohort' => '2023',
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

    protected function studentPayload(Student $student, array $overrides = []): array
    {
        return array_merge([
            'student_code' => $student->student_code,
            'fullname' => $student->fullname,
            'birthdate' => optional($student->birthdate)->format('Y-m-d'),
            'gender' => $student->gender,
            'school_level' => $student->school_level,
            'grade' => $student->grade,
            'class_name' => $student->class_name,
            'cohort' => $student->cohort,
            'email' => $student->email,
            'phone' => $student->phone,
            'parent_name' => $student->parent_name,
            'parent_phone' => $student->parent_phone,
            'parent_email' => $student->parent_email,
            'address' => $student->address,
            'enrollment_status' => $student->enrollment_status,
            'portal_password' => $student->portal_password,
            'tuition_policy' => $student->tuition_policy,
            'tuition_exemption_category' => $student->tuition_exemption_category,
            'tuition_discount_percent' => $student->tuition_discount_percent,
            'tuition_discount_amount' => $student->tuition_discount_amount,
            'tuition_policy_note' => $student->tuition_policy_note,
        ], $overrides);
    }

    protected function createStudentFee(array $overrides = []): StudentFee
    {
        static $sequence = 0;
        $sequence++;

        $student = $this->createStudent([
            'student_code' => 'PT24B' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'email' => 'fee-student' . $sequence . '@example.test',
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-' . $sequence,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Fee ' . $sequence,
            'description' => 'Fee sync test',
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $feeCollection = FeeCollection::create([
            'name' => 'Collection ' . $sequence,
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

    protected function createFeeCollectionForStudentGrade(Student $student, int $startYear, bool $isActive = true, string $name = 'Collection'): FeeCollection
    {
        return $this->createFeeCollection([
            'name' => $name . ' ' . $student->student_code . ' ' . $startYear,
            'school_year_name' => $startYear . '-' . ($startYear + 1),
            'start_year' => $startYear,
            'end_year' => $startYear + 1,
            'grade' => $student->grade,
            'amount' => 100000,
            'is_active' => $isActive,
        ]);
    }

    protected function createFeeCollection(array $attributes = []): FeeCollection
    {
        static $sequence = 0;
        $sequence++;

        $schoolYear = SchoolYear::create([
            'name' => $attributes['school_year_name'] ?? ('2025-2026-' . $sequence),
            'start_year' => $attributes['start_year'] ?? 2025,
            'end_year' => $attributes['end_year'] ?? 2026,
            'is_active' => $attributes['is_active'] ?? true,
        ]);

        $feeType = FeeType::create([
            'name' => $attributes['fee_type_name'] ?? ('Fee type ' . $sequence),
            'description' => $attributes['fee_type_description'] ?? 'Fee sync test',
            'amount' => $attributes['amount'] ?? 1000000,
            'is_active' => true,
        ]);

        return FeeCollection::create([
            'name' => $attributes['name'] ?? ('Collection ' . $sequence),
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $attributes['grade'] ?? '12',
            'semester' => $attributes['semester'] ?? '1',
            'student_id' => $attributes['student_id'] ?? null,
            'due_date' => $attributes['due_date'] ?? now()->addDays(10)->toDateString(),
            'amount' => $attributes['amount'] ?? 1000000,
            'is_active' => $attributes['is_active'] ?? true,
        ]);
    }
}
