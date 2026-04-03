<?php

namespace App\Services;

use App\Models\StudentFee;
use App\Models\StudentFeeCreditTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentFeeCreditTransferService
{
    public function __construct(protected StudentFeeBalanceService $studentFeeBalanceService)
    {
    }

    public function transfer(
        StudentFee $sourceStudentFee,
        StudentFee $destinationStudentFee,
        float $amount,
        ?string $note = null,
        ?int $userId = null
    ): StudentFeeCreditTransfer {
        $normalizedAmount = round($amount, 2);
        $normalizedNote = trim((string) $note);

        if ((int) $sourceStudentFee->id === (int) $destinationStudentFee->id) {
            throw ValidationException::withMessages([
                'destination_student_fee_id' => 'Khoản thu đích phải khác khoản thu nguồn.',
            ]);
        }

        if ((int) $sourceStudentFee->student_id !== (int) $destinationStudentFee->student_id) {
            throw ValidationException::withMessages([
                'destination_student_fee_id' => 'Chỉ được chuyển số dư giữa các khoản thu của cùng học sinh.',
            ]);
        }

        if ($normalizedAmount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền chuyển phải lớn hơn 0.',
            ]);
        }

        if ($normalizedNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Vui lòng nhập lý do chuyển số dư.',
            ]);
        }

        $sourcePaidAmount = $this->studentFeeBalanceService->calculateEffectivePaidAmount($sourceStudentFee);
        $destinationRemainingAmount = $this->studentFeeBalanceService->calculateRemainingAmount($destinationStudentFee);

        if ($sourcePaidAmount <= 0) {
            throw ValidationException::withMessages([
                'source_student_fee_id' => 'Khoản thu nguồn không còn số đã thu để chuyển.',
            ]);
        }

        if ($destinationRemainingAmount <= 0) {
            throw ValidationException::withMessages([
                'destination_student_fee_id' => 'Khoản thu đích đã được thanh toán đủ.',
            ]);
        }

        if ($normalizedAmount > $sourcePaidAmount) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền chuyển không được vượt quá số đã thu ở khoản nguồn.',
            ]);
        }

        if ($normalizedAmount > $destinationRemainingAmount) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền chuyển không được vượt quá số còn phải thu của khoản đích.',
            ]);
        }

        return DB::transaction(function () use (
            $sourceStudentFee,
            $destinationStudentFee,
            $normalizedAmount,
            $normalizedNote,
            $userId
        ) {
            $transfer = StudentFeeCreditTransfer::create([
                'source_student_fee_id' => $sourceStudentFee->id,
                'destination_student_fee_id' => $destinationStudentFee->id,
                'user_id' => $userId,
                'amount' => $normalizedAmount,
                'note' => $normalizedNote,
                'transferred_at' => now(),
            ]);

            $this->studentFeeBalanceService->sync($sourceStudentFee);
            $this->studentFeeBalanceService->sync($destinationStudentFee);

            return $transfer->fresh([
                'user:id,name',
                'sourceStudentFee.student:id,student_code,fullname',
                'sourceStudentFee.feeCollection.feeType:id,name',
                'destinationStudentFee.feeCollection.feeType:id,name',
            ]);
        });
    }
}
