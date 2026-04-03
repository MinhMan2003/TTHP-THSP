<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TuitionSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        DB::table('payment_receipts')->truncate();
        DB::table('payments')->truncate();
        DB::table('student_fees')->truncate();
        DB::table('users')->delete();
        if (Schema::hasTable('parent_accounts')) {
            DB::table('parent_accounts')->truncate();
        }
        DB::table('students')->truncate();
        DB::table('fee_collections')->truncate();
        DB::table('fee_types')->truncate();
        DB::table('school_years')->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $now = now();

        $schoolYearId = DB::table('school_years')->insertGetId([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $feeTypes = collect([
            [
                'name' => 'Học phí học kỳ 1',
                'amount' => 5000,
                'description' => 'Học phí học kỳ 1 năm học 2025-2026',
            ],
            [
                'name' => 'Học phí học kỳ 2',
                'amount' => 5000,
                'description' => 'Học phí học kỳ 2 năm học 2025-2026',
            ],
            [
                'name' => 'Phí bảo hiểm thân thể',
                'amount' => 3000,
                'description' => 'Phí bảo hiểm thân thể năm học 2025-2026',
            ],
            [
                'name' => 'Phí thể dục quân sự',
                'amount' => 2000,
                'description' => 'Phí thể dục quân sự áp dụng cho khối 10',
            ],
            [
                'name' => 'Phí bảo trì cơ sở vật chất',
                'amount' => 4000,
                'description' => 'Phí bảo trì cơ sở vật chất trường học',
            ],
        ])->mapWithKeys(function (array $feeType) use ($now) {
            $id = DB::table('fee_types')->insertGetId([
                'name' => $feeType['name'],
                'description' => $feeType['description'],
                'amount' => $feeType['amount'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [$feeType['name'] => $id];
        });

        $feeCollections = collect([
            ['fee_type' => 'Học phí học kỳ 1', 'grade' => '10', 'semester' => '1', 'due_date' => '2025-09-15'],
            ['fee_type' => 'Học phí học kỳ 1', 'grade' => '11', 'semester' => '1', 'due_date' => '2025-09-15'],
            ['fee_type' => 'Học phí học kỳ 1', 'grade' => '12', 'semester' => '1', 'due_date' => '2025-09-15'],
            ['fee_type' => 'Học phí học kỳ 2', 'grade' => '10', 'semester' => '2', 'due_date' => '2026-01-15'],
            ['fee_type' => 'Học phí học kỳ 2', 'grade' => '11', 'semester' => '2', 'due_date' => '2026-01-15'],
            ['fee_type' => 'Học phí học kỳ 2', 'grade' => '12', 'semester' => '2', 'due_date' => '2026-01-15'],
            ['fee_type' => 'Phí bảo hiểm thân thể', 'grade' => null, 'semester' => null, 'due_date' => '2025-10-30'],
            ['fee_type' => 'Phí thể dục quân sự', 'grade' => '10', 'semester' => null, 'due_date' => '2025-11-30'],
            ['fee_type' => 'Phí bảo trì cơ sở vật chất', 'grade' => null, 'semester' => null, 'due_date' => '2025-12-31'],
        ])->mapWithKeys(function (array $collection) use ($feeTypes, $schoolYearId, $now) {
            $feeTypeName = $collection['fee_type'];
            $feeTypeId = $feeTypes[$feeTypeName];
            $amount = DB::table('fee_types')->where('id', $feeTypeId)->value('amount');

            $id = DB::table('fee_collections')->insertGetId([
                'school_year_id' => $schoolYearId,
                'fee_type_id' => $feeTypeId,
                'grade' => $collection['grade'],
                'semester' => $collection['semester'],
                'due_date' => $collection['due_date'],
                'amount' => $amount,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $key = $feeTypeName . '|' . ($collection['grade'] ?? 'all');

            return [$key => $id];
        });

        $students = [
            [
                'student_code' => 'HS001',
                'fullname' => 'Nguyễn Văn A',
                'birthdate' => '2010-05-15',
                'gender' => 'Nam',
                'class_name' => '10A1',
                'grade' => '10',
                'parent_name' => 'Nguyễn Văn B',
                'parent_phone' => '0912345678',
                'address' => 'TP. Trà Vinh',
            ],
            [
                'student_code' => 'HS002',
                'fullname' => 'Trần Thị B',
                'birthdate' => '2010-08-20',
                'gender' => 'Nữ',
                'class_name' => '10A2',
                'grade' => '10',
                'parent_name' => 'Trần Văn C',
                'parent_phone' => '0912345679',
                'address' => 'Huyện Cầu Kè, Trà Vinh',
            ],
            [
                'student_code' => 'HS003',
                'fullname' => 'Lê Văn C',
                'birthdate' => '2009-03-10',
                'gender' => 'Nam',
                'class_name' => '11A1',
                'grade' => '11',
                'parent_name' => 'Lê Thị D',
                'parent_phone' => '0912345680',
                'address' => 'Huyện Tiểu Cần, Trà Vinh',
            ],
            [
                'student_code' => 'HS004',
                'fullname' => 'Phạm Thị D',
                'birthdate' => '2008-12-25',
                'gender' => 'Nữ',
                'class_name' => '12A1',
                'grade' => '12',
                'parent_name' => 'Phạm Văn E',
                'parent_phone' => '0912345681',
                'address' => 'TP. Trà Vinh',
            ],
            [
                'student_code' => 'HS005',
                'fullname' => 'Hoàng Văn E',
                'birthdate' => '2010-07-08',
                'gender' => 'Nam',
                'class_name' => '10A3',
                'grade' => '10',
                'parent_name' => 'Hoàng Thị F',
                'parent_phone' => '0912345682',
                'address' => 'Huyện Châu Thành, Trà Vinh',
            ],
        ];

        foreach ($students as $student) {
            $studentId = DB::table('students')->insertGetId([
                'student_code' => $student['student_code'],
                'fullname' => $student['fullname'],
                'birthdate' => $student['birthdate'],
                'gender' => $student['gender'],
                'class_name' => $student['class_name'],
                'grade' => $student['grade'],
                'parent_name' => $student['parent_name'],
                'parent_phone' => $student['parent_phone'],
                'address' => $student['address'],
                'status' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $assignedCollections = [
                $feeCollections['Học phí học kỳ 1|' . $student['grade']],
                $feeCollections['Học phí học kỳ 2|' . $student['grade']],
                $feeCollections['Phí bảo hiểm thân thể|all'],
                $feeCollections['Phí bảo trì cơ sở vật chất|all'],
            ];

            if ($student['grade'] === '10') {
                $assignedCollections[] = $feeCollections['Phí thể dục quân sự|10'];
            }

            foreach ($assignedCollections as $feeCollectionId) {
                $amount = DB::table('fee_collections')->where('id', $feeCollectionId)->value('amount');

                DB::table('student_fees')->insert([
                    'student_id' => $studentId,
                    'fee_collection_id' => $feeCollectionId,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'status' => 'unpaid',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $this->command->info('Reset xong dữ liệu học sinh và học phí mẫu.');
    }
}
