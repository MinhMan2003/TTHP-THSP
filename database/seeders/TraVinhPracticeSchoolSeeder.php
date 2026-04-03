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

class TraVinhPracticeSchoolSeeder extends Seeder
{
    private int $receiptCounter = 1;
    private int $cashCounter = 1;
    private int $payosCounter = 2603220001;
    private int $orderCounter = 2603220001;

    public function run(): void
    {
        $seededAt = Carbon::create(2026, 3, 22, 9, 40, 0, 'Asia/Saigon');

        $this->resetData();

        $schoolYears = $this->seedSchoolYears($seededAt);
        $staffUsers = $this->seedStaffUsers();
        $students = $this->normalizeStudentFamilyNames($this->seedStudents());
        app(ParentPortalService::class)->syncParentUsersForEmails($students->pluck('parent_email')->all());
        $feeTypes = $this->seedFeeTypes();
        $collections = $this->seedFeeCollections($schoolYears, $feeTypes, $students, $seededAt);
        $studentFees = $this->seedStudentFees($collections, $students, $seededAt);

        $this->seedPayments(
            $studentFees,
            $staffUsers['admin'],
            $staffUsers['accountant']
        );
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

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->truncate();
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function seedSchoolYears(Carbon $seededAt): array
    {
        $previousYear = new SchoolYear([
            'name' => '2024-2025',
            'start_year' => 2024,
            'end_year' => 2025,
            'is_active' => false,
        ]);
        $previousYear->created_at = $seededAt->copy()->subMonths(8);
        $previousYear->updated_at = $seededAt->copy()->subMonths(8);
        $previousYear->save();

        $currentYear = new SchoolYear([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);
        $currentYear->created_at = $seededAt->copy()->subMonths(7);
        $currentYear->updated_at = $seededAt->copy()->subMonths(7);
        $currentYear->save();

        return [
            'previous' => $previousYear,
            'current' => $currentYear,
        ];
    }

    private function seedStaffUsers(): array
    {
        $admin = User::create([
            'name' => 'Quản trị hệ thống THSP Trà Vinh',
            'email' => 'admin',
            'recovery_email' => 'admin@thsptravinh.local',
            'password' => '123123',
            'role' => User::ROLE_ADMIN,
        ]);

        $accountant = User::create([
            'name' => 'Phòng Kế toán học phí',
            'email' => 'ketoan',
            'recovery_email' => 'ketoan@thsptravinh.local',
            'password' => '123123',
            'role' => User::ROLE_ACCOUNTANT,
        ]);

        return [
            'admin' => $admin,
            'accountant' => $accountant,
        ];
    }

    private function seedStudents(): Collection
    {
        $structures = [
            ['school_level' => 'mam_non', 'prefix' => 'MN', 'grade' => 'MÃ¡ÂºÂ§m', 'cohort' => '2025', 'birth_year' => 2021, 'classes' => ['MÃ¡ÂºÂ§m A', 'MÃ¡ÂºÂ§m B']],
            ['school_level' => 'mam_non', 'prefix' => 'MN', 'grade' => 'ChÃ¡Â»â€œi', 'cohort' => '2024', 'birth_year' => 2020, 'classes' => ['ChÃ¡Â»â€œi A', 'ChÃ¡Â»â€œi B']],
            ['school_level' => 'mam_non', 'prefix' => 'MN', 'grade' => 'LÃƒÂ¡', 'cohort' => '2023', 'birth_year' => 2019, 'classes' => ['LÃƒÂ¡ A', 'LÃƒÂ¡ B']],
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
        $structures = $this->normalizeSeedValue($structures);

        $students = collect();
        $globalIndex = 1;

        foreach ($structures as $structure) {
            foreach ($structure['classes'] as $classIndex => $className) {
                $classLetter = $classIndex === 0 ? 'A' : 'B';

                foreach (range(1, 8) as $sequence) {
                    $gender = (($globalIndex + $sequence + $classIndex) % 2 === 0) ? 'Nam' : 'Nữ';
                    $birthdate = Carbon::create(
                        (int) $structure['birth_year'],
                        (($globalIndex + $sequence) % 12) + 1,
                        (($globalIndex * 3 + $sequence) % 27) + 1
                    );
                    $studentCode = sprintf(
                        '%s%s%s%03d',
                        $structure['prefix'],
                        substr((string) $structure['cohort'], -2),
                        $classLetter,
                        $sequence
                    );
                    $fullname = $this->buildStudentName($globalIndex, $gender);
                    $parentName = $this->buildParentName($globalIndex + 200, $gender === 'Nam' ? 'Nữ' : 'Nam');
                    $tuitionProfile = $this->resolveTuitionProfile($globalIndex, $structure['school_level']);
                    $enrollmentStatus = $globalIndex % 37 === 0 ? 'on_leave' : 'studying';

                    $student = Student::create([
                        'student_code' => $studentCode,
                        'fullname' => $fullname,
                        'birthdate' => $birthdate->toDateString(),
                        'gender' => $gender,
                        'email' => Str::lower($studentCode) . '@student.thsptravinh.local',
                        'phone' => '091' . str_pad((string) (1000000 + $globalIndex), 7, '0', STR_PAD_LEFT),
                        'class_name' => $className,
                        'grade' => $structure['grade'],
                        'school_level' => $structure['school_level'],
                        'cohort' => $structure['cohort'],
                        'parent_name' => $parentName,
                        'parent_phone' => '083' . str_pad((string) (1000000 + $globalIndex), 7, '0', STR_PAD_LEFT),
                        'parent_email' => 'phuhuynh.' . Str::lower($studentCode) . '@thsptravinh.local',
                        'portal_password' => $birthdate->format('dmY'),
                        'address' => $this->buildAddress($globalIndex),
                        'status' => true,
                        'enrollment_status' => $enrollmentStatus,
                        'tuition_policy' => $tuitionProfile['policy'],
                        'tuition_exemption_category' => $tuitionProfile['category'],
                        'tuition_discount_percent' => $tuitionProfile['discount_percent'],
                        'tuition_discount_amount' => $tuitionProfile['discount_amount'],
                        'tuition_policy_note' => $tuitionProfile['note'],
                    ]);

                    $students->push($student);
                    $globalIndex++;
                }
            }
        }

        return $students->keyBy('id');
    }

    private function seedPortalUsers(Collection $students): array
    {
        $studentUsers = collect();
        $parentUsers = collect();

        foreach ($students as $student) {
            $studentUser = User::create([
                'name' => $student->fullname,
                'email' => Str::lower($student->student_code) . '@student.local',
                'password' => $student->birthdate?->format('dmY') ?: $student->student_code,
                'role' => User::ROLE_STUDENT,
                'student_id' => $student->id,
            ]);

            $parentUser = User::create([
                'name' => $student->parent_name ?: ('Phụ huynh ' . $student->fullname),
                'email' => $student->parent_email,
                'password' => 'phuhuynh123',
                'role' => User::ROLE_PARENT,
            ]);

            $studentUsers[$student->id] = $studentUser;
            $parentUsers[$student->id] = $parentUser;
        }

        return [
            'students' => $studentUsers,
            'parents' => $parentUsers,
        ];
    }

    private function seedFeeTypes(): array
    {
        $feeTypes = [
            'hoc_phi_hk1' => ['name' => 'HÃ¡Â»Âc phÃƒÂ­ hÃ¡Â»Âc kÃ¡Â»Â³ 1', 'description' => 'KhoÃ¡ÂºÂ£n hÃ¡Â»Âc phÃƒÂ­ chÃƒÂ­nh cÃ¡Â»Â§a hÃ¡Â»Âc kÃ¡Â»Â³ 1'],
            'hoc_phi_hk2' => ['name' => 'HÃ¡Â»Âc phÃƒÂ­ hÃ¡Â»Âc kÃ¡Â»Â³ 2', 'description' => 'KhoÃ¡ÂºÂ£n hÃ¡Â»Âc phÃƒÂ­ chÃƒÂ­nh cÃ¡Â»Â§a hÃ¡Â»Âc kÃ¡Â»Â³ 2'],
            'bhyt' => ['name' => 'BÃ¡ÂºÂ£o hiÃ¡Â»Æ’m y tÃ¡ÂºÂ¿', 'description' => 'BÃ¡ÂºÂ£o hiÃ¡Â»Æ’m y tÃ¡ÂºÂ¿ hÃ¡Â»Âc sinh theo nÃ„Æ’m hÃ¡Â»Âc'],
            'quy_hoat_dong' => ['name' => 'QuÃ¡Â»Â¹ hoÃ¡ÂºÂ¡t Ã„â€˜Ã¡Â»â„¢ng giÃƒÂ¡o dÃ¡Â»Â¥c', 'description' => 'KhoÃ¡ÂºÂ£n hÃ¡Â»â€” trÃ¡Â»Â£ hoÃ¡ÂºÂ¡t Ã„â€˜Ã¡Â»â„¢ng trÃ¡ÂºÂ£i nghiÃ¡Â»â€¡m, vÃ„Æ’n nghÃ¡Â»â€¡ vÃƒÂ  thÃ¡Â»Æ’ thao'],
            'co_so_vat_chat' => ['name' => 'PhÃƒÂ­ cÃ†Â¡ sÃ¡Â»Å¸ vÃ¡ÂºÂ­t chÃ¡ÂºÂ¥t', 'description' => 'KhoÃ¡ÂºÂ£n duy tu, bÃ¡ÂºÂ£o trÃƒÂ¬ vÃƒÂ  bÃ¡Â»â€¢ sung thiÃ¡ÂºÂ¿t bÃ¡Â»â€¹ dÃ¡ÂºÂ¡y hÃ¡Â»Âc'],
            'ban_tru' => ['name' => 'PhÃƒÂ­ bÃƒÂ¡n trÃƒÂº', 'description' => 'ÃƒÂp dÃ¡Â»Â¥ng cho khÃ¡Â»â€˜i mÃ¡ÂºÂ§m non cÃƒÂ³ Ã„â€˜Ã„Æ’ng kÃƒÂ½ bÃƒÂ¡n trÃƒÂº'],
            'hoc_lieu' => ['name' => 'PhÃƒÂ­ hÃ¡Â»Âc liÃ¡Â»â€¡u', 'description' => 'TÃƒÂ i liÃ¡Â»â€¡u hÃ¡Â»Âc tÃ¡ÂºÂ­p, Ã„â€˜Ã¡Â»â€œ dÃƒÂ¹ng thÃ¡Â»Â±c hÃƒÂ nh vÃƒÂ  hÃ¡Â»Âc cÃ¡Â»Â¥'],
            'dong_phuc' => ['name' => 'Ã„ÂÃ¡Â»â€œng phÃ¡Â»Â¥c Ã„â€˜Ã¡ÂºÂ§u cÃ¡ÂºÂ¥p', 'description' => 'ÃƒÂp dÃ¡Â»Â¥ng cho hÃ¡Â»Âc sinh Ã„â€˜Ã¡ÂºÂ§u cÃ¡ÂºÂ¥p hoÃ¡ÂºÂ·c nhÃ¡ÂºÂ­p hÃ¡Â»Âc mÃ¡Â»â€ºi'],
            'clb_stem' => ['name' => 'PhÃ¡Â»Â¥ thu cÃƒÂ¢u lÃ¡ÂºÂ¡c bÃ¡Â»â„¢ STEM', 'description' => 'KhoÃ¡ÂºÂ£n thu riÃƒÂªng cho hÃ¡Â»Âc sinh tham gia cÃƒÂ¢u lÃ¡ÂºÂ¡c bÃ¡Â»â„¢ STEM'],
            'on_tap_tot_nghiep' => ['name' => 'PhÃƒÂ­ ÃƒÂ´n tÃ¡ÂºÂ­p tÃ¡Â»â€˜t nghiÃ¡Â»â€¡p', 'description' => 'KhoÃ¡ÂºÂ£n thu phÃ¡Â»Â¥c vÃ¡Â»Â¥ ÃƒÂ´n tÃ¡ÂºÂ­p vÃƒÂ  thi thÃ¡Â»Â­ cho hÃ¡Â»Âc sinh lÃ¡Â»â€ºp 12'],
        ];

        $feeTypes = $this->normalizeSeedValue($feeTypes);
        $created = [];

        foreach ($feeTypes as $key => $feeType) {
            $created[$key] = FeeType::create([
                'name' => $feeType['name'],
                'description' => $feeType['description'],
                'amount' => 0,
                'is_active' => true,
            ]);
        }

        return $created;
    }

    private function seedFeeCollections(array $schoolYears, array $feeTypes, Collection $students, Carbon $seededAt): Collection
    {
        $collections = collect();

        $tuitionAmounts = [
            'MÃ¡ÂºÂ§m' => 8500,
            'ChÃ¡Â»â€œi' => 8800,
            'LÃƒÂ¡' => 9000,
            '1' => 6200,
            '2' => 6500,
            '3' => 6800,
            '4' => 7000,
            '5' => 7300,
            '6' => 7600,
            '7' => 7900,
            '8' => 8200,
            '9' => 8500,
            '10' => 9000,
            '11' => 9500,
            '12' => 10000,
        ];
        $tuitionAmounts = $this->normalizeSeedValue($tuitionAmounts);

        foreach ($tuitionAmounts as $grade => $amount) {
            $collections->push($this->createCollection(
                'Ã„ÂÃ¡Â»Â£t thu hÃ¡Â»Âc phÃƒÂ­ hÃ¡Â»Âc kÃ¡Â»Â³ 1 - KhÃ¡Â»â€˜i ' . $grade,
                $schoolYears['current']->id,
                $feeTypes['hoc_phi_hk1']->id,
                $grade,
                '1',
                null,
                '2025-09-15',
                $amount,
                $seededAt->copy()->subMonths(6)
            ));

            $collections->push($this->createCollection(
                'Ã„ÂÃ¡Â»Â£t thu hÃ¡Â»Âc phÃƒÂ­ hÃ¡Â»Âc kÃ¡Â»Â³ 2 - KhÃ¡Â»â€˜i ' . $grade,
                $schoolYears['current']->id,
                $feeTypes['hoc_phi_hk2']->id,
                $grade,
                '2',
                null,
                '2026-02-20',
                $amount,
                $seededAt->copy()->subMonths(2)
            ));
        }

        $collections->push($this->createCollection(
            'BÃ¡ÂºÂ£o hiÃ¡Â»Æ’m y tÃ¡ÂºÂ¿ nÃ„Æ’m hÃ¡Â»Âc 2025-2026',
            $schoolYears['current']->id,
            $feeTypes['bhyt']->id,
            null,
            null,
            null,
            '2025-10-05',
            9000,
            $seededAt->copy()->subMonths(6)
        ));

        $collections->push($this->createCollection(
            'QuÃ¡Â»Â¹ hoÃ¡ÂºÂ¡t Ã„â€˜Ã¡Â»â„¢ng giÃƒÂ¡o dÃ¡Â»Â¥c nÃ„Æ’m hÃ¡Â»Âc 2025-2026',
            $schoolYears['current']->id,
            $feeTypes['quy_hoat_dong']->id,
            null,
            null,
            null,
            '2025-09-25',
            5000,
            $seededAt->copy()->subMonths(6)
        ));

        $collections->push($this->createCollection(
            'PhÃƒÂ­ cÃ†Â¡ sÃ¡Â»Å¸ vÃ¡ÂºÂ­t chÃ¡ÂºÂ¥t nÃ„Æ’m hÃ¡Â»Âc 2025-2026',
            $schoolYears['current']->id,
            $feeTypes['co_so_vat_chat']->id,
            null,
            null,
            null,
            '2025-11-10',
            7000,
            $seededAt->copy()->subMonths(5)
        ));

        foreach ($this->normalizeSeedValue([
            'MÃ¡ÂºÂ§m' => 9200,
            'ChÃ¡Â»â€œi' => 9600,
            'LÃƒÂ¡' => 10000,
        ]) as $grade => $amount) {
            $collections->push($this->createCollection(
                'PhÃƒÂ­ bÃƒÂ¡n trÃƒÂº hÃ¡Â»Âc kÃ¡Â»Â³ 2 - ' . $grade,
                $schoolYears['current']->id,
                $feeTypes['ban_tru']->id,
                $grade,
                '2',
                null,
                '2026-02-10',
                $amount,
                $seededAt->copy()->subMonths(2)
            ));
        }

        foreach ($this->normalizeSeedValue([
            'MÃ¡ÂºÂ§m' => 4200,
            'ChÃ¡Â»â€œi' => 4600,
            'LÃƒÂ¡' => 5000,
        ]) as $grade => $amount) {
            $collections->push($this->createCollection(
                'PhÃƒÂ­ hÃ¡Â»Âc liÃ¡Â»â€¡u nÃ„Æ’m hÃ¡Â»Âc 2025-2026 - ' . $grade,
                $schoolYears['current']->id,
                $feeTypes['hoc_lieu']->id,
                $grade,
                null,
                null,
                '2025-09-20',
                $amount,
                $seededAt->copy()->subMonths(6)
            ));
        }

        foreach ($this->normalizeSeedValue([
            'MÃ¡ÂºÂ§m' => 6000,
            '1' => 7000,
            '6' => 8000,
            '10' => 9000,
        ]) as $grade => $amount) {
            $collections->push($this->createCollection(
                'Ã„ÂÃ¡Â»â€œng phÃ¡Â»Â¥c Ã„â€˜Ã¡ÂºÂ§u cÃ¡ÂºÂ¥p - KhÃ¡Â»â€˜i ' . $grade,
                $schoolYears['current']->id,
                $feeTypes['dong_phuc']->id,
                $grade,
                null,
                null,
                '2025-08-25',
                $amount,
                $seededAt->copy()->subMonths(7)
            ));
        }

        $clubStudents = $students
            ->filter(fn (Student $student) => in_array($student->grade, ['4', '5', '6', '7', '8', '9', '10', '11'], true))
            ->sortBy('student_code')
            ->take(12)
            ->values();

        foreach ($clubStudents as $student) {
            $collections->push($this->createCollection(
                'PhÃ¡Â»Â¥ thu cÃƒÂ¢u lÃ¡ÂºÂ¡c bÃ¡Â»â„¢ STEM - ' . $student->student_code,
                $schoolYears['current']->id,
                $feeTypes['clb_stem']->id,
                null,
                null,
                $student->id,
                '2026-01-18',
                4000,
                $seededAt->copy()->subMonths(3)
            ));
        }

        $collections->push($this->createCollection(
            'PhÃƒÂ­ ÃƒÂ´n tÃ¡ÂºÂ­p tÃ¡Â»â€˜t nghiÃ¡Â»â€¡p lÃ¡Â»â€ºp 12',
            $schoolYears['current']->id,
            $feeTypes['on_tap_tot_nghiep']->id,
            '12',
            null,
            null,
            '2026-03-10',
            6000,
            $seededAt->copy()->subDays(20)
        ));

        return $collections;
    }

    private function seedStudentFees(Collection $collections, Collection $students, Carbon $seededAt): Collection
    {
        foreach ($collections as $collection) {
            $targets = $this->resolveStudentsForCollection($students, $collection);

            foreach ($targets as $student) {
                $amount = $this->calculateStudentFeeAmount($student, $collection);
                $studentFee = new StudentFee([
                    'student_id' => $student->id,
                    'fee_collection_id' => $collection->id,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'status' => $amount <= 0 ? 'paid' : 'unpaid',
                ]);
                $studentFee->created_at = $seededAt->copy()->subDays(($student->id % 21) + 5);
                $studentFee->updated_at = $studentFee->created_at;
                $studentFee->save();
            }
        }

        return StudentFee::query()
            ->with(['student', 'feeCollection.feeType', 'feeCollection.schoolYear'])
            ->orderBy('id')
            ->get();
    }

    private function seedPayments(
        Collection $studentFees,
        User $admin,
        User $accountant
    ): void {
        foreach ($studentFees as $studentFee) {
            $amount = (float) $studentFee->amount;
            if ($amount <= 0) {
                continue;
            }

            $student = $studentFee->student;
            $feeTypeName = Str::lower(Str::ascii($this->normalizeSeedText((string) ($studentFee->feeCollection?->feeType?->name ?? ''))));
            $score = abs(crc32(
                ($student?->student_code ?? 'HS')
                . '|'
                . ($studentFee->feeCollection?->name ?? '')
                . '|'
                . ($studentFee->feeCollection?->semester ?? '')
            )) % 100;
            $portalPayer = null;

            if (Str::contains($feeTypeName, 'hoc phi hoc ky 1')) {
                if ($score < 52) {
                    $this->recordFullPayment($studentFee, $portalPayer, $accountant, 'payos', $this->paymentDate('2025-09-18', $score), $score % 3 === 0, 'Phụ huynh thanh toán học phí học kỳ 1');
                } elseif ($score < 68) {
                    $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2025-10-04', $score), 0.5, 'Thu một phần học phí học kỳ 1 tại quầy');
                } elseif ($score < 78) {
                    $this->recordPendingPayment($studentFee, $portalPayer, $this->paymentDate('2026-03-16', $score), 0.5, 'Chờ phụ huynh hoàn tất giao dịch PayOS');
                } elseif ($score < 84) {
                    $this->recordCancelledPayment($studentFee, $portalPayer, $this->paymentDate('2026-03-12', $score), 'Phụ huynh hủy thanh toán học phí học kỳ 1');
                }
                continue;
            }

            if (Str::contains($feeTypeName, 'hoc phi hoc ky 2')) {
                if ($score < 24) {
                    $this->recordFullPayment($studentFee, $portalPayer, $accountant, $score % 2 === 0 ? 'payos' : 'cash', $this->paymentDate('2026-02-24', $score), false, 'Đã hoàn tất học phí học kỳ 2');
                } elseif ($score < 46) {
                    $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2026-03-05', $score), 0.35, 'Thu trước một phần học phí học kỳ 2');
                } elseif ($score < 58) {
                    $this->recordPendingPayment($studentFee, $portalPayer, $this->paymentDate('2026-03-20', $score), 1, 'Giao dịch học phí học kỳ 2 đang chờ xác nhận');
                } elseif ($score < 64) {
                    $this->recordFailedPayment($studentFee, $portalPayer, $this->paymentDate('2026-03-14', $score), 'Ngân hàng từ chối giao dịch học phí học kỳ 2');
                }
                continue;
            }

            if (Str::contains($feeTypeName, 'bao hiem y te')) {
                if ($score < 62) {
                    $this->recordFullPayment($studentFee, $portalPayer, $accountant, 'cash', $this->paymentDate('2025-10-08', $score), false, 'Đã thu bảo hiểm y tế');
                } elseif ($score < 73) {
                    $this->recordPendingPayment($studentFee, $portalPayer, $this->paymentDate('2026-03-18', $score), 1, 'Phụ huynh đã tạo giao dịch bảo hiểm y tế qua PayOS');
                }
                continue;
            }

            if (Str::contains($feeTypeName, 'quy hoat dong giao duc') || Str::contains($feeTypeName, 'co so vat chat')) {
                if ($score < 58) {
                    $this->recordFullPayment($studentFee, $portalPayer, $accountant, $score % 2 === 0 ? 'cash' : 'payos', $this->paymentDate('2025-11-02', $score), false, 'Đã thu khoản phục vụ hoạt động chung');
                } elseif ($score < 70) {
                    $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2026-01-05', $score), 0.5, 'Phụ huynh đóng trước một phần khoản thu chung');
                }
                continue;
            }

            if (Str::contains($feeTypeName, 'ban tru') || Str::contains($feeTypeName, 'hoc lieu')) {
                if ($score < 48) {
                    $this->recordFullPayment($studentFee, $portalPayer, $accountant, 'cash', $this->paymentDate('2026-02-15', $score), false, 'Đã thu đủ khoản phục vụ học tập và bán trú');
                } elseif ($score < 60) {
                    $this->recordPartialPayment($studentFee, $accountant, $this->paymentDate('2026-03-07', $score), 0.5, 'Thu trước một phần khoản bán trú hoặc học liệu');
                }
                continue;
            }

            if (Str::contains($feeTypeName, 'dong phuc')) {
                if ($score < 70) {
                    $this->recordFullPayment($studentFee, $accountant, $accountant, 'cash', $this->paymentDate('2025-08-28', $score), false, 'Thu tiền đồng phục đầu cấp');
                }
                continue;
            }

            if (Str::contains($feeTypeName, 'cau lac bo') || Str::contains($feeTypeName, 'on tap tot nghiep')) {
                if ($score < 66) {
                    $this->recordFullPayment($studentFee, $portalPayer, $admin, 'payos', $this->paymentDate('2026-03-08', $score), false, 'Thanh toán khoản thu riêng theo đăng ký');
                } elseif ($score < 76) {
                    $this->recordPendingPayment($studentFee, $portalPayer, $this->paymentDate('2026-03-19', $score), 1, 'Khoản thu riêng đang chờ xác nhận');
                }
            }
        }
    }

    private function createCollection(
        string $name,
        int $schoolYearId,
        int $feeTypeId,
        ?string $grade,
        ?string $semester,
        ?int $studentId,
        string $dueDate,
        float $amount,
        Carbon $createdAt
    ): FeeCollection {
        $collection = new FeeCollection([
            'name' => $this->normalizeSeedText($name),
            'school_year_id' => $schoolYearId,
            'fee_type_id' => $feeTypeId,
            'grade' => $grade !== null ? $this->normalizeSeedText($grade) : null,
            'semester' => $semester,
            'student_id' => $studentId,
            'due_date' => $dueDate,
            'amount' => $amount,
            'is_active' => true,
        ]);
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
            return $students
                ->filter(fn (Student $student) => (string) $student->grade === (string) $collection->grade)
                ->values();
        }

        return $students->values();
    }

    private function calculateStudentFeeAmount(Student $student, FeeCollection $collection): float
    {
        $baseAmount = (float) $collection->effective_amount;
        $feeTypeName = Str::lower(Str::ascii($this->normalizeSeedText((string) ($collection->feeType?->name ?? ''))));

        if (!Str::contains($feeTypeName, 'hoc phi')) {
            return $baseAmount;
        }

        return match ($student->tuition_policy) {
            'exempt' => 0,
            'discount' => max(0, round($baseAmount * (1 - ((float) $student->tuition_discount_percent / 100)), 0)),
            'scholarship' => max(0, $baseAmount - (float) $student->tuition_discount_amount),
            default => $baseAmount,
        };
    }

    private function recordFullPayment(
        StudentFee $studentFee,
        ?User $payer,
        User $fallbackRecorder,
        string $method,
        Carbon $paidAt,
        bool $splitIntoTwoPayments,
        string $note
    ): void {
        $paymentActor = $payer ?: ($method === 'cash' ? $fallbackRecorder : null);

        if ($splitIntoTwoPayments && (float) $studentFee->amount >= 7000) {
            $firstAmount = round((float) $studentFee->amount * 0.6, 0);
            $secondAmount = (float) $studentFee->amount - $firstAmount;

            $this->createCompletedPayment($studentFee, $firstAmount, $method, $paidAt, $paymentActor, $note . ' - Đợt 1');
            $this->createCompletedPayment($studentFee, $secondAmount, $method, $paidAt->copy()->addDays(7), $paymentActor, $note . ' - Đợt 2');

            return;
        }

        $this->createCompletedPayment(
            $studentFee,
            (float) $studentFee->amount,
            $method,
            $paidAt,
            $paymentActor,
            $note
        );
    }

    private function recordPartialPayment(
        StudentFee $studentFee,
        User $recorder,
        Carbon $paidAt,
        float $ratio,
        string $note
    ): void {
        $amount = max(2000, round((float) $studentFee->amount * $ratio, 0));
        $amount = min($amount, (float) $studentFee->amount - 1);

        $this->createCompletedPayment($studentFee, $amount, 'cash', $paidAt, $recorder, $note);
    }

    private function recordPendingPayment(
        StudentFee $studentFee,
        ?User $payer,
        Carbon $createdAt,
        float $ratio,
        string $note
    ): void {
        $amount = min((float) $studentFee->amount, max(2000, round((float) $studentFee->amount * $ratio, 0)));

        $payment = new TuitionPayment([
            'student_fee_id' => $studentFee->id,
            'user_id' => $payer?->id,
            'payment_method' => 'payos',
            'transaction_id' => 'PAYOS' . $this->payosCounter++,
            'order_code' => (string) $this->orderCounter++,
            'amount' => $amount,
            'status' => 'pending',
            'payment_data' => json_encode([
                'seeded' => true,
                'stage' => 'pending',
            ], JSON_UNESCAPED_UNICODE),
            'note' => $this->normalizeSeedText($note),
        ]);
        $payment->created_at = $createdAt;
        $payment->updated_at = $createdAt;
        $payment->paid_at = null;
        $payment->save();
    }

    private function recordCancelledPayment(
        StudentFee $studentFee,
        ?User $payer,
        Carbon $createdAt,
        string $note
    ): void {
        $payment = new TuitionPayment([
            'student_fee_id' => $studentFee->id,
            'user_id' => $payer?->id,
            'payment_method' => 'payos',
            'transaction_id' => 'PAYOS' . $this->payosCounter++,
            'order_code' => (string) $this->orderCounter++,
            'amount' => (float) $studentFee->amount,
            'status' => 'cancelled',
            'payment_data' => json_encode([
                'seeded' => true,
                'stage' => 'cancelled',
            ], JSON_UNESCAPED_UNICODE),
            'note' => $this->normalizeSeedText($note),
        ]);
        $payment->created_at = $createdAt;
        $payment->updated_at = $createdAt;
        $payment->paid_at = null;
        $payment->save();
    }

    private function recordFailedPayment(
        StudentFee $studentFee,
        ?User $payer,
        Carbon $createdAt,
        string $note
    ): void {
        $payment = new TuitionPayment([
            'student_fee_id' => $studentFee->id,
            'user_id' => $payer?->id,
            'payment_method' => 'payos',
            'transaction_id' => 'PAYOS' . $this->payosCounter++,
            'order_code' => (string) $this->orderCounter++,
            'amount' => (float) $studentFee->amount,
            'status' => 'failed',
            'payment_data' => json_encode([
                'seeded' => true,
                'stage' => 'failed',
            ], JSON_UNESCAPED_UNICODE),
            'note' => $this->normalizeSeedText($note),
        ]);
        $payment->created_at = $createdAt;
        $payment->updated_at = $createdAt;
        $payment->paid_at = null;
        $payment->save();
    }

    private function createCompletedPayment(
        StudentFee $studentFee,
        float $amount,
        string $method,
        Carbon $paidAt,
        ?User $payer,
        string $note
    ): void {
        $payment = new TuitionPayment([
            'student_fee_id' => $studentFee->id,
            'user_id' => $payer?->id,
            'payment_method' => $method,
            'transaction_id' => $method === 'payos'
                ? 'PAYOS' . $this->payosCounter++
                : 'CASH' . str_pad((string) $this->cashCounter++, 8, '0', STR_PAD_LEFT),
            'order_code' => $method === 'payos' ? (string) $this->orderCounter++ : null,
            'amount' => $amount,
            'status' => 'completed',
            'payment_data' => json_encode([
                'seeded' => true,
                'channel' => $method,
            ], JSON_UNESCAPED_UNICODE),
            'note' => $this->normalizeSeedText($note),
        ]);
        $payment->created_at = $paidAt;
        $payment->updated_at = $paidAt;
        $payment->paid_at = $paidAt;
        $payment->save();

        $studentFee->paid_amount = min((float) $studentFee->amount, (float) $studentFee->paid_amount + $amount);
        $studentFee->status = $studentFee->paid_amount >= (float) $studentFee->amount ? 'paid' : 'partial';
        $studentFee->save();

        $receipt = new PaymentReceipt([
            'payment_id' => $payment->id,
            'receipt_number' => 'BL-' . $paidAt->format('Ymd') . '-' . str_pad((string) $this->receiptCounter++, 5, '0', STR_PAD_LEFT),
            'student_name' => $studentFee->student?->fullname ?? 'Chưa có thông tin',
            'class_name' => $studentFee->student?->class_name ?? '',
            'school_year' => $studentFee->feeCollection?->schoolYear?->name ?? '',
            'fee_type_name' => $studentFee->feeCollection?->feeType?->name ?? '',
            'amount' => $amount,
            'payment_date' => $paidAt->toDateString(),
        ]);
        $receipt->created_at = $paidAt;
        $receipt->updated_at = $paidAt;
        $receipt->save();
    }

    private function paymentDate(string $baseDate, int $score): Carbon
    {
        return Carbon::parse($baseDate, 'Asia/Saigon')
            ->setTime(8 + ($score % 8), 5 + ($score % 45), 0);
    }

    private function resolveTuitionProfile(int $index, string $schoolLevel): array
    {
        $scholarshipAmount = match ($schoolLevel) {
            'mam_non' => 250000,
            'tieu_hoc' => 300000,
            'thcs' => 400000,
            default => 500000,
        };

        $profile = match ($index % 20) {
            0 => [
                'policy' => 'exempt',
                'category' => 'Hộ nghèo',
                'discount_percent' => 0,
                'discount_amount' => 0,
                'note' => 'Miễn 100% học phí theo hồ sơ hỗ trợ đã được nhà trường xác nhận.',
            ],
            1, 2, 3, 4 => [
                'policy' => 'discount',
                'category' => 'Hộ cận nghèo',
                'discount_percent' => 0,
                'discount_amount' => 0,
                'note' => 'Giảm học phí theo diện hỗ trợ an sinh xã hội của địa phương.',
            ],
            5, 6 => [
                'policy' => 'scholarship',
                'category' => 'Khuyến học',
                'discount_percent' => 0,
                'discount_amount' => $scholarshipAmount,
                'note' => 'Học bổng khuyến học dành cho học sinh có kết quả rèn luyện tốt.',
            ],
            default => [
                'policy' => 'standard',
                'category' => null,
                'discount_percent' => 0,
                'discount_amount' => 0,
                'note' => 'Áp dụng mức thu học phí tiêu chuẩn của năm học 2025-2026.',
            ],
        };

        if (in_array($index % 20, [1, 2, 3, 4], true)) {
            $profile['discount_percent'] = in_array($index % 4, [0, 1], true) ? 20 : 30;
        }

        return $this->normalizeSeedValue($profile);
    }

    private function normalizeStudentFamilyNames(Collection $students): Collection
    {
        return $students
            ->map(function (Student $student) {
                $familyName = $this->extractFamilyName($student->fullname);

                $student->parent_name = $this->buildFatherName((int) $student->id, $familyName);
                $student->save();

                return $student->fresh();
            })
            ->keyBy('id');
    }

    private function extractFamilyName(?string $fullName): string
    {
        $parts = preg_split('/\s+/u', trim((string) $fullName)) ?: [];

        return $parts[0] ?? 'Nguyễn';
    }

    private function buildFatherName(int $index, string $familyName): string
    {
        $middleMale = ['VÃ„Æ’n', 'Minh', 'QuÃ¡Â»â€˜c', 'Gia', 'Thanh', 'HÃ¡Â»Â¯u', 'Ã„ÂÃ¡Â»Â©c', 'CÃƒÂ´ng', 'HoÃƒÂ ng', 'KhÃƒÂ¡nh'];
        $givenMale = ['BÃ¡ÂºÂ£o', 'BÃƒÂ¬nh', 'ChÃƒÂ¢u', 'CÃ†Â°Ã¡Â»Âng', 'Ã„ÂÃ¡ÂºÂ¡t', 'HiÃ¡ÂºÂ¿u', 'HÃƒÂ²a', 'HÃƒÂ¹ng', 'Khanh', 'KiÃ¡Â»â€¡t', 'Long', 'PhÃƒÂºc', 'Quang', 'Sang', 'TuÃ¡ÂºÂ¥n'];

        return $this->normalizeSeedText(trim(
            $familyName
            . ' '
            . $middleMale[$index % count($middleMale)]
            . ' '
            . $givenMale[$index % count($givenMale)]
        ));
    }

    private function buildStudentName(int $index, string $gender): string
    {
        $familyNames = ['NguyÃ¡Â»â€¦n', 'TrÃ¡ÂºÂ§n', 'LÃƒÂª', 'PhÃ¡ÂºÂ¡m', 'HuÃ¡Â»Â³nh', 'VÃƒÂµ', 'Ã„ÂÃ¡ÂºÂ·ng', 'BÃƒÂ¹i', 'Phan', 'Mai', 'LÃƒÂ½', 'DÃ†Â°Ã†Â¡ng'];
        $middleMale = ['VÃ„Æ’n', 'Minh', 'QuÃ¡Â»â€˜c', 'Gia', 'Thanh', 'HÃ¡Â»Â¯u', 'Ã„ÂÃ¡Â»Â©c', 'CÃƒÂ´ng', 'HoÃƒÂ ng', 'KhÃƒÂ¡nh'];
        $middleFemale = ['ThÃ¡Â»â€¹', 'NgÃ¡Â»Âc', 'Thanh', 'DiÃ¡Â»â€¦m', 'KhÃƒÂ¡nh', 'PhÃ†Â°Ã†Â¡ng', 'QuÃ¡Â»Â³nh', 'BÃ¡ÂºÂ£o', 'Mai', 'MÃ¡Â»Â¹'];
        $givenMale = ['An', 'BÃ¡ÂºÂ£o', 'BÃƒÂ¬nh', 'Duy', 'HÃ†Â°ng', 'Khang', 'KhÃƒÂ´i', 'Long', 'Minh', 'Nam', 'NhÃ¡ÂºÂ­t', 'Phong', 'PhÃƒÂºc', 'QuÃƒÂ¢n', 'SÃ†Â¡n', 'ThÃƒÂ nh', 'TrÃƒÂ­', 'TÃƒÂ¹ng', 'ViÃ¡Â»â€¡t'];
        $givenFemale = ['An', 'Chi', 'DiÃ¡Â»â€¦m', 'Giang', 'HÃƒÂ¢n', 'Linh', 'Mai', 'My', 'NgÃƒÂ¢n', 'Nhi', 'NhÃ†Â°', 'PhÃ†Â°Ã†Â¡ng', 'QuÃ¡Â»Â³nh', 'ThÃ¡ÂºÂ£o', 'Trang', 'TrÃƒÂ¢m', 'UyÃƒÂªn', 'Vy', 'YÃ¡ÂºÂ¿n'];

        $middleNames = $gender === 'Nam' ? $middleMale : $middleFemale;
        $givenNames = $gender === 'Nam' ? $givenMale : $givenFemale;

        return $this->normalizeSeedText(trim(
            $familyNames[$index % count($familyNames)]
            . ' '
            . $middleNames[$index % count($middleNames)]
            . ' '
            . $givenNames[$index % count($givenNames)]
        ));
    }

    private function buildParentName(int $index, string $gender): string
    {
        $familyNames = ['NguyÃ¡Â»â€¦n', 'TrÃ¡ÂºÂ§n', 'LÃƒÂª', 'PhÃ¡ÂºÂ¡m', 'HuÃ¡Â»Â³nh', 'VÃƒÂµ', 'Ã„ÂÃ¡ÂºÂ·ng', 'BÃƒÂ¹i', 'Phan', 'Mai', 'LÃƒÂ½', 'DÃ†Â°Ã†Â¡ng'];
        $middleMale = ['VÃ„Æ’n', 'Minh', 'QuÃ¡Â»â€˜c', 'Gia', 'Thanh', 'HÃ¡Â»Â¯u', 'Ã„ÂÃ¡Â»Â©c', 'CÃƒÂ´ng', 'HoÃƒÂ ng', 'KhÃƒÂ¡nh'];
        $middleFemale = ['ThÃ¡Â»â€¹', 'NgÃ¡Â»Âc', 'Thanh', 'DiÃ¡Â»â€¡u', 'KhÃƒÂ¡nh', 'PhÃ†Â°Ã†Â¡ng', 'Kim', 'Mai', 'MÃ¡Â»Â¹', 'Thu'];
        $givenMale = ['BÃ¡ÂºÂ£o', 'BÃƒÂ¬nh', 'ChÃƒÂ¢u', 'CÃ†Â°Ã¡Â»Âng', 'Ã„ÂÃ¡ÂºÂ¡t', 'HiÃ¡ÂºÂ¿u', 'HÃƒÂ²a', 'HÃƒÂ¹ng', 'Khanh', 'KiÃ¡Â»â€¡t', 'Long', 'PhÃƒÂºc', 'Quang', 'Sang', 'TuÃ¡ÂºÂ¥n'];
        $givenFemale = ['Anh', 'DiÃ¡Â»â€¦m', 'Giang', 'HiÃ¡Â»Ân', 'HÃ†Â°Ã†Â¡ng', 'Lan', 'LÃ¡Â»â€¡', 'LiÃ¡Â»â€¦u', 'Mai', 'Nhi', 'Nhung', 'PhÃ†Â°Ã¡Â»Â£ng', 'QuyÃƒÂªn', 'ThÃ¡ÂºÂ£o', 'YÃ¡ÂºÂ¿n'];

        $middleNames = $gender === 'Nam' ? $middleMale : $middleFemale;
        $givenNames = $gender === 'Nam' ? $givenMale : $givenFemale;

        return $this->normalizeSeedText(trim(
            $familyNames[$index % count($familyNames)]
            . ' '
            . $middleNames[$index % count($middleNames)]
            . ' '
            . $givenNames[$index % count($givenNames)]
        ));
    }

    private function buildAddress(int $index): string
    {
        $locations = [
            'KhÃƒÂ³m 3, PhÃ†Â°Ã¡Â»Âng 1, TP. TrÃƒÂ  Vinh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 5, PhÃ†Â°Ã¡Â»Âng 7, TP. TrÃƒÂ  Vinh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 2, PhÃ†Â°Ã¡Â»Âng 8, TP. TrÃƒÂ  Vinh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 4, PhÃ†Â°Ã¡Â»Âng 9, TP. TrÃƒÂ  Vinh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'Ã¡ÂºÂ¤p Long BÃƒÂ¬nh, xÃƒÂ£ Long Ã„ÂÃ¡Â»Â©c, TP. TrÃƒÂ  Vinh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 1, thÃ¡Â»â€¹ trÃ¡ÂºÂ¥n ChÃƒÂ¢u ThÃƒÂ nh, huyÃ¡Â»â€¡n ChÃƒÂ¢u ThÃƒÂ nh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 4, thÃ¡Â»â€¹ trÃ¡ÂºÂ¥n CÃƒÂ ng Long, huyÃ¡Â»â€¡n CÃƒÂ ng Long, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 2, thÃ¡Â»â€¹ trÃ¡ÂºÂ¥n TiÃ¡Â»Æ’u CÃ¡ÂºÂ§n, huyÃ¡Â»â€¡n TiÃ¡Â»Æ’u CÃ¡ÂºÂ§n, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 6, thÃ¡Â»â€¹ trÃ¡ÂºÂ¥n CÃ¡ÂºÂ§u KÃƒÂ¨, huyÃ¡Â»â€¡n CÃ¡ÂºÂ§u KÃƒÂ¨, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'KhÃƒÂ³m 3, thÃ¡Â»â€¹ trÃ¡ÂºÂ¥n TrÃƒÂ  CÃƒÂº, huyÃ¡Â»â€¡n TrÃƒÂ  CÃƒÂº, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'Ã¡ÂºÂ¤p BÃ¡ÂºÂ¿n CÃƒÂ³, xÃƒÂ£ NguyÃ¡Â»â€¡t HÃƒÂ³a, huyÃ¡Â»â€¡n ChÃƒÂ¢u ThÃƒÂ nh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
            'Ã¡ÂºÂ¤p VÃ„Â©nh HÃƒÂ²a, xÃƒÂ£ HÃƒÂ²a ThuÃ¡ÂºÂ­n, huyÃ¡Â»â€¡n ChÃƒÂ¢u ThÃƒÂ nh, tÃ¡Â»â€°nh TrÃƒÂ  Vinh',
        ];

        return $this->normalizeSeedText($locations[$index % count($locations)]);
    }

    private function normalizeSeedValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalizedKey = is_string($key) ? $this->normalizeSeedText($key) : $key;
                $normalized[$normalizedKey] = $this->normalizeSeedValue($item);
            }

            return $normalized;
        }

        if (is_string($value)) {
            return $this->normalizeSeedText($value);
        }

        return $value;
    }

    private function normalizeSeedText(string $value): string
    {
        $normalized = $value;

        for ($attempt = 0; $attempt < 3; $attempt++) {
            if (!$this->looksMojibake($normalized)) {
                break;
            }

            $decoded = @iconv('Windows-1252', 'UTF-8//IGNORE', $normalized);

            if (!is_string($decoded) || $decoded === '' || $decoded === $normalized) {
                break;
            }

            $normalized = $decoded;
        }

        return $normalized;
    }

    private function looksMojibake(string $value): bool
    {
        return str_contains($value, 'Ã')
            || str_contains($value, 'Â')
            || str_contains($value, 'â')
            || str_contains($value, 'Æ');
    }
}
