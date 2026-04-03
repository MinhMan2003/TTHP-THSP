<?php

namespace Tests\Feature;

use App\Jobs\SendFeeNoticeEmailJob;
use App\Models\FeeCollection;
use App\Models\FeeNoticeDispatch;
use App\Models\FeeType;
use App\Models\ParentAccount;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Notifications\FeeNoticeDispatchStatusNotification;
use App\Notifications\MailQueueHealthAlertNotification;
use App\Notifications\NewBankTransferPaymentNotification;
use App\Services\AdminTransferPaymentNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailQueueHealthAlertFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_command_notifies_admin_and_accountant(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);
        $this->seedQueueWarningData('MQAL001');

        $this->artisan('tuition:check-mail-queue-health')
            ->assertExitCode(0);

        $this->assertSame(1, $admin->fresh()->notifications()->where('type', MailQueueHealthAlertNotification::class)->count());
        $this->assertSame(1, $accountant->fresh()->notifications()->where('type', MailQueueHealthAlertNotification::class)->count());
    }

    public function test_health_check_command_skips_duplicate_notifications_until_queue_recovers(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Cache::flush();
        $this->seedQueueWarningData('MQAL002');

        $this->artisan('tuition:check-mail-queue-health')
            ->assertExitCode(0);
        $this->artisan('tuition:check-mail-queue-health')
            ->assertExitCode(0);

        $this->assertSame(1, $admin->fresh()->notifications()->where('type', MailQueueHealthAlertNotification::class)->count());

        DB::table('failed_jobs')->delete();
        FeeNoticeDispatch::query()->update([
            'status' => FeeNoticeDispatch::STATUS_SENT,
            'processing_started_at' => null,
        ]);

        $this->artisan('tuition:check-mail-queue-health')
            ->assertExitCode(0);

        $this->seedQueueWarningData('MQAL003');

        $this->artisan('tuition:check-mail-queue-health')
            ->assertExitCode(0);

        $this->assertSame(2, $admin->fresh()->notifications()->where('type', MailQueueHealthAlertNotification::class)->count());
    }

    public function test_notification_poll_endpoint_returns_unread_fee_notice_updates(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $admin->notify(new FeeNoticeDispatchStatusNotification([
            'notification_type' => 'fee_notice_dispatch',
            'status' => 'sent',
            'status_label' => 'Đã gửi',
            'severity' => 'success',
            'title' => 'Email đã gửi xong',
            'summary' => 'Đã gửi email nhắc nợ cho học sinh MQAL-NOTIFY.',
            'dispatch_key' => 'dispatch-notify-001',
            'url' => route('admin.tuition.fee-notice-dispatches.index', ['search' => 'dispatch-notify-001']),
            'button_label' => 'Xem lịch sử gửi',
        ]));

        $this->actingAs($admin)
            ->getJson(route('admin.tuition.notifications.poll'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.notification_type', 'fee_notice_dispatch')
            ->assertJsonPath('notifications.0.status', 'sent')
            ->assertJsonPath('notifications.0.dispatch_key', 'dispatch-notify-001');
    }

    public function test_completed_bank_transfer_notifies_admin_and_accountant_and_appears_in_poll(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);

        $payment = $this->createCompletedPayOSPayment('260330999000111', 'MQALPAY01', 'Payment Notify Student', 10000);

        app(AdminTransferPaymentNotificationService::class)
            ->notifyCompletedPayOSTransaction(collect([
                $payment->fresh(['studentFee.student', 'studentFee.feeCollection.feeType']),
            ]));

        $this->assertSame(1, $admin->fresh()->notifications()->where('type', NewBankTransferPaymentNotification::class)->count());
        $this->assertSame(1, $accountant->fresh()->notifications()->where('type', NewBankTransferPaymentNotification::class)->count());

        $this->actingAs($admin)
            ->getJson(route('admin.tuition.notifications.poll'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.notification_type', 'payment_transfer')
            ->assertJsonPath('notifications.0.transaction_id', '260330999000111');
    }

    public function test_completed_bank_transfer_notification_is_deduplicated_per_transaction(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $payment = $this->createCompletedPayOSPayment('260330999000222', 'MQALPAY02', 'Duplicate Notify Student', 15000);

        $service = app(AdminTransferPaymentNotificationService::class);
        $payload = collect([
            $payment->fresh(['studentFee.student', 'studentFee.feeCollection.feeType']),
        ]);

        $service->notifyCompletedPayOSTransaction($payload);
        $service->notifyCompletedPayOSTransaction($payload);

        $this->assertSame(1, $admin->fresh()->notifications()->where('type', NewBankTransferPaymentNotification::class)->count());
    }

    public function test_notification_menu_endpoint_shows_queue_alert_notification_and_can_mark_it_read(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $admin->notify(new MailQueueHealthAlertNotification([
            'status' => 'warning',
            'checked_at' => now()->toIso8601String(),
            'checked_at_label' => now()->format('d/m/Y H:i:s'),
            'alerts' => [
                [
                    'severity' => 'warning',
                    'title' => 'Queue health warning',
                    'message' => 'Mail queue backlog is rising.',
                ],
            ],
            'metrics' => [
                'recent_failed_jobs' => 3,
            ],
        ]));

        $notification = $admin->fresh()->notifications()->latest()->first();

        $response = $this->actingAs($admin)
            ->getJson(route('admin.tuition.notifications.menu', [
                'redirect_to' => route('admin.tuition.dashboard'),
            ]))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $payload = $response->json();

        $this->assertIsArray($payload);
        $this->assertStringContainsString('Queue health warning', (string) ($payload['html'] ?? ''));
        $this->assertStringContainsString('Mail queue backlog is rising.', (string) ($payload['html'] ?? ''));

        $this->actingAs($admin)
            ->post(route('admin.tuition.notifications.mark-read', $notification->id), [
                'redirect_to' => route('admin.tuition.fee-notice-dispatches.index'),
            ])
            ->assertRedirect(route('admin.tuition.fee-notice-dispatches.index'));

        $this->assertNotNull($admin->fresh()->notifications()->find($notification->id)?->read_at);
    }

    public function test_parent_cannot_manage_queue_alert_notifications(): void
    {
        $parent = ParentAccount::create([
            'name' => 'Portal Parent',
            'email' => 'parent-alert@example.test',
            'password' => 'Secret123',
        ]);

        $this->actingAs($parent, 'parent')
            ->post(route('admin.tuition.notifications.mark-all-read'))
            ->assertRedirect(route('login'));
    }

    protected function seedQueueWarningData(string $studentCode): void
    {
        $student = $this->createStudent($studentCode, 'Queue Alert Student ' . $studentCode);

        FeeNoticeDispatch::create([
            'dispatch_key' => 'alert-dispatch-' . strtolower($studentCode),
            'channel' => 'email',
            'student_id' => $student->id,
            'initiated_by_user_id' => null,
            'email' => 'parent-' . strtolower($studentCode) . '@example.test',
            'status' => FeeNoticeDispatch::STATUS_PROCESSING,
            'trigger_source' => 'scheduled_due',
            'template_key' => 'fee_notice_email_due',
            'template_snapshot' => ['subject_template' => 'Health Alert'],
            'remaining_amount' => 150000,
            'queued_at' => now()->subMinutes(45),
            'processing_started_at' => now()->subMinutes(31),
            'metadata' => ['queue' => 'default'],
        ]);

        DB::table('failed_jobs')->insert([
            [
                'uuid' => 'alert-failed-' . strtolower($studentCode) . '-1',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload($student->id, 'dispatch-' . strtolower($studentCode) . '-1'),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subMinutes(20),
            ],
            [
                'uuid' => 'alert-failed-' . strtolower($studentCode) . '-2',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload($student->id, 'dispatch-' . strtolower($studentCode) . '-2'),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subMinutes(10),
            ],
            [
                'uuid' => 'alert-failed-' . strtolower($studentCode) . '-3',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => $this->createMailJobPayload($student->id, 'dispatch-' . strtolower($studentCode) . '-3'),
                'exception' => "RuntimeException: SMTP timeout\n#0 /app/test.php",
                'failed_at' => now()->subMinutes(5),
            ],
        ]);
    }

    protected function createMailJobPayload(int $studentId, string $dispatchKey): string
    {
        $job = new SendFeeNoticeEmailJob($studentId, 'parent@example.test', [
            'source' => 'scheduled_due',
            'reminder_scope' => 'due',
            'dispatch_key' => $dispatchKey,
            'template_key' => 'fee_notice_email_due',
        ], $dispatchKey);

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

    protected function createCompletedPayOSPayment(string $transactionId, string $studentCode, string $fullName, float $amount): TuitionPayment
    {
        $student = $this->createStudent($studentCode, $fullName);
        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-' . $studentCode,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);
        $feeType = FeeType::create([
            'name' => 'Phí thông báo ' . $studentCode,
            'amount' => $amount,
            'is_active' => true,
        ]);
        $collection = FeeCollection::create([
            'name' => 'Đợt thu thông báo ' . $studentCode,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => $amount,
            'is_active' => true,
        ]);
        $studentFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $collection->id,
            'amount' => $amount,
            'paid_amount' => $amount,
            'status' => 'paid',
        ]);

        return TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'payment_method' => 'payos',
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'status' => 'completed',
            'paid_at' => now(),
            'payment_data' => [
                'payer_name' => 'Portal Parent',
            ],
        ]);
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
