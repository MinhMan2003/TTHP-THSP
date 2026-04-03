<?php

namespace Tests\Feature;

use App\Jobs\SendFeeNoticeEmailJob;
use App\Mail\FeeNoticeMail;
use App\Models\AdminAuditLog;
use App\Notifications\FeeNoticeDispatchStatusNotification;
use App\Models\FeeCollection;
use App\Models\FeeNoticeDispatch;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Services\FeeNoticeDispatchService;
use App\Services\FeeNoticePdfService;
use App\Services\FeeNoticeTemplateService;
use App\Services\PayOSService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class FeeNoticeReminderFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_reports_page_builds_reminder_targets_from_filtered_debtors(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();

        $studentDebt = $this->createStudent([
            'student_code' => 'REM001',
            'fullname' => 'Reminder Debt',
            'school_level' => 'thcs',
            'grade' => '7',
            'class_name' => '7A1',
            'parent_email' => 'parent-rem001@example.test',
        ]);
        $studentOverdue = $this->createStudent([
            'student_code' => 'REM002',
            'fullname' => 'Reminder Overdue',
            'school_level' => 'thcs',
            'grade' => '7',
            'class_name' => '7A2',
            'parent_email' => 'parent-rem002@example.test',
        ]);
        $studentPaid = $this->createStudent([
            'student_code' => 'REM003',
            'fullname' => 'Reminder Paid',
            'school_level' => 'thcs',
            'grade' => '7',
            'class_name' => '7A3',
            'parent_email' => 'parent-rem003@example.test',
        ]);

        $futureCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Future',
            'grade' => '7',
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
        $overdueCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Overdue',
            'grade' => '7',
            'due_date' => now()->subDays(5)->toDateString(),
        ]);
        $paidCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Paid',
            'grade' => '7',
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        $this->createStudentFee($studentDebt, $futureCollection, [
            'amount' => 900000,
            'paid_amount' => 200000,
            'status' => 'partial',
        ]);
        $this->createStudentFee($studentOverdue, $overdueCollection, [
            'amount' => 800000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($studentPaid, $paidCollection, [
            'amount' => 650000,
            'paid_amount' => 650000,
            'status' => 'paid',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.reports.index', [
                'school_year' => $schoolYear->id,
                'school_level' => 'thcs',
                'grade' => '7',
            ]));

        $response->assertOk();
        $response->assertViewHas('reminderTargets', function ($targets) {
            $targets = collect($targets);
            $studentCodes = $targets->pluck('student_code')->sort()->values()->all();

            return $targets->count() === 2
                && $studentCodes === ['REM001', 'REM002']
                && $targets->firstWhere('student_code', 'REM001')['recipient_email'] === 'parent-rem001@example.test';
        });
        $response->assertViewHas('overdueReminderTargets', function ($targets) {
            $targets = collect($targets);

            return $targets->count() === 1
                && ($targets->first()['student_code'] ?? null) === 'REM002';
        });
        $response->assertSeeText('Gửi nhắc nợ theo bộ lọc');
        $response->assertSeeText('Reminder Overdue');
    }

    public function test_reports_fee_notice_pdf_export_downloads_zip_for_current_filter(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();

        $studentMatch = $this->createStudent([
            'student_code' => 'REM401',
            'fullname' => 'Reminder Export Match',
            'school_level' => 'tieu_hoc',
            'grade' => '4',
            'class_name' => '4A1',
        ]);
        $studentOtherClass = $this->createStudent([
            'student_code' => 'REM402',
            'fullname' => 'Reminder Export Other',
            'school_level' => 'tieu_hoc',
            'grade' => '4',
            'class_name' => '4A2',
        ]);

        $collection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Export Collection',
            'grade' => '4',
            'due_date' => now()->subDays(2)->toDateString(),
            'amount' => 430000,
        ]);

        $this->createStudentFee($studentMatch, $collection, [
            'amount' => 430000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($studentOtherClass, $collection, [
            'amount' => 430000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->bindReminderServiceDependencies('%PDF-export-batch%');

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.reports.export-fee-notices', [
                'school_year' => $schoolYear->id,
                'school_level' => 'tieu_hoc',
                'grade' => '4',
                'class' => '4A1',
                'scope' => 'filtered_debtors',
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');

        $file = $response->baseResponse->getFile();

        $this->assertNotNull($file);
        $this->assertFileExists($file->getPathname());

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($file->getPathname()) === true);
            $this->assertSame(1, $zip->numFiles);

            $entryName = (string) $zip->getNameIndex(0);
            $entryContent = $zip->getFromIndex(0);

            $zip->close();
        } else {
            $archive = new \PharData($file->getPathname(), 0, null, \Phar::ZIP);
            $entryNames = [];
            foreach (new \RecursiveIteratorIterator($archive) as $entry) {
                $entryPath = str_replace('\\', '/', (string) $entry->getPathname());
                $entryNames[] = explode('.zip/', $entryPath, 2)[1] ?? $entryPath;
            }

            $this->assertCount(1, $entryNames);
            $entryName = $entryNames[0];
            $entryContent = file_get_contents('phar://' . str_replace('\\', '/', $file->getPathname()) . '/' . ltrim($entryName, '/'));
        }

        $this->assertStringContainsString('rem401', strtolower($entryName));
        $this->assertStringContainsString('lop-4a1', strtolower($entryName));
        $this->assertStringNotContainsString('rem402', strtolower($entryName));
        $this->assertSame('%PDF-export-batch%', $entryContent);
    }

    public function test_reports_fee_notice_pdf_export_keeps_monthly_and_semester_items_separate(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $mealFeeType = $this->createFeeType([
            'name' => 'Tiền ăn',
            'amount' => 350000,
        ]);
        $insuranceFeeType = $this->createFeeType([
            'name' => 'BHYT',
            'amount' => 540000,
        ]);

        $student = $this->createStudent([
            'student_code' => 'REM450',
            'fullname' => 'Reminder Export Monthly Terms',
            'school_level' => 'tieu_hoc',
            'grade' => '2',
            'class_name' => '2A1',
        ]);

        $mealMonth1 = $this->createFeeCollection($schoolYear, $mealFeeType, [
            'name' => 'Tiền ăn tháng 1',
            'grade' => '2',
            'semester' => 'month_1',
            'due_date' => now()->subDays(15)->toDateString(),
            'amount' => 350000,
        ]);
        $mealMonth2 = $this->createFeeCollection($schoolYear, $mealFeeType, [
            'name' => 'Tiền ăn tháng 2',
            'grade' => '2',
            'semester' => 'month_2',
            'due_date' => now()->subDays(5)->toDateString(),
            'amount' => 360000,
        ]);
        $insuranceSemester1 = $this->createFeeCollection($schoolYear, $insuranceFeeType, [
            'name' => 'BHYT học kỳ 1',
            'grade' => '2',
            'semester' => '1',
            'due_date' => now()->subDays(30)->toDateString(),
            'amount' => 540000,
        ]);
        $insuranceSemester2 = $this->createFeeCollection($schoolYear, $insuranceFeeType, [
            'name' => 'BHYT học kỳ 2',
            'grade' => '2',
            'semester' => '2',
            'due_date' => now()->addDays(30)->toDateString(),
            'amount' => 550000,
        ]);

        $this->createStudentFee($student, $mealMonth1, [
            'amount' => 350000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($student, $mealMonth2, [
            'amount' => 360000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($student, $insuranceSemester1, [
            'amount' => 540000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($student, $insuranceSemester2, [
            'amount' => 550000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $payOSService = Mockery::mock(PayOSService::class);
        $payOSService->shouldIgnoreMissing();
        $this->app->instance(PayOSService::class, $payOSService);

        $feeNoticePdfService = Mockery::mock(FeeNoticePdfService::class);
        $feeNoticePdfService->shouldReceive('render')
            ->once()
            ->withArgs(function (Student $renderStudent, \Illuminate\Support\Collection $studentFees, array $noticeData) use ($student) {
                $feeSignatures = $studentFees
                    ->map(fn (StudentFee $fee) => ($fee->feeCollection?->feeType?->name ?? '') . '|' . ($fee->feeCollection?->semester_label ?? ''))
                    ->sort()
                    ->values()
                    ->all();

                return $renderStudent->is($student)
                    && $feeSignatures === [
                        'BHYT|Học kỳ 1',
                        'BHYT|Học kỳ 2',
                        'Tiền ăn|Tháng 1',
                        'Tiền ăn|Tháng 2',
                    ]
                    && (float) ($noticeData['summary']['remaining_amount'] ?? 0) === 1800000.0;
            })
            ->andReturn('%PDF-export-monthly-terms%');
        $this->app->instance(FeeNoticePdfService::class, $feeNoticePdfService);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.reports.export-fee-notices', [
                'school_year' => $schoolYear->id,
                'school_level' => 'tieu_hoc',
                'grade' => '2',
                'class' => '2A1',
                'scope' => 'filtered_debtors',
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');

        $file = $response->baseResponse->getFile();

        $this->assertNotNull($file);
        $this->assertFileExists($file->getPathname());
    }

    public function test_reports_fee_notice_pdf_export_redirects_when_no_targets_match_filter(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.reports.export-fee-notices', [
                'school_year' => $schoolYear->id,
                'grade' => '9',
                'scope' => 'filtered_debtors',
            ]));

        $response->assertRedirect(route('admin.tuition.reports.index', [
            'school_year' => $schoolYear->id,
            'grade' => '9',
        ]));
    }

    public function test_bulk_reminder_route_queues_jobs_to_parent_email_and_writes_audit_log(): void
    {
        Queue::fake();

        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();

        $studentA = $this->createStudent([
            'student_code' => 'REM101',
            'fullname' => 'Reminder Mail A',
            'parent_email' => 'parent-rem101@example.test',
            'email' => 'student-rem101@example.test',
            'school_level' => 'tieu_hoc',
            'grade' => '4',
            'class_name' => '4A1',
        ]);
        $studentB = $this->createStudent([
            'student_code' => 'REM102',
            'fullname' => 'Reminder Mail B',
            'parent_email' => 'parent-rem102@example.test',
            'email' => 'student-rem102@example.test',
            'school_level' => 'tieu_hoc',
            'grade' => '4',
            'class_name' => '4A2',
        ]);

        $collectionA = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Mail Collection A',
            'grade' => '4',
            'due_date' => now()->subDays(3)->toDateString(),
            'amount' => 500000,
        ]);
        $collectionB = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Mail Collection B',
            'grade' => '4',
            'due_date' => now()->subDays(1)->toDateString(),
            'amount' => 450000,
        ]);

        $this->createStudentFee($studentA, $collectionA, [
            'amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($studentB, $collectionB, [
            'amount' => 450000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->bindReminderServiceDependencies();

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.student-fees.send-bulk-email'), [
                'student_ids' => [$studentA->id, $studentB->id],
                'source' => 'reports',
                'reminder_scope' => 'filtered_overdue',
                'school_year' => $schoolYear->id,
                'school_level' => 'tieu_hoc',
                'grade' => '4',
            ]);

        $response->assertRedirect();

        Queue::assertPushed(SendFeeNoticeEmailJob::class, 2);
        Queue::assertPushed(SendFeeNoticeEmailJob::class, function (SendFeeNoticeEmailJob $job) use ($studentA) {
            return $job->studentId === $studentA->id
                && $job->email === 'parent-rem101@example.test'
                && ($job->options['source'] ?? null) === 'reports'
                && filled($job->dispatchKey);
        });
        Queue::assertPushed(SendFeeNoticeEmailJob::class, function (SendFeeNoticeEmailJob $job) use ($studentB) {
            return $job->studentId === $studentB->id
                && $job->email === 'parent-rem102@example.test'
                && ($job->options['reminder_scope'] ?? null) === 'filtered_overdue'
                && $job->dispatchKey === ($job->options['dispatch_key'] ?? null);
        });

        $dispatches = FeeNoticeDispatch::query()->orderBy('id')->get();

        $this->assertCount(2, $dispatches);
        $this->assertSame(FeeNoticeDispatch::STATUS_QUEUED, $dispatches[0]->status);
        $this->assertSame('reports', $dispatches[0]->trigger_source);
        $this->assertSame('filtered_overdue', $dispatches[0]->reminder_scope);
        $this->assertSame(FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE, $dispatches[0]->template_key);
        $this->assertSame('parent-rem101@example.test', $dispatches[0]->email);
        $this->assertNotNull($dispatches[0]->batch_key);
        $this->assertSame($dispatches[0]->batch_key, $dispatches[1]->batch_key);
        $this->assertNotEmpty($dispatches[0]->template_snapshot);

        $auditLog = AdminAuditLog::query()
            ->where('action', 'fee_notice.bulk_sent')
            ->latest('id')
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertSame('fee_notice_batch', $auditLog->subject_type);
        $this->assertSame($admin->id, $auditLog->user_id);
        $this->assertSame('reports', data_get($auditLog->metadata, 'source'));
        $this->assertSame('filtered_overdue', data_get($auditLog->metadata, 'reminder_scope'));
        $this->assertSame(2, (int) data_get($auditLog->metadata, 'queued_count'));
        $this->assertSame([$studentA->id, $studentB->id], data_get($auditLog->metadata, 'student_ids'));
        $this->assertCount(2, (array) data_get($auditLog->metadata, 'dispatch_keys'));
    }

    public function test_single_reminder_route_queues_parent_email_and_returns_success_modal(): void
    {
        Queue::fake();

        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();
        $student = $this->createStudent([
            'student_code' => 'REM150',
            'fullname' => 'Reminder Single Parent',
            'parent_email' => 'parent-rem150@example.test',
            'email' => 'student-rem150@example.test',
        ]);
        $collection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Single Collection',
            'due_date' => now()->subDays(2)->toDateString(),
            'amount' => 520000,
        ]);
        $studentFee = $this->createStudentFee($student, $collection, [
            'amount' => 520000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->post(route('admin.tuition.student-fees.send-email', $studentFee->id), [
                'email' => 'parent-rem150@example.test',
                'notice_scope' => 'single_fee',
                'refresh_qr' => '1',
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));
        $response->assertSessionHas('success_modal', function ($modal) use ($student) {
            return is_array($modal)
                && ($modal['icon'] ?? null) === 'success'
                && str_contains((string) ($modal['title'] ?? ''), 'xếp hàng gửi email')
                && str_contains((string) ($modal['text'] ?? ''), $student->fullname)
                && str_contains((string) ($modal['text'] ?? ''), 'parent-rem150@example.test');
        });

        Queue::assertPushed(SendFeeNoticeEmailJob::class, function (SendFeeNoticeEmailJob $job) use ($student, $studentFee) {
            return $job->studentId === $student->id
                && $job->email === 'parent-rem150@example.test'
                && ($job->options['source'] ?? null) === 'student_fee_single'
                && data_get($job->options, 'notice_filters.student_fee_ids') === [$studentFee->id]
                && ($job->options['refresh_qr'] ?? null) === true
                && filled($job->dispatchKey)
                && ($job->options['dispatch_key'] ?? null) === $job->dispatchKey;
        });

        $dispatch = FeeNoticeDispatch::query()->latest('id')->first();

        $this->assertNotNull($dispatch);
        $this->assertSame(FeeNoticeDispatch::STATUS_QUEUED, $dispatch->status);
        $this->assertSame('parent-rem150@example.test', $dispatch->email);
        $this->assertSame('student_fee_single', $dispatch->trigger_source);
        $this->assertSame(520000.0, (float) $dispatch->remaining_amount);
        $this->assertSame([$studentFee->id], data_get($dispatch->metadata, 'notice_filters.student_fee_ids'));
    }

    public function test_group_reminder_route_queues_all_outstanding_fees_for_the_student(): void
    {
        Queue::fake();

        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();
        $student = $this->createStudent([
            'student_code' => 'REM151',
            'fullname' => 'Reminder Group Parent',
            'parent_email' => 'parent-rem151@example.test',
            'email' => 'student-rem151@example.test',
        ]);
        $firstCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Group Collection A',
            'due_date' => now()->subDays(3)->toDateString(),
            'amount' => 520000,
        ]);
        $secondCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Group Collection B',
            'due_date' => now()->subDay()->toDateString(),
            'amount' => 180000,
            'semester' => 'month_4',
        ]);

        $firstStudentFee = $this->createStudentFee($student, $firstCollection, [
            'amount' => 520000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($student, $secondCollection, [
            'amount' => 180000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.student-fees.index'))
            ->post(route('admin.tuition.student-fees.send-email', $firstStudentFee->id), [
                'email' => 'parent-rem151@example.test',
                'notice_scope' => 'all_outstanding',
            ]);

        $response->assertRedirect(route('admin.tuition.student-fees.index'));

        Queue::assertPushed(SendFeeNoticeEmailJob::class, function (SendFeeNoticeEmailJob $job) use ($student) {
            return $job->studentId === $student->id
                && $job->email === 'parent-rem151@example.test'
                && ($job->options['source'] ?? null) === 'student_fee_group'
                && (array) ($job->options['notice_filters'] ?? []) === []
                && filled($job->dispatchKey)
                && ($job->options['dispatch_key'] ?? null) === $job->dispatchKey;
        });

        $dispatch = FeeNoticeDispatch::query()->latest('id')->first();

        $this->assertNotNull($dispatch);
        $this->assertSame(FeeNoticeDispatch::STATUS_QUEUED, $dispatch->status);
        $this->assertSame('parent-rem151@example.test', $dispatch->email);
        $this->assertSame('student_fee_group', $dispatch->trigger_source);
        $this->assertSame(700000.0, (float) $dispatch->remaining_amount);
        $this->assertNull(data_get($dispatch->metadata, 'notice_filters'));
    }

    public function test_queued_fee_notice_job_creates_completion_notification_for_initiating_admin(): void
    {
        Mail::fake();

        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();
        $student = $this->createStudent([
            'student_code' => 'REM205',
            'fullname' => 'Reminder Notify Student',
            'parent_email' => 'parent-rem205@example.test',
            'email' => 'student-rem205@example.test',
        ]);
        $collection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Reminder Notify Collection',
            'due_date' => now()->subDay()->toDateString(),
            'amount' => 410000,
        ]);
        $studentFee = $this->createStudentFee($student, $collection, [
            'amount' => 410000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->createPendingNoticePayment($studentFee, $admin, '900001205');
        $this->bindReminderServiceDependencies('%PDF-job-reminder-notify%');

        $dispatch = app(FeeNoticeDispatchService::class)->createDispatchRecord($student, 'parent-rem205@example.test', [
            'source' => 'student_fee_single',
            'base_url' => 'http://127.0.0.1:8000',
            'initiator_user_id' => $admin->id,
        ]);

        $job = new SendFeeNoticeEmailJob($student->id, null, [
            'source' => 'student_fee_single',
            'prepared_by' => 'Hệ thống',
            'base_url' => 'http://127.0.0.1:8000',
            'initiator_user_id' => $admin->id,
            'dispatch_key' => $dispatch->dispatch_key,
        ], $dispatch->dispatch_key);

        $job->handle(app(FeeNoticeDispatchService::class));

        $notification = $admin->fresh()->notifications()->where('type', FeeNoticeDispatchStatusNotification::class)->latest()->first();

        $this->assertNotNull($notification);
        $this->assertSame('fee_notice_dispatch', data_get($notification->data, 'notification_type'));
        $this->assertSame('sent', data_get($notification->data, 'status'));
        $this->assertStringContainsString($student->fullname, (string) data_get($notification->data, 'summary'));
        $this->assertSame($dispatch->dispatch_key, data_get($notification->data, 'dispatch_key'));
    }
    public function test_queued_fee_notice_job_sends_mail_with_existing_pending_notice_payment(): void
    {
        Mail::fake();

        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();
        $student = $this->createStudent([
            'student_code' => 'REM201',
            'fullname' => 'Queued Reminder Student',
            'parent_email' => 'parent-rem201@example.test',
            'email' => 'student-rem201@example.test',
        ]);
        $collection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Queued Reminder Collection',
            'due_date' => now()->subDays(2)->toDateString(),
            'amount' => 600000,
        ]);
        $studentFee = $this->createStudentFee($student, $collection, [
            'amount' => 600000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->createPendingNoticePayment($studentFee, $admin, '900001201');
        $this->bindReminderServiceDependencies('%PDF-job-reminder%');
        $dispatch = app(FeeNoticeDispatchService::class)->createDispatchRecord($student, 'parent-rem201@example.test', [
            'source' => 'scheduled_overdue',
            'base_url' => 'http://127.0.0.1:8000',
        ]);

        $job = new SendFeeNoticeEmailJob($student->id, null, [
            'source' => 'scheduled_overdue',
            'prepared_by' => 'Hệ thống',
            'base_url' => 'http://127.0.0.1:8000',
            'dispatch_key' => $dispatch->dispatch_key,
        ], $dispatch->dispatch_key);

        $job->handle(app(FeeNoticeDispatchService::class));

        Mail::assertSent(FeeNoticeMail::class, 1);
        Mail::assertSent(FeeNoticeMail::class, function (FeeNoticeMail $mail) {
            return $mail->hasTo('parent-rem201@example.test');
        });

        $dispatch->refresh();

        $this->assertSame(FeeNoticeDispatch::STATUS_SENT, $dispatch->status);
        $this->assertNotNull($dispatch->sent_at);
        $this->assertNotEmpty($dispatch->subject_snapshot);
    }

    public function test_queued_fee_notice_job_marks_dispatch_skipped_when_student_has_no_outstanding_balance(): void
    {
        Mail::fake();

        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();
        $student = $this->createStudent([
            'student_code' => 'REM202',
            'parent_email' => 'parent-rem202@example.test',
        ]);
        $collection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Paid Reminder Collection',
            'amount' => 600000,
        ]);

        $this->createStudentFee($student, $collection, [
            'amount' => 600000,
            'paid_amount' => 600000,
            'status' => 'paid',
        ]);

        $dispatch = app(FeeNoticeDispatchService::class)->createDispatchRecord($student, 'parent-rem202@example.test', [
            'source' => 'scheduled_due',
        ]);

        $job = new SendFeeNoticeEmailJob($student->id, 'parent-rem202@example.test', [
            'source' => 'scheduled_due',
            'dispatch_key' => $dispatch->dispatch_key,
        ], $dispatch->dispatch_key);

        $job->handle(app(FeeNoticeDispatchService::class));

        Mail::assertNothingSent();

        $dispatch->refresh();

        $this->assertSame(FeeNoticeDispatch::STATUS_SKIPPED, $dispatch->status);
        $this->assertStringContainsString('đã đóng đủ', (string) $dispatch->message_preview);
    }

    public function test_scheduled_reminder_command_queues_due_and_overdue_students(): void
    {
        Queue::fake();

        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();

        $studentDue = $this->createStudent([
            'student_code' => 'REM301',
            'parent_email' => 'parent-rem301@example.test',
        ]);
        $studentOverdue = $this->createStudent([
            'student_code' => 'REM302',
            'parent_email' => 'parent-rem302@example.test',
        ]);
        $studentFarFuture = $this->createStudent([
            'student_code' => 'REM303',
            'parent_email' => 'parent-rem303@example.test',
        ]);

        $dueSoonCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Due Soon',
            'due_date' => now()->addDays(2)->toDateString(),
        ]);
        $overdueCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Overdue',
            'due_date' => now()->subDays(4)->toDateString(),
        ]);
        $farFutureCollection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Far Future',
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->createStudentFee($studentDue, $dueSoonCollection, [
            'amount' => 400000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($studentOverdue, $overdueCollection, [
            'amount' => 450000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->createStudentFee($studentFarFuture, $farFutureCollection, [
            'amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->bindReminderServiceDependencies();

        $this->artisan('tuition:queue-reminders', [
            '--mode' => 'all',
            '--days' => 3,
            '--school-year' => $schoolYear->id,
        ])->assertExitCode(0);

        Queue::assertPushed(SendFeeNoticeEmailJob::class, 2);
        Queue::assertPushed(SendFeeNoticeEmailJob::class, function (SendFeeNoticeEmailJob $job) use ($studentDue) {
            return $job->studentId === $studentDue->id
                && $job->email === 'parent-rem301@example.test'
                && ($job->options['source'] ?? null) === 'scheduled_due'
                && filled($job->dispatchKey);
        });
        Queue::assertPushed(SendFeeNoticeEmailJob::class, function (SendFeeNoticeEmailJob $job) use ($studentOverdue) {
            return $job->studentId === $studentOverdue->id
                && $job->email === 'parent-rem302@example.test'
                && ($job->options['source'] ?? null) === 'scheduled_overdue'
                && $job->dispatchKey === ($job->options['dispatch_key'] ?? null);
        });

        $dispatches = FeeNoticeDispatch::query()->orderBy('id')->get();

        $this->assertCount(2, $dispatches);
        $dispatchDue = $dispatches->firstWhere('student_id', $studentDue->id);
        $dispatchOverdue = $dispatches->firstWhere('student_id', $studentOverdue->id);

        $this->assertNotNull($dispatchDue);
        $this->assertNotNull($dispatchOverdue);
        $this->assertSame('scheduled_due', $dispatchDue->trigger_source);
        $this->assertSame('due', $dispatchDue->reminder_scope);
        $this->assertSame(FeeNoticeTemplateService::TEMPLATE_KEY_DUE, $dispatchDue->template_key);
        $this->assertSame('scheduled_overdue', $dispatchOverdue->trigger_source);
        $this->assertSame('overdue', $dispatchOverdue->reminder_scope);
        $this->assertSame(FeeNoticeTemplateService::TEMPLATE_KEY_OVERDUE, $dispatchOverdue->template_key);
        $this->assertSame($dispatchDue->batch_key, $dispatchOverdue->batch_key);
    }

    public function test_bulk_reminder_skips_placeholder_local_parent_email(): void
    {
        Queue::fake();

        $admin = $this->createAdminUser();
        $schoolYear = $this->createSchoolYear();
        $feeType = $this->createFeeType();
        $student = $this->createStudent([
            'student_code' => 'REM304',
            'parent_email' => 'phuhuynh.rem304@thsptravinh.local',
            'email' => null,
        ]);

        $collection = $this->createFeeCollection($schoolYear, $feeType, [
            'name' => 'Local Placeholder Reminder',
            'due_date' => now()->subDays(2)->toDateString(),
            'amount' => 410000,
        ]);

        $this->createStudentFee($student, $collection, [
            'amount' => 410000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->bindReminderServiceDependencies();

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.student-fees.send-bulk-email'), [
                'student_ids' => [$student->id],
                'source' => 'reports',
                'reminder_scope' => 'filtered_overdue',
            ]);

        $response->assertRedirect();
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('fee_notice_dispatches', 0);
    }

    protected function bindReminderServiceDependencies(string $pdfContent = '%PDF-reminder%'): void
    {
        $payOSService = Mockery::mock(PayOSService::class);
        $payOSService->shouldIgnoreMissing();
        $this->app->instance(PayOSService::class, $payOSService);

        $feeNoticePdfService = Mockery::mock(FeeNoticePdfService::class);
        $feeNoticePdfService->shouldIgnoreMissing();
        $feeNoticePdfService->shouldReceive('render')
            ->andReturn($pdfContent);
        $this->app->instance(FeeNoticePdfService::class, $feeNoticePdfService);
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
            'name' => '2026-2027',
            'start_year' => 2026,
            'end_year' => 2027,
            'is_active' => true,
        ], $overrides));
    }

    protected function createFeeType(array $overrides = []): FeeType
    {
        return FeeType::create(array_merge([
            'name' => 'Reminder Fee',
            'description' => 'Reminder fee type',
            'amount' => 500000,
            'is_active' => true,
        ], $overrides));
    }

    protected function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'RMS' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Reminder Student ' . $sequence,
            'birthdate' => '2014-01-10',
            'gender' => 'female',
            'email' => 'reminder-student' . $sequence . '@example.test',
            'phone' => '0903000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '1A' . $sequence,
            'grade' => '1',
            'cohort' => '2026',
            'parent_name' => 'Reminder Parent ' . $sequence,
            'parent_phone' => '0913000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'reminder-parent' . $sequence . '@example.test',
            'portal_password' => '10012014',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'tieu_hoc',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createFeeCollection(SchoolYear $schoolYear, FeeType $feeType, array $overrides = []): FeeCollection
    {
        static $sequence = 0;
        $sequence++;

        return FeeCollection::create(array_merge([
            'name' => 'Reminder Collection ' . $sequence,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => null,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => 500000,
            'is_active' => true,
        ], $overrides));
    }

    protected function createStudentFee(Student $student, FeeCollection $feeCollection, array $overrides = []): StudentFee
    {
        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }

    protected function createPendingNoticePayment(StudentFee $studentFee, User $user, string $orderCode): TuitionPayment
    {
        return TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $user->id,
            'payment_method' => 'payos',
            'transaction_id' => $orderCode,
            'order_code' => $orderCode,
            'amount' => (float) $studentFee->amount,
            'status' => 'pending',
            'payment_data' => json_encode([
                'checkout_url' => 'https://payos.test/checkout/' . $orderCode,
                'qr_code' => 'QR-' . $orderCode,
                'qr_image_url' => 'https://payos.test/qr/' . $orderCode . '.png',
                'expires_at' => now()->addHours(6)->toIso8601String(),
                'source' => 'admin_fee_notice_statement',
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }
}
