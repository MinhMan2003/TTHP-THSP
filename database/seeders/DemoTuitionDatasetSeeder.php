<?php

namespace Database\Seeders;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\PaymentReceipt;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoTuitionDatasetSeeder extends Seeder
{
    public function run(): void
    {
        if (Student::count() < 50) {
            $this->call(DemoStudentsSeeder::class);
        }

        PaymentReceipt::query()->delete();
        TuitionPayment::query()->delete();
        StudentFee::query()->delete();
        FeeCollection::query()->delete();
        FeeType::query()->delete();
        SchoolYear::query()->delete();

        $schoolYears = [
            '2024-2025' => SchoolYear::create([
                'name' => '2024-2025',
                'start_year' => 2024,
                'end_year' => 2025,
                'is_active' => false,
            ]),
            '2025-2026' => SchoolYear::create([
                'name' => '2025-2026',
                'start_year' => 2025,
                'end_year' => 2026,
                'is_active' => true,
            ]),
        ];

        $feeTypes = collect([
            'hoc_phi_hk1' => ['name' => 'Học phí học kỳ 1', 'description' => 'Khoản học phí chính của học kỳ 1', 'amount' => 5000],
            'hoc_phi_hk2' => ['name' => 'Học phí học kỳ 2', 'description' => 'Khoản học phí chính của học kỳ 2', 'amount' => 5000],
            'bhyt' => ['name' => 'Bảo hiểm y tế', 'description' => 'Bảo hiểm y tế học sinh theo năm học', 'amount' => 3000],
            'quy_hoat_dong' => ['name' => 'Quỹ hoạt động', 'description' => 'Phí hoạt động chung của trường', 'amount' => 2000],
            'dong_phuc' => ['name' => 'Đồng phục đầu năm', 'description' => 'Áp dụng cho học sinh đầu cấp', 'amount' => 4000],
            'co_so_vat_chat' => ['name' => 'Phí cơ sở vật chất', 'description' => 'Khoản đầu tư cơ sở vật chất và bảo trì', 'amount' => 3500],
            'phu_thu_clb' => ['name' => 'Phụ thu câu lạc bộ', 'description' => 'Khoản bổ sung cho học sinh đăng ký câu lạc bộ', 'amount' => 1500],
        ])->map(fn (array $item) => FeeType::create($item + ['is_active' => true]));

        $students = Student::query()->where('status', true)->orderBy('student_code')->get();
        $studentHs001 = $students->firstWhere('student_code', 'HS001');

        $collections = [
            'hk1_10' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['hoc_phi_hk1']->id, '10', '1', null, '2025-09-15'),
            'hk1_11' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['hoc_phi_hk1']->id, '11', '1', null, '2025-09-15'),
            'hk1_12' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['hoc_phi_hk1']->id, '12', '1', null, '2025-09-15'),
            'hk2_10' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['hoc_phi_hk2']->id, '10', '2', null, '2026-02-15'),
            'hk2_11' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['hoc_phi_hk2']->id, '11', '2', null, '2026-02-15'),
            'hk2_12' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['hoc_phi_hk2']->id, '12', '2', null, '2026-02-15'),
            'bhyt_all' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['bhyt']->id, null, null, null, '2025-08-25'),
            'quy_all' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['quy_hoat_dong']->id, null, null, null, '2025-09-05'),
            'csvc_all' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['co_so_vat_chat']->id, null, null, null, '2025-10-05'),
            'dong_phuc_10' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['dong_phuc']->id, '10', null, null, '2025-08-20'),
            'clb_hs001' => $this->createCollection($schoolYears['2025-2026']->id, $feeTypes['phu_thu_clb']->id, null, null, $studentHs001?->id, '2025-10-18'),
        ];

        $studentFeesByCollection = [];
        foreach ($collections as $key => $collection) {
            $targets = $students->filter(function (Student $student) use ($collection) {
                if ($collection->student_id) {
                    return (int) $student->id === (int) $collection->student_id;
                }

                if (filled($collection->grade)) {
                    return (string) $student->grade === (string) $collection->grade;
                }

                return true;
            });

            foreach ($targets as $student) {
                $amount = $this->calculateStudentFeeAmount($student, $collection);
                $studentFee = StudentFee::create([
                    'student_id' => $student->id,
                    'fee_collection_id' => $collection->id,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'status' => $amount <= 0 ? 'paid' : 'unpaid',
                ]);

                $studentFeesByCollection[$key][$student->id] = $studentFee;
            }
        }

        $admin = User::query()->where('role', User::ROLE_ADMIN)->first();
        $accountant = User::query()->where('role', User::ROLE_ACCOUNTANT)->first();
        $receiptCounter = 1;
        $orderCounter = 202603110001;

        foreach ($students->values() as $index => $student) {
            $studentId = (int) $student->id;
            $hk1Fee = $studentFeesByCollection['hk1_' . $student->grade][$studentId] ?? null;
            $hk2Fee = $studentFeesByCollection['hk2_' . $student->grade][$studentId] ?? null;
            $insuranceFee = $studentFeesByCollection['bhyt_all'][$studentId] ?? null;
            $activityFee = $studentFeesByCollection['quy_all'][$studentId] ?? null;
            $facilityFee = $studentFeesByCollection['csvc_all'][$studentId] ?? null;
            $uniformFee = $studentFeesByCollection['dong_phuc_10'][$studentId] ?? null;
            $clubFee = $studentFeesByCollection['clb_hs001'][$studentId] ?? null;

            switch ($index % 7) {
                case 0:
                    $groupFees = collect([$insuranceFee, $activityFee, $facilityFee])
                        ->filter(fn ($fee) => $fee && (float) $fee->amount > 0)
                        ->values();
                    if ($groupFees->isNotEmpty()) {
                        $transactionId = 'PAYOS' . (202603110000 + $index + 1);
                        $orderCode = (string) $orderCounter++;
                        $paidAt = Carbon::create(2026, 3, 10, 9, ($index % 50) + 5);
                        foreach ($groupFees as $fee) {
                            $this->recordPayment($fee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), (float) $fee->amount, 'payos', 'completed', $transactionId, $orderCode, $paidAt, $admin, 'Thanh toán gộp qua QR PayOS', $receiptCounter++);
                        }
                    }
                    break;
                case 1:
                    if ($hk1Fee && (float) $hk1Fee->amount > 0) {
                        $this->recordPayment($hk1Fee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), round((float) $hk1Fee->amount * 0.5), 'cash', 'completed', 'CASH' . Str::upper(Str::random(8)), null, Carbon::create(2026, 3, 9, 14, ($index % 45) + 10), $accountant, 'Đóng một phần tại quầy', $receiptCounter++);
                    }
                    break;
                case 2:
                    if ($insuranceFee && (float) $insuranceFee->amount > 0) {
                        $this->recordPayment($insuranceFee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), (float) $insuranceFee->amount, 'cash', 'completed', 'CASH' . Str::upper(Str::random(8)), null, Carbon::create(2026, 3, 8, 10, ($index % 40) + 5), $accountant, 'Kế toán xác nhận thu trực tiếp', $receiptCounter++);
                    }
                    break;
                case 3:
                    if ($hk1Fee && (float) $hk1Fee->amount > 0) {
                        $this->recordPayment($hk1Fee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), (float) $hk1Fee->amount, 'payos', 'pending', 'PAYOS' . (202603111000 + $index), (string) $orderCounter++, Carbon::create(2026, 3, 11, 8, ($index % 50) + 5), null, 'Chờ xác nhận từ cổng thanh toán');
                    }
                    break;
                case 4:
                    if ($hk1Fee && (float) $hk1Fee->amount > 0) {
                        $this->recordPayment($hk1Fee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), (float) $hk1Fee->amount, 'payos', 'cancelled', 'PAYOS' . (202603112000 + $index), (string) $orderCounter++, Carbon::create(2026, 3, 11, 11, ($index % 45) + 5), null, 'Phụ huynh hủy giao dịch trên PayOS');
                    }
                    break;
                case 5:
                    $groupFees = collect([$hk1Fee, $insuranceFee])
                        ->filter(fn ($fee) => $fee && (float) $fee->amount > 0)
                        ->values();
                    if ($groupFees->isNotEmpty()) {
                        $transactionId = 'PAYOS' . (202603113000 + $index);
                        $orderCode = (string) $orderCounter++;
                        $paidAt = Carbon::create(2026, 3, 7, 16, ($index % 35) + 10);
                        foreach ($groupFees as $fee) {
                            $this->recordPayment($fee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), (float) $fee->amount, 'payos', 'completed', $transactionId, $orderCode, $paidAt, $admin, 'Thanh toán trực tuyến thành công', $receiptCounter++);
                        }
                    }
                    break;
                case 6:
                    if ($hk2Fee && (float) $hk2Fee->amount > 0) {
                        $this->recordPayment($hk2Fee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), round((float) $hk2Fee->amount * 0.35), 'cash', 'completed', 'CASH' . Str::upper(Str::random(8)), null, Carbon::create(2026, 3, 6, 15, ($index % 30) + 10), $accountant, 'Đóng trước một phần học kỳ 2', $receiptCounter++);
                    }
                    break;
            }

            if ($uniformFee && (float) $uniformFee->amount > 0 && $index % 9 === 0) {
                $this->recordPayment($uniformFee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), (float) $uniformFee->amount, 'cash', 'completed', 'CASH' . Str::upper(Str::random(8)), null, Carbon::create(2026, 3, 5, 9, ($index % 20) + 10), $accountant, 'Thu phí đồng phục đầu năm', $receiptCounter++);
            }

            if ($clubFee && (float) $clubFee->amount > 0) {
                $this->recordPayment($clubFee->fresh('student', 'feeCollection.feeType', 'feeCollection.schoolYear'), (float) $clubFee->amount, 'payos', 'completed', 'PAYOSCLB' . $student->student_code, (string) $orderCounter++, Carbon::create(2026, 3, 4, 10, 30), $admin, 'Thanh toán phụ thu câu lạc bộ', $receiptCounter++);
            }
        }
    }

    private function createCollection(int $schoolYearId, int $feeTypeId, ?string $grade, ?string $semester, ?int $studentId, string $dueDate): FeeCollection
    {
        return FeeCollection::create([
            'school_year_id' => $schoolYearId,
            'fee_type_id' => $feeTypeId,
            'grade' => $grade,
            'semester' => $semester,
            'student_id' => $studentId,
            'due_date' => $dueDate,
            'amount' => null,
            'is_active' => true,
        ]);
    }

    private function calculateStudentFeeAmount(Student $student, FeeCollection $collection): float
    {
        $baseAmount = (float) $collection->effective_amount;
        $feeTypeName = Str::lower((string) $collection->feeType?->name);

        if (!str_contains($feeTypeName, 'học phí')) {
            return $baseAmount;
        }

        return match ($student->tuition_policy) {
            'exempt' => 0,
            'discount' => max(0, round($baseAmount * (1 - ((float) $student->tuition_discount_percent / 100)), 0)),
            'scholarship' => max(0, $baseAmount - (float) $student->tuition_discount_amount),
            default => $baseAmount,
        };
    }

    private function recordPayment(
        StudentFee $studentFee,
        float $amount,
        string $method,
        string $status,
        string $transactionId,
        ?string $orderCode,
        Carbon $paidAt,
        ?User $user,
        string $note,
        ?int $receiptCounter = null
    ): void {
        if ($amount <= 0) {
            return;
        }

        $payment = TuitionPayment::create([
            'order_id' => null,
            'student_fee_id' => $studentFee->id,
            'user_id' => $user?->id,
            'payment_method' => $method,
            'transaction_id' => $transactionId,
            'order_code' => $orderCode,
            'amount' => $amount,
            'status' => $status,
            'payment_data' => json_encode([
                'seeded' => true,
                'method' => $method,
                'status' => $status,
            ], JSON_UNESCAPED_UNICODE),
            'paid_at' => $paidAt,
            'note' => $note,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ]);

        if ($status === 'completed') {
            $studentFee->paid_amount = min((float) $studentFee->amount, (float) $studentFee->paid_amount + $amount);
            $studentFee->status = $studentFee->paid_amount >= (float) $studentFee->amount
                ? 'paid'
                : 'partial';
            $studentFee->save();

            PaymentReceipt::create([
                'payment_id' => $payment->id,
                'receipt_number' => 'BL-' . $paidAt->format('Ymd') . '-' . str_pad((string) $receiptCounter, 5, '0', STR_PAD_LEFT),
                'student_name' => $studentFee->student->fullname,
                'class_name' => $studentFee->student->class_name,
                'school_year' => $studentFee->feeCollection->schoolYear->name ?? '',
                'fee_type_name' => $studentFee->feeCollection->feeType->name ?? '',
                'amount' => $amount,
                'payment_date' => $paidAt->toDateString(),
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        }
    }
}
