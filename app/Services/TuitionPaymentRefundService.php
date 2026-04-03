<?php

namespace App\Services;

use App\Models\TuitionPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TuitionPaymentRefundService
{
    public function __construct(protected StudentFeeBalanceService $studentFeeBalanceService)
    {
    }

    public function refund(TuitionPayment $payment, string $reason): TuitionPayment
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Vui lòng nhập lý do hoàn tiền.',
            ]);
        }

        $payment->loadMissing(['studentFee', 'receipt']);

        if ($payment->status === 'refunded' || $payment->refunded_at) {
            throw ValidationException::withMessages([
                'reason' => 'Khoản thanh toán này đã được hoàn tiền trước đó.',
            ]);
        }

        if ($payment->status !== 'completed') {
            throw ValidationException::withMessages([
                'reason' => 'Chỉ có thể hoàn tiền cho khoản thanh toán đã hoàn thành.',
            ]);
        }

        return DB::transaction(function () use ($payment, $reason) {
            $payment->forceFill([
                'status' => 'refunded',
                'refunded_at' => now(),
                'refund_reason' => $reason,
                'note' => $this->appendRefundNote((string) ($payment->note ?? ''), $reason),
            ])->save();

            if ($payment->receipt) {
                $payment->receipt->forceFill([
                    'voided_at' => now(),
                    'void_reason' => $reason,
                ])->save();
            }

            if ($payment->studentFee) {
                $this->studentFeeBalanceService->sync($payment->studentFee->fresh());
            }

            return $payment->fresh(['studentFee.student', 'studentFee.feeCollection.feeType', 'receipt']);
        });
    }

    protected function appendRefundNote(string $existingNote, string $reason): string
    {
        $segments = collect([
            trim($existingNote),
            'Hoàn tiền thủ công: ' . $reason,
        ])->filter(fn ($segment) => $segment !== '');

        return $segments->implode(' | ');
    }
}
