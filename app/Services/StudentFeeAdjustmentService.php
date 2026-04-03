<?php

namespace App\Services;

use App\Models\StudentFee;
use App\Models\StudentFeeAdjustment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentFeeAdjustmentService
{
    public function __construct(protected StudentFeeBalanceService $studentFeeBalanceService)
    {
    }

    public function apply(StudentFee $studentFee, string $adjustmentType, float $amount, ?string $note = null, ?int $userId = null): StudentFeeAdjustment
    {
        $normalizedType = trim(mb_strtolower($adjustmentType));
        $normalizedNote = trim((string) $note);
        $normalizedAmount = round($amount, 2);

        if (!in_array($normalizedType, ['discount', 'surcharge'], true)) {
            throw ValidationException::withMessages([
                'adjustment_type' => 'Loại điều chỉnh không hợp lệ.',
            ]);
        }

        if ($normalizedAmount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền điều chỉnh phải lớn hơn 0.',
            ]);
        }

        $studentFee->loadMissing(['payments', 'student', 'feeCollection.feeType']);

        $effectivePaidAmount = $this->studentFeeBalanceService->calculateEffectivePaidAmount($studentFee);
        $currentAmount = (float) $studentFee->amount;
        $amountDelta = $normalizedType === 'discount'
            ? -1 * $normalizedAmount
            : $normalizedAmount;
        $resultingAmount = round($currentAmount + $amountDelta, 2);

        if ($resultingAmount < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền phải thu sau điều chỉnh không được âm.',
            ]);
        }

        if ($resultingAmount < $effectivePaidAmount) {
            throw ValidationException::withMessages([
                'amount' => 'Không thể giảm số phải thu xuống thấp hơn số tiền đã thu.',
            ]);
        }

        return DB::transaction(function () use (
            $studentFee,
            $normalizedType,
            $normalizedAmount,
            $amountDelta,
            $currentAmount,
            $resultingAmount,
            $normalizedNote,
            $userId,
            $effectivePaidAmount
        ) {
            $studentFee->forceFill([
                'amount' => $resultingAmount,
                'paid_amount' => min($resultingAmount, max($effectivePaidAmount, 0.0)),
                'status' => $this->studentFeeBalanceService->resolveStoredStatus(
                    min($resultingAmount, max($effectivePaidAmount, 0.0)),
                    $resultingAmount
                ),
            ])->save();

            return StudentFeeAdjustment::create([
                'student_fee_id' => $studentFee->id,
                'user_id' => $userId,
                'adjustment_type' => $normalizedType,
                'amount' => $normalizedAmount,
                'amount_delta' => $amountDelta,
                'previous_amount' => $currentAmount,
                'resulting_amount' => $resultingAmount,
                'note' => $normalizedNote !== '' ? $normalizedNote : null,
                'applied_at' => now(),
            ]);
        });
    }
}
