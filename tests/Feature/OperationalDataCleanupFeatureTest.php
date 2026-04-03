<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeNoticeDispatch;
use App\Models\FeeType;
use App\Models\ParentAccount;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeAdjustment;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationalDataCleanupFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_command_clears_placeholder_parent_emails_and_closes_on_leave_fees(): void
    {
        $placeholderStudent = $this->createStudent([
            'student_code' => 'PLACE001',
            'parent_email' => 'phuhuynh.place001@thsptravinh.local',
        ]);

        $parentUser = ParentAccount::create([
            'name' => 'Placeholder Parent',
            'email' => 'phuhuynh.place001@thsptravinh.local',
            'password' => 'Secret123',
        ]);

        $schoolYear = $this->createSchoolYear();
        $onLeaveStudent = $this->createStudent([
            'student_code' => 'LEAVE001',
            'enrollment_status' => 'on_leave',
        ]);

        $unpaidFee = $this->createStudentFeeForStudent($onLeaveStudent, $schoolYear, 'Cleanup Unpaid', 130000);
        $partialFee = $this->createStudentFeeForStudent($onLeaveStudent, $schoolYear, 'Cleanup Partial', 500000, [
            'paid_amount' => 200000,
            'status' => 'partial',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $partialFee->id,
            'user_id' => null,
            'payment_method' => 'cash',
            'transaction_id' => 'CLEANUPTXN001',
            'amount' => 200000,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $this->artisan('tuition:cleanup-operational-data')
            ->assertExitCode(0);

        $this->assertNull($placeholderStudent->fresh()->parent_email);
        $this->assertDatabaseMissing('parent_accounts', ['id' => $parentUser->id]);
        $this->assertDatabaseMissing('student_fees', ['id' => $unpaidFee->id]);

        $partialFee->refresh();
        $this->assertSame('paid', $partialFee->status);
        $this->assertSame('200000.00', number_format((float) $partialFee->amount, 2, '.', ''));
        $this->assertSame('200000.00', number_format((float) $partialFee->paid_amount, 2, '.', ''));

        $this->assertDatabaseHas('student_fee_adjustments', [
            'student_fee_id' => $partialFee->id,
            'adjustment_type' => 'discount',
            'amount' => '300000.00',
            'resulting_amount' => '200000.00',
        ]);
    }

    public function test_on_leave_student_update_does_not_generate_new_fee_assignments(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $student = $this->createStudent([
            'student_code' => 'LEAVE002',
            'enrollment_status' => 'on_leave',
            'school_level' => 'thpt',
            'grade' => '12',
            'class_name' => '12A1',
            'cohort' => '2024',
        ]);

        $schoolYear = $this->createSchoolYear();
        $feeType = FeeType::create([
            'name' => 'On Leave Tuition',
            'description' => 'Fee should not be assigned',
            'amount' => 900000,
            'is_active' => true,
        ]);

        FeeCollection::create([
            'name' => 'On Leave Collection',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => '12',
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(15)->toDateString(),
            'amount' => 900000,
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.students.index'))
            ->put(route('admin.tuition.students.update', $student->id), [
                'student_code' => $student->student_code,
                'fullname' => $student->fullname,
                'birthdate' => $student->birthdate?->format('Y-m-d'),
                'gender' => $student->gender,
                'email' => $student->email,
                'phone' => $student->phone,
                'class_name' => $student->class_name,
                'grade' => $student->grade,
                'school_level' => $student->school_level,
                'cohort' => $student->cohort,
                'parent_name' => $student->parent_name,
                'parent_phone' => $student->parent_phone,
                'parent_email' => $student->parent_email,
                'address' => $student->address,
                'enrollment_status' => 'on_leave',
                'tuition_policy' => 'standard',
                'tuition_discount_percent' => 0,
                'tuition_discount_amount' => 0,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $this->assertSame(0, StudentFee::query()->where('student_id', $student->id)->count());
        $this->assertSame(0, StudentFeeAdjustment::query()->count());
    }

    public function test_prune_history_command_removes_only_old_terminal_records(): void
    {
        $student = $this->createStudent([
            'student_code' => 'HISTORY001',
        ]);
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $oldTimestamp = now()->subDays(120);
        $recentTimestamp = now()->subDays(5);
        $oldReadNotificationId = (string) Str::uuid();
        $oldUnreadNotificationId = (string) Str::uuid();
        $recentReadNotificationId = (string) Str::uuid();

        DB::table('admin_audit_logs')->insert([
            [
                'action' => 'student.updated',
                'description' => 'old audit log',
                'created_at' => $oldTimestamp,
                'updated_at' => $oldTimestamp,
            ],
            [
                'action' => 'student.updated',
                'description' => 'recent audit log',
                'created_at' => $recentTimestamp,
                'updated_at' => $recentTimestamp,
            ],
        ]);

        DB::table('notifications')->insert([
            [
                'id' => $oldReadNotificationId,
                'type' => 'Tests\\Notifications\\OldRead',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode(['message' => 'old read'], JSON_UNESCAPED_UNICODE),
                'read_at' => $oldTimestamp,
                'created_at' => $oldTimestamp,
                'updated_at' => $oldTimestamp,
            ],
            [
                'id' => $oldUnreadNotificationId,
                'type' => 'Tests\\Notifications\\OldUnread',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode(['message' => 'old unread'], JSON_UNESCAPED_UNICODE),
                'read_at' => null,
                'created_at' => $oldTimestamp,
                'updated_at' => $oldTimestamp,
            ],
            [
                'id' => $recentReadNotificationId,
                'type' => 'Tests\\Notifications\\RecentRead',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode(['message' => 'recent read'], JSON_UNESCAPED_UNICODE),
                'read_at' => $recentTimestamp,
                'created_at' => $recentTimestamp,
                'updated_at' => $recentTimestamp,
            ],
        ]);

        DB::table('fee_notice_dispatches')->insert([
            [
                'dispatch_key' => (string) Str::uuid(),
                'channel' => 'email',
                'student_id' => $student->id,
                'email' => 'old-sent@example.test',
                'status' => FeeNoticeDispatch::STATUS_SENT,
                'sent_at' => $oldTimestamp,
                'created_at' => $oldTimestamp,
                'updated_at' => $oldTimestamp,
            ],
            [
                'dispatch_key' => (string) Str::uuid(),
                'channel' => 'email',
                'student_id' => $student->id,
                'email' => 'old-queued@example.test',
                'status' => FeeNoticeDispatch::STATUS_QUEUED,
                'sent_at' => null,
                'created_at' => $oldTimestamp,
                'updated_at' => $oldTimestamp,
            ],
            [
                'dispatch_key' => (string) Str::uuid(),
                'channel' => 'email',
                'student_id' => $student->id,
                'email' => 'recent-sent@example.test',
                'status' => FeeNoticeDispatch::STATUS_SENT,
                'sent_at' => $recentTimestamp,
                'created_at' => $recentTimestamp,
                'updated_at' => $recentTimestamp,
            ],
        ]);

        $this->artisan('tuition:prune-operational-history', [
            '--audit-days' => 30,
            '--notification-days' => 30,
            '--dispatch-days' => 30,
            '--dry-run' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('admin_audit_logs', 2);
        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseCount('fee_notice_dispatches', 3);

        $this->artisan('tuition:prune-operational-history', [
            '--audit-days' => 30,
            '--notification-days' => 30,
            '--dispatch-days' => 30,
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('admin_audit_logs', ['description' => 'old audit log']);
        $this->assertDatabaseHas('admin_audit_logs', ['description' => 'recent audit log']);

        $this->assertDatabaseMissing('notifications', ['id' => $oldReadNotificationId]);
        $this->assertDatabaseHas('notifications', ['id' => $oldUnreadNotificationId]);
        $this->assertDatabaseHas('notifications', ['id' => $recentReadNotificationId]);

        $this->assertDatabaseMissing('fee_notice_dispatches', ['email' => 'old-sent@example.test']);
        $this->assertDatabaseHas('fee_notice_dispatches', ['email' => 'old-queued@example.test']);
        $this->assertDatabaseHas('fee_notice_dispatches', ['email' => 'recent-sent@example.test']);
    }

    protected function createSchoolYear(): SchoolYear
    {
        static $sequence = 0;
        $sequence++;

        return SchoolYear::create([
            'name' => '2025-2026-cleanup-' . $sequence,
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
            'student_code' => 'CLEAN' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Cleanup Student ' . $sequence,
            'birthdate' => '2012-05-10',
            'gender' => 'female',
            'email' => 'cleanup-student-' . $sequence . '@example.test',
            'phone' => '0901222' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '4A' . $sequence,
            'grade' => '4',
            'cohort' => '2026',
            'parent_name' => 'Cleanup Parent ' . $sequence,
            'parent_phone' => '0911333' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'cleanup-parent-' . $sequence . '@example.test',
            'portal_password' => '10052012',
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
            'description' => 'Cleanup fee type ' . $sequence,
            'amount' => $amount,
            'is_active' => true,
        ]);

        $collection = FeeCollection::create([
            'name' => 'Cleanup Collection ' . $sequence,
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
