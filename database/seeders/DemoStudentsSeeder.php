<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class DemoStudentsSeeder extends Seeder
{
    public function run(): void
    {
        $familyNames = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Phan', 'Vũ', 'Đặng', 'Bùi', 'Đỗ'];
        $middleNames = ['Văn', 'Thị', 'Minh', 'Gia', 'Quốc', 'Thanh', 'Bảo', 'Anh', 'Đức', 'Ngọc'];
        $givenNames = ['An', 'Bình', 'Châu', 'Dung', 'Giang', 'Huy', 'Khánh', 'Linh', 'Nam', 'Phương', 'Quân', 'Trang'];
        $streets = ['Lê Lợi', 'Trần Hưng Đạo', 'Nguyễn Huệ', 'Phạm Văn Đồng', 'Võ Thị Sáu', 'Hai Bà Trưng'];

        foreach (range(1, 50) as $index) {
            $grade = 10 + (($index - 1) % 3);
            $classSuffix = (($index - 1) % 5) + 1;
            $className = $grade . 'A' . $classSuffix;
            $cohort = match ($grade) {
                10 => '2026-2029',
                11 => '2025-2028',
                default => '2024-2027',
            };
            $tuitionPolicy = match ($index % 10) {
                0 => 'exempt',
                1, 2 => 'discount',
                3 => 'scholarship',
                default => 'standard',
            };
            $discountPercent = $tuitionPolicy === 'discount' ? (($index % 2 === 0) ? 30 : 50) : 0;
            $discountAmount = $tuitionPolicy === 'scholarship' ? 2000 : 0;
            $category = match ($tuitionPolicy) {
                'discount' => 'Cận nghèo',
                'scholarship' => 'Khuyến học',
                'exempt' => 'Hộ nghèo',
                default => null,
            };
            $fullname = $familyNames[$index % count($familyNames)] . ' '
                . $middleNames[$index % count($middleNames)] . ' '
                . $givenNames[$index % count($givenNames)];

            Student::updateOrCreate(
                ['student_code' => 'HS' . str_pad((string) $index, 3, '0', STR_PAD_LEFT)],
                [
                    'fullname' => $fullname,
                    'birthdate' => now()->subYears(15 + ($index % 3))->subDays($index * 9)->toDateString(),
                    'gender' => $index % 2 === 0 ? 'Nam' : 'Nữ',
                    'email' => 'hs' . str_pad((string) $index, 3, '0', STR_PAD_LEFT) . '@student.local',
                    'phone' => '09' . str_pad((string) (10000000 + $index), 8, '0', STR_PAD_LEFT),
                    'class_name' => $className,
                    'grade' => (string) $grade,
                    'cohort' => $cohort,
                    'parent_name' => 'Phụ huynh ' . $fullname,
                    'parent_phone' => '08' . str_pad((string) (20000000 + $index), 8, '0', STR_PAD_LEFT),
                    'address' => ($index % 99 + 1) . ' ' . $streets[$index % count($streets)] . ', Thủ Đức, TP.HCM',
                    'status' => true,
                    'enrollment_status' => 'studying',
                    'tuition_policy' => $tuitionPolicy,
                    'tuition_exemption_category' => $category,
                    'tuition_discount_percent' => $discountPercent,
                    'tuition_discount_amount' => $discountAmount,
                    'tuition_policy_note' => $category ? 'Hồ sơ áp dụng diện ' . $category : null,
                ]
            );
        }
    }
}
