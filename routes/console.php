<?php

use App\Jobs\SendFeeNoticeEmailJob;
use App\Models\Student;
use App\Services\FeeNoticeDispatchService;
use App\Services\MailQueueHealthAlertService;
use App\Services\MailQueueHealthService;
use App\Services\OperationalDataCleanupService;
use App\Services\OperationsBackupService;
use App\Services\OperationsReadinessService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command(
    'tuition:queue-reminders
        {--mode=all : all, due, overdue}
        {--days=3 : Number of days before due date for due reminders}
        {--school-year= : Optional school year filter}
        {--semester= : Optional semester/month filter}
        {--school-level= : Optional school level filter}
        {--grade= : Optional grade filter}
        {--class= : Optional class filter}',
    function (FeeNoticeDispatchService $feeNoticeDispatchService) {
        $mode = strtolower(trim((string) $this->option('mode')));
        $days = max((int) $this->option('days'), 0);

        if (!in_array($mode, ['all', 'due', 'overdue'], true)) {
            $this->error('Giá trị --mode chỉ được là all, due hoặc overdue.');

            return self::FAILURE;
        }

        $filters = [
            'school_year' => $this->option('school-year'),
            'semester' => $this->option('semester'),
            'school_level' => $this->option('school-level'),
            'grade' => $this->option('grade'),
            'class' => $this->option('class'),
        ];

        $targets = $feeNoticeDispatchService->findScheduledReminderTargets($mode, $days, $filters);
        $batchKey = (string) Str::uuid();

        foreach ($targets as $target) {
            $student = Student::query()->find((int) $target['student_id']);

            if (!$student) {
                continue;
            }

            $effectiveScope = $mode === 'all'
                ? ((bool) ($target['has_overdue'] ?? false) ? 'overdue' : 'due')
                : $mode;
            $effectiveSource = 'scheduled_' . $effectiveScope;

            $dispatch = $feeNoticeDispatchService->createDispatchRecord($student, $target['recipient_email'], [
                'batch_key' => $batchKey,
                'source' => $effectiveSource,
                'reminder_scope' => $effectiveScope,
                'base_url' => config('app.url'),
            ]);

            SendFeeNoticeEmailJob::dispatch((int) $target['student_id'], $target['recipient_email'], [
                'refresh_qr' => false,
                'prepared_by' => 'Hệ thống',
                'source' => $effectiveSource,
                'base_url' => config('app.url'),
                'reminder_scope' => $effectiveScope,
                'dispatch_key' => $dispatch->dispatch_key,
            ], $dispatch->dispatch_key);
        }

        $this->info('Đã đưa ' . $targets->count() . ' email nhắc nợ vào hàng đợi.');

        return self::SUCCESS;
    }
)->purpose('Queue automatic tuition reminder emails by due date or overdue status');

Artisan::command(
    'tuition:prune-mail-failed-jobs
        {--hours=168 : Number of hours to retain failed mail jobs}',
    function () {
        $hours = max((int) $this->option('hours'), 1);
        $cutoff = now()->subHours($hours);

        $deleted = DB::table('failed_jobs')
            ->where('payload', 'like', '%' . addcslashes(SendFeeNoticeEmailJob::class, '\\') . '%')
            ->where('failed_at', '<', $cutoff)
            ->delete();

        $this->info('Đã dọn ' . $deleted . ' failed job mail cũ hơn ' . $hours . ' giờ.');

        return self::SUCCESS;
    }
)->purpose('Prune old failed mail queue jobs from failed_jobs');

Artisan::command(
    'tuition:cleanup-operational-data',
    function (OperationalDataCleanupService $operationalDataCleanupService) {
        $parentCleanup = $operationalDataCleanupService->cleanupPlaceholderParentEmails();
        $onLeaveCleanup = $operationalDataCleanupService->cleanupOnLeaveStudentOpenFees();

        $this->info('Da don parent email placeholder va hoc phi hoc sinh nghi hoc.');
        $this->line('Parent email da xoa: ' . ($parentCleanup['students_cleared'] ?? 0));
        $this->line('Tai khoan phu huynh da xoa: ' . ($parentCleanup['parent_users_removed'] ?? 0));
        $this->line('Hoc sinh on_leave anh huong: ' . ($onLeaveCleanup['students_affected'] ?? 0));
        $this->line('Khoan thu xoa: ' . ($onLeaveCleanup['fees_deleted'] ?? 0));
        $this->line('Khoan thu dong bang giam tru: ' . ($onLeaveCleanup['fees_discounted'] ?? 0));
        $this->line('Khoan thu dong bo lai: ' . ($onLeaveCleanup['fees_synced'] ?? 0));

        return self::SUCCESS;
    }
)->purpose('Clean placeholder parent emails and close open fees for on-leave students');

Artisan::command(
    'tuition:prune-operational-history
        {--audit-days=180 : Retention days for admin audit logs}
        {--notification-days=30 : Retention days for read notifications}
        {--dispatch-days=90 : Retention days for terminal fee notice dispatches}
        {--dry-run : Preview matched rows without deleting}',
    function (OperationalDataCleanupService $operationalDataCleanupService) {
        $auditDays = max((int) $this->option('audit-days'), 1);
        $notificationDays = max((int) $this->option('notification-days'), 1);
        $dispatchDays = max((int) $this->option('dispatch-days'), 1);
        $dryRun = (bool) $this->option('dry-run');

        $stats = $dryRun
            ? $operationalDataCleanupService->previewOperationalHistoryPrune($auditDays, $notificationDays, $dispatchDays)
            : $operationalDataCleanupService->pruneOperationalHistory($auditDays, $notificationDays, $dispatchDays);

        $this->info($dryRun
            ? 'Da preview so ban ghi co the don.'
            : 'Da prune lich su van hanh cu.');
        $this->line('Admin audit logs: ' . ($stats['admin_audit_logs_pruned'] ?? 0));
        $this->line('Read notifications: ' . ($stats['notifications_pruned'] ?? 0));
        $this->line('Fee notice dispatches: ' . ($stats['fee_notice_dispatches_pruned'] ?? 0));

        return self::SUCCESS;
    }
)->purpose('Prune old audit logs, read notifications, and terminal fee notice dispatch history');

Artisan::command(
    'tuition:backup-database
        {--disk= : Storage disk for backup files}
        {--path= : Backup directory path on the selected disk}
        {--keep= : Retention days for old backup files}',
    function (OperationsBackupService $operationsBackupService) {
        $metadata = $operationsBackupService->createBackup(
            $this->option('disk') ?: null,
            $this->option('path') ?: null,
            filled($this->option('keep')) ? (int) $this->option('keep') : null
        );

        $this->info('Đã tạo backup dữ liệu: ' . ($metadata['filename'] ?? '---'));
        $this->line('Vị trí: ' . ($metadata['path'] ?? '---'));
        $this->line('Dung lượng: ' . ($metadata['size_label'] ?? '---'));

        return self::SUCCESS;
    }
)->purpose('Create a logical tuition data backup and prune old backup files');

Artisan::command(
    'tuition:check-mail-queue-health',
    function (
        MailQueueHealthService $mailQueueHealthService,
        MailQueueHealthAlertService $mailQueueHealthAlertService
    ) {
        $snapshot = $mailQueueHealthService->storeSnapshot();
        $alerts = collect($snapshot['alerts'] ?? []);
        $notificationResult = $mailQueueHealthAlertService->notifyIfNeeded($snapshot);

        if ($alerts->isEmpty()) {
            $this->info('Queue mail ổn định. Không phát hiện cảnh báo mới.');

            return self::SUCCESS;
        }

        foreach ($alerts as $alert) {
            $message = '[' . strtoupper((string) ($alert['severity'] ?? 'warning')) . '] '
                . ($alert['title'] ?? 'Cảnh báo queue')
                . ': '
                . ($alert['message'] ?? '');

            $this->warn($message);
        }

        if (($notificationResult['notified'] ?? false) === true) {
            $this->info('ÄÃ£ gá»­i cáº£nh bÃ¡o queue tá»›i ' . ($notificationResult['recipient_count'] ?? 0) . ' tÃ i khoáº£n váº­n hÃ nh.');

            Log::warning('Mail queue health alert notification dispatched.', [
                'status' => $snapshot['status'] ?? 'warning',
                'checked_at' => $snapshot['checked_at'] ?? null,
                'recipient_count' => $notificationResult['recipient_count'] ?? 0,
                'failed_recipient_count' => $notificationResult['failed_recipient_count'] ?? 0,
                'metrics' => $snapshot['metrics'] ?? [],
                'alerts' => $alerts->all(),
            ]);
        } elseif (($notificationResult['reason'] ?? null) === 'unchanged') {
            $this->info('Cáº£nh bÃ¡o hiá»‡n táº¡i khÃ´ng Ä‘á»•i, bá» qua gá»­i láº·p.');
        }

        return self::SUCCESS;
    }
)->purpose('Check mail queue health and cache anomaly alerts for operations monitoring');

Artisan::command(
    'tuition:check-ops-readiness',
    function (OperationsReadinessService $operationsReadinessService) {
        $snapshot = $operationsReadinessService->storeSnapshot();

        $this->info('Đã cập nhật snapshot go-live health check: ' . ($snapshot['checked_at_label'] ?? now()->format('d/m/Y H:i:s')));

        foreach (($snapshot['items'] ?? []) as $item) {
            $label = '[' . strtoupper((string) ($item['status'] ?? 'warning')) . '] ' . ($item['label'] ?? 'Unknown item');
            $detail = (string) ($item['detail'] ?? '');

            if (($item['status'] ?? null) === 'critical') {
                $this->error($label . ' - ' . $detail);
            } elseif (($item['status'] ?? null) === 'warning') {
                $this->warn($label . ' - ' . $detail);
            } else {
                $this->line($label . ' - ' . $detail);
            }
        }

        return self::SUCCESS;
    }
)->purpose('Check operational go-live readiness and cache a summary snapshot');
