<?php

namespace App\Services;

use App\Jobs\SendPaymentReceiptEmailJob;
use App\Mail\PaymentReceiptMail;
use App\Models\PaymentReceipt;
use App\Models\Student;
use App\Models\TuitionPayment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class PaymentReceiptEmailService
{
    public function __construct(
        protected ReceiptPdfService $receiptPdfService
    ) {
    }

    public function queueForPayment(TuitionPayment $payment, array $options = []): array
    {
        return $this->queueForPayments(collect([$payment]), $options);
    }

    public function queueForPayments(iterable $payments, array $options = []): array
    {
        $payments = $this->resolvePaymentGroup(collect($payments)->filter());

        if ($payments->isEmpty()) {
            return [
                'status' => 'skipped_missing_payment',
                'message' => 'Không tìm thấy giao dịch để gửi biên lai.',
            ];
        }

        $receipts = $this->resolveValidReceipts($payments);
        if ($receipts->isEmpty()) {
            return [
                'status' => 'skipped_missing_receipt',
                'message' => 'Giao dịch chưa có biên lai hợp lệ để gửi.',
            ];
        }

        $student = $payments->first()?->studentFee?->student;
        $recipientEmail = $this->resolveDeliverableEmail($options['recipient_email'] ?? $this->resolveRecipientEmail($student));
        if ($recipientEmail === '') {
            return [
                'status' => 'skipped_missing_email',
                'message' => 'Học sinh chưa có email hợp lệ để nhận biên lai.',
            ];
        }

        $groupKey = $this->resolveGroupKey($payments);
        $force = (bool) ($options['force'] ?? false);

        if (!$force && $this->hasQueuedOrSentReceiptEmail($payments, $groupKey)) {
            return [
                'status' => 'skipped_duplicate',
                'message' => 'Biên lai cho giao dịch này đã được xếp hàng gửi email.',
                'group_key' => $groupKey,
            ];
        }

        $this->storeReceiptEmailMeta($payments, function (array $meta) use ($groupKey, $recipientEmail, $receipts, $options) {
            return array_merge($meta, [
                'group_key' => $groupKey,
                'recipient_email' => $recipientEmail,
                'queue' => (string) ($options['queue'] ?? 'mail'),
                'source' => $options['source'] ?? null,
                'queued_at' => now()->toIso8601String(),
                'failed_at' => null,
                'sent_at' => null,
                'last_error' => null,
                'receipt_ids' => $receipts->pluck('id')->values()->all(),
                'receipt_numbers' => $receipts->pluck('receipt_number')->filter()->values()->all(),
            ]);
        });

        SendPaymentReceiptEmailJob::dispatchForRequest($payments->first()->id, [
            'recipient_email' => $recipientEmail,
            'group_key' => $groupKey,
            'force' => $force,
            'source' => $options['source'] ?? null,
        ])->onQueue((string) ($options['queue'] ?? 'mail'))->afterCommit();

        return [
            'status' => 'queued',
            'recipient_email' => $recipientEmail,
            'group_key' => $groupKey,
            'receipt_count' => $receipts->count(),
        ];
    }

    public function sendForPaymentId(int $paymentId, array $options = []): array
    {
        $payment = TuitionPayment::query()->find($paymentId);

        if (!$payment) {
            return [
                'status' => 'missing_payment',
                'message' => 'Không tìm thấy giao dịch để gửi biên lai.',
            ];
        }

        $payments = $this->resolvePaymentGroup(collect([$payment]));
        $receipts = $this->resolveValidReceipts($payments);

        if ($receipts->isEmpty()) {
            return [
                'status' => 'skipped_missing_receipt',
                'message' => 'Giao dịch chưa có biên lai hợp lệ để gửi.',
            ];
        }

        $student = $payments->first()?->studentFee?->student;
        $recipientEmail = $this->resolveDeliverableEmail($options['recipient_email'] ?? $this->resolveRecipientEmail($student));
        if ($recipientEmail === '') {
            return [
                'status' => 'skipped_missing_email',
                'message' => 'Học sinh chưa có email hợp lệ để nhận biên lai.',
            ];
        }

        $groupKey = (string) ($options['group_key'] ?? $this->resolveGroupKey($payments));
        $force = (bool) ($options['force'] ?? false);

        if (!$force && $this->hasSentReceiptEmail($payments, $groupKey)) {
            return [
                'status' => 'skipped_duplicate_sent',
                'message' => 'Biên lai đã được gửi email trước đó.',
                'group_key' => $groupKey,
            ];
        }

        $this->storeReceiptEmailMeta($payments, function (array $meta) use ($groupKey, $recipientEmail, $options) {
            return array_merge($meta, [
                'group_key' => $groupKey,
                'recipient_email' => $recipientEmail,
                'processing_started_at' => now()->toIso8601String(),
                'source' => $options['source'] ?? ($meta['source'] ?? null),
                'last_error' => null,
            ]);
        });

        $students = $this->resolveStudentsFromPayments($payments);
        $studentEntries = $students
            ->map(function (Student $student) {
                return [
                    'student_code' => (string) ($student->student_code ?? ''),
                    'fullname' => (string) ($student->fullname ?? ''),
                    'class_name' => (string) ($student->class_name ?? ''),
                    'parent_name' => (string) ($student->parent_name ?? ''),
                ];
            })
            ->values()
            ->all();

        $studentData = [
            'student_code' => (string) ($student?->student_code ?? ''),
            'fullname' => (string) ($student?->fullname ?? ''),
            'class_name' => (string) ($student?->class_name ?? ''),
            'parent_name' => (string) ($student?->parent_name ?? ''),
            'student_count' => count($studentEntries),
            'students' => $studentEntries,
        ];

        $receiptItems = $receipts->map(function (PaymentReceipt $receipt) {
            return [
                'receipt_number' => (string) $receipt->receipt_number,
                'fee_type_name' => (string) $receipt->fee_type_name,
                'amount' => (float) $receipt->amount,
                'payment_date' => optional($receipt->payment_date)->format('d/m/Y'),
                'student_name' => (string) ($receipt->student_name ?? ''),
                'student_code' => (string) ($receipt->payment?->studentFee?->student?->student_code ?? ''),
                'view_url' => URL::temporarySignedRoute(
                    'tuition.receipt.public',
                    now()->addDays(7),
                    ['id' => $receipt->id]
                ),
                'pdf_url' => URL::temporarySignedRoute(
                    'tuition.receipt.public',
                    now()->addDays(7),
                    ['id' => $receipt->id, 'download' => 'pdf']
                ),
            ];
        })->values()->all();

        $firstPayment = $payments->first();
        $attachment = $this->buildMailReceiptAttachment($payments, $receipts);

        Mail::to($recipientEmail)->send(new PaymentReceiptMail(
            $studentData,
            $receiptItems,
            $attachment ? [$attachment] : [],
            [
                'transaction_id' => (string) ($firstPayment?->transaction_id ?? ''),
                'total_amount' => (float) $payments->sum('amount'),
                'receipt_count' => count($receiptItems),
            ]
        ));

        $this->storeReceiptEmailMeta($payments, function (array $meta) use ($groupKey, $recipientEmail, $receipts) {
            return array_merge($meta, [
                'group_key' => $groupKey,
                'recipient_email' => $recipientEmail,
                'sent_at' => now()->toIso8601String(),
                'failed_at' => null,
                'last_error' => null,
                'receipt_ids' => $receipts->pluck('id')->values()->all(),
                'receipt_numbers' => $receipts->pluck('receipt_number')->filter()->values()->all(),
            ]);
        });

        return [
            'status' => 'sent',
            'recipient_email' => $recipientEmail,
            'group_key' => $groupKey,
            'receipt_count' => count($receiptItems),
        ];
    }

    protected function resolveStudentsFromPayments(Collection $payments): Collection
    {
        return $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->student)
            ->filter()
            ->unique('id')
            ->values();
    }

    public function markFailed(int $paymentId, \Throwable|string $error, array $options = []): void
    {
        $payment = TuitionPayment::query()->find($paymentId);

        if (!$payment) {
            return;
        }

        $payments = $this->resolvePaymentGroup(collect([$payment]));
        $message = $error instanceof \Throwable ? $error->getMessage() : (string) $error;
        $groupKey = (string) ($options['group_key'] ?? $this->resolveGroupKey($payments));

        $this->storeReceiptEmailMeta($payments, function (array $meta) use ($groupKey, $message) {
            return array_merge($meta, [
                'group_key' => $groupKey,
                'failed_at' => now()->toIso8601String(),
                'last_error' => $message,
            ]);
        });
    }

    protected function resolvePaymentGroup(Collection $payments): Collection
    {
        $firstPayment = $payments->filter()->first();

        if (!$firstPayment instanceof TuitionPayment) {
            return collect();
        }

        $transactionId = trim((string) $firstPayment->transaction_id);
        $relations = [
            'receipt',
            'studentFee.student',
            'studentFee.feeCollection.schoolYear',
            'studentFee.feeCollection.feeType',
        ];

        if ($transactionId !== '') {
            return TuitionPayment::query()
                ->with($relations)
                ->where('transaction_id', $transactionId)
                ->orderBy('id')
                ->get();
        }

        return TuitionPayment::query()
            ->with($relations)
            ->whereKey($firstPayment->id)
            ->get();
    }

    protected function resolveValidReceipts(Collection $payments): Collection
    {
        return $payments
            ->filter(fn (TuitionPayment $payment) => $payment->status === 'completed')
            ->map(fn (TuitionPayment $payment) => $payment->receipt)
            ->filter(fn ($receipt) => $receipt instanceof PaymentReceipt && blank($receipt->voided_at))
            ->values();
    }

    protected function resolveRecipientEmail(?Student $student): ?string
    {
        if (!$student) {
            return null;
        }

        return $student->parent_email ?: ($student->email ?: null);
    }

    protected function resolveDeliverableEmail(?string $email): string
    {
        $email = trim(mb_strtolower((string) $email));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }

        return str_ends_with($email, '.local') ? '' : $email;
    }

    protected function resolveGroupKey(Collection $payments): string
    {
        $firstPayment = $payments->first();
        $transactionId = trim((string) ($firstPayment?->transaction_id ?? ''));

        return $transactionId !== '' ? 'transaction:' . $transactionId : 'payment:' . ($firstPayment?->id ?? 'missing');
    }

    protected function hasQueuedOrSentReceiptEmail(Collection $payments, string $groupKey): bool
    {
        foreach ($payments as $payment) {
            $meta = $this->extractReceiptEmailMeta($payment, $groupKey);

            if ($meta === null) {
                continue;
            }

            if (filled($meta['sent_at'] ?? null)) {
                return true;
            }

            if (filled($meta['queued_at'] ?? null) && blank($meta['failed_at'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    protected function hasSentReceiptEmail(Collection $payments, string $groupKey): bool
    {
        foreach ($payments as $payment) {
            $meta = $this->extractReceiptEmailMeta($payment, $groupKey);

            if ($meta !== null && filled($meta['sent_at'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    protected function extractReceiptEmailMeta(TuitionPayment $payment, string $groupKey): ?array
    {
        $payload = $this->decodePaymentData($payment->payment_data);
        $meta = data_get($payload, 'receipt_email');

        if (!is_array($meta)) {
            return null;
        }

        if (($meta['group_key'] ?? null) !== $groupKey) {
            return null;
        }

        return $meta;
    }

    protected function storeReceiptEmailMeta(Collection $payments, callable $mutator): void
    {
        foreach ($payments as $payment) {
            $payload = $this->decodePaymentData($payment->payment_data);
            $meta = data_get($payload, 'receipt_email');
            $meta = is_array($meta) ? $meta : [];
            $payload['receipt_email'] = $mutator($meta, $payment);

            $payment->forceFill([
                'payment_data' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ])->save();
        }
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

    protected function buildMailReceiptAttachment(Collection $payments, Collection $receipts): ?array
    {
        if ($receipts->count() <= 1) {
            return $receipts->isNotEmpty()
                ? $this->buildReceiptAttachment($receipts->first())
                : null;
        }

        try {
            $aggregatedReceipt = $this->buildAggregatedReceipt($payments, $receipts);
            $transactionId = trim((string) ($payments->first()?->transaction_id ?? ''));
            $filename = 'bien-lai-giao-dich-' . ($transactionId !== '' ? $transactionId : 'tong-hop') . '.pdf';

            return [
                'filename' => $filename,
                'content' => $this->receiptPdfService->render($aggregatedReceipt),
            ];
        } catch (\Throwable $exception) {
            Log::warning('Không thể tạo PDF biên lai tổng hợp để gửi email.', [
                'transaction_id' => $payments->first()?->transaction_id,
                'payment_ids' => $payments->pluck('id')->values()->all(),
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    protected function buildReceiptAttachment(PaymentReceipt $receipt): ?array
    {
        try {
            return [
                'filename' => 'bien-lai-' . ($receipt->receipt_number ?: ('receipt-' . $receipt->id)) . '.pdf',
                'content' => $this->receiptPdfService->render($receipt),
            ];
        } catch (\Throwable $exception) {
            Log::warning('Không thể tạo PDF biên lai để gửi email.', [
                'receipt_id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    protected function buildAggregatedReceipt(Collection $payments, Collection $receipts): PaymentReceipt
    {
        return $this->buildAggregatedReceiptForGroup($payments, $receipts);

        $firstPayment = $payments->first();
        $student = $firstPayment?->studentFee?->student;
        $students = $this->resolveStudentsFromPayments($payments);
        $feeTypeNames = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
            ->filter()
            ->unique()
            ->values();
        $schoolYears = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->values();
        $studentEntries = $students
            ->map(function (Student $student) {
                return [
                    'student_code' => (string) ($student->student_code ?? ''),
                    'fullname' => (string) ($student->fullname ?? ''),
                    'class_name' => (string) ($student->class_name ?? ''),
                    'birthdate' => $student->birthdate?->format('d/m/Y') ?? 'Chưa cập nhật',
                ];
            })
            ->values();
        $studentBreakdown = $payments
            ->groupBy(fn (TuitionPayment $payment) => (string) ($payment->studentFee?->student?->id ?? ('payment-' . $payment->id)))
            ->map(function (Collection $group) {
                $groupStudent = $group->first()?->studentFee?->student;
                $groupFeeTypes = $group
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
                    ->filter()
                    ->unique()
                    ->values();
                $groupSchoolYears = $group
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name)
                    ->filter()
                    ->unique()
                    ->values();

                return [
                    'student_name' => (string) ($groupStudent?->fullname ?? '---'),
                    'student_code' => (string) ($groupStudent?->student_code ?? '---'),
                    'class_name' => (string) ($groupStudent?->class_name ?? ''),
                    'birthdate' => $groupStudent?->birthdate?->format('d/m/Y') ?? 'Chưa cập nhật',
                    'fee_type_name' => $groupFeeTypes->join(', '),
                    'school_year' => $groupSchoolYears->join(', '),
                    'amount' => (float) $group->sum('amount'),
                    'payment_count' => $group->count(),
                ];
            })
            ->values();

        $displayPayment = clone $firstPayment;
        $displayPayment->setAttribute(
            'note',
            $payments->count() > 1
                ? 'Biên lai gộp ' . $payments->count() . ' khoản thu'
                : (string) ($firstPayment?->note ?? '')
        );

        $receipt = new PaymentReceipt([
            'payment_id' => $firstPayment?->id,
            'receipt_number' => 'GD-' . ($firstPayment?->transaction_id ?: $firstPayment?->id),
            'student_name' => $student?->fullname ?? ($firstPayment?->receipt?->student_name ?? 'N/A'),
            'class_name' => $student?->class_name ?? ($firstPayment?->receipt?->class_name ?? ''),
            'school_year' => $schoolYears->join(', '),
            'fee_type_name' => $feeTypeNames->join(', '),
            'amount' => (float) $payments->sum('amount'),
            'payment_date' => optional(
                $payments->sortByDesc(fn (TuitionPayment $payment) => $payment->paid_at ?? $payment->created_at)->first()
            )->paid_at ?? optional($firstPayment)->created_at,
        ]);

        $receipt->setRelation('payment', $displayPayment);
        $receipt->setAttribute('original_receipt_numbers', $receipts->pluck('receipt_number')->values());

        return $receipt;
    }

    protected function buildAggregatedReceiptForGroup(Collection $payments, Collection $receipts): PaymentReceipt
    {
        $firstPayment = $payments->first();
        $student = $firstPayment?->studentFee?->student;
        $students = $this->resolveStudentsFromPayments($payments);
        $feeTypeNames = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
            ->filter()
            ->unique()
            ->values();
        $schoolYears = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->values();
        $studentEntries = $students
            ->map(function (Student $student) {
                return [
                    'student_code' => (string) ($student->student_code ?? ''),
                    'fullname' => (string) ($student->fullname ?? ''),
                    'class_name' => (string) ($student->class_name ?? ''),
                    'birthdate' => $student->birthdate?->format('d/m/Y') ?? 'Chưa cập nhật',
                ];
            })
            ->values();
        $studentBreakdown = $payments
            ->groupBy(fn (TuitionPayment $payment) => (string) ($payment->studentFee?->student?->id ?? ('payment-' . $payment->id)))
            ->map(function (Collection $group) {
                $groupStudent = $group->first()?->studentFee?->student;
                $groupFeeTypes = $group
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
                    ->filter()
                    ->unique()
                    ->values();
                $groupSchoolYears = $group
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name)
                    ->filter()
                    ->unique()
                    ->values();

                return [
                    'student_name' => (string) ($groupStudent?->fullname ?? '---'),
                    'student_code' => (string) ($groupStudent?->student_code ?? '---'),
                    'class_name' => (string) ($groupStudent?->class_name ?? ''),
                    'birthdate' => $groupStudent?->birthdate?->format('d/m/Y') ?? 'Chưa cập nhật',
                    'fee_type_name' => $groupFeeTypes->join(', '),
                    'school_year' => $groupSchoolYears->join(', '),
                    'amount' => (float) $group->sum('amount'),
                    'payment_count' => $group->count(),
                ];
            })
            ->values();

        $displayPayment = clone $firstPayment;
        $displayPayment->setAttribute(
            'note',
            $payments->count() > 1
                ? 'Biên lai gộp ' . $payments->count() . ' khoản thu cho ' . max(1, $studentEntries->count()) . ' học sinh'
                : (string) ($firstPayment?->note ?? '')
        );

        $receipt = new PaymentReceipt([
            'payment_id' => $firstPayment?->id,
            'receipt_number' => 'GD-' . ($firstPayment?->transaction_id ?: $firstPayment?->id),
            'student_name' => $studentEntries->count() > 1
                ? 'Thanh toán gộp cho ' . $studentEntries->count() . ' học sinh'
                : ($student?->fullname ?? ($firstPayment?->receipt?->student_name ?? 'N/A')),
            'class_name' => $studentEntries->count() > 1
                ? $studentEntries->pluck('class_name')->filter()->unique()->join(', ')
                : ($student?->class_name ?? ($firstPayment?->receipt?->class_name ?? '')),
            'school_year' => $schoolYears->join(', '),
            'fee_type_name' => $feeTypeNames->join(', '),
            'amount' => (float) $payments->sum('amount'),
            'payment_date' => optional(
                $payments->sortByDesc(fn (TuitionPayment $payment) => $payment->paid_at ?? $payment->created_at)->first()
            )->paid_at ?? optional($firstPayment)->created_at,
        ]);

        $receipt->setRelation('payment', $displayPayment);
        $receipt->setAttribute('original_receipt_numbers', $receipts->pluck('receipt_number')->values());
        $receipt->setAttribute('student_entries', $studentEntries->all());
        $receipt->setAttribute('student_breakdown', $studentBreakdown->all());
        $receipt->setAttribute('aggregated_item_count', max($receipts->count(), $payments->count()));

        return $receipt;
    }
}
