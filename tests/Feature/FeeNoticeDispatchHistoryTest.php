<?php

namespace Tests\Feature;

use App\Jobs\SendFeeNoticeEmailJob;
use App\Models\FeeNoticeDispatch;
use App\Models\ParentAccount;
use App\Models\Student;
use App\Models\User;
use App\Services\FeeNoticeTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeeNoticeDispatchHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_accountant_can_view_dispatch_history_and_filter_results(): void
    {
        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);
        $studentA = $this->createStudent('HIS001', 'History Student A');
        $studentB = $this->createStudent('HIS002', 'History Student B');

        FeeNoticeDispatch::create([
            'dispatch_key' => (string) Str::uuid(),
            'channel' => 'email',
            'student_id' => $studentA->id,
            'initiated_by_user_id' => $accountant->id,
            'email' => 'parent-his001@example.test',
            'status' => FeeNoticeDispatch::STATUS_SENT,
            'trigger_source' => 'reports',
            'reminder_scope' => 'filtered_overdue',
            'template_key' => FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE,
            'template_snapshot' => ['subject_template' => 'A'],
            'remaining_amount' => 450000,
            'subject_snapshot' => 'Nhắc nợ HIS001',
            'message_preview' => 'Học sinh HIS001 còn nợ.',
            'queued_at' => now()->subHour(),
            'sent_at' => now()->subMinutes(45),
            'metadata' => ['base_url' => 'http://127.0.0.1:8000'],
        ]);

        FeeNoticeDispatch::create([
            'dispatch_key' => (string) Str::uuid(),
            'channel' => 'email',
            'student_id' => $studentB->id,
            'initiated_by_user_id' => $accountant->id,
            'email' => 'parent-his002@example.test',
            'status' => FeeNoticeDispatch::STATUS_FAILED,
            'trigger_source' => 'scheduled_overdue',
            'reminder_scope' => 'overdue',
            'template_key' => FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE,
            'template_snapshot' => ['subject_template' => 'B'],
            'remaining_amount' => 300000,
            'queued_at' => now()->subMinutes(30),
            'failed_at' => now()->subMinutes(10),
            'error_message' => 'SMTP timeout',
        ]);

        $response = $this
            ->actingAs($accountant)
            ->get(route('admin.tuition.fee-notice-dispatches.index', [
                'search' => 'HIS001',
                'status' => FeeNoticeDispatch::STATUS_SENT,
                'source' => 'reports',
            ]));

        $response->assertOk();
        $response->assertSeeText('History Student A');
        $response->assertDontSeeText('History Student B');
        $response->assertSeeText('Nhắc nợ HIS001');
        $response->assertSeeText('Nhắc quá hạn');
    }

    public function test_accountant_can_requeue_failed_dispatch_from_history_page(): void
    {
        Queue::fake();

        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);
        $student = $this->createStudent('HIS003', 'History Student Retry');

        $dispatch = FeeNoticeDispatch::create([
            'dispatch_key' => (string) Str::uuid(),
            'channel' => 'email',
            'student_id' => $student->id,
            'initiated_by_user_id' => $accountant->id,
            'email' => 'parent-his003@example.test',
            'status' => FeeNoticeDispatch::STATUS_FAILED,
            'trigger_source' => 'scheduled_overdue',
            'reminder_scope' => 'overdue',
            'template_key' => FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE,
            'template_snapshot' => ['subject_template' => 'B'],
            'remaining_amount' => 320000,
            'queued_at' => now()->subMinutes(30),
            'failed_at' => now()->subMinutes(10),
            'error_message' => 'SMTP timeout',
            'metadata' => [
                'base_url' => 'http://127.0.0.1:8000',
                'refresh_qr' => true,
            ],
        ]);

        $response = $this
            ->actingAs($accountant)
            ->from(route('admin.tuition.fee-notice-dispatches.index'))
            ->post(route('admin.tuition.fee-notice-dispatches.retry', $dispatch), [
                'status' => FeeNoticeDispatch::STATUS_FAILED,
            ]);

        $response->assertRedirect(route('admin.tuition.fee-notice-dispatches.index', [
            'status' => FeeNoticeDispatch::STATUS_FAILED,
        ]));

        Queue::assertPushed(SendFeeNoticeEmailJob::class, function (SendFeeNoticeEmailJob $job) use ($student) {
            return $job->studentId === $student->id
                && $job->email === 'parent-his003@example.test'
                && ($job->options['template_key'] ?? null) === FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE
                && filled($job->dispatchKey);
        });

        $this->assertSame(2, FeeNoticeDispatch::query()->count());

        $retryDispatch = FeeNoticeDispatch::query()->latest('id')->first();

        $this->assertSame(FeeNoticeDispatch::STATUS_QUEUED, $retryDispatch->status);
        $this->assertSame(FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE, $retryDispatch->template_key);
        $this->assertSame('scheduled_overdue', $retryDispatch->trigger_source);
        $this->assertSame('overdue', $retryDispatch->reminder_scope);
        $this->assertSame($dispatch->dispatch_key, data_get($retryDispatch->metadata, 'retry_of_dispatch_key'));
    }

    public function test_accountant_can_bulk_requeue_multiple_dispatches_from_history_page(): void
    {
        Queue::fake();

        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);
        $studentA = $this->createStudent('HIS004', 'History Student Bulk A');
        $studentB = $this->createStudent('HIS005', 'History Student Bulk B');

        $dispatchA = FeeNoticeDispatch::create([
            'dispatch_key' => (string) Str::uuid(),
            'channel' => 'email',
            'student_id' => $studentA->id,
            'initiated_by_user_id' => $accountant->id,
            'email' => 'parent-his004@example.test',
            'status' => FeeNoticeDispatch::STATUS_FAILED,
            'trigger_source' => 'scheduled_due',
            'reminder_scope' => 'due',
            'template_key' => FeeNoticeTemplateService::TEMPLATE_KEY_DUE,
            'template_snapshot' => ['subject_template' => 'Due'],
            'remaining_amount' => 150000,
            'queued_at' => now()->subMinutes(20),
            'failed_at' => now()->subMinutes(5),
            'error_message' => 'SMTP timeout',
        ]);

        $dispatchB = FeeNoticeDispatch::create([
            'dispatch_key' => (string) Str::uuid(),
            'channel' => 'email',
            'student_id' => $studentB->id,
            'initiated_by_user_id' => $accountant->id,
            'email' => 'parent-his005@example.test',
            'status' => FeeNoticeDispatch::STATUS_SKIPPED,
            'trigger_source' => 'reports',
            'reminder_scope' => 'filtered_overdue',
            'template_key' => FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE,
            'template_snapshot' => ['subject_template' => 'Overdue'],
            'remaining_amount' => 175000,
            'queued_at' => now()->subMinutes(18),
            'message_preview' => 'Skipped before',
        ]);

        $response = $this
            ->actingAs($accountant)
            ->from(route('admin.tuition.fee-notice-dispatches.index'))
            ->post(route('admin.tuition.fee-notice-dispatches.retry-bulk'), [
                'dispatch_ids' => [$dispatchA->id, $dispatchB->id],
                'status' => FeeNoticeDispatch::STATUS_FAILED,
            ]);

        $response->assertRedirect(route('admin.tuition.fee-notice-dispatches.index', [
            'status' => FeeNoticeDispatch::STATUS_FAILED,
        ]));

        Queue::assertPushed(SendFeeNoticeEmailJob::class, 2);
        $this->assertSame(4, FeeNoticeDispatch::query()->count());

        $retryDispatches = FeeNoticeDispatch::query()
            ->whereIn('id', FeeNoticeDispatch::query()->latest('id')->limit(2)->pluck('id'))
            ->get();

        $this->assertCount(2, $retryDispatches);
        $this->assertTrue($retryDispatches->contains(fn (FeeNoticeDispatch $dispatch) => data_get($dispatch->metadata, 'retry_of_dispatch_key') === $dispatchA->dispatch_key));
        $this->assertTrue($retryDispatches->contains(fn (FeeNoticeDispatch $dispatch) => data_get($dispatch->metadata, 'retry_of_dispatch_key') === $dispatchB->dispatch_key));
    }

    public function test_parent_cannot_view_dispatch_history_page(): void
    {
        $parent = ParentAccount::create([
            'name' => 'Portal Parent',
            'email' => 'parent-dispatch@example.test',
            'password' => 'Secret123',
        ]);

        $this->actingAs($parent, 'parent')
            ->get(route('admin.tuition.fee-notice-dispatches.index'))
            ->assertRedirect(route('login'));
    }

    protected function createStudent(string $studentCode, string $fullName): Student
    {
        return Student::create([
            'student_code' => $studentCode,
            'fullname' => $fullName,
            'birthdate' => '2014-01-10',
            'gender' => 'female',
            'email' => strtolower($studentCode) . '@example.test',
            'phone' => '0903000123',
            'class_name' => '4A1',
            'grade' => '4',
            'cohort' => '2026',
            'parent_name' => 'Parent ' . $fullName,
            'parent_phone' => '0913000123',
            'parent_email' => 'parent-' . strtolower($studentCode) . '@example.test',
            'portal_password' => '10012014',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'tieu_hoc',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ]);
    }
}
