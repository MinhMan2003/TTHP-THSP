<?php

namespace App\Services;

use App\Mail\FeeNoticeMail;
use App\Models\FeeNoticeDispatch;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Notifications\FeeNoticeDispatchStatusNotification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FeeNoticeDispatchService
{
    protected const TEMPLATE_SNAPSHOT_FIELDS = [
        'subject_template',
        'heading_template',
        'intro_template',
        'qr_intro_template',
        'attachment_note_template',
        'no_attachment_note_template',
        'closing_template',
        'signature_template',
    ];

    public function __construct(
        protected PayOSService $payOSService,
        protected FeeNoticePdfService $feeNoticePdfService,
        protected StudentFeeBalanceService $studentFeeBalanceService,
        protected FeeNoticeTemplateService $feeNoticeTemplateService,
        protected PaymentTransferContentService $paymentTransferContentService
    ) {
    }

    public function buildStudentNoticeContext(Student $student, array $filters = []): array
    {
        $filters = $this->normalizeNoticeFilters($filters);
        $studentFees = $this->getStudentStatementFees($student, $filters);
        $outstandingFees = $studentFees
            ->filter(fn (StudentFee $fee) => $this->getFeeDisplayRemainingAmount($fee) > 0)
            ->values();
        $summary = [
            'total_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayAmount($fee)),
            'paid_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayPaidAmount($fee)),
            'remaining_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayRemainingAmount($fee)),
        ];

        return [
            'student' => $student,
            'student_fees' => $studentFees,
            'outstanding_fees' => $outstandingFees,
            'summary' => $summary,
            'recipient_email' => $this->resolveDeliverableEmail($student->parent_email ?: ($student->email ?: null)),
            'notice_filters' => $filters,
        ];
    }

    public function createDispatchRecord(Student $student, ?string $email = null, array $options = []): FeeNoticeDispatch
    {
        $noticeFilters = $this->resolveNoticeFilters($options);
        $context = $this->buildStudentNoticeContext($student, $noticeFilters);
        $templateKey = $this->feeNoticeTemplateService->resolveTemplateKey($options);
        $template = $this->feeNoticeTemplateService->current($templateKey);
        $dispatchKey = (string) Str::uuid();
        $queueName = (string) ($options['queue'] ?? config('queue.connections.' . config('queue.default') . '.queue', 'default'));

        return FeeNoticeDispatch::create([
            'dispatch_key' => $dispatchKey,
            'batch_key' => $options['batch_key'] ?? null,
            'channel' => 'email',
            'student_id' => $student->id,
            'initiated_by_user_id' => $options['initiator_user_id'] ?? null,
            'email' => (string) $this->resolveDeliverableEmail($email ?: ($context['recipient_email'] ?? '')),
            'status' => FeeNoticeDispatch::STATUS_QUEUED,
            'trigger_source' => (string) ($options['source'] ?? 'manual'),
            'reminder_scope' => $options['reminder_scope'] ?? null,
            'template_key' => $template->template_key,
            'template_snapshot' => $template->only(self::TEMPLATE_SNAPSHOT_FIELDS),
            'remaining_amount' => (float) ($context['summary']['remaining_amount'] ?? 0),
            'queued_at' => now(),
            'metadata' => [
                'student_code' => $student->student_code,
                'student_name' => $student->fullname,
                'queue' => $queueName,
                'base_url' => $options['base_url'] ?? config('app.url'),
                'refresh_qr' => (bool) ($options['refresh_qr'] ?? false),
                'retry_of_dispatch_key' => $options['retry_of_dispatch_key'] ?? null,
                'notice_filters' => $noticeFilters !== [] ? $noticeFilters : null,
            ],
        ]);
    }

    public function markDispatchProcessing(string $dispatchKey): ?FeeNoticeDispatch
    {
        $dispatch = FeeNoticeDispatch::query()->where('dispatch_key', $dispatchKey)->first();

        if ($dispatch) {
            $dispatch->forceFill([
                'status' => FeeNoticeDispatch::STATUS_PROCESSING,
                'processing_started_at' => now(),
                'error_message' => null,
            ])->save();
        }

        return $dispatch;
    }

    public function markDispatchSkipped(string $dispatchKey, array $result = []): ?FeeNoticeDispatch
    {
        $dispatch = FeeNoticeDispatch::query()->where('dispatch_key', $dispatchKey)->first();

        if ($dispatch) {
            $dispatch->forceFill([
                'status' => FeeNoticeDispatch::STATUS_SKIPPED,
                'subject_snapshot' => $result['subject'] ?? null,
                'message_preview' => $result['message'] ?? ($result['message_preview'] ?? null),
                'error_message' => null,
            ])->save();

            $this->notifyDispatchFinalized($dispatch);
        }

        return $dispatch;
    }

    public function markDispatchSent(string $dispatchKey, array $result = []): ?FeeNoticeDispatch
    {
        $dispatch = FeeNoticeDispatch::query()->where('dispatch_key', $dispatchKey)->first();

        if ($dispatch) {
            $dispatch->forceFill([
                'status' => FeeNoticeDispatch::STATUS_SENT,
                'subject_snapshot' => $result['subject'] ?? null,
                'message_preview' => $result['message_preview'] ?? null,
                'sent_at' => now(),
                'error_message' => null,
            ])->save();

            $this->notifyDispatchFinalized($dispatch);
        }

        return $dispatch;
    }

    public function markDispatchFailed(string $dispatchKey, \Throwable|string $error): ?FeeNoticeDispatch
    {
        $dispatch = FeeNoticeDispatch::query()->where('dispatch_key', $dispatchKey)->first();
        $message = $error instanceof \Throwable ? $error->getMessage() : (string) $error;

        if ($dispatch) {
            $dispatch->forceFill([
                'status' => FeeNoticeDispatch::STATUS_FAILED,
                'failed_at' => now(),
                'error_message' => $message,
            ])->save();

            $this->notifyDispatchFinalized($dispatch);
        }

        return $dispatch;
    }

    protected function notifyDispatchFinalized(FeeNoticeDispatch $dispatch): void
    {
        if (!$dispatch->initiated_by_user_id || !Schema::hasTable('notifications')) {
            return;
        }

        $recipient = User::query()->find($dispatch->initiated_by_user_id);

        if (!$recipient || !$recipient->canSendFeeNotices()) {
            return;
        }

        $recipient->notify(new FeeNoticeDispatchStatusNotification($this->buildDispatchNotificationPayload($dispatch)));
    }

    protected function buildDispatchNotificationPayload(FeeNoticeDispatch $dispatch): array
    {
        $studentName = (string) (data_get($dispatch->metadata, 'student_name') ?: $dispatch->student?->fullname ?: 'học sinh');
        $studentCode = (string) (data_get($dispatch->metadata, 'student_code') ?: $dispatch->student?->student_code ?: '');
        $recipientEmail = (string) ($dispatch->email ?: '');
        $status = (string) $dispatch->status;

        $statusLabel = match ($status) {
            FeeNoticeDispatch::STATUS_SENT => 'Đã gửi',
            FeeNoticeDispatch::STATUS_FAILED => 'Thất bại',
            FeeNoticeDispatch::STATUS_SKIPPED => 'Bỏ qua',
            default => 'Cập nhật',
        };

        $severity = match ($status) {
            FeeNoticeDispatch::STATUS_SENT => 'success',
            FeeNoticeDispatch::STATUS_FAILED => 'error',
            default => 'warning',
        };

        $title = match ($status) {
            FeeNoticeDispatch::STATUS_SENT => 'Email đã gửi xong',
            FeeNoticeDispatch::STATUS_FAILED => 'Gửi email không thành công',
            FeeNoticeDispatch::STATUS_SKIPPED => 'Email không được gửi',
            default => 'Email nhắc nợ đã cập nhật',
        };

        $summary = match ($status) {
            FeeNoticeDispatch::STATUS_SENT => 'Đã gửi email nhắc nợ của ' . $studentName . ($studentCode !== '' ? ' (' . $studentCode . ')' : '') . ($recipientEmail !== '' ? ' tới ' . $recipientEmail : '') . '.',
            FeeNoticeDispatch::STATUS_FAILED => 'Không thể gửi email nhắc nợ của ' . $studentName . ($recipientEmail !== '' ? ' tới ' . $recipientEmail : '') . '.',
            FeeNoticeDispatch::STATUS_SKIPPED => 'Email nhắc nợ của ' . $studentName . ' đã bị bỏ qua vì không còn khoản cần nhắc hoặc thiếu email nhận.',
            default => 'Trạng thái email nhắc nợ vừa được cập nhật.',
        };

        return [
            'notification_type' => 'fee_notice_dispatch',
            'status' => $status,
            'status_label' => $statusLabel,
            'severity' => $severity,
            'title' => $title,
            'summary' => $summary,
            'dispatch_key' => (string) $dispatch->dispatch_key,
            'student_name' => $studentName,
            'student_code' => $studentCode,
            'email' => $recipientEmail,
            'url' => route('admin.tuition.fee-notice-dispatches.index', ['search' => $dispatch->dispatch_key]),
            'button_label' => 'Xem lịch sử gửi',
        ];
    }
    public function sendForStudentId(int $studentId, ?string $email = null, array $options = []): array
    {
        $student = Student::query()->find($studentId);

        if (!$student) {
            return [
                'status' => 'missing_student',
                'message' => 'Không tìm thấy học sinh.',
            ];
        }

        return $this->sendForStudent($student, $email, $options);
    }

    public function sendForStudent(Student $student, ?string $email = null, array $options = []): array
    {
        $noticeFilters = $this->resolveNoticeFilters($options);
        $context = $this->buildStudentNoticeContext($student, $noticeFilters);
        $outstandingFees = $context['outstanding_fees'];
        $summary = $context['summary'];

        if ($outstandingFees->isEmpty() || (float) $summary['remaining_amount'] <= 0) {
            return [
                'status' => 'skipped_paid',
                'message' => 'Học sinh đã đóng đủ học phí.',
            ];
        }

        $recipientEmail = $this->resolveDeliverableEmail($email ?: ($context['recipient_email'] ?? null));

        if (!filled($recipientEmail)) {
            return [
                'status' => 'skipped_missing_email',
                'message' => 'Học sinh không có email hợp lệ để nhận nhắc nợ.',
            ];
        }

        $noticePayment = $this->resolveStudentStatementNoticePayment(
            $outstandingFees,
            $student,
            (bool) ($options['refresh_qr'] ?? false),
            isset($options['base_url']) ? (string) $options['base_url'] : null,
            isset($options['initiator_user_id']) && is_numeric($options['initiator_user_id'])
                ? (int) $options['initiator_user_id']
                : null
        );

        $noticeNumber = 'PTHS-' . $student->student_code . '-' . now()->format('Ymd');
        $dispatch = $this->resolveDispatchRecord($options['dispatch_key'] ?? null);
        $templateKey = $dispatch?->template_key ?: $this->feeNoticeTemplateService->resolveTemplateKey($options);
        $templateSource = $dispatch?->template_snapshot ?: $this->feeNoticeTemplateService->current($templateKey);
        $preparedBy = trim((string) ($options['prepared_by'] ?? 'Hệ thống'));

        $attachment = $this->buildFeeNoticeAttachment($student, $context['student_fees'], [
            'notice_number' => $noticeNumber,
            'prepared_by' => $preparedBy !== '' ? $preparedBy : 'Hệ thống',
            'checkout_url' => $noticePayment['checkout_url'] ?? null,
            'qr_image_url' => $noticePayment['qr_image_url'] ?? null,
            'expires_at' => $noticePayment['expires_at'] ?? null,
            'transaction_id' => $noticePayment['transaction_id'] ?? null,
            'summary' => $summary,
        ]);
        $noticeMeta = $this->buildFeeNoticeMailMeta($noticePayment, $noticeNumber);
        $renderedCopy = $this->feeNoticeTemplateService->render($templateSource, [
            'student_name' => $student->fullname,
            'student_code' => $student->student_code,
            'class_name' => $student->class_name ?: 'Chưa xếp lớp',
            'remaining_amount' => number_format((float) $summary['remaining_amount'], 0, ',', '.') . 'đ',
            'paid_amount' => number_format((float) $summary['paid_amount'], 0, ',', '.') . 'đ',
            'total_amount' => number_format((float) $summary['total_amount'], 0, ',', '.') . 'đ',
            'notice_number' => $noticeNumber,
            'transaction_id' => (string) ($noticePayment['transaction_id'] ?? ''),
            'expires_at' => (string) ($noticeMeta['expires_at_label'] ?? ''),
            'school_name' => config('app.name', 'Trường Thực Hành Sư Phạm'),
        ], $templateKey);

        $studentData = [
            'id' => $student->id,
            'student_code' => $student->student_code,
            'fullname' => $student->fullname,
            'class_name' => $student->class_name,
            'email' => $student->email,
        ];
        $feeItems = $this->buildFeeNoticeMailItems($context['student_fees']);

        Mail::to($recipientEmail)->send(new FeeNoticeMail(
            $studentData,
            $attachment['content'],
            $attachment['filename'],
            $summary['total_amount'],
            $summary['remaining_amount'],
            $noticeMeta,
            $renderedCopy,
            $feeItems
        ));

        return [
            'status' => 'sent',
            'email' => $recipientEmail,
            'summary' => $summary,
            'student_id' => $student->id,
            'student_code' => $student->student_code,
            'attached_pdf' => (bool) $attachment['attached'],
            'transaction_id' => $noticePayment['transaction_id'] ?? null,
            'subject' => $renderedCopy['subject'] ?? null,
            'message_preview' => $renderedCopy['intro'] ?? null,
        ];
    }

    protected function resolveDispatchRecord(?string $dispatchKey): ?FeeNoticeDispatch
    {
        if (!filled($dispatchKey)) {
            return null;
        }

        return FeeNoticeDispatch::query()
            ->where('dispatch_key', $dispatchKey)
            ->first();
    }

    public function findScheduledReminderTargets(string $mode = 'all', int $days = 3, array $filters = []): Collection
    {
        $mode = strtolower(trim($mode));
        $days = max($days, 0);

        $query = StudentFee::payerVisible()
            ->with([
                'student:id,student_code,fullname,class_name,grade,school_level,email,parent_email',
                'feeCollection:id,school_year_id,due_date',
            ]);
        $this->studentFeeBalanceService->applyBalanceAggregates($query);

        if (filled($filters['school_year'] ?? null)) {
            $schoolYearId = (string) $filters['school_year'];
            $query->whereHas('feeCollection', function ($builder) use ($schoolYearId) {
                $builder->where('school_year_id', $schoolYearId);
            });
        }

        if (filled($filters['semester'] ?? null)) {
            $semester = (string) $filters['semester'];
            $query->whereHas('feeCollection', function ($builder) use ($semester) {
                $builder->where('semester', $semester);
            });
        }

        if (filled($filters['school_level'] ?? null)) {
            $schoolLevel = (string) $filters['school_level'];
            $query->whereHas('student', function ($builder) use ($schoolLevel) {
                $builder->where('school_level', $schoolLevel);
            });
        }

        if (filled($filters['grade'] ?? null)) {
            $grade = (string) $filters['grade'];
            $query->whereHas('student', function ($builder) use ($grade) {
                $builder->where('grade', $grade);
            });
        }

        if (filled($filters['class'] ?? null)) {
            $className = (string) $filters['class'];
            $query->whereHas('student', function ($builder) use ($className) {
                $builder->where('class_name', $className);
            });
        }

        $today = now()->startOfDay();
        $dueUntil = $today->copy()->addDays($days)->endOfDay();

        return $query
            ->get()
            ->map(function (StudentFee $studentFee) use ($today, $dueUntil) {
                $remainingAmount = $this->studentFeeBalanceService->calculateRemainingAmount($studentFee);
                $student = $studentFee->student;
                $dueDate = $studentFee->feeCollection?->due_date;

                return [
                    'student_id' => $student?->id,
                    'student_code' => (string) ($student?->student_code ?? ''),
                    'student_name' => (string) ($student?->fullname ?? ''),
                    'school_level' => (string) ($student?->school_level ?? ''),
                    'grade' => (string) ($student?->grade ?? ''),
                    'class_name' => (string) ($student?->class_name ?? ''),
                    'recipient_email' => $this->resolveDeliverableEmail($student?->parent_email ?: ($student?->email ?: null)),
                    'remaining_amount' => $remainingAmount,
                    'is_due_window' => $remainingAmount > 0
                        && $dueDate
                        && $dueDate->betweenIncluded($today, $dueUntil),
                    'is_overdue' => $remainingAmount > 0
                        && $dueDate
                        && $dueDate->lt($today),
                ];
            })
            ->filter(fn (array $item) => !empty($item['student_id']) && (float) $item['remaining_amount'] > 0)
            ->groupBy('student_id')
            ->map(function (Collection $items, int|string $studentId) {
                $first = $items->first();

                return [
                    'student_id' => (int) $studentId,
                    'student_code' => $first['student_code'] ?? '',
                    'student_name' => $first['student_name'] ?? '',
                    'school_level' => $first['school_level'] ?? '',
                    'grade' => $first['grade'] ?? '',
                    'class_name' => $first['class_name'] ?? '',
                    'recipient_email' => $first['recipient_email'] ?? null,
                    'remaining_total' => (float) $items->sum('remaining_amount'),
                    'has_due_window' => $items->contains(fn (array $item) => $item['is_due_window'] === true),
                    'has_overdue' => $items->contains(fn (array $item) => $item['is_overdue'] === true),
                ];
            })
            ->filter(function (array $item) use ($mode) {
                if (!filled($item['recipient_email'] ?? null)) {
                    return false;
                }

                return match ($mode) {
                    'due' => $item['has_due_window'] === true,
                    'overdue' => $item['has_overdue'] === true,
                    default => $item['has_due_window'] === true || $item['has_overdue'] === true,
                };
            })
            ->sortByDesc('remaining_total')
            ->values();
    }

    protected function getStudentStatementFees(Student $student, array $filters = []): Collection
    {
        $studentFeesQuery = StudentFee::payerVisible()
            ->with(['student', 'feeCollection.feeType', 'feeCollection.schoolYear', 'payments'])
            ->where('student_id', $student->id);
        $this->applyNoticeFilters($studentFeesQuery, $filters);
        $this->studentFeeBalanceService->applyBalanceAggregates($studentFeesQuery);

        return $this->normalizeStudentFees($studentFeesQuery->get(), $student);
    }

    protected function applyNoticeFilters($query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        if (($filters['student_fee_ids'] ?? []) !== []) {
            $query->whereIn('student_fees.id', $filters['student_fee_ids']);
        }

        if (filled($filters['fee_collection_id'] ?? null)) {
            $query->where('fee_collection_id', (int) $filters['fee_collection_id']);
        }

        if (filled($filters['school_year'] ?? null) || filled($filters['semester'] ?? null)) {
            $query->whereHas('feeCollection', function ($builder) use ($filters) {
                if (filled($filters['school_year'] ?? null)) {
                    $builder->where('school_year_id', (string) $filters['school_year']);
                }

                if (filled($filters['semester'] ?? null)) {
                    $builder->where('semester', (string) $filters['semester']);
                }
            });
        }
    }

    protected function resolveNoticeFilters(array $options): array
    {
        $rawFilters = [];

        foreach (['school_year', 'semester', 'fee_collection_id', 'student_fee_ids'] as $key) {
            if (array_key_exists($key, $options)) {
                $rawFilters[$key] = $options[$key];
            }
        }

        if (is_array($options['notice_filters'] ?? null)) {
            $rawFilters = array_merge($rawFilters, $options['notice_filters']);
        }

        return $this->normalizeNoticeFilters($rawFilters);
    }

    protected function normalizeNoticeFilters(array $filters): array
    {
        $normalized = [];
        $schoolYearId = trim((string) ($filters['school_year'] ?? ''));
        $semester = trim((string) ($filters['semester'] ?? ''));
        $feeCollectionId = (int) ($filters['fee_collection_id'] ?? 0);
        $studentFeeIds = collect((array) ($filters['student_fee_ids'] ?? []))
            ->map(fn ($studentFeeId) => (int) $studentFeeId)
            ->filter(fn (int $studentFeeId) => $studentFeeId > 0)
            ->unique()
            ->values()
            ->all();

        if ($schoolYearId !== '') {
            $normalized['school_year'] = $schoolYearId;
        }

        if ($semester !== '') {
            $normalized['semester'] = $semester;
        }

        if ($feeCollectionId > 0) {
            $normalized['fee_collection_id'] = $feeCollectionId;
        }

        if ($studentFeeIds !== []) {
            $normalized['student_fee_ids'] = $studentFeeIds;
        }

        return $normalized;
    }

    protected function normalizeStudentFees($studentFees, ?Student $student = null): Collection
    {
        return collect($studentFees)
            ->sortByDesc(function (StudentFee $studentFee) use ($student) {
                $feeCollection = $studentFee->feeCollection;
                $matchesGrade = $student && filled($feeCollection?->grade) && (string) $feeCollection->grade === (string) $student->grade;
                $specificity = $matchesGrade ? 2 : (filled($feeCollection?->grade) ? 1 : 0);
                $dueTimestamp = optional($feeCollection?->due_date)->timestamp ?? 0;

                return sprintf('%d-%010d-%010d', $specificity, $dueTimestamp, $studentFee->id);
            })
            ->unique(function (StudentFee $studentFee) {
                $feeCollection = $studentFee->feeCollection;
                $termKey = filled($feeCollection?->semester)
                    ? (string) $feeCollection->semester
                    : 'full_year';

                return implode('-', [
                    $studentFee->student_id,
                    $feeCollection?->school_year_id ?? 0,
                    $feeCollection?->fee_type_id ?? 0,
                    $termKey,
                ]);
            })
            ->map(function (StudentFee $studentFee) {
                $displayPaidAmount = $this->studentFeeBalanceService->calculateEffectivePaidAmount($studentFee);
                $displayAmount = max((float) $studentFee->amount, $displayPaidAmount);
                $displayRemainingAmount = max(0, $displayAmount - $displayPaidAmount);
                $displayStatus = $displayRemainingAmount <= 0 ? 'paid' : ($displayPaidAmount > 0 ? 'partial' : 'unpaid');
                $completedAt = collect($studentFee->payments ?? [])
                    ->where('status', 'completed')
                    ->map(fn ($payment) => $payment->paid_at ?: $payment->created_at)
                    ->filter()
                    ->sortByDesc(fn ($paidAt) => $paidAt?->timestamp ?? 0)
                    ->first();

                $studentFee->setAttribute('display_paid_amount', $displayPaidAmount);
                $studentFee->setAttribute('display_amount', $displayAmount);
                $studentFee->setAttribute('display_remaining_amount', $displayRemainingAmount);
                $studentFee->setAttribute('display_status', $displayStatus);
                $studentFee->setAttribute('display_completed_at', $completedAt);

                return $studentFee;
            })
            ->sortBy([
                fn (StudentFee $fee) => ($fee->display_status ?? $fee->status) === 'paid' ? 1 : 0,
                fn (StudentFee $fee) => ($fee->display_status ?? $fee->status) === 'partial' ? 0 : 1,
                fn (StudentFee $fee) => $fee->feeCollection?->due_date?->timestamp ?? PHP_INT_MAX,
                fn (StudentFee $fee) => ($fee->display_status ?? $fee->status) === 'paid'
                    ? -1 * (optional($fee->display_completed_at)->timestamp ?? 0)
                    : 0,
                fn (StudentFee $fee) => $fee->feeCollection?->schoolYear?->start_year ?? PHP_INT_MAX,
                fn (StudentFee $fee) => $fee->feeCollection?->feeType?->name ?? '',
            ])
            ->values();
    }

    protected function resolveDeliverableEmail(?string $email): ?string
    {
        $email = trim(mb_strtolower((string) $email));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        if (Str::endsWith($email, '.local')) {
            return null;
        }

        return $email;
    }

    protected function getFeeDisplayAmount(StudentFee $studentFee): float
    {
        return (float) ($studentFee->display_amount ?? $studentFee->amount);
    }

    protected function getFeeDisplayPaidAmount(StudentFee $studentFee): float
    {
        return (float) ($studentFee->display_paid_amount ?? $studentFee->paid_amount);
    }

    protected function getFeeDisplayRemainingAmount(StudentFee $studentFee): float
    {
        return (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount);
    }

    protected function buildFeeNoticeMailItems(Collection $studentFees): array
    {
        return $studentFees
            ->map(function (StudentFee $studentFee, int $index) {
                $statusKey = (string) ($studentFee->display_status ?? $studentFee->status ?? 'unpaid');
                $statusLabel = match ($statusKey) {
                    'paid' => 'Đã hoàn tất',
                    'partial' => 'Đóng một phần',
                    default => 'Chưa đóng',
                };

                return [
                    'index' => $index + 1,
                    'name' => (string) ($studentFee->feeCollection?->portal_display_name ?? 'Khoản thu'),
                    'school_year' => (string) ($studentFee->feeCollection?->schoolYear?->name ?? 'Chưa có năm học'),
                    'semester' => (string) ($studentFee->feeCollection?->semester_label ?? 'Cả năm'),
                    'due_date' => $studentFee->feeCollection?->due_date?->format('d/m/Y') ?: null,
                    'amount' => $this->getFeeDisplayAmount($studentFee),
                    'paid_amount' => $this->getFeeDisplayPaidAmount($studentFee),
                    'remaining_amount' => $this->getFeeDisplayRemainingAmount($studentFee),
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                ];
            })
            ->values()
            ->all();
    }

    protected function resolveStudentStatementNoticePayment(
        Collection $outstandingFees,
        Student $student,
        bool $forceRefresh = false,
        ?string $baseUrl = null,
        ?int $initiatorUserId = null
    ): array {
        $transferContent = $this->paymentTransferContentService->buildForStudentFees($outstandingFees, $student);
        $payerName = trim((string) ($student->parent_name ?: $student->fullname));
        $payerRole = filled($student->parent_name) || filled($student->parent_email) || filled($student->parent_phone)
            ? 'Phụ huynh'
            : 'Học sinh';

        if ($outstandingFees->isEmpty()) {
            return [
                'checkout_url' => null,
                'qr_code' => null,
                'qr_image_url' => null,
                'expires_at' => null,
                'transaction_id' => null,
                'payer_name' => $payerName,
                'payer_role' => $payerRole,
                'transfer_content' => $transferContent,
            ];
        }

        $outstandingFeeIds = $outstandingFees->pluck('id')->sort()->values();
        $existingGroup = TuitionPayment::query()
            ->whereIn('student_fee_id', $outstandingFeeIds)
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->where('payment_data', 'like', '%admin_fee_notice_statement%')
            ->orderByDesc('id')
            ->get()
            ->groupBy('transaction_id')
            ->first(function ($payments) use ($outstandingFeeIds) {
                return $payments->pluck('student_fee_id')->sort()->values()->all() === $outstandingFeeIds->all();
            });

        $existingPayment = $existingGroup?->first();
        $existingPayload = $this->decodePaymentData($existingPayment?->payment_data);
        $existingExpiresAt = filled($existingPayload['expires_at'] ?? null)
            ? Carbon::parse($existingPayload['expires_at'])
            : null;

        if (
            !$forceRefresh
            && $existingPayment
            && filled($existingPayload['checkout_url'] ?? null)
            && $existingExpiresAt
            && $existingExpiresAt->isFuture()
        ) {
            return [
                'checkout_url' => $existingPayload['checkout_url'],
                'qr_code' => $existingPayload['qr_code'] ?? null,
                'qr_image_url' => $this->resolveNoticeQrImageUrl(
                    $existingPayload['checkout_url'] ?? null,
                    $existingPayload['qr_code'] ?? null
                ) ?? ($existingPayload['qr_image_url'] ?? null),
                'expires_at' => $existingExpiresAt,
                'transaction_id' => $existingPayment->transaction_id,
                'payer_name' => $existingPayload['payer_name'] ?? $existingPayload['buyer_name'] ?? $payerName,
                'payer_role' => $existingPayload['payer_role'] ?? $payerRole,
                'transfer_content' => (string) ($existingPayload['transfer_content'] ?? $existingPayload['description'] ?? $transferContent),
            ];
        }

        return $this->createStudentStatementNoticePayment($outstandingFees, $student, $baseUrl, $initiatorUserId);
    }

    protected function createStudentStatementNoticePayment(
        Collection $outstandingFees,
        Student $student,
        ?string $baseUrl = null,
        ?int $initiatorUserId = null
    ): array {
        DB::beginTransaction();

        try {
            $this->cancelPendingStatementNoticePayOSPayments($outstandingFees);

            $orderCode = generate_order_code();
            $expiresAt = now()->addDay();
            $amount = (int) round((float) $outstandingFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayRemainingAmount($fee)));
            $payerName = trim((string) ($student->parent_name ?: $student->fullname));
            $payerRole = filled($student->parent_name) || filled($student->parent_email) || filled($student->parent_phone)
                ? 'Phụ huynh'
                : 'Học sinh';
            $transferContent = $this->paymentTransferContentService->buildForStudentFees($outstandingFees, $student);

            $payments = $outstandingFees->map(function (StudentFee $studentFee) use ($orderCode, $initiatorUserId) {
                return TuitionPayment::create([
                    'order_id' => null,
                    'student_fee_id' => $studentFee->id,
                    'user_id' => $initiatorUserId,
                    'payment_method' => 'payos',
                    'amount' => $this->getFeeDisplayRemainingAmount($studentFee),
                    'status' => 'pending',
                    'transaction_id' => $orderCode,
                    'order_code' => (string) $orderCode,
                    'note' => 'Mã QR thanh toán từ phiếu thu tổng hợp',
                ]);
            });

            $paymentData = [
                'order_code' => $orderCode,
                'amount' => $amount,
                'description' => $transferContent,
                'items' => $outstandingFees->map(function (StudentFee $studentFee) {
                    return [
                        'name' => mb_substr((string) ($studentFee->feeCollection?->feeType?->name ?? 'Học phí'), 0, 20),
                        'quantity' => 1,
                        'price' => (int) round($this->getFeeDisplayRemainingAmount($studentFee)),
                    ];
                })->values()->all(),
                'buyer_name' => $payerName,
                'buyer_phone' => $student->parent_phone ?: $student->phone,
                'buyer_email' => $student->parent_email ?: $student->email,
                'expired_at' => $expiresAt->timestamp,
                'return_url' => $this->buildPublicPayOSReturnUrl($baseUrl),
                'cancel_url' => $this->buildPublicPayOSCancelUrl($baseUrl),
            ];

            $result = $this->payOSService->createPaymentLink($paymentData);

            if (!$result['success']) {
                throw new \RuntimeException((string) $result['message']);
            }

            $data = $this->normalizePayOSResponse($result['data']);
            $checkoutUrl = $data['checkoutUrl'] ?? $data['checkout_url'] ?? $data['link'] ?? $data['url'] ?? null;
            $qrCode = $data['qrCode'] ?? $data['qr_code'] ?? null;
            $qrImageUrl = $this->resolveNoticeQrImageUrl($checkoutUrl, $qrCode);

            if (!filled($checkoutUrl)) {
                throw new \RuntimeException('PayOS không trả về liên kết thanh toán.');
            }

            $payload = json_encode([
                'checkout_url' => $checkoutUrl,
                'qr_code' => $qrCode,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'source' => 'admin_fee_notice_statement',
                'payer_name' => $payerName,
                'payer_role' => $payerRole,
                'buyer_name' => $payerName,
                'description' => $transferContent,
                'transfer_content' => $transferContent,
            ], JSON_UNESCAPED_UNICODE);

            TuitionPayment::query()
                ->whereIn('id', $payments->pluck('id'))
                ->update(['payment_data' => $payload]);

            DB::commit();

            return [
                'checkout_url' => $checkoutUrl,
                'qr_code' => $qrCode,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt,
                'transaction_id' => (string) $orderCode,
                'payer_name' => $payerName,
                'payer_role' => $payerRole,
                'transfer_content' => $transferContent,
            ];
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Fee notice statement PayOS creation error: ' . $exception->getMessage(), [
                'student_id' => $student->id,
            ]);

            throw ValidationException::withMessages([
                'student_fee' => 'Không thể tạo mã QR thanh toán: ' . $exception->getMessage(),
            ]);
        }
    }

    protected function cancelPendingStatementNoticePayOSPayments(Collection $outstandingFees): void
    {
        $pendingGroups = TuitionPayment::query()
            ->whereIn('student_fee_id', $outstandingFees->pluck('id'))
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->get()
            ->groupBy('transaction_id');

        foreach ($pendingGroups as $transactionId => $payments) {
            if (filled($transactionId)) {
                $cancelResult = $this->payOSService->cancelPaymentLink((int) $transactionId, 'Tạo mã QR từ phiếu thu tổng hợp mới');

                if (!$cancelResult['success']) {
                    Log::warning('Không thể hủy liên kết PayOS cũ của phiếu thu tổng hợp', [
                        'transaction_id' => $transactionId,
                        'message' => $cancelResult['message'] ?? null,
                    ]);
                }
            }

            TuitionPayment::query()
                ->whereIn('id', $payments->pluck('id'))
                ->update([
                    'status' => 'cancelled',
                    'note' => 'Đã hủy do tạo mã QR phiếu thu tổng hợp mới',
                ]);
        }
    }

    protected function buildFeeNoticeAttachment(Student $student, Collection $studentFees, array $noticeData): array
    {
        $filename = 'bang-ke-hoc-phi-' . $student->student_code . '.pdf';

        try {
            return [
                'content' => $this->feeNoticePdfService->render($student, $studentFees, $noticeData),
                'filename' => $filename,
                'attached' => true,
            ];
        } catch (\Throwable $exception) {
            Log::error('Không thể tạo file PDF thông báo học phí.', [
                'student_id' => $student->id,
                'student_code' => $student->student_code,
                'message' => $exception->getMessage(),
            ]);

            return [
                'content' => null,
                'filename' => null,
                'attached' => false,
            ];
        }
    }

    protected function buildFeeNoticeMailMeta(array $noticePayment, string $noticeNumber): array
    {
        $expiresAt = $noticePayment['expires_at'] ?? null;
        $qrImageUrl = $noticePayment['qr_image_url'] ?? null;

        return [
            'notice_number' => $noticeNumber,
            'checkout_url' => $noticePayment['checkout_url'] ?? null,
            'qr_code' => $noticePayment['qr_code'] ?? null,
            'qr_image_url' => $qrImageUrl,
            'transaction_id' => $noticePayment['transaction_id'] ?? null,
            'payer_name' => $noticePayment['payer_name'] ?? null,
            'payer_role' => $noticePayment['payer_role'] ?? null,
            'transfer_content' => $noticePayment['transfer_content'] ?? null,
            'expires_at_label' => $expiresAt instanceof Carbon
                ? $expiresAt->format('d/m/Y H:i')
                : (filled($expiresAt) ? Carbon::parse($expiresAt)->format('d/m/Y H:i') : null),
        ];
    }

    protected function decodePaymentData(null|string|array $paymentData): array
    {
        if (is_array($paymentData)) {
            return $paymentData;
        }

        if (!filled($paymentData)) {
            return [];
        }

        $decoded = json_decode((string) $paymentData, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function normalizePayOSResponse($payload): array
    {
        if (is_array($payload)) {
            return $payload;
        }

        if (is_object($payload)) {
            return json_decode(json_encode($payload), true) ?: [];
        }

        return [];
    }

    protected function resolveNoticeQrImageUrl(?string $checkoutUrl, ?string $qrCode): ?string
    {
        if (filled($qrCode) && preg_match('/^(https?:|data:)/', (string) $qrCode)) {
            return $qrCode;
        }

        if (filled($qrCode)) {
            return $this->buildQrImageUrl($qrCode);
        }

        if (filled($checkoutUrl)) {
            return $this->buildQrImageUrl($checkoutUrl);
        }

        return null;
    }

    protected function buildQrImageUrl(string $value): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . urlencode($value);
    }

    protected function buildPublicPayOSReturnUrl(?string $baseUrl = null): string
    {
        return $this->normalizedBaseUrl($baseUrl) . route('tuition.payos.return', [], false);
    }

    protected function buildPublicPayOSCancelUrl(?string $baseUrl = null): string
    {
        return $this->normalizedBaseUrl($baseUrl) . route('home', [], false);
    }

    protected function normalizedBaseUrl(?string $baseUrl = null): string
    {
        $baseUrl = trim((string) ($baseUrl ?: config('app.url', 'http://127.0.0.1:8000')));

        return rtrim($baseUrl, '/');
    }
}
