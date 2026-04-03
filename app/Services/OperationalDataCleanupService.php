<?php

namespace App\Services;

use App\Models\FeeNoticeDispatch;
use App\Models\ParentAccount;
use App\Models\Student;
use App\Models\StudentFee;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OperationalDataCleanupService
{
    public function __construct(
        protected ParentPortalService $parentPortalService,
        protected StudentFeeAdjustmentService $studentFeeAdjustmentService,
        protected StudentFeeBalanceService $studentFeeBalanceService
    ) {
    }

    public function cleanupPlaceholderParentEmails(): array
    {
        $students = Student::query()
            ->where('parent_email', 'like', '%@%.local')
            ->get(['id', 'parent_email']);

        $normalizedEmails = $students
            ->pluck('parent_email')
            ->map(fn ($email) => $this->parentPortalService->normalizeEmail($email))
            ->filter()
            ->unique()
            ->values();

        $studentIds = $students->pluck('id')->all();
        $beforeParentUserCount = $this->countParentUsersByEmails($normalizedEmails);

        if (!empty($studentIds)) {
            Student::query()
                ->whereIn('id', $studentIds)
                ->update(['parent_email' => null]);
        }

        if ($normalizedEmails->isNotEmpty()) {
            $this->parentPortalService->syncParentUsersForEmails($normalizedEmails->all());
        }

        return [
            'students_cleared' => count($studentIds),
            'emails_processed' => $normalizedEmails->count(),
            'parent_users_removed' => max($beforeParentUserCount - $this->countParentUsersByEmails($normalizedEmails), 0),
        ];
    }

    public function cleanupOnLeaveStudentOpenFees(?Student $student = null, ?int $userId = null): array
    {
        $query = StudentFee::query()
            ->with(['student', 'payments', 'incomingCreditTransfers', 'outgoingCreditTransfers'])
            ->whereHas('student', fn ($studentQuery) => $studentQuery->where('enrollment_status', 'on_leave'))
            ->whereIn('status', ['unpaid', 'partial']);

        if ($student) {
            $query->where('student_id', $student->id);
        }

        $studentFees = $query->get();

        $stats = [
            'students_affected' => $studentFees->pluck('student_id')->unique()->count(),
            'fees_deleted' => 0,
            'fees_discounted' => 0,
            'fees_synced' => 0,
        ];

        foreach ($studentFees as $studentFee) {
            $effectivePaidAmount = round($this->studentFeeBalanceService->calculateEffectivePaidAmount($studentFee), 2);
            $remainingAmount = round(max((float) $studentFee->amount - $effectivePaidAmount, 0), 2);
            $hasLedgerHistory = $this->hasLedgerHistory($studentFee);

            if ($remainingAmount <= 0) {
                $this->studentFeeBalanceService->sync($studentFee);
                $stats['fees_synced']++;
                continue;
            }

            if (!$hasLedgerHistory && $effectivePaidAmount <= 0) {
                $studentFee->delete();
                $stats['fees_deleted']++;
                continue;
            }

            $this->studentFeeAdjustmentService->apply(
                $studentFee,
                'discount',
                $remainingAmount,
                'Đóng phần còn lại do học sinh nghỉ học.',
                $userId
            );

            $stats['fees_discounted']++;
        }

        return $stats;
    }

    public function previewOperationalHistoryPrune(
        int $auditLogDays = 180,
        int $notificationDays = 30,
        int $dispatchDays = 90
    ): array {
        return $this->collectOperationalHistoryPruneStats($auditLogDays, $notificationDays, $dispatchDays, false);
    }

    public function pruneOperationalHistory(
        int $auditLogDays = 180,
        int $notificationDays = 30,
        int $dispatchDays = 90
    ): array {
        return $this->collectOperationalHistoryPruneStats($auditLogDays, $notificationDays, $dispatchDays, true);
    }

    protected function countParentUsersByEmails(Collection $normalizedEmails): int
    {
        if ($normalizedEmails->isEmpty()) {
            return 0;
        }

        return ParentAccount::query()
            ->whereIn('email', $normalizedEmails->all())
            ->count();
    }

    protected function hasLedgerHistory(StudentFee $studentFee): bool
    {
        return $studentFee->payments->isNotEmpty()
            || $studentFee->incomingCreditTransfers->isNotEmpty()
            || $studentFee->outgoingCreditTransfers->isNotEmpty();
    }

    protected function collectOperationalHistoryPruneStats(
        int $auditLogDays,
        int $notificationDays,
        int $dispatchDays,
        bool $delete
    ): array {
        return [
            'admin_audit_logs_pruned' => $this->pruneAuditLogs($auditLogDays, $delete),
            'notifications_pruned' => $this->pruneReadNotifications($notificationDays, $delete),
            'fee_notice_dispatches_pruned' => $this->pruneTerminalFeeNoticeDispatches($dispatchDays, $delete),
        ];
    }

    protected function pruneAuditLogs(int $days, bool $delete): int
    {
        if (!Schema::hasTable('admin_audit_logs')) {
            return 0;
        }

        $query = DB::table('admin_audit_logs')
            ->where('created_at', '<', now()->subDays(max($days, 1)));

        return $this->countOrDelete($query, $delete);
    }

    protected function pruneReadNotifications(int $days, bool $delete): int
    {
        if (!Schema::hasTable('notifications')) {
            return 0;
        }

        $query = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('created_at', '<', now()->subDays(max($days, 1)));

        return $this->countOrDelete($query, $delete);
    }

    protected function pruneTerminalFeeNoticeDispatches(int $days, bool $delete): int
    {
        if (!Schema::hasTable('fee_notice_dispatches')) {
            return 0;
        }

        $query = DB::table('fee_notice_dispatches')
            ->whereIn('status', [
                FeeNoticeDispatch::STATUS_SENT,
                FeeNoticeDispatch::STATUS_FAILED,
                FeeNoticeDispatch::STATUS_SKIPPED,
            ])
            ->where('created_at', '<', now()->subDays(max($days, 1)));

        return $this->countOrDelete($query, $delete);
    }

    protected function countOrDelete($query, bool $delete): int
    {
        $count = (clone $query)->count();

        if ($delete && $count > 0) {
            $query->delete();
        }

        return $count;
    }
}
