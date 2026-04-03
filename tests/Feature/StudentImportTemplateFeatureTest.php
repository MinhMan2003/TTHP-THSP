<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentImportTemplateFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_student_import_template_csv(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.import-template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertSee('# HƯỚNG DẪN IMPORT HỌC SINH');
        $response->assertSee('# MÃ HỌC SINH ĐÚNG MẪU: MN24A004, TH25B005, CS24A004, PT23A007.');
        $response->assertSee('student_code,fullname,birthdate,gender,school_level,grade,class_name', false);
        $response->assertSee('__sample__');
    }

    public function test_student_import_saves_full_student_profile_into_database(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = UploadedFile::fake()->createWithContent('students-full.csv', implode("\n", [
            '# HƯỚNG DẪN IMPORT HỌC SINH',
            '# CỘT BẮT BUỘC',
            'student_code,fullname,birthdate,gender,school_level,grade,class_name,cohort,email,phone,parent_name,parent_phone,parent_email,address,enrollment_status,tuition_policy,tuition_exemption_category,tuition_discount_percent,tuition_discount_amount,tuition_policy_note,portal_password',
            '__sample__,Mẫu ví dụ,01012020,Nữ,tieu_hoc,1,1A,2025,sample@student.test,0900000000,Parent Sample,0911000000,parent-sample@example.test,Tra Vinh,studying,standard,,0,0,Dòng ví dụ,01012020',
            'TH26A001,Nguyen Thi Day Du,2018-09-15,Nữ,tieu_hoc,3,3A,2026,student-full@example.test,0901234567,Tran Van Phu Huynh,0912345678,parent-full@example.test,So 1 Tran Phu Tra Vinh,on_leave,discount,Ho ngheo,15,200000,Giam theo ho tro,15092018',
        ]));

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $response->assertSessionHas('import_result', function (array $result): bool {
            return ($result['created_count'] ?? null) === 1
                && ($result['updated_count'] ?? null) === 0
                && ($result['skipped_count'] ?? null) === 0
                && ($result['error_count'] ?? null) === 0
                && ($result['created_codes'] ?? []) === ['TH26A001']
                && ($result['updated_codes'] ?? []) === []
                && ($result['skipped_codes'] ?? []) === [];
        });
        $response->assertSessionHas('success_modal', function (array $modal): bool {
            return ($modal['title'] ?? null) === 'Thành công'
                && ($modal['confirmButtonText'] ?? null) === 'OK'
                && str_contains((string) ($modal['html'] ?? ''), 'TH26A001');
        });

        $student = Student::where('student_code', 'TH26A001')->first();

        $this->assertNotNull($student);
        $this->assertSame('Nguyen Thi Day Du', $student->fullname);
        $this->assertSame('2018-09-15', optional($student->birthdate)->format('Y-m-d'));
        $this->assertSame('Nữ', $student->gender);
        $this->assertSame('tieu_hoc', $student->school_level);
        $this->assertSame('3', $student->grade);
        $this->assertSame('3A', $student->class_name);
        $this->assertSame('2026', $student->cohort);
        $this->assertSame('student-full@example.test', $student->email);
        $this->assertSame('0901234567', $student->phone);
        $this->assertSame('Tran Van Phu Huynh', $student->parent_name);
        $this->assertSame('0912345678', $student->parent_phone);
        $this->assertSame('parent-full@example.test', $student->parent_email);
        $this->assertSame('So 1 Tran Phu Tra Vinh', $student->address);
        $this->assertSame('on_leave', $student->enrollment_status);
        $this->assertSame('discount', $student->tuition_policy);
        $this->assertSame('Ho ngheo', $student->tuition_exemption_category);
        $this->assertSame('15.00', number_format((float) $student->tuition_discount_percent, 2, '.', ''));
        $this->assertSame('200000.00', number_format((float) $student->tuition_discount_amount, 2, '.', ''));
        $this->assertSame('Giam theo ho tro', $student->tuition_policy_note);
        $this->assertSame('15092018', $student->portal_password);
        $this->assertDatabaseMissing('students', [
            'student_code' => '__sample__',
        ]);
    }

    public function test_student_import_accepts_alias_headers_and_single_cell_rows(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = UploadedFile::fake()->createWithContent('students-alias-single-cell.csv', implode("\n", [
            '"student_code,fullname,dob,gender,school_level,grade,class,academic_year,student_email,phone,parent_name,parent_contact,parent_email,address,enrollment_status,tuition_policy,tuition_discount,portal_password"',
            '"CS25A001,Nguyen Van An,2012-09-15,male,thcs,6,6A1,2025-2026,an.nguyen@example.test,0901234567,Nguyen Van Binh,0912345678,binh.nguyen@example.test,123 Le Loi Q1 TP HCM,studying,discount,20,An@123456"',
        ]));

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $response->assertSessionHas('import_result', function (array $result): bool {
            return ($result['created_count'] ?? null) === 1
                && ($result['updated_count'] ?? null) === 0
                && ($result['skipped_count'] ?? null) === 0
                && ($result['created_codes'] ?? []) === ['CS25A001'];
        });

        $student = Student::where('student_code', 'CS25A001')->first();

        $this->assertNotNull($student);
        $this->assertSame('Nguyen Van An', $student->fullname);
        $this->assertSame('2012-09-15', optional($student->birthdate)->format('Y-m-d'));
        $this->assertSame('Nam', $student->gender);
        $this->assertSame('thcs', $student->school_level);
        $this->assertSame('6', $student->grade);
        $this->assertSame('6A1', $student->class_name);
        $this->assertSame('2025-2026', $student->cohort);
        $this->assertSame('an.nguyen@example.test', $student->email);
        $this->assertSame('0901234567', $student->phone);
        $this->assertSame('Nguyen Van Binh', $student->parent_name);
        $this->assertSame('0912345678', $student->parent_phone);
        $this->assertSame('binh.nguyen@example.test', $student->parent_email);
        $this->assertSame('123 Le Loi Q1 TP HCM', $student->address);
        $this->assertSame('discount', $student->tuition_policy);
        $this->assertSame('20.00', number_format((float) $student->tuition_discount_percent, 2, '.', ''));
        $this->assertSame('An@123456', $student->portal_password);
    }

    public function test_student_import_rejects_invalid_student_code_pattern(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = UploadedFile::fake()->createWithContent('students-invalid-code.csv', implode("\n", [
            'student_code,fullname,school_level,grade,class_name',
            'HS0001,Nguyen Van An,thcs,6,6A1',
        ]));

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $response->assertSessionHas('import_errors');
        $response->assertSessionHas('warning_modal', function (array $modal): bool {
            return ($modal['title'] ?? null) === 'Import hoàn tất nhưng có cảnh báo'
                && ($modal['confirmButtonText'] ?? null) === 'OK';
        });
        $response->assertSessionHas('open_students_modal', 'importStudentsModal');
        $this->assertDatabaseMissing('students', [
            'student_code' => 'HS0001',
        ]);
    }

    public function test_student_import_shows_error_modal_when_file_is_missing(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), []);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $response->assertSessionHasErrors('import_file');
        $response->assertSessionHas('error_modal', function (array $modal): bool {
            return ($modal['title'] ?? null) === 'Import thất bại'
                && ($modal['confirmButtonText'] ?? null) === 'OK';
        });
    }

    public function test_student_import_updates_existing_student_when_code_already_exists(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Student::create([
            'student_code' => 'TH25A001',
            'fullname' => 'Ten Cu',
            'birthdate' => '2015-01-01',
            'gender' => 'Nam',
            'email' => 'old@student.test',
            'phone' => '0900000000',
            'class_name' => '5A',
            'grade' => '5',
            'school_level' => 'tieu_hoc',
            'cohort' => '2023-2024',
            'parent_name' => 'Phu huynh cu',
            'parent_phone' => '0911000000',
            'parent_email' => 'old-parent@test.com',
            'portal_password' => '01012015',
            'address' => 'Dia chi cu',
            'status' => true,
            'enrollment_status' => 'studying',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ]);

        $file = UploadedFile::fake()->createWithContent('students-update-existing.csv', implode("\n", [
            'student_code,fullname,dob,gender,school_level,grade,class_name,academic_year,student_email,phone,parent_name,parent_phone,parent_email,address,enrollment_status,tuition_policy,tuition_discount,portal_password',
            'TH25A001,Nguyen Van A,2015-09-01,male,tieu_hoc,5,5A,2024-2025,a@student.com,0911111111,Nguyen Van B,0988888888,b@parent.com,Tra Vinh,studying,standard,0,01092015',
        ]));

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $response->assertSessionHas('import_result', function (array $result): bool {
            return ($result['created_count'] ?? null) === 0
                && ($result['updated_count'] ?? null) === 1
                && ($result['skipped_count'] ?? null) === 0
                && ($result['error_count'] ?? null) === 0
                && ($result['created_codes'] ?? []) === []
                && ($result['updated_codes'] ?? []) === ['TH25A001']
                && ($result['skipped_codes'] ?? []) === [];
        });
        $response->assertSessionHas('success_modal', function (array $modal): bool {
            return ($modal['title'] ?? null) === 'Thành công'
                && str_contains((string) ($modal['html'] ?? ''), 'TH25A001');
        });

        $student = Student::where('student_code', 'TH25A001')->first();

        $this->assertNotNull($student);
        $this->assertSame('Nguyen Van A', $student->fullname);
        $this->assertSame('2015-09-01', optional($student->birthdate)->format('Y-m-d'));
        $this->assertSame('a@student.com', $student->email);
        $this->assertSame('0911111111', $student->phone);
        $this->assertSame('Nguyen Van B', $student->parent_name);
        $this->assertSame('0988888888', $student->parent_phone);
        $this->assertSame('b@parent.com', $student->parent_email);
        $this->assertSame('Tra Vinh', $student->address);
        $this->assertSame('2024-2025', $student->cohort);
    }

    public function test_student_import_reads_real_xlsx_exported_by_excel(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $xlsxPath = storage_path('framework/testing/students-import-real.xlsx');

        $this->createMinimalXlsx(
            $xlsxPath,
            [
                ['student_code', 'fullname', 'dob', 'gender', 'school_level', 'grade', 'class_name', 'academic_year', 'student_email', 'phone', 'parent_name', 'parent_phone', 'parent_email', 'address', 'enrollment_status', 'tuition_policy', 'tuition_discount', 'portal_password'],
                ['TH25B008', 'Nguyễn Thanh Đạt', '2015-08-12', 'male', 'tieu_hoc', '5', '5A', '2025-2026', 'thanhdat@example.com', '0913000001', 'Nguyễn Văn Đạt', '0833000001', 'parent1@example.com', 'Cần Thơ Việt Nam', 'studying', 'standard', '0', '12082015'],
            ]
        );

        $file = new UploadedFile(
            $xlsxPath,
            'students-real.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $response->assertSessionHas('import_result', function (array $result): bool {
            return ($result['created_count'] ?? null) === 1
                && ($result['updated_count'] ?? null) === 0
                && ($result['skipped_count'] ?? null) === 0
                && ($result['error_count'] ?? null) === 0
                && ($result['created_codes'] ?? []) === ['TH25B008']
                && ($result['skipped_codes'] ?? []) === [];
        });

        $student = Student::where('student_code', 'TH25B008')->first();

        $this->assertNotNull($student);
        $this->assertSame('Nguyễn Thanh Đạt', $student->fullname);
        $this->assertSame('2015-08-12', optional($student->birthdate)->format('Y-m-d'));
        $this->assertSame('Nguyễn Văn Đạt', $student->parent_name);
        $this->assertSame('Cần Thơ Việt Nam', $student->address);
    }

    public function test_student_import_marks_existing_identical_rows_as_unchanged(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Student::create([
            'student_code' => 'TH25B008',
            'fullname' => 'Nguyen Thanh Dat',
            'birthdate' => '2015-08-12',
            'gender' => 'Nam',
            'email' => 'thanhdat@example.com',
            'phone' => '0913000001',
            'class_name' => '5A',
            'grade' => '5',
            'school_level' => 'tieu_hoc',
            'cohort' => '2025-2026',
            'parent_name' => 'Nguyen Van Dat',
            'parent_phone' => '0833000001',
            'parent_email' => 'parent1@example.com',
            'portal_password' => '12082015',
            'address' => 'Can Tho Viet Nam',
            'status' => true,
            'enrollment_status' => 'studying',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ]);

        $file = UploadedFile::fake()->createWithContent('students-unchanged.csv', implode("\n", [
            'student_code,fullname,dob,gender,school_level,grade,class_name,academic_year,student_email,phone,parent_name,parent_phone,parent_email,address,enrollment_status,tuition_policy,tuition_discount,portal_password',
            'TH25B008,Nguyen Thanh Dat,2015-08-12,male,tieu_hoc,5,5A,2025-2026,thanhdat@example.com,0913000001,Nguyen Van Dat,0833000001,parent1@example.com,Can Tho Viet Nam,studying,standard,0,12082015',
        ]));

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $response->assertSessionHas('import_result', function (array $result): bool {
            return ($result['created_count'] ?? null) === 0
                && ($result['updated_count'] ?? null) === 0
                && ($result['skipped_count'] ?? null) === 1
                && ($result['error_count'] ?? null) === 0
                && ($result['created_codes'] ?? []) === []
                && ($result['updated_codes'] ?? []) === []
                && ($result['skipped_codes'] ?? []) === ['TH25B008'];
        });
        $response->assertSessionHas('success_modal', function (array $modal): bool {
            return ($modal['confirmButtonText'] ?? null) === 'OK'
                && str_contains((string) ($modal['html'] ?? ''), 'Không đổi')
                && str_contains((string) ($modal['html'] ?? ''), 'TH25B008');
        });
    }

    private function createMinimalXlsx(string $path, array $rows): void
    {
        if (file_exists($path)) {
            unlink($path);
        }

        $sheetRowsXml = collect($rows)->values()->map(function (array $row, int $rowIndex): string {
            $cellsXml = collect(array_values($row))->map(function ($value, int $columnIndex) use ($rowIndex): string {
                $cellReference = $this->columnIndexToLetters($columnIndex + 1) . ($rowIndex + 1);
                $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

                return '<c r="' . $cellReference . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
            })->implode('');

            return '<row r="' . ($rowIndex + 1) . '">' . $cellsXml . '</row>';
        })->implode('');

        $dimension = 'A1:' . $this->columnIndexToLetters(count($rows[0])) . count($rows);

        $archive = new \PharData($path, 0, null, \Phar::ZIP);

        $archive['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
        $archive['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
        $archive['docProps/app.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>Microsoft Excel</Application></Properties>';
        $archive['docProps/core.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>students</dc:title></cp:coreProperties>';
        $archive['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheets><sheet xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" name="students" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
        $archive['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="/xl/worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
        $archive['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"></styleSheet>';
        $archive['xl/worksheets/sheet1.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="' . $dimension . '"/>'
            . '<sheetData>' . $sheetRowsXml . '</sheetData>'
            . '</worksheet>';

        unset($archive);
    }

    private function columnIndexToLetters(int $index): string
    {
        $letters = '';

        while ($index > 0) {
            $index--;
            $letters = chr(65 + ($index % 26)) . $letters;
            $index = intdiv($index, 26);
        }

        return $letters;
    }
}
