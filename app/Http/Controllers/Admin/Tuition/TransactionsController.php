<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Admin\Concerns\AuthorizesInternalUserAbilities;
use App\Http\Controllers\Admin\Concerns\LogsAdminAudit;
use App\Http\Controllers\Controller;
use App\Models\PaymentReceipt;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Services\PaymentReceiptEmailService;
use App\Services\PayOSReconciliationService;
use App\Services\StudentFeeBalanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionsController extends Controller
{
    use AuthorizesInternalUserAbilities;
    use LogsAdminAudit;

    protected const TRANSACTIONS_PER_PAGE = 20;
    protected const TRANSACTION_SUGGESTIONS_LIMIT = 8;
    protected const TRANSACTION_SUGGESTIONS_CACHE_SECONDS = 20;
    protected const PAYOS_PENDING_STATUSES = ['pending', 'processing'];
    protected const PAYOS_SYNC_RECENT_WINDOW_HOURS = 24;
    protected const PAYOS_SYNC_LOCK_SECONDS = 15;

    protected StudentFeeBalanceService $studentFeeBalanceService;
    protected PayOSReconciliationService $payOSReconciliationService;
    protected PaymentReceiptEmailService $paymentReceiptEmailService;

    public function __construct(
        StudentFeeBalanceService $studentFeeBalanceService,
        PayOSReconciliationService $payOSReconciliationService,
        PaymentReceiptEmailService $paymentReceiptEmailService
    ) {
        $this->studentFeeBalanceService = $studentFeeBalanceService;
        $this->payOSReconciliationService = $payOSReconciliationService;
        $this->paymentReceiptEmailService = $paymentReceiptEmailService;
    }

    public function index(Request $request)
    {
        $this->requireInternalUserAbility('canViewTransactions');

        $search = trim((string) $request->get('search', ''));
        $status = trim((string) $request->get('status', ''));
        $paymentMethod = trim((string) $request->get('payment_method', ''));
        $shouldSyncPayOS = $request->boolean('sync_payos');

        $query = $this->filteredTransactionsIndexQuery($search, $status, $paymentMethod);
        $transactions = $this->paginateTransactionsIndex($query);

        if ($shouldSyncPayOS) {
            $didSyncPayOS = $this->syncVisiblePendingPayOSTransactions($transactions->getCollection(), true);

            return $this->redirectTransactionsIndexAfterPayOSSync($request, $didSyncPayOS);
        }

        if ($this->expireVisiblePendingPayOSTransactions($transactions->getCollection())) {
            $transactions = $this->paginateTransactionsIndex($query);
        }

        return view('admin.tuition.transactions.index', [
            'transactions' => $transactions,
            'search' => $search,
            'status' => $status,
            'paymentMethod' => $paymentMethod,
        ]);
    }

    public function suggestions(Request $request)
    {
        $this->requireInternalUserAbility('canViewTransactions');

        $keyword = trim((string) $request->get('q', ''));

        if ($keyword === '') {
            return response()->json([]);
        }

        $suggestions = Cache::remember(
            $this->transactionSuggestionCacheKey($keyword),
            now()->addSeconds(self::TRANSACTION_SUGGESTIONS_CACHE_SECONDS),
            function () use ($keyword) {
                $payments = TuitionPayment::query()
                    ->select(['id', 'student_fee_id', 'transaction_id', 'status', 'created_at'])
                    ->with($this->transactionSuggestionRelations())
                    ->where(function (Builder $query) use ($keyword) {
                        $query->where('transaction_id', 'like', '%' . $keyword . '%')
                            ->orWhereHas('studentFee.student', function (Builder $studentQuery) use ($keyword) {
                                $studentQuery->where('fullname', 'like', '%' . $keyword . '%')
                                    ->orWhere('student_code', 'like', '%' . $keyword . '%');
                            });
                    })
                    ->orderByDesc('created_at')
                    ->limit(self::TRANSACTION_SUGGESTIONS_LIMIT)
                    ->get();

                return $payments
                    ->flatMap(function (TuitionPayment $payment) {
                        $student = $payment->studentFee?->student;

                        return array_filter([
                            $payment->transaction_id,
                            $student?->student_code,
                            $student?->fullname,
                        ]);
                    })
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            }
        );

        return response()->json($suggestions);
    }

    public function show($id)
    {
        $this->requireInternalUserAbility('canViewTransactions');

        $transaction = TuitionPayment::with($this->transactionRelations(true))->findOrFail($id);

        return view('admin.tuition.transactions.show', compact('transaction'));
    }

    public function updateStatus(Request $request, $id)
    {
        $this->requireInternalUserAbility('canUpdateTransactions');

        $request->validate([
            'status' => 'required|in:completed,pending,failed,cancelled',
        ]);

        $payment = TuitionPayment::with($this->transactionRelations())->findOrFail($id);
        $oldStatus = $payment->status;
        $newStatus = $request->status;

        DB::beginTransaction();

        try {
            $studentFee = $payment->studentFee;
            $paidAt = $newStatus === 'completed' ? now() : null;

            $payment->update([
                'status' => $newStatus,
                'paid_at' => $paidAt,
            ]);

            if ($oldStatus === 'completed' && $newStatus !== 'completed' && $payment->receipt) {
                $payment->receipt->delete();
            }

            if ($studentFee) {
                $this->studentFeeBalanceService->sync($studentFee);
            }

            if ($newStatus === 'completed' && $studentFee) {
                $payment->loadMissing('receipt');
                $this->ensureReceiptExists($payment, $studentFee, $paidAt);
            }

            DB::commit();

            if ($oldStatus !== $newStatus) {
                $this->logAdminAudit('transaction.status_updated', $payment->fresh(), [
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'amount' => (float) $payment->amount,
                    'transaction_id' => $payment->transaction_id,
                ], 'Cap nhat trang thai giao dich thu cong.');
            }

            if ($oldStatus !== 'completed' && $newStatus === 'completed') {
                $this->paymentReceiptEmailService->queueForPayment(
                    $payment->fresh($this->transactionRelations()),
                    ['source' => 'admin_transaction_status']
                );
            }

            return redirect()->back()->with('success', 'Cap nhat trang thai thanh cong');
        } catch (\Throwable $exception) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Co loi xay ra: ' . $exception->getMessage());
        }
    }

    public function destroy($id)
    {
        $this->requireInternalUserAbility('canDeleteTransactions');

        $payment = TuitionPayment::findOrFail($id);

        if ($payment->status === 'completed') {
            return redirect()->back()->with('error', 'Khong the xoa giao dich da hoan thanh');
        }

        DB::beginTransaction();

        try {
            $payment->delete();
            DB::commit();

            $this->logAdminAudit('transaction.deleted', $payment, [
                'transaction_id' => $payment->transaction_id,
                'status' => $payment->status,
                'amount' => (float) $payment->amount,
            ], 'Xoa giao dich chua hoan tat.');

            return redirect()->back()->with('success', 'Xoa giao dich thanh cong');
        } catch (\Throwable $exception) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Co loi xay ra: ' . $exception->getMessage());
        }
    }

    protected function filteredTransactionsIndexQuery(string $search, string $status, string $paymentMethod): Builder
    {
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
                'paid_at',
                'refunded_at',
                'note',
                'created_at',
            ])
            ->with($this->transactionIndexRelations())
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery->where('transaction_id', 'like', "%{$search}%")
                        ->orWhere('order_code', 'like', "%{$search}%")
                        ->orWhereHas('receipt', function (Builder $receiptQuery) use ($search) {
                            $receiptQuery->where('receipt_number', 'like', "%{$search}%");
                        })
                        ->orWhereHas('studentFee.student', function (Builder $studentQuery) use ($search) {
                            $studentQuery->where('fullname', 'like', "%{$search}%")
                                ->orWhere('student_code', 'like', "%{$search}%")
                                ->orWhere('class_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($paymentMethod !== '', fn (Builder $query) => $query->where('payment_method', $paymentMethod));
    }

    protected function paginateTransactionsIndex(Builder $query)
    {
        return (clone $query)
            ->orderByRaw('COALESCE(paid_at, created_at) DESC')
            ->orderByDesc('id')
            ->simplePaginate(self::TRANSACTIONS_PER_PAGE)
            ->withQueryString();
    }

    protected function redirectTransactionsIndexAfterPayOSSync(Request $request, bool $didSyncPayOS): RedirectResponse
    {
        $redirectQuery = $request->query();
        unset($redirectQuery['sync_payos']);

        return redirect()
            ->route('admin.tuition.transactions.index', $redirectQuery)
            ->with(
                $didSyncPayOS ? 'success' : 'warning',
                $didSyncPayOS
                    ? 'Da lam moi trang thai PayOS cho giao dich dang hien thi.'
                    : 'Khong co giao dich PayOS cho phu hop de lam moi ngay tren trang nay.'
            );
    }

    protected function transactionSuggestionCacheKey(string $keyword): string
    {
        return 'admin.tuition.transactions.suggestions.' . md5(mb_strtolower($keyword, 'UTF-8'));
    }

    protected function transactionIndexRelations(): array
    {
        return [
            'studentFee:id,student_id,fee_collection_id',
            'studentFee.student:id,student_code,fullname,class_name,grade',
            'studentFee.feeCollection:id,name,school_year_id,fee_type_id,due_date',
            'studentFee.feeCollection.feeType:id,name',
            'studentFee.feeCollection.schoolYear:id,name',
            'receipt:id,payment_id,receipt_number',
        ];
    }

    protected function transactionSuggestionRelations(): array
    {
        return [
            'studentFee:id,student_id',
            'studentFee.student:id,student_code,fullname',
        ];
    }

    protected function transactionRelations(bool $includeUser = false): array
    {
        $relations = [
            'studentFee.student',
            'studentFee.feeCollection.schoolYear',
            'studentFee.feeCollection.feeType',
            'receipt',
        ];

        if ($includeUser) {
            $relations[] = 'user';
        }

        return $relations;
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

    protected function syncVisiblePendingPayOSTransactions(iterable $transactions, bool $force = false): bool
    {
        $pendingGroups = collect($transactions)
            ->filter(function ($transaction) {
                return $transaction instanceof TuitionPayment
                    && $transaction->payment_method === 'payos'
                    && in_array($transaction->status, self::PAYOS_PENDING_STATUSES, true);
            })
            ->mapToGroups(function (TuitionPayment $transaction) {
                $lookupCode = $this->payOSReconciliationService->resolveLookupCode($transaction);

                return filled($lookupCode) ? [$lookupCode => $transaction] : [];
            });

        if ($pendingGroups->isEmpty()) {
            return false;
        }

        if (!$force) {
            $pendingGroups = $pendingGroups->filter(function ($groupedTransactions) {
                $latestCreatedAt = $groupedTransactions
                    ->map(fn (TuitionPayment $transaction) => $transaction->created_at)
                    ->filter()
                    ->sortByDesc(fn (Carbon $createdAt) => $createdAt->timestamp)
                    ->first();

                return $latestCreatedAt instanceof Carbon
                    && $latestCreatedAt->gte(now()->subHours(self::PAYOS_SYNC_RECENT_WINDOW_HOURS));
            });
        }

        if ($pendingGroups->isEmpty()) {
            return false;
        }

        $lookupCode = (string) $pendingGroups->keys()->first();
        $groupedTransactions = $pendingGroups->first();
        $cacheKey = 'payos:transactions-index-sync:' . $lookupCode;

        if (!Cache::add($cacheKey, true, now()->addSeconds(self::PAYOS_SYNC_LOCK_SECONDS))) {
            return false;
        }

        try {
            $result = $this->payOSReconciliationService->syncByPayment($groupedTransactions->first());
            $remoteStatus = (string) ($result['remote_status'] ?? '');
            $updatedCount = (int) ($result['updated_payment_count'] ?? 0);

            return $updatedCount > 0 || in_array($remoteStatus, ['cancelled', 'completed', 'failed'], true);
        } catch (\Throwable $exception) {
            Log::warning('PayOS auto sync failed on transactions index.', [
                'lookup_code' => $lookupCode,
                'transaction_id' => $groupedTransactions->first()?->transaction_id,
                'order_code' => $groupedTransactions->first()?->order_code,
                'message' => $exception->getMessage(),
            ]);
        }

        return false;
    }

    protected function expireVisiblePendingPayOSTransactions(iterable $transactions): bool
    {
        $expiredGroups = collect($transactions)
            ->filter(function ($transaction) {
                return $transaction instanceof TuitionPayment
                    && $transaction->shouldAutoExpirePayOS();
            })
            ->mapToGroups(function (TuitionPayment $transaction) {
                $lookupCode = $this->payOSReconciliationService->resolveLookupCode($transaction);

                return [($lookupCode ?: 'payment:' . $transaction->id) => $transaction];
            });

        if ($expiredGroups->isEmpty()) {
            return false;
        }

        $didUpdate = false;

        DB::transaction(function () use ($expiredGroups, &$didUpdate) {
            foreach ($expiredGroups as $groupKey => $groupedTransactions) {
                /** @var \Illuminate\Support\Collection<int, TuitionPayment> $groupedTransactions */
                $payments = str_starts_with((string) $groupKey, 'payment:')
                    ? $groupedTransactions
                    : TuitionPayment::query()
                        ->where('payment_method', 'payos')
                        ->whereIn('status', self::PAYOS_PENDING_STATUSES)
                        ->where(function ($query) use ($groupKey) {
                            $query->where('order_code', $groupKey)
                                ->orWhere('transaction_id', $groupKey);
                        })
                        ->get();

                if ($payments->isEmpty()) {
                    continue;
                }

                $expiresAt = $payments
                    ->map(fn (TuitionPayment $payment) => $payment->payosExpiresAt())
                    ->filter()
                    ->sortByDesc(fn (Carbon $date) => $date->timestamp)
                    ->first();

                $expiresAtLabel = $expiresAt instanceof Carbon
                    ? $expiresAt->format('d/m/Y H:i')
                    : null;

                foreach ($payments as $payment) {
                    if (!in_array($payment->status, self::PAYOS_PENDING_STATUSES, true)) {
                        continue;
                    }

                    $payload = $payment->paymentPayload();
                    $payload['payos_sync'] = array_merge(
                        is_array($payload['payos_sync'] ?? null) ? $payload['payos_sync'] : [],
                        [
                            'checked_at' => now()->toIso8601String(),
                            'lookup_code' => $this->payOSReconciliationService->resolveLookupCode($payment),
                            'remote_status' => 'expired_local',
                            'remote_status_raw' => 'EXPIRED_LOCAL',
                            'result_message' => 'Liên kết PayOS đã hết hạn theo thời gian hiệu lực cục bộ.',
                        ]
                    );

                    $payment->update([
                        'status' => 'cancelled',
                        'paid_at' => null,
                        'note' => $expiresAtLabel
                            ? 'Đã hết hạn thanh toán PayOS lúc ' . $expiresAtLabel
                            : 'Đã hết hạn thanh toán PayOS',
                        'payment_data' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    ]);

                    if ($payment->receipt) {
                        $payment->receipt->delete();
                    }

                    $didUpdate = true;
                }
            }
        });

        return $didUpdate;
    }
}
