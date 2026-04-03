<?php

namespace Tests\Feature;

use App\Jobs\SendFeeNoticeEmailJob;
use App\Models\FeeNoticeDispatch;
use App\Models\Student;
use App\Services\MailQueueHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TuitionQueueMaintenanceCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_mail_failed_jobs_command_removes_only_old_mail_failures(): void
    {
        DB::table('failed_jobs')->insert([
            [
                'uuid' => 'mail-old-001',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload(),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subHours(200),
            ],
            [
                'uuid' => 'mail-recent-001',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload(),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subHours(2),
            ],
            [
                'uuid' => 'other-old-001',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode([
                    'displayName' => 'App\\Jobs\\SyncPayOSJob',
                ], JSON_UNESCAPED_UNICODE),
                'exception' => "RuntimeException: API timeout\n#0 /app/test.php",
                'failed_at' => now()->subHours(200),
            ],
        ]);

        $this->artisan('tuition:prune-mail-failed-jobs --hours=168')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('failed_jobs', [
            'uuid' => 'mail-old-001',
        ]);
        $this->assertDatabaseHas('failed_jobs', [
            'uuid' => 'mail-recent-001',
        ]);
        $this->assertDatabaseHas('failed_jobs', [
            'uuid' => 'other-old-001',
        ]);
    }

    public function test_schedule_registers_daily_mail_failed_job_prune_command(): void
    {
        Artisan::call('schedule:list');

        $output = Artisan::output();

        $this->assertStringContainsString('tuition:prune-mail-failed-jobs --hours=168', $output);
        $this->assertStringContainsString('tuition:check-mail-queue-health', $output);
        $this->assertMatchesRegularExpression('/30\\s+3\\s+\\*\\s+\\*\\s+\\*/', $output);
        $this->assertStringContainsString('*/30 * * * *', $output);
    }

    public function test_health_check_command_caches_detected_queue_alerts(): void
    {
        $student = $this->createStudent('MQHC001', 'Queue Health Student');

        FeeNoticeDispatch::create([
            'dispatch_key' => 'health-processing-001',
            'channel' => 'email',
            'student_id' => $student->id,
            'initiated_by_user_id' => null,
            'email' => 'parent-mqhc001@example.test',
            'status' => FeeNoticeDispatch::STATUS_PROCESSING,
            'trigger_source' => 'scheduled_due',
            'template_key' => 'fee_notice_email_due',
            'template_snapshot' => ['subject_template' => 'Processing'],
            'remaining_amount' => 120000,
            'queued_at' => now()->subMinutes(35),
            'processing_started_at' => now()->subMinutes(31),
            'metadata' => ['queue' => 'default'],
        ]);

        foreach (range(1, 10) as $index) {
            FeeNoticeDispatch::create([
                'dispatch_key' => 'health-failed-' . $index,
                'channel' => 'email',
                'student_id' => $student->id,
                'initiated_by_user_id' => null,
                'email' => 'parent-mqhc001@example.test',
                'status' => $index <= 4 ? FeeNoticeDispatch::STATUS_FAILED : FeeNoticeDispatch::STATUS_SENT,
                'trigger_source' => 'scheduled_due',
                'template_key' => 'fee_notice_email_due',
                'template_snapshot' => ['subject_template' => 'Health Check'],
                'remaining_amount' => 120000,
                'queued_at' => now()->subHours(2)->addMinutes($index),
                'metadata' => ['queue' => 'default'],
            ]);
        }

        DB::table('failed_jobs')->insert([
            [
                'uuid' => 'mail-health-001',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload(),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subMinutes(20),
            ],
            [
                'uuid' => 'mail-health-002',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload(),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subMinutes(10),
            ],
            [
                'uuid' => 'mail-health-003',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload(),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subMinutes(5),
            ],
        ]);

        Cache::forget(MailQueueHealthService::CACHE_KEY);

        $this->artisan('tuition:check-mail-queue-health')
            ->assertExitCode(0);

        $snapshot = Cache::get(MailQueueHealthService::CACHE_KEY);

        $this->assertIsArray($snapshot);
        $this->assertSame('warning', $snapshot['status']);
        $this->assertNotEmpty($snapshot['alerts']);
        $this->assertTrue(collect($snapshot['alerts'])->contains(fn (array $alert) => ($alert['title'] ?? null) === 'Dispatch có dấu hiệu bị treo'));
        $this->assertTrue(collect($snapshot['alerts'])->contains(fn (array $alert) => ($alert['title'] ?? null) === 'Failed job tăng nhanh trong 60 phút'));
        $this->assertTrue(collect($snapshot['alerts'])->contains(fn (array $alert) => ($alert['title'] ?? null) === 'Tỷ lệ fail 24 giờ vượt ngưỡng'));
    }

    protected function createMailJobPayload(): string
    {
        $job = new SendFeeNoticeEmailJob(1, 'parent@example.test', [
            'source' => 'scheduled_due',
            'reminder_scope' => 'due',
            'dispatch_key' => 'dispatch-prune-001',
            'template_key' => 'fee_notice_email_due',
        ], 'dispatch-prune-001');

        return json_encode([
            'uuid' => (string) str()->uuid(),
            'displayName' => SendFeeNoticeEmailJob::class,
            'job' => 'Illuminate\Queue\CallQueuedHandler@call',
            'maxTries' => 3,
            'maxExceptions' => null,
            'failOnTimeout' => false,
            'backoff' => 60,
            'timeout' => null,
            'retryUntil' => null,
            'data' => [
                'commandName' => SendFeeNoticeEmailJob::class,
                'command' => serialize($job),
            ],
        ], JSON_UNESCAPED_UNICODE);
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
