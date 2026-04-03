<?php

namespace App\Services;

use App\Models\PaymentReceipt;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Services\PaymentReceiptEmailService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PayOSReconciliationService
{
    public function __construct(
        protected PayOSService $payOSService,
        protected StudentFeeBalanceService $studentFeeBalanceService,
        protected PaymentReceiptEmailService $paymentReceiptEmailService,
        protected AdminTransferPaymentNotificationService $adminTransferPaymentNotificationService
    ) {
    }

    public function buildCandidateRows(?string $search = '', ?string $issue = ''): Collection
    {
        $payments = $this->candidatePaymentsQuery($search)->get();

        return $payments
            ->groupBy(fn (TuitionPayment $payment) => $this->resolveLookupCode($payment) ?: 'missing:' . $payment->id)
            ->map(fn (Collection $groupedPayments, string $groupKey) => $this->mapCandidateRow($groupedPayments, $groupKey))
            ->filter(fn (array $row) => $this->matchesIssueFilter($row, $issue))
            ->sortByDesc(fn (array $row) => $row['latest_created_at']?->timestamp ?? 0)
            ->values();
    }

    public function syncByPayment(TuitionPayment $payment): array
    {
        $lookupCode = $this->resolveLookupCode($payment);

        if (!$lookupCode) {
            $this->storeSyncMetadata(collect([$payment]), null, 'missing_lookup_code', 'Không tìm thấy mã tra cứu PayOS hợp lệ.');

            return [
                'success' => false,
                'lookup_code' => null,
                'remote_status' => 'missing_lookup_code',
                'updated_payment_count' => 0,
                'group_payment_count' => 1,
                'message' => 'Không tìm thấy mã tra cứu PayOS hợp lệ cho giao dịch này.',
            ];
        }

        $payments = $this->paymentGroupQuery($lookupCode)->get();
        $result = $this->payOSService->getPaymentInfo((int) $lookupCode);

        if (!$result['success']) {
            $message = (string) ($result['message'] ?? 'Không thể lấy trạng thái PayOS.');
            $this->storeSyncMetadata($payments, null, 'api_error', $message, $lookupCode);

            return [
                'success' => false,
                'lookup_code' => $lookupCode,
                'remote_status' => 'api_error',
                'updated_payment_count' => 0,
                'group_payment_count' => $payments->count(),
                'message' => $message,
            ];
        }

        $data = $this->normalizePayOSData($result['data']);
        $remoteStatus = $this->resolveRemoteStatus($data);
        $updatedCount = 0;

        DB::transaction(function () use ($payments, $data, $remoteStatus, $lookupCode, &$updatedCount) {
            if ($remoteStatus === 'completed') {
                $updatedCount = $this->markPaymentGroupCompleted($payments, now());
            } elseif (in_array($remoteStatus, ['cancelled', 'failed'], true)) {
                $updatedCount = $this->markPaymentGroupAsTerminal($payments, $remoteStatus);
            }

            $this->storeSyncMetadata(
                $payments,
                $data,
                $remoteStatus,
                $this->buildResultMessage($remoteStatus, $updatedCount, $payments->count()),
                $lookupCode
            );
        });

        if ($remoteStatus === 'completed' && $updatedCount > 0) {
            $completedPayments = TuitionPayment::query()
                ->with([
                    'receipt',
                    'studentFee.student',
                    'studentFee.feeCollection.schoolYear',
                    'studentFee.feeCollection.feeType',
                ])
                ->whereIn('id', $payments->pluck('id')->all())
                ->orderBy('id')
                ->get();

            $this->paymentReceiptEmailService->queueForPayments($completedPayments, [
                'source' => 'payos_reconciliation',
            ]);
            $this->adminTransferPaymentNotificationService->notifyCompletedPayOSTransaction($completedPayments, [
                'source' => 'payos_reconciliation',
            ]);
        }

        return [
            'success' => true,
            'lookup_code' => $lookupCode,
            'remote_status' => $remoteStatus,
            'updated_payment_count' => $updatedCount,
            'group_payment_count' => $payments->count(),
            'message' => $this->buildResultMessage($remoteStatus, $updatedCount, $payments->count()),
            'data' => $data,
        ];
    }

    public function resolveLookupCode(TuitionPayment $payment): ?string
    {
        foreach ([$payment->order_code, $payment->transaction_id] as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate !== '' && ctype_digit($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function candidatePaymentsQuery(?string $search = '')
    {
        $search = trim((string) $search);

        return TuitionPayment::query()
            ->select([
                'id',
                'student_fee_id',
                'payment_method',
                'transaction_id',
                'order_code',
                'amount',
                'status',
                'payment_data',
                'created_at',
                'paid_at',
            ])
            ->with([
                'studentFee:id,student_id,fee_collection_id',
                'studentFee.student:id,student_code,fullname,class_name',
                'studentFee.feeCollection:id,fee_type_id,school_year_id,name',
                'studentFee.feeCollection.feeType:id,name',
                'studentFee.feeCollection.schoolYear:id,name',
            ])
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->where(function ($query) {
                $query->whereNotNull('order_code')
                    ->orWhereNotNull('transaction_id');
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('transaction_id', 'like', '%' . $search . '%')
                        ->orWhere('order_code', 'like', '%' . $search . '%')
                        ->orWhereHas('studentFee.student', function ($studentQuery) use ($search) {
                            $studentQuery->where('fullname', 'like', '%' . $search . '%')
                                ->orWhere('student_code', 'like', '%' . $search . '%')
                                ->orWhere('class_name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    protected function paymentGroupQuery(string $lookupCode)
    {
        return TuitionPayment::query()
            ->with([
                'studentFee.student',
                'studentFee.feeCollection.schoolYear',
                'studentFee.feeCollection.feeType',
                'receipt',
            ])
            ->where('payment_method', 'payos')
            ->where(function ($query) use ($lookupCode) {
                $query->where('order_code', $lookupCode)
                    ->orWhere('transaction_id', $lookupCode);
            })
            ->orderBy('id');
    }

    protected function mapCandidateRow(Collection $payments, string $groupKey): array
    {
        /** @var TuitionPayment $representativePayment */
        $representativePayment = $payments->sortByDesc('created_at')->first();
        $lookupCode = str_starts_with($groupKey, 'missing:') ? null : $groupKey;
        $studentLabels = $payments
            ->pluck('studentFee.student.fullname')
            ->filter()
            ->unique()
            ->values();
        $feeLabels = $payments
            ->pluck('studentFee.feeCollection.feeType.name')
            ->filter()
            ->unique()
            ->values();
        $localStatuses = $payments
            ->pluck('status')
            ->filter()
            ->unique()
            ->values();
        $syncMeta = $this->extractLastSyncMetadata($payments);
        $lastSyncAt = filled($syncMeta['checked_at'] ?? null)
            ? Carbon::parse((string) $syncMeta['checked_at'])
            : null;
        $oldestCreatedAt = $payments
            ->map(fn (TuitionPayment $payment) => $payment->created_at)
            ->filter()
            ->sortBy(fn (Carbon $date) => $date->timestamp)
            ->first();
        $latestCreatedAt = $payments
            ->map(fn (TuitionPayment $payment) => $payment->created_at)
            ->filter()
            ->sortByDesc(fn (Carbon $date) => $date->timestamp)
            ->first();

        return [
            'representative_payment_id' => $representativePayment->id,
            'lookup_code' => $lookupCode,
            'payment_count' => $payments->count(),
            'student_labels' => $studentLabels,
            'fee_labels' => $feeLabels,
            'local_statuses' => $localStatuses,
            'local_status_label' => $localStatuses->count() === 1 ? (string) $localStatuses->first() : 'mixed',
            'total_amount' => (float) $payments->sum('amount'),
            'oldest_created_at' => $oldestCreatedAt,
            'latest_created_at' => $latestCreatedAt,
            'last_sync_at' => $lastSyncAt,
            'remote_status' => $syncMeta['remote_status'] ?? null,
            'remote_status_raw' => $syncMeta['remote_status_raw'] ?? null,
            'sync_message' => $syncMeta['result_message'] ?? null,
            'issue' => $this->resolveIssue($lookupCode, $syncMeta, $lastSyncAt),
        ];
    }

    protected function extractLastSyncMetadata(Collection $payments): array
    {
        return $payments
            ->map(function (TuitionPayment $payment) {
                $payload = $this->decodePaymentData($payment->payment_data);

                return $payload['payos_sync'] ?? null;
            })
            ->filter()
            ->sortByDesc(fn (array $metadata) => (string) ($metadata['checked_at'] ?? ''))
            ->first() ?? [];
    }

    protected function resolveIssue(?string $lookupCode, array $syncMeta, ?Carbon $lastSyncAt): string
    {
        if (!$lookupCode) {
            return 'missing_lookup_code';
        }

        if ($syncMeta === []) {
            return 'never_synced';
        }

        if (($syncMeta['remote_status'] ?? null) === 'api_error') {
            return 'api_error';
        }

        if ($lastSyncAt instanceof Carbon && $lastSyncAt->lt(now()->subMinutes(15))) {
            return 'stale_pending';
        }

        return 'recently_checked';
    }

    protected function matchesIssueFilter(array $row, ?string $issue): bool
    {
        $issue = trim((string) $issue);

        return $issue === '' || $row['issue'] === $issue;
    }

    protected function resolveRemoteStatus(array $data): string
    {
        $status = strtoupper((string) ($data['status'] ?? ''));
        $code = (string) ($data['code'] ?? '');

        if (in_array($status, ['PAID', 'COMPLETED'], true) || $code === '00') {
            return 'completed';
        }

        if (in_array($status, ['CANCELLED', 'CANCELED', 'EXPIRED'], true)) {
            return 'cancelled';
        }

        if (in_array($status, ['FAILED'], true)) {
            return 'failed';
        }

        if (in_array($status, ['PROCESSING'], true)) {
            return 'processing';
        }

        if (in_array($status, ['PENDING'], true)) {
            return 'pending';
        }

        return 'unknown';
    }

    protected function markPaymentGroupCompleted(Collection $payments, ?Carbon $paidAt = null): int
    {
        $updatedCount = 0;

        foreach ($payments as $payment) {
            if ($this->markPaymentAsCompleted($payment, $paidAt)) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    protected function markPaymentGroupAsTerminal(Collection $payments, string $status): int
    {
        $updatedCount = 0;

        foreach ($payments as $payment) {
            if (!in_array($payment->status, ['pending', 'processing'], true)) {
                continue;
            }

            $payment->update([
                'status' => $status,
                'paid_at' => null,
            ]);

            if ($payment->receipt) {
                $payment->receipt->delete();
            }

            $updatedCount++;
        }

        return $updatedCount;
    }

    protected function markPaymentAsCompleted(TuitionPayment $payment, ?Carbon $paidAt = null): bool
    {
        if ($payment->status === 'completed') {
            return false;
        }

        $payment->loadMissing([
            'studentFee.student',
            'studentFee.feeCollection.schoolYear',
            'studentFee.feeCollection.feeType',
            'receipt',
        ]);

        $payment->update([
            'status' => 'completed',
            'paid_at' => $paidAt ?? now(),
        ]);

        $studentFee = $payment->studentFee;

        if ($studentFee) {
            $this->studentFeeBalanceService->sync($studentFee);
        }

        if (!$payment->receipt && $studentFee) {
            $this->ensureReceiptExists($payment, $studentFee, $paidAt ?? now());
        }

        return true;
    }

    protected function ensureReceiptExists(TuitionPayment $payment, StudentFee $studentFee, ?Carbon $paidAt = null): void
    {
        if ($payment->receipt) {
            return;
        }

        PaymentReceipt::create([
            'payment_id' => $payment->id,
            'receipt_number' => $this->generateReceiptNumber($payment),
            'student_name' => $studentFee->student?->fullname ?? 'N/A',
            'class_name' => $studentFee->student?->class_name ?? '',
            'school_year' => $studentFee->feeCollection?->schoolYear?->name ?? '',
            'fee_type_name' => $studentFee->feeCollection?->feeType?->name ?? '',
            'amount' => $payment->amount,
            'payment_date' => ($paidAt ?? now())->toDateString(),
        ]);
    }

    protected function generateReceiptNumber(TuitionPayment $payment): string
    {
        return 'RCPT' . now()->format('YmdHis') . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
    }

    protected function storeSyncMetadata(
        Collection $payments,
        ?array $data,
        string $remoteStatus,
        string $resultMessage,
        ?string $lookupCode = null
    ): void {
        $checkedAt = now()->toIso8601String();
        $rawStatus = $data['status'] ?? null;
        $responseCode = $data['code'] ?? null;

        foreach ($payments as $payment) {
            $payload = $this->decodePaymentData($payment->payment_data);
            $payload['payos_sync'] = [
                'checked_at' => $checkedAt,
                'lookup_code' => $lookupCode ?: $this->resolveLookupCode($payment),
                'remote_status' => $remoteStatus,
                'remote_status_raw' => $rawStatus,
                'response_code' => $responseCode,
                'result_message' => $resultMessage,
            ];

            $payment->update([
                'payment_data' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    protected function normalizePayOSData($payload): array
    {
        if (is_array($payload)) {
            return $payload;
        }

        $normalized = json_decode(json_encode($payload), true);

        return is_array($normalized) ? $normalized : [];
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

    protected function buildResultMessage(string $remoteStatus, int $updatedCount, int $groupCount): string
    {
        return match ($remoteStatus) {
            'completed' => $updatedCount > 0
                ? 'Đã cập nhật ' . $updatedCount . '/' . $groupCount . ' khoản sang trạng thái hoàn thành.'
                : 'Giao dịch PayOS đã ở trạng thái hoàn thành.',
            'cancelled' => $updatedCount > 0
                ? 'Đã cập nhật ' . $updatedCount . '/' . $groupCount . ' khoản sang trạng thái đã hủy.'
                : 'PayOS trả về trạng thái đã hủy, không có bản ghi nào cần cập nhật thêm.',
            'failed' => $updatedCount > 0
                ? 'Đã cập nhật ' . $updatedCount . '/' . $groupCount . ' khoản sang trạng thái thất bại.'
                : 'PayOS trả về trạng thái thất bại, không có bản ghi nào cần cập nhật thêm.',
            'processing' => 'PayOS đang xử lý giao dịch này.',
            'pending' => 'PayOS chưa xác nhận thanh toán.',
            'unknown' => 'PayOS trả về trạng thái chưa xác định.',
            default => 'Hoàn tất đối soát PayOS.',
        };
    }
}
