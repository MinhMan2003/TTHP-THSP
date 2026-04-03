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
use App\Services\ParentPortalService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CleanTraVinhPracticeSchoolSeeder extends Seeder
{
    private int $receiptCounter = 1;
    private int $cashCounter = 1;
    private int $payosCounter = 2603220001;
    private int $orderCounter = 2603220001;

    /** @var array<string,int> */
    private array $feeTypeIds = [];

    public function run(): void
    {
        $seededAt = Carbon::create(2026, 3, 22, 9, 40, 0, 'Asia/Saigon');
        $this->resetData();
        $schoolYears = $this->seedSchoolYears($seededAt);
        $staffUsers = $this->seedStaffUsers();
        $students = $this->seedStudents();
        app(ParentPortalService::class)->syncParentUsersForEmails($students->pluck('parent_email')->all());
        $this->seedFeeTypes();
        $collections = $this->seedFeeCollections($schoolYears, $students, $seededAt);
        $studentFees = $this->seedStudentFees($collections, $students, $seededAt);
        $this->seedPayments($studentFees, $staffUsers['admin'], $staffUsers['accountant']);
    }

    private function resetData(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        PaymentReceipt::query()->truncate();
        TuitionPayment::query()->truncate();
        StudentFee::query()->truncate();
        FeeCollection::query()->truncate();
        FeeType::query()->truncate();
        SchoolYear::query()->truncate();
        User::query()->truncate();
        if (Schema::hasTable('parent_accounts')) {
            DB::table('parent_accounts')->truncate();
        }
        Student::query()->truncate();
        if (Schema::hasTable('password_reset_tokens')) {
            DB::table('password_reset_tokens')->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function seedSchoolYears(Carbon $seededAt): array
    {
        $previous = SchoolYear::create(['name' => '2024-2025', 'start_year' => 2024, 'end_year' => 2025, 'is_active' => false]);
        $previous->forceFill(['created_at' => $seededAt->copy()->subMonths(8), 'updated_at' => $seededAt->copy()->subMonths(8)])->save();
        $current = SchoolYear::create(['name' => '2025-2026', 'start_year' => 2025, 'end_year' => 2026, 'is_active' => true]);
        $current->forceFill(['created_at' => $seededAt->copy()->subMonths(7), 'updated_at' => $seededAt->copy()->subMonths(7)])->save();
        return ['previous' => $previous, 'current' => $current];
    }

    private function seedStaffUsers(): array
    {
        return [
            'admin' => User::create(['name' => 'Quản trị hệ thống THSP Trà Vinh', 'email' => 'admin', 'recovery_email' => 'admin@thsptravinh.local', 'password' => '123123', 'role' => User::ROLE_ADMIN]),
            'accountant' => User::create(['name' => 'Phòng Kế toán học phí', 'email' => 'ketoan', 'recovery_email' => 'ketoan@thsptravinh.local', 'password' => '123123', 'role' => User::ROLE_ACCOUNTANT]),
        ];
    }

    private function seedStudents(): Collection
    {
        $structures = [
            ['school_level' => 'mam_non', 'prefix' => 'MN', 'grade' => 'Mầm', 'cohort' => '2025', 'birth_year' => 2021, 'classes' => ['Mầm A', 'Mầm B']],
            ['school_level' => 'mam_non', 'prefix' => 'MN', 'grade' => 'Chồi', 'cohort' => '2024', 'birth_year' => 2020, 'classes' => ['Chồi A', 'Chồi B']],
            ['school_level' => 'mam_non', 'prefix' => 'MN', 'grade' => 'Lá', 'cohort' => '2023', 'birth_year' => 2019, 'classes' => ['Lá A', 'Lá B']],
            ['school_level' => 'tieu_hoc', 'prefix' => 'TH', 'grade' => '1', 'cohort' => '2025', 'birth_year' => 2019, 'classes' => ['1A', '1B']],
            ['school_level' => 'tieu_hoc', 'prefix' => 'TH', 'grade' => '2', 'cohort' => '2024', 'birth_year' => 2018, 'classes' => ['2A', '2B']],
            ['school_level' => 'tieu_hoc', 'prefix' => 'TH', 'grade' => '3', 'cohort' => '2023', 'birth_year' => 2017, 'classes' => ['3A', '3B']],
            ['school_level' => 'tieu_hoc', 'prefix' => 'TH', 'grade' => '4', 'cohort' => '2022', 'birth_year' => 2016, 'classes' => ['4A', '4B']],
            ['school_level' => 'tieu_hoc', 'prefix' => 'TH', 'grade' => '5', 'cohort' => '2021', 'birth_year' => 2015, 'classes' => ['5A', '5B']],
            ['school_level' => 'thcs', 'prefix' => 'CS', 'grade' => '6', 'cohort' => '2025', 'birth_year' => 2014, 'classes' => ['6A', '6B']],
            ['school_level' => 'thcs', 'prefix' => 'CS', 'grade' => '7', 'cohort' => '2024', 'birth_year' => 2013, 'classes' => ['7A', '7B']],
            ['school_level' => 'thcs', 'prefix' => 'CS', 'grade' => '8', 'cohort' => '2023', 'birth_year' => 2012, 'classes' => ['8A', '8B']],
            ['school_level' => 'thcs', 'prefix' => 'CS', 'grade' => '9', 'cohort' => '2022', 'birth_year' => 2011, 'classes' => ['9A', '9B']],
            ['school_level' => 'thpt', 'prefix' => 'PT', 'grade' => '10', 'cohort' => '2025', 'birth_year' => 2010, 'classes' => ['10A1', '10A2']],
            ['school_level' => 'thpt', 'prefix' => 'PT', 'grade' => '11', 'cohort' => '2024', 'birth_year' => 2009, 'classes' => ['11A1', '11A2']],
            ['school_level' => 'thpt', 'prefix' => 'PT', 'grade' => '12', 'cohort' => '2023', 'birth_year' => 2008, 'classes' => ['12A1', '12A2']],
        ];
        $students = collect();
        $globalIndex = 1;
        foreach ($structures as $structure) {
            foreach ($structure['classes'] as $classIndex => $className) {
                $classLetter = $classIndex === 0 ? 'A' : 'B';
                foreach (range(1, 8) as $sequence) {
                    $gender = (($globalIndex + $sequence + $classIndex) % 2 === 0) ? 'Nam' : 'Nữ';
                    $birthdate = Carbon::create((int) $structure['birth_year'], (($globalIndex + $sequence) % 12) + 1, (($globalIndex * 3 + $sequence) % 27) + 1);
                    $studentCode = sprintf('%s%s%s%03d', $structure['prefix'], substr((string) $structure['cohort'], -2), $classLetter, $sequence);
                    [$familyName, $studentName] = $this->buildVietnameseName($globalIndex, $gender);
                    $profile = $this->resolveTuitionProfile($globalIndex, $structure['school_level']);
                    $student = Student::create([
                        'student_code' => $studentCode, 'fullname' => $studentName, 'birthdate' => $birthdate->toDateString(), 'gender' => $gender,
                        'email' => Str::lower($studentCode) . '@student.thsptravinh.local', 'phone' => '091' . str_pad((string) (1000000 + $globalIndex), 7, '0', STR_PAD_LEFT),
                        'class_name' => $className, 'grade' => $structure['grade'], 'school_level' => $structure['school_level'], 'cohort' => $structure['cohort'],
                        'parent_name' => $this->buildParentName($familyName, $globalIndex), 'parent_phone' => '083' . str_pad((string) (1000000 + $globalIndex), 7, '0', STR_PAD_LEFT),
                        'parent_email' => 'phuhuynh.' . Str::lower($studentCode) . '@thsptravinh.local', 'portal_password' => $birthdate->format('dmY'),
                        'address' => $this->buildAddress($globalIndex), 'status' => true, 'enrollment_status' => $globalIndex % 37 === 0 ? 'on_leave' : 'studying',
                        'tuition_policy' => $profile['policy'], 'tuition_exemption_category' => $profile['category'], 'tuition_discount_percent' => $profile['discount_percent'],
                        'tuition_discount_amount' => $profile['discount_amount'], 'tuition_policy_note' => $profile['note'],
                    ]);
                    $students->push($student);
                    $globalIndex++;
                }
            }
        }
        return $students->keyBy('id');
    }

    private function seedFeeTypes(): void
    {
        $types = [
            'hoc_phi_hk1' => ['Học phí học kỳ 1', 'Khoản học phí chính của học kỳ 1'],
            'hoc_phi_hk2' => ['Học phí học kỳ 2', 'Khoản học phí chính của học kỳ 2'],
            'bhyt' => ['Bảo hiểm y tế', 'Bảo hiểm y tế học sinh theo năm học'],
            'quy_hoat_dong' => ['Quỹ hoạt động giáo dục', 'Khoản hỗ trợ hoạt động giáo dục của nhà trường'],
            'co_so_vat_chat' => ['Phí cơ sở vật chất', 'Khoản duy tu và bổ sung thiết bị'],
            'ban_tru' => ['Phí bán trú', 'Áp dụng cho khối mầm non có đăng ký bán trú'],
            'hoc_lieu' => ['Phí học liệu', 'Khoản thu học liệu và đồ dùng học tập'],
            'dong_phuc' => ['Đồng phục đầu cấp', 'Khoản thu đồng phục đầu cấp'],
            'clb_stem' => ['Phụ thu câu lạc bộ STEM', 'Khoản thu cho học sinh đăng ký câu lạc bộ STEM'],
            'on_tap_tot_nghiep' => ['Phí ôn tập tốt nghiệp', 'Khoản thu phục vụ ôn tập lớp 12'],
        ];
        foreach ($types as $key => [$name, $description]) {
            $this->feeTypeIds[$key] = FeeType::create(['name' => $name, 'description' => $description, 'amount' => 0, 'is_active' => true])->id;
        }
    }

    private function seedFeeCollections(array $schoolYears, Collection $students, Carbon $seededAt): Collection
    {
        $collections = collect();
        $tuition = ['Mầm' => 6900, 'Chồi' => 7300, 'Lá' => 7900, '1' => 5200, '2' => 5400, '3' => 5600, '4' => 5800, '5' => 6000, '6' => 6300, '7' => 6500, '8' => 6700, '9' => 7100, '10' => 7500, '11' => 7900, '12' => 8500];
        foreach ($tuition as $grade => $amount) {
            $collections->push($this->createCollection('Đợt thu học phí học kỳ 1 - Khối ' . $grade, $schoolYears['current']->id, $this->feeTypeIds['hoc_phi_hk1'], $grade, '1', null, '2025-09-15', $amount, $seededAt->copy()->subMonths(6)));
            $collections->push($this->createCollection('Đợt thu học phí học kỳ 2 - Khối ' . $grade, $schoolYears['current']->id, $this->feeTypeIds['hoc_phi_hk2'], $grade, '2', null, '2026-02-20', $amount, $seededAt->copy()->subMonths(2)));
        }
        $collections->push($this->createCollection('Bảo hiểm y tế năm học 2025-2026', $schoolYears['current']->id, $this->feeTypeIds['bhyt'], null, null, null, '2025-10-05', 3700, $seededAt->copy()->subMonths(6)));
        $collections->push($this->createCollection('Quỹ hoạt động giáo dục năm học 2025-2026', $schoolYears['current']->id, $this->feeTypeIds['quy_hoat_dong'], null, null, null, '2025-09-25', 1300, $seededAt->copy()->subMonths(6)));
        $collections->push($this->createCollection('Phí cơ sở vật chất năm học 2025-2026', $schoolYears['current']->id, $this->feeTypeIds['co_so_vat_chat'], null, null, null, '2025-11-10', 1700, $seededAt->copy()->subMonths(5)));
        foreach (['Mầm' => 8800, 'Chồi' => 9400, 'Lá' => 10000] as $grade => $amount) {
            $collections->push($this->createCollection('Phí bán trú học kỳ 2 - ' . $grade, $schoolYears['current']->id, $this->feeTypeIds['ban_tru'], $grade, '2', null, '2026-02-10', $amount, $seededAt->copy()->subMonths(2)));
        }
        foreach (['Mầm' => 2100, 'Chồi' => 2400, 'Lá' => 2600] as $grade => $amount) {
            $collections->push($this->createCollection('Phí học liệu năm học 2025-2026 - ' . $grade, $schoolYears['current']->id, $this->feeTypeIds['hoc_lieu'], $grade, null, null, '2025-09-20', $amount, $seededAt->copy()->subMonths(6)));
        }
        foreach (['Mầm' => 2500, '1' => 3200, '6' => 3500, '10' => 4400] as $grade => $amount) {
            $collections->push($this->createCollection('Đồng phục đầu cấp - Khối ' . $grade, $schoolYears['current']->id, $this->feeTypeIds['dong_phuc'], $grade, null, null, '2025-08-25', $amount, $seededAt->copy()->subMonths(7)));
        }
        foreach ($students->filter(fn (Student $student) => in_array($student->grade, ['4', '5', '6', '7', '8', '9', '10', '11'], true))->sortBy('student_code')->take(12) as $student) {
            $collections->push($this->createCollection('Phụ thu câu lạc bộ STEM - ' . $student->student_code, $schoolYears['current']->id, $this->feeTypeIds['clb_stem'], null, null, $student->id, '2026-01-18', 1700, $seededAt->copy()->subMonths(3)));
        }
        $collections->push($this->createCollection('Phí ôn tập tốt nghiệp lớp 12', $schoolYears['current']->id, $this->feeTypeIds['on_tap_tot_nghiep'], '12', null, null, '2026-03-10', 3000, $seededAt->copy()->subDays(20)));
        return $collections;
    }

    private function seedStudentFees(Collection $collections, Collection $students, Carbon $seededAt): Collection
    {
        foreach ($collections as $collection) {
            foreach ($this->resolveStudentsForCollection($students, $collection) as $student) {
                $amount = $this->calculateStudentFeeAmount($student, $collection);
                $studentFee = new StudentFee(['student_id' => $student->id, 'fee_collection_id' => $collection->id, 'amount' => $amount, 'paid_amount' => 0, 'status' => $amount <= 0 ? 'paid' : 'unpaid']);
                $studentFee->created_at = $seededAt->copy()->subDays(($student->id % 21) + 5);
                $studentFee->updated_at = $studentFee->created_at;
                $studentFee->save();
            }
        }
        return StudentFee::query()->with(['student', 'feeCollection.feeType', 'feeCollection.schoolYear'])->orderBy('id')->get();
    }

    private function seedPayments(Collection $studentFees, User $admin, User $accountant): void
    {
        foreach ($studentFees as $studentFee) {
            if ((float) $studentFee->amount <= 0) {
                continue;
            }
            $score = abs(crc32(($studentFee->student?->student_code ?? 'HS') . '|' . ($studentFee->feeCollection?->name ?? '') . '|' . ($studentFee->feeCollection?->semester ?? ''))) % 100;
            $feeTypeId = (int) ($studentFee->feeCollection?->fee_type_id ?? 0);
            if ($feeTypeId === $this->feeTypeIds['hoc_phi_hk1']) { if ($score < 52) { $this->recordFullPayment($studentFee, $accountant, $score % 3 === 0, 'payos', $this->paymentDate('2025-09-18', $score), 'Phụ huynh thanh toán học phí học kỳ 1'); } elseif ($score < 68) { $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2025-10-04', $score), 0.5, 'Thu một phần học phí học kỳ 1 tại quầy'); } elseif ($score < 78) { $this->recordPendingPayment($studentFee, $this->paymentDate('2026-03-16', $score), 0.5, 'Chờ phụ huynh hoàn tất giao dịch PayOS'); } elseif ($score < 84) { $this->recordCancelledPayment($studentFee, $this->paymentDate('2026-03-12', $score), 'Phụ huynh hủy thanh toán học phí học kỳ 1'); } continue; }
            if ($feeTypeId === $this->feeTypeIds['hoc_phi_hk2']) { if ($score < 24) { $this->recordFullPayment($studentFee, $accountant, false, $score % 2 === 0 ? 'payos' : 'cash', $this->paymentDate('2026-02-24', $score), 'Đã hoàn tất học phí học kỳ 2'); } elseif ($score < 46) { $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2026-03-05', $score), 0.35, 'Thu trước một phần học phí học kỳ 2'); } elseif ($score < 58) { $this->recordPendingPayment($studentFee, $this->paymentDate('2026-03-20', $score), 1, 'Giao dịch học phí học kỳ 2 đang chờ xác nhận'); } elseif ($score < 64) { $this->recordFailedPayment($studentFee, $this->paymentDate('2026-03-14', $score), 'Ngân hàng từ chối giao dịch học phí học kỳ 2'); } continue; }
            if ($feeTypeId === $this->feeTypeIds['bhyt']) { if ($score < 62) { $this->recordFullPayment($studentFee, $accountant, false, 'cash', $this->paymentDate('2025-10-08', $score), 'Đã thu bảo hiểm y tế'); } elseif ($score < 73) { $this->recordPendingPayment($studentFee, $this->paymentDate('2026-03-18', $score), 1, 'Phụ huynh đã tạo giao dịch bảo hiểm y tế qua PayOS'); } continue; }
            if (in_array($feeTypeId, [$this->feeTypeIds['quy_hoat_dong'], $this->feeTypeIds['co_so_vat_chat']], true)) { if ($score < 58) { $this->recordFullPayment($studentFee, $accountant, false, $score % 2 === 0 ? 'cash' : 'payos', $this->paymentDate('2025-11-02', $score), 'Đã thu khoản phục vụ hoạt động chung'); } elseif ($score < 70) { $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2026-01-05', $score), 0.5, 'Phụ huynh đóng trước một phần khoản thu chung'); } continue; }
            if (in_array($feeTypeId, [$this->feeTypeIds['ban_tru'], $this->feeTypeIds['hoc_lieu']], true)) { if ($score < 48) { $this->recordFullPayment($studentFee, $accountant, false, 'cash', $this->paymentDate('2026-02-15', $score), 'Đã thu đủ khoản phục vụ học tập và bán trú'); } elseif ($score < 60) { $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2026-03-07', $score), 0.5, 'Thu trước một phần khoản bán trú hoặc học liệu'); } continue; }
            if ($feeTypeId === $this->feeTypeIds['dong_phuc']) { if ($score < 70) { $this->recordFullPayment($studentFee, $accountant, false, 'cash', $this->paymentDate('2025-08-28', $score), 'Thu tiền đồng phục đầu cấp'); } continue; }
            if (in_array($feeTypeId, [$this->feeTypeIds['clb_stem'], $this->feeTypeIds['on_tap_tot_nghiep']], true)) { if ($score < 66) { $this->recordFullPayment($studentFee, $admin, false, 'payos', $this->paymentDate('2026-03-08', $score), 'Thanh toán khoản thu riêng theo đăng ký'); } elseif ($score < 76) { $this->recordPendingPayment($studentFee, $this->paymentDate('2026-03-19', $score), 1, 'Khoản thu riêng đang chờ xác nhận'); } }
        }
    }

    private function createCollection(string $name, int $schoolYearId, int $feeTypeId, ?string $grade, ?string $semester, ?int $studentId, string $dueDate, float $amount, Carbon $createdAt): FeeCollection
    {
        $collection = new FeeCollection(['name' => $name, 'school_year_id' => $schoolYearId, 'fee_type_id' => $feeTypeId, 'grade' => $grade, 'semester' => $semester, 'student_id' => $studentId, 'due_date' => $dueDate, 'amount' => $amount, 'is_active' => true]);
        $collection->created_at = $createdAt;
        $collection->updated_at = $createdAt;
        $collection->save();
        return $collection;
    }

    private function resolveStudentsForCollection(Collection $students, FeeCollection $collection): Collection
    {
        if ($collection->student_id) {
            $student = $students->get((int) $collection->student_id);
            return $student ? collect([$student]) : collect();
        }
        if (filled($collection->grade)) {
            return $students->filter(fn (Student $student) => (string) $student->grade === (string) $collection->grade)->values();
        }
        return $students->values();
    }

    private function calculateStudentFeeAmount(Student $student, FeeCollection $collection): float
    {
        $baseAmount = (float) $collection->effective_amount;
        if (!in_array((int) $collection->fee_type_id, [$this->feeTypeIds['hoc_phi_hk1'], $this->feeTypeIds['hoc_phi_hk2']], true)) {
            return $baseAmount;
        }
        return match ($student->tuition_policy) {
            'exempt' => 0,
            'discount' => max(0, round($baseAmount * (1 - ((float) $student->tuition_discount_percent / 100)), 0)),
            'scholarship' => max(0, $baseAmount - (float) $student->tuition_discount_amount),
            default => $baseAmount,
        };
    }

    private function recordFullPayment(StudentFee $studentFee, User $recorder, bool $splitIntoTwoPayments, string $method, Carbon $paidAt, string $note): void
    {
        if ($splitIntoTwoPayments && (float) $studentFee->amount >= 7000) {
            $firstAmount = $this->roundMoney((float) $studentFee->amount * 0.6);
            $secondAmount = (float) $studentFee->amount - $firstAmount;
            $this->createCompletedPayment($studentFee, $firstAmount, $method, $paidAt, $recorder, $note . ' - Đợt 1');
            $this->createCompletedPayment($studentFee, $secondAmount, $method, $paidAt->copy()->addDays(7), $recorder, $note . ' - Đợt 2');
            return;
        }
        $this->createCompletedPayment($studentFee, (float) $studentFee->amount, $method, $paidAt, $recorder, $note);
    }

    private function recordPartialPayment(StudentFee $studentFee, User $recorder, Carbon $paidAt, float $ratio, string $note): void
    {
        $this->createCompletedPayment($studentFee, $this->partialAmount((float) $studentFee->amount, $ratio), 'cash', $paidAt, $recorder, $note);
    }

    private function recordPendingPayment(StudentFee $studentFee, Carbon $createdAt, float $ratio, string $note): void
    {
        $amount = min((float) $studentFee->amount, max(500, $this->roundMoney((float) $studentFee->amount * $ratio)));
        $payment = new TuitionPayment(['student_fee_id' => $studentFee->id, 'user_id' => null, 'payment_method' => 'payos', 'transaction_id' => 'PAYOS' . $this->payosCounter++, 'order_code' => (string) $this->orderCounter++, 'amount' => $amount, 'status' => 'pending', 'payment_data' => json_encode(['seeded' => true, 'stage' => 'pending'], JSON_UNESCAPED_UNICODE), 'note' => $note]);
        $payment->created_at = $createdAt;
        $payment->updated_at = $createdAt;
        $payment->paid_at = null;
        $payment->save();
    }

    private function recordCancelledPayment(StudentFee $studentFee, Carbon $createdAt, string $note): void
    {
        $this->createUnfinishedPayment($studentFee, $createdAt, 'cancelled', $note);
    }

    private function recordFailedPayment(StudentFee $studentFee, Carbon $createdAt, string $note): void
    {
        $this->createUnfinishedPayment($studentFee, $createdAt, 'failed', $note);
    }

    private function createUnfinishedPayment(StudentFee $studentFee, Carbon $createdAt, string $status, string $note): void
    {
        $payment = new TuitionPayment(['student_fee_id' => $studentFee->id, 'user_id' => null, 'payment_method' => 'payos', 'transaction_id' => 'PAYOS' . $this->payosCounter++, 'order_code' => (string) $this->orderCounter++, 'amount' => (float) $studentFee->amount, 'status' => $status, 'payment_data' => json_encode(['seeded' => true, 'stage' => $status], JSON_UNESCAPED_UNICODE), 'note' => $note]);
        $payment->created_at = $createdAt;
        $payment->updated_at = $createdAt;
        $payment->paid_at = null;
        $payment->save();
    }

    private function createCompletedPayment(StudentFee $studentFee, float $amount, string $method, Carbon $paidAt, User $payer, string $note): void
    {
        $payment = new TuitionPayment(['student_fee_id' => $studentFee->id, 'user_id' => $payer->id, 'payment_method' => $method, 'transaction_id' => $method === 'payos' ? 'PAYOS' . $this->payosCounter++ : 'CASH' . str_pad((string) $this->cashCounter++, 8, '0', STR_PAD_LEFT), 'order_code' => $method === 'payos' ? (string) $this->orderCounter++ : null, 'amount' => $amount, 'status' => 'completed', 'payment_data' => json_encode(['seeded' => true, 'channel' => $method], JSON_UNESCAPED_UNICODE), 'note' => $note]);
        $payment->created_at = $paidAt;
        $payment->updated_at = $paidAt;
        $payment->paid_at = $paidAt;
        $payment->save();

        $studentFee->paid_amount = min((float) $studentFee->amount, (float) $studentFee->paid_amount + $amount);
        $studentFee->status = $studentFee->paid_amount >= (float) $studentFee->amount ? 'paid' : 'partial';
        $studentFee->save();

        $receipt = new PaymentReceipt(['payment_id' => $payment->id, 'receipt_number' => 'BL-' . $paidAt->format('Ymd') . '-' . str_pad((string) $this->receiptCounter++, 5, '0', STR_PAD_LEFT), 'student_name' => $studentFee->student?->fullname ?? 'Chưa có thông tin', 'class_name' => $studentFee->student?->class_name ?? '', 'school_year' => $studentFee->feeCollection?->schoolYear?->name ?? '2025-2026', 'fee_type_name' => $studentFee->feeCollection?->feeType?->name ?? 'Khoản thu', 'amount' => $amount, 'payment_date' => $paidAt->toDateString()]);
        $receipt->created_at = $paidAt;
        $receipt->updated_at = $paidAt;
        $receipt->save();
    }

    private function paymentDate(string $baseDate, int $score): Carbon
    {
        return Carbon::parse($baseDate, 'Asia/Saigon')->setTime(8, 0)->subMinutes($score * 7);
    }

    private function partialAmount(float $amount, float $ratio): float
    {
        $candidate = max(500, $this->roundMoney($amount * $ratio));
        return min($candidate, max(100, $amount - 100));
    }

    private function roundMoney(float $amount): float
    {
        return round($amount / 100, 0) * 100;
    }

    private function buildVietnameseName(int $index, string $gender): array
    {
        $familyNames = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Huỳnh', 'Phan', 'Võ', 'Đặng', 'Bùi', 'Lý', 'Dương', 'Mai'];
        $middleMale = ['Minh', 'Quốc', 'Thanh', 'Hoàng', 'Gia', 'Công', 'Hữu', 'Đức', 'Khánh', 'Văn'];
        $middleFemale = ['Ngọc', 'Thanh', 'Diễm', 'Khánh', 'Phương', 'Mai', 'Quỳnh', 'Bảo', 'Gia', 'Thị'];
        $givenMale = ['Bảo', 'Bình', 'Duy', 'Hưng', 'Khang', 'Khôi', 'Long', 'Minh', 'Tùng', 'Việt', 'An', 'Phong'];
        $givenFemale = ['An', 'Linh', 'Mai', 'My', 'Ngân', 'Như', 'Phương', 'Quỳnh', 'Thảo', 'Trang', 'Uyên', 'Vy'];
        $familyName = $familyNames[$index % count($familyNames)];
        $middle = $gender === 'Nam' ? $middleMale[$index % count($middleMale)] : $middleFemale[$index % count($middleFemale)];
        $given = $gender === 'Nam' ? $givenMale[($index * 3) % count($givenMale)] : $givenFemale[($index * 5) % count($givenFemale)];
        return [$familyName, trim($familyName . ' ' . $middle . ' ' . $given)];
    }

    private function buildParentName(string $familyName, int $index): string
    {
        $middleNames = ['Văn', 'Minh', 'Hữu', 'Thanh', 'Đức', 'Hoàng', 'Gia', 'Quốc', 'Công', 'Khánh'];
        $givenNames = ['Bảo', 'Bình', 'Châu', 'Cường', 'Đạt', 'Hiếu', 'Hòa', 'Hùng', 'Kiệt', 'Long', 'Phúc', 'Quang', 'Sang', 'Tuấn'];
        return trim($familyName . ' ' . $middleNames[$index % count($middleNames)] . ' ' . $givenNames[($index * 7) % count($givenNames)]);
    }

    private function buildAddress(int $index): string
    {
        $addresses = ['Khóm 1, Phường 7, TP. Trà Vinh, tỉnh Trà Vinh', 'Khóm 2, Phường 8, TP. Trà Vinh, tỉnh Trà Vinh', 'Khóm 3, Phường 1, TP. Trà Vinh, tỉnh Trà Vinh', 'Khóm 4, Phường 9, TP. Trà Vinh, tỉnh Trà Vinh', 'Khóm 5, Phường 7, TP. Trà Vinh, tỉnh Trà Vinh', 'Ấp Long Bình, xã Long Đức, TP. Trà Vinh, tỉnh Trà Vinh', 'Ấp Bến Có, xã Nguyệt Hóa, huyện Châu Thành, tỉnh Trà Vinh', 'Ấp Vĩnh Hòa, xã Hòa Thuận, huyện Châu Thành, tỉnh Trà Vinh', 'Khóm 1, thị trấn Châu Thành, huyện Châu Thành, tỉnh Trà Vinh', 'Khóm 2, thị trấn Tiểu Cần, huyện Tiểu Cần, tỉnh Trà Vinh', 'Khóm 3, thị trấn Trà Cú, huyện Trà Cú, tỉnh Trà Vinh', 'Khóm 4, thị trấn Càng Long, huyện Càng Long, tỉnh Trà Vinh', 'Khóm 6, thị trấn Cầu Kè, huyện Cầu Kè, tỉnh Trà Vinh'];
        return $addresses[$index % count($addresses)];
    }

    private function resolveTuitionProfile(int $index, string $schoolLevel): array
    {
        if ($index % 20 === 0) {
            return ['policy' => 'exempt', 'category' => 'Hộ nghèo', 'discount_percent' => 0, 'discount_amount' => 0, 'note' => 'Miễn 100% học phí theo hồ sơ hỗ trợ đã được nhà trường xác nhận.'];
        }
        if ($index % 9 === 0 || $index % 9 === 1) {
            return ['policy' => 'discount', 'category' => 'Hộ cận nghèo', 'discount_percent' => $index % 3 === 0 ? 30 : 20, 'discount_amount' => 0, 'note' => 'Giảm học phí theo diện hỗ trợ an sinh xã hội của địa phương.'];
        }
        if ($index % 13 === 0 || $index % 13 === 5) {
            $amount = match ($schoolLevel) { 'mam_non' => 900, 'tieu_hoc' => 1000, 'thcs' => 1100, default => 1200 };
            return ['policy' => 'scholarship', 'category' => 'Khuyến học', 'discount_percent' => 0, 'discount_amount' => $amount, 'note' => 'Học bổng khuyến học dành cho học sinh có kết quả rèn luyện tốt.'];
        }
        return ['policy' => 'standard', 'category' => null, 'discount_percent' => 0, 'discount_amount' => 0, 'note' => 'Áp dụng mức thu học phí tiêu chuẩn của năm học 2025-2026.'];
    }
}
