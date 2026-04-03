<?php

namespace App\Services;

use App\Models\StudentFee;
use App\Models\StudentFeeCreditTransfer;
use App\Models\TuitionPayment;
use Illuminate\Database\Eloquent\Builder;

class StudentFeeBalanceService
{
    public function applyBalanceAggregates(Builder $query): Builder
    {
        return $query
            ->withSum([
                'payments as completed_payments_total' => function ($paymentQuery) {
                    $paymentQuery->where('status', 'completed');
                },
            ], 'amount')
            ->withSum('incomingCreditTransfers as incoming_credit_total', 'amount')
            ->withSum('outgoingCreditTransfers as outgoing_credit_total', 'amount');
    }

    public function calculateEffectivePaidAmount(StudentFee $studentFee): float
    {
        $amount = max((float) $studentFee->amount, 0.0);
        $completedPaymentsTotal = $this->completedPaymentsTotal($studentFee);
        $incomingCreditTotal = $this->incomingCreditTotal($studentFee);
        $outgoingCreditTotal = $this->outgoingCreditTotal($studentFee);

        if ($completedPaymentsTotal <= 0 && $incomingCreditTotal <= 0 && $outgoingCreditTotal <= 0) {
            if ($this->hasLedgerHistory($studentFee)) {
                return 0.0;
            }

            return min($amount, max((float) $studentFee->paid_amount, 0.0));
        }

        $rawPaidAmount = $completedPaymentsTotal + $incomingCreditTotal - $outgoingCreditTotal;

        return min($amount, max($rawPaidAmount, 0.0));
    }

    public function calculateRemainingAmount(StudentFee $studentFee): float
    {
        return max(max((float) $studentFee->amount, 0.0) - $this->calculateEffectivePaidAmount($studentFee), 0.0);
    }

    public function resolveStatusFor(StudentFee $studentFee): string
    {
        return $this->resolveStoredStatus(
            $this->calculateEffectivePaidAmount($studentFee),
            (float) $studentFee->amount
        );
    }

    public function resolveStoredStatus(float $paidAmount, float $amount): string
    {
        if ($amount <= 0 || $paidAmount >= $amount) {
            return 'paid';
        }

        if ($paidAmount <= 0) {
            return 'unpaid';
        }

        return 'partial';
    }

    public function sync(StudentFee $studentFee): StudentFee
    {
        $paidAmount = $this->calculateEffectivePaidAmount($studentFee);

        $studentFee->forceFill([
            'paid_amount' => $paidAmount,
            'status' => $this->resolveStoredStatus($paidAmount, (float) $studentFee->amount),
        ])->save();

        return $studentFee->fresh();
    }

    protected function completedPaymentsTotal(StudentFee $studentFee): float
    {
        if (array_key_exists('completed_payments_total', $studentFee->getAttributes())) {
            return (float) ($studentFee->completed_payments_total ?? 0);
        }

        return (float) TuitionPayment::query()
            ->where('student_fee_id', $studentFee->id)
            ->where('status', 'completed')
            ->sum('amount');
    }

    protected function incomingCreditTotal(StudentFee $studentFee): float
    {
        if (array_key_exists('incoming_credit_total', $studentFee->getAttributes())) {
            return (float) ($studentFee->incoming_credit_total ?? 0);
        }

        return (float) StudentFeeCreditTransfer::query()
            ->where('destination_student_fee_id', $studentFee->id)
            ->sum('amount');
    }

    protected function outgoingCreditTotal(StudentFee $studentFee): float
    {
        if (array_key_exists('outgoing_credit_total', $studentFee->getAttributes())) {
            return (float) ($studentFee->outgoing_credit_total ?? 0);
        }

        return (float) StudentFeeCreditTransfer::query()
            ->where('source_student_fee_id', $studentFee->id)
            ->sum('amount');
    }

    protected function hasLedgerHistory(StudentFee $studentFee): bool
    {
        return TuitionPayment::query()
            ->where('student_fee_id', $studentFee->id)
            ->exists()
            || StudentFeeCreditTransfer::query()
                ->where('source_student_fee_id', $studentFee->id)
                ->orWhere('destination_student_fee_id', $studentFee->id)
                ->exists();
    }
}
