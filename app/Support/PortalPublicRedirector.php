<?php

namespace App\Support;

use App\Models\PaymentReceipt;
use App\Models\TuitionPayment;
use Illuminate\Support\Facades\URL;

class PortalPublicRedirector
{
    public function fromRelativeTarget(?string $target): ?string
    {
        if (!is_string($target)) {
            return null;
        }

        $target = trim($target);

        if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return null;
        }

        $parts = parse_url($target);
        $path = (string) ($parts['path'] ?? '');
        $query = [];

        parse_str((string) ($parts['query'] ?? ''), $query);

        if (preg_match('#^/dong-hoc-phi/success/(\d+)$#', $path, $matches) === 1) {
            return $this->resolveSuccessUrl((int) $matches[1], $query);
        }

        if ($path === '/lich-su-dong-hoc-phi') {
            return $this->resolveHistoryUrl($query);
        }

        if (preg_match('#^/bien-lai/giao-dich/([^/]+)$#', $path, $matches) === 1) {
            return $this->resolveTransactionReceiptUrl((string) $matches[1], $query);
        }

        if (preg_match('#^/bien-lai/(\d+)$#', $path, $matches) === 1) {
            return $this->resolveReceiptUrl((int) $matches[1], $query);
        }

        return null;
    }

    protected function resolveSuccessUrl(int $paymentId, array $query): ?string
    {
        $payment = TuitionPayment::query()->find($paymentId);
        $transactionId = trim((string) ($query['transaction'] ?? ''));

        if (!$payment || $transactionId === '' || $transactionId !== (string) $payment->transaction_id) {
            return null;
        }

        return URL::temporarySignedRoute(
            'tuition.success.public',
            now()->addMinutes(30),
            [
                'id' => $payment->id,
                'transaction' => $transactionId,
                'count' => max(1, (int) ($query['count'] ?? 1)),
            ]
        );
    }

    protected function resolveHistoryUrl(array $query): ?string
    {
        $transactionId = trim((string) ($query['transaction'] ?? ''));

        if ($transactionId === '') {
            return null;
        }

        $payment = TuitionPayment::query()
            ->where('transaction_id', $transactionId)
            ->orderBy('id')
            ->first();

        if (!$payment) {
            return null;
        }

        return URL::temporarySignedRoute(
            'tuition.history.public',
            now()->addMinutes(30),
            [
                'id' => $payment->id,
                'transaction' => $transactionId,
            ]
        );
    }

    protected function resolveReceiptUrl(int $receiptId, array $query): ?string
    {
        $receipt = PaymentReceipt::query()->find($receiptId);

        if (!$receipt) {
            return null;
        }

        $parameters = ['id' => $receipt->id];

        if (($query['download'] ?? null) === 'pdf') {
            $parameters['download'] = 'pdf';
        }

        return URL::temporarySignedRoute(
            'tuition.receipt.public',
            now()->addMinutes(30),
            $parameters
        );
    }

    protected function resolveTransactionReceiptUrl(string $transactionId, array $query): ?string
    {
        $transactionId = trim($transactionId);

        if ($transactionId === '' || !TuitionPayment::query()->where('transaction_id', $transactionId)->exists()) {
            return null;
        }

        $parameters = ['transactionId' => $transactionId];

        if (($query['download'] ?? null) === 'pdf') {
            $parameters['download'] = 'pdf';
        }

        return URL::temporarySignedRoute(
            'tuition.receipt.transaction.public',
            now()->addMinutes(30),
            $parameters
        );
    }
}
