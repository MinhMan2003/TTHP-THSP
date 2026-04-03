<?php

namespace App\Services;

use App\Models\TuitionPayment;
use App\Models\User;
use App\Notifications\NewBankTransferPaymentNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AdminTransferPaymentNotificationService
{
    public function notifyCompletedPayOSTransaction(Collection $payments, array $context = []): array
    {
        if (!Schema::hasTable('notifications')) {
            return [
                'notified' => false,
                'reason' => 'notifications_table_missing',
                'recipient_count' => 0,
            ];
        }

        $payments = $payments
            ->filter(fn ($payment) => $payment instanceof TuitionPayment && $payment->payment_method === 'payos')
            ->values();

        if ($payments->isEmpty()) {
            return [
                'notified' => false,
                'reason' => 'no_payos_payments',
                'recipient_count' => 0,
            ];
        }

        $recipients = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_ACCOUNTANT])
            ->orderBy('id')
            ->get();

        if ($recipients->isEmpty()) {
            return [
                'notified' => false,
                'reason' => 'no_recipients',
                'recipient_count' => 0,
            ];
        }

        $transactionKey = $this->resolveTransactionKey($payments);
        $dedupeKey = 'tuition:new-bank-transfer-notified:' . $transactionKey;

        if (!Cache::add($dedupeKey, now()->toIso8601String(), now()->addDays(7))) {
            return [
                'notified' => false,
                'reason' => 'duplicate_transaction',
                'recipient_count' => 0,
                'transaction_key' => $transactionKey,
            ];
        }

        $payload = $this->buildPayload($payments, $transactionKey, $context);

        $sentCount = 0;

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(new NewBankTransferPaymentNotification($payload));
                $sentCount++;
                $this->forgetRecipientCache($recipient);
            } catch (\Throwable $exception) {
                Log::warning('Admin transfer payment notification delivery failed.', [
                    'user_id' => $recipient->id,
                    'email' => $recipient->email,
                    'transaction_key' => $transactionKey,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return [
            'notified' => $sentCount > 0,
            'reason' => $sentCount > 0 ? 'sent' : 'no_recipients',
            'recipient_count' => $sentCount,
            'transaction_key' => $transactionKey,
        ];
    }

    protected function buildPayload(Collection $payments, string $transactionKey, array $context = []): array
    {
        $payments->each(function (TuitionPayment $payment) {
            $payment->loadMissing([
                'studentFee.student',
                'studentFee.feeCollection.feeType',
            ]);
        });

        $students = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->student)
            ->filter()
            ->unique(fn ($student) => $student->id)
            ->values();

        $studentLabels = $students
            ->map(function ($student) {
                $name = trim((string) $student->fullname);
                $code = trim((string) $student->student_code);

                return trim($name . ($code !== '' ? ' (' . $code . ')' : ''));
            })
            ->filter()
            ->values();

        $studentCount = $studentLabels->count();
        $paymentCount = $payments->count();
        $amountTotal = (float) $payments->sum('amount');
        $amountLabel = number_format($amountTotal, 0, ',', '.') . 'đ';
        $studentSummary = $studentLabels->take(3)->implode(', ');

        $summary = $studentCount > 1
            ? sprintf(
                '%d khoản thu của %d học sinh vừa thanh toán chuyển khoản thành công. Tổng tiền %s.',
                $paymentCount,
                $studentCount,
                $amountLabel
            )
            : sprintf(
                '%s vừa thanh toán chuyển khoản thành công %s.',
                $studentSummary !== '' ? $studentSummary : 'Một học sinh',
                $amountLabel
            );

        if ($studentSummary !== '') {
            $summary .= ' ' . $studentSummary . '.';
        }

        return [
            'notification_type' => 'payment_transfer',
            'status' => 'completed',
            'status_label' => 'Chuyển khoản mới',
            'severity' => 'success',
            'title' => $studentCount > 1 ? 'Có giao dịch chuyển khoản mới của nhiều học sinh' : 'Có giao dịch chuyển khoản mới',
            'summary' => trim($summary),
            'transaction_id' => $transactionKey,
            'amount_total' => $amountTotal,
            'amount_total_label' => $amountLabel,
            'payment_count' => $paymentCount,
            'student_count' => $studentCount,
            'student_labels' => $studentLabels->all(),
            'source' => (string) ($context['source'] ?? 'portal_payment_completed'),
            'url' => route('admin.tuition.transactions.index', ['search' => $transactionKey]),
            'button_label' => 'Mở giao dịch',
        ];
    }

    protected function resolveTransactionKey(Collection $payments): string
    {
        $candidate = $payments
            ->map(fn (TuitionPayment $payment) => trim((string) ($payment->transaction_id ?: $payment->order_code)))
            ->first(fn (string $value) => $value !== '');

        if ($candidate) {
            return $candidate;
        }

        return 'payments:' . sha1($payments->pluck('id')->sort()->implode('-'));
    }

    protected function forgetRecipientCache(User $recipient): void
    {
        $prefix = 'admin_notifications:' . $recipient->getAuthIdentifier();
        Cache::forget($prefix . ':latest');
        Cache::forget($prefix . ':unread_count');
    }
}
