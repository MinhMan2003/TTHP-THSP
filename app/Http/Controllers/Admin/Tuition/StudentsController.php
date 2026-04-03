<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Admin\Concerns\AuthorizesInternalUserAbilities;
use App\Http\Controllers\Admin\Concerns\LogsAdminAudit;
use App\Http\Controllers\Controller;
use App\Models\FeeCollection;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Services\OperationalDataCleanupService;
use App\Services\ParentPortalService;
use App\Services\StudentFeeBalanceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentsController extends Controller
{
    use AuthorizesInternalUserAbilities;
    use LogsAdminAudit;

    private const PAGE_STATS_CACHE_MINUTES = 5;

    protected ParentPortalService $parentPortalService;
    protected OperationalDataCleanupService $operationalDataCleanupService;
    protected StudentFeeBalanceService $studentFeeBalanceService;

    public function __construct(
        ParentPortalService $parentPortalService,
        OperationalDataCleanupService $operationalDataCleanupService,
        StudentFeeBalanceService $studentFeeBalanceService
    )
    {
        $this->parentPortalService = $parentPortalService;
        $this->operationalDataCleanupService = $operationalDataCleanupService;
        $this->studentFeeBalanceService = $studentFeeBalanceService;
    }

    public function index(Request $request)
    {
        $this->requireInternalUserAbility('canManageStudents');

        $search = trim((string) $request->get('search', ''));
        $schoolLevel = $request->get('school_level');
        $grade = $request->get('grade');
        $class = $request->get('class');
        $status = $request->get('status');
        $enrollmentStatus = $request->get('enrollment_status');
        $parentEmailStatus = $request->get('parent_email_status');
        $tuitionStatus = $request->get('tuition_status');
        $activeSchoolYearId = $this->resolveCurrentActiveSchoolYearId();
        $filterState = [
            'search' => $search,
            'school_level' => $schoolLevel,
            'grade' => $grade,
            'class' => $class,
            'status' => $status,
            'enrollment_status' => $enrollmentStatus,
            'parent_email_status' => $parentEmailStatus,
            'tuition_status' => $tuitionStatus,
        ];
        $studentFeeSummaryQuery = $this->buildVisibleStudentFeeSummarySubquery($activeSchoolYearId);

        $query = Student::query()
            ->leftJoinSub($studentFeeSummaryQuery, 'fee_summary', function ($join) {
                $join->on('fee_summary.student_id', '=', 'students.id');
            })
            ->select([
                'id',
                'student_code',
                'fullname',
                'birthdate',
                'gender',
                'email',
                'parent_email',
                'phone',
                'class_name',
                'grade',
                'school_level',
                'cohort',
                'parent_name',
                'parent_phone',
                'portal_password',
                'address',
                'status',
                'enrollment_status',
                'tuition_policy',
                'tuition_exemption_category',
                'tuition_discount_percent',
                'tuition_discount_amount',
                'tuition_policy_note',
            ])
            ->selectRaw('COALESCE(fee_summary.visible_fee_items, 0) as visible_fee_items')
            ->selectRaw('COALESCE(fee_summary.visible_paid_items, 0) as visible_paid_items')
            ->selectRaw('COALESCE(fee_summary.visible_partial_items, 0) as visible_partial_items')
            ->selectRaw('COALESCE(fee_summary.visible_unpaid_items, 0) as visible_unpaid_items')
            ->selectRaw('COALESCE(fee_summary.visible_total_amount, 0) as visible_total_amount')
            ->selectRaw('COALESCE(fee_summary.visible_paid_amount, 0) as visible_paid_amount');

        $this->applyStudentFilters($query, $filterState);

        $pageStats = Cache::remember(
            'admin.tuition.students.overview.' . md5(json_encode([
                'filters' => $filterState,
                'active_school_year_id' => $activeSchoolYearId,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            now()->addMinutes(self::PAGE_STATS_CACHE_MINUTES),
            fn () => $this->buildStudentsOverviewFromQuery(clone $query)
        );

        $students = $query
            ->orderBy('students.school_level')
            ->orderBy('students.grade')
            ->orderBy('students.class_name')
            ->orderBy('students.fullname')
            ->simplePaginate(25)
            ->withQueryString();

        $students->setCollection($this->hydrateStudentSummaries($students->getCollection()));

        $classes = collect(Cache::remember(
            'admin.tuition.students.classes.' . md5(json_encode([
                'school_level' => $schoolLevel,
                'grade' => $grade,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            now()->addMinutes(5),
            fn () => Student::query()
                ->when($schoolLevel, fn ($builder) => $builder->where('school_level', $schoolLevel))
                ->when($grade, fn ($builder) => $builder->where('grade', $grade))
                ->whereNotNull('class_name')
                ->distinct()
                ->orderBy('class_name')
                ->pluck('class_name')
                ->filter()
                ->values()
                ->all()
        ));
        $grades = collect(Cache::remember(
            'admin.tuition.students.grades.' . md5(json_encode([
                'school_level' => $schoolLevel,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            now()->addMinutes(5),
            fn () => Student::query()
                ->when($schoolLevel, fn ($builder) => $builder->where('school_level', $schoolLevel))
                ->whereNotNull('grade')
                ->distinct()
                ->orderBy('grade')
                ->pluck('grade')
                ->filter()
                ->values()
                ->all()
        ));

        $schoolLevels = Student::schoolLevelLabels();
        $enrollmentOptions = $this->enrollmentOptions();
        $importMaxSizeLabel = $this->formatKilobytesToUploadLabel($this->resolveImportUploadLimitKb());

        return view('admin.tuition.students.index', compact(
            'students',
            'classes',
            'grades',
            'schoolLevels',
            'enrollmentOptions',
            'search',
            'schoolLevel',
            'grade',
            'class',
            'status',
            'enrollmentStatus',
            'parentEmailStatus',
            'tuitionStatus',
            'pageStats',
            'importMaxSizeLabel'
        ));
    }

    public function createModal()
    {
        $this->requireInternalUserAbility('canManageStudents');

        return view('admin.tuition.students.partials.create-modal', [
            'schoolLevels' => Student::schoolLevelLabels(),
            'enrollmentOptions' => $this->enrollmentOptions(),
        ]);
    }

    public function importModal()
    {
        $this->requireInternalUserAbility('canManageStudents');

        return view('admin.tuition.students.partials.import-modal', [
            'importMaxSizeLabel' => $this->formatKilobytesToUploadLabel($this->resolveImportUploadLimitKb()),
        ]);
    }

    public function store(Request $request)
    {
        $this->requireInternalUserAbility('canManageStudents');

        $validated = $request->validate($this->studentRules(), $this->studentMessages());
        $validated = $this->normalizeStudentPayload($request, $validated);
        $accountPassword = $validated['portal_password'] ?? $validated['account_password'] ?? null;
        $studentPayload = $this->extractStudentPayload($validated);

        $student = DB::transaction(function () use ($studentPayload, $accountPassword) {
            $student = Student::create($studentPayload);
            $this->syncStudentUserAccount($student, $accountPassword, true);
            $this->syncStudentFeeAssignments($student);
            $this->cleanupUnexpectedHistoricalStudentFees($student);
            $this->parentPortalService->syncParentUsersForEmails([$student->parent_email]);

            return $student->fresh();
        });

        $this->logAdminAudit('student.created', $student, [
            'student_code' => $student->student_code,
            'school_level' => $student->school_level,
            'grade' => $student->grade,
            'class_name' => $student->class_name,
            'has_parent_account' => $student->parentAccount()->exists(),
        ], 'Tạo hồ sơ học sinh mới.');

        return redirect()
            ->route('admin.tuition.students.index')
            ->with('success', 'Đã thêm học sinh mới.')
            ->with('success_modal', [
                'icon' => 'success',
                'title' => 'Thành công!',
                'text' => 'Tạo học sinh mới thành công.',
                'confirmButtonText' => 'OK',
                'confirmButtonColor' => '#6d5efc',
                'iconColor' => '#8bd46e',
            ]);
    }

    public function import(Request $request)
    {
        $this->requireInternalUserAbility('canManageStudents');
        $this->prepareLongRunningImport();
        $maxImportSizeKb = $this->resolveImportUploadLimitKb();
        $maxImportSizeLabel = $this->formatKilobytesToUploadLabel($maxImportSizeKb);

        $validator = Validator::make(
            array_merge($request->all(), $request->allFiles()),
            [
                'import_file' => 'nullable|file|max:' . $maxImportSizeKb,
                'file' => 'nullable|file|max:' . $maxImportSizeKb,
            ],
            [
                'import_file.max' => 'File import học sinh vượt quá giới hạn ' . $maxImportSizeLabel . '.',
                'file.max' => 'File import học sinh vượt quá giới hạn ' . $maxImportSizeLabel . '.',
            ]
        );

        $validator->after(function ($validator) use ($request) {
            if (!$request->hasFile('import_file') && !$request->hasFile('file')) {
                $validator->errors()->add('import_file', 'Vui lòng chọn file import.');
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->route('admin.tuition.students.index')
                ->withErrors($validator)
                ->with('error_modal', [
                    'icon' => 'error',
                    'title' => 'Import thất bại',
                    'text' => 'Bạn chưa chọn file import học sinh hợp lệ.',
                    'confirmButtonText' => 'OK',
                    'confirmButtonColor' => '#ef4444',
                ])
                ->with('open_students_modal', 'importStudentsModal');
        }

        $importFile = $request->file('import_file') ?? $request->file('file');
        $rows = $this->parseImportFile($importFile->getRealPath(), $importFile->getClientOriginalName());

        if (count($rows) === 0) {
            return redirect()
                ->route('admin.tuition.students.index')
                ->with('error', 'File import không có dữ liệu hợp lệ.')
                ->with('error_modal', [
                    'icon' => 'error',
                    'title' => 'Import thất bại',
                    'text' => 'File import không có dữ liệu hợp lệ hoặc không đọc được.',
                    'confirmButtonText' => 'OK',
                    'confirmButtonColor' => '#ef4444',
                ])
                ->with('open_students_modal', 'importStudentsModal');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $createdCodes = [];
        $updatedCodes = [];
        $skippedCodes = [];
        $errors = [];
        $parentEmailsToSync = [];

        foreach ($rows as $index => $row) {
            $normalized = $this->normalizeImportedStudentRow($row);

            if ($this->isImportRowEmpty($normalized)) {
                continue;
            }

            $existingStudent = Student::query()
                ->whereRaw('LOWER(student_code) = ?', [mb_strtolower(trim((string) ($normalized['student_code'] ?? '')), 'UTF-8')])
                ->first();

            $validator = Validator::make(
                $normalized,
                $this->studentRules(
                    $existingStudent?->id,
                    $existingStudent?->student_code,
                    true
                ),
                $this->studentMessages()
            );

            if ($validator->fails()) {
                $errors[] = 'Dòng ' . ($index + 2) . ': ' . $validator->errors()->first();
                continue;
            }

            $payload = $this->normalizeImportedStudentPayload(
                $validator->validated(),
                $existingStudent?->student_code,
                true
            );
            $accountPassword = $payload['portal_password'] ?? null;
            $studentPayload = $this->extractStudentPayload($payload);

            if ($existingStudent) {
                $changes = $this->detectImportedStudentChanges($existingStudent, $studentPayload, $accountPassword);

                if (!$changes['has_changes']) {
                    $skipped++;
                    $skippedCodes[] = (string) $payload['student_code'];
                    continue;
                }

                $previousParentEmail = $existingStudent->parent_email;

                $updatedStudent = DB::transaction(function () use ($existingStudent, $studentPayload, $accountPassword) {
                    $existingStudent->update($studentPayload);
                    $student = $existingStudent->fresh();
                    $this->syncStudentUserAccount($student, $accountPassword, false);

                    return $student->fresh();
                });
                if ($this->shouldSyncStudentFeeAssignments($changes['changed_fields'])) {
                    $this->syncStudentFeeAssignments($updatedStudent);
                    $updatedStudent = $updatedStudent->fresh();
                }
                $this->cleanupUnexpectedHistoricalStudentFees($updatedStudent);
                $parentEmailsToSync[] = $previousParentEmail;
                $parentEmailsToSync[] = $updatedStudent->parent_email;
                $updated++;
                $updatedCodes[] = (string) $payload['student_code'];
            } else {
                $createdStudent = DB::transaction(function () use ($studentPayload, $accountPassword) {
                    $student = Student::create($studentPayload);
                    $this->syncStudentUserAccount($student, $accountPassword, true);
                    $this->syncStudentFeeAssignments($student);
                    $this->cleanupUnexpectedHistoricalStudentFees($student);

                    return $student->fresh();
                });
                $parentEmailsToSync[] = $createdStudent->parent_email;
                $created++;
                $createdCodes[] = (string) $payload['student_code'];
            }
        }

        $this->syncPendingParentEmails($parentEmailsToSync);

        $message = 'Import hoàn tất. Thêm mới: ' . $created . ', cập nhật: ' . $updated . ', không đổi: ' . $skipped . '.';
        $resultPayload = [
            'type' => empty($errors) ? 'success' : 'warning',
            'title' => empty($errors) ? 'Import học sinh thành công' : 'Import học sinh hoàn tất nhưng có cảnh báo',
            'message' => $message,
            'file_name' => $importFile->getClientOriginalName(),
            'created_count' => $created,
            'updated_count' => $updated,
            'skipped_count' => $skipped,
            'error_count' => count($errors),
            'created_codes' => $createdCodes,
            'updated_codes' => $updatedCodes,
            'skipped_codes' => $skippedCodes,
        ];

        $this->logAdminAudit('student.imported', [
            'type' => 'student_import',
            'label' => 'Import học sinh',
        ], [
            'file_name' => $importFile->getClientOriginalName(),
            'created_count' => $created,
            'updated_count' => $updated,
            'skipped_count' => $skipped,
            'error_count' => count($errors),
            'processed_rows' => count($rows),
        ], 'Import danh sách học sinh từ file.');

        if (!empty($errors)) {
            return redirect()
                ->route('admin.tuition.students.index')
                ->with('warning', $message . ' Có ' . count($errors) . ' dòng lỗi.')
                ->with('warning_modal', [
                    'icon' => 'warning',
                    'title' => 'Import hoàn tất nhưng có cảnh báo',
                    'html' => $this->buildStudentImportResultModalHtml($created, $updated, $skipped, $createdCodes, $updatedCodes, $skippedCodes, count($errors), true),
                    'confirmButtonText' => 'OK',
                    'confirmButtonColor' => '#f59e0b',
                ])
                ->with('import_result', $resultPayload)
                ->with('import_errors', array_slice($errors, 0, 10))
                ->with('open_students_modal', 'importStudentsModal');
        }

        return redirect()
            ->route('admin.tuition.students.index')
            ->with('success', $message)
            ->with('success_modal', [
                'icon' => 'success',
                'title' => 'Thành công',
                'html' => $this->buildStudentImportResultModalHtml($created, $updated, $skipped, $createdCodes, $updatedCodes, $skippedCodes),
                'confirmButtonText' => 'OK',
                'confirmButtonColor' => '#6d5efc',
                'iconColor' => '#8bd46e',
            ])
            ->with('import_result', $resultPayload);
    }
    public function importParentEmails(Request $request)
    {
        $this->requireInternalUserAbility('canManageStudents');
        $this->prepareLongRunningImport();
        $maxImportSizeKb = $this->resolveImportUploadLimitKb();
        $maxImportSizeLabel = $this->formatKilobytesToUploadLabel($maxImportSizeKb);

        $validator = Validator::make(
            array_merge($request->all(), $request->allFiles()),
            [
                'parent_email_file' => 'nullable|file|max:' . $maxImportSizeKb,
                'file' => 'nullable|file|max:' . $maxImportSizeKb,
            ],
            [
                'parent_email_file.max' => 'File cập nhật email phụ huynh vượt quá giới hạn ' . $maxImportSizeLabel . '.',
                'file.max' => 'File cập nhật email phụ huynh vượt quá giới hạn ' . $maxImportSizeLabel . '.',
            ]
        );

        $validator->after(function ($validator) use ($request) {
            if (!$request->hasFile('parent_email_file') && !$request->hasFile('file')) {
                $validator->errors()->add('parent_email_file', 'Vui lòng chọn file cập nhật email phụ huynh.');
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->route('admin.tuition.students.index')
                ->withErrors($validator)
                ->with('open_students_modal', 'importParentEmailsModal');
        }

        $importFile = $request->file('parent_email_file') ?? $request->file('file');
        $rows = $this->parseImportFile($importFile->getRealPath(), $importFile->getClientOriginalName());

        if (count($rows) === 0) {
            return redirect()
                ->route('admin.tuition.students.index')
                ->with('error', 'File cập nhật email phụ huynh không có dữ liệu hợp lệ.')
                ->with('open_students_modal', 'importParentEmailsModal');
        }

        $updated = 0;
        $skipped = 0;
        $errors = [];
        $parentEmailsToSync = [];

        foreach ($rows as $index => $row) {
            $normalized = $this->normalizeParentEmailImportRow($row);

            if ($this->isImportRowEmpty($normalized)) {
                continue;
            }

            $studentCode = trim((string) ($normalized['student_code'] ?? ''));
            $parentEmail = trim((string) ($normalized['parent_email'] ?? ''));

            if ($studentCode === '') {
                $errors[] = 'Dòng ' . ($index + 2) . ': thiếu mã học sinh.';
                continue;
            }

            if ($parentEmail === '') {
                $skipped++;
                continue;
            }

            $rowValidator = Validator::make($normalized, [
                'student_code' => 'required|string|max:50',
                'parent_email' => 'required|email|max:255',
                'parent_phone' => 'nullable|string|max:20',
                'parent_name' => 'nullable|string|max:255',
            ], [
                'parent_email.email' => 'Email phụ huynh không hợp lệ.',
            ]);

            if ($rowValidator->fails()) {
                $errors[] = 'Dòng ' . ($index + 2) . ': ' . $rowValidator->errors()->first();
                continue;
            }

            $normalizedRow = $rowValidator->validated();
            $parentEmail = $this->parentPortalService->normalizeEmail($normalizedRow['parent_email'] ?? null);

            if (!$this->parentPortalService->shouldManageParentEmail($parentEmail)) {
                $errors[] = 'Dòng ' . ($index + 2) . ': email phụ huynh phải là email thật, không dùng địa chỉ .local.';
                continue;
            }

            $student = Student::query()
                ->whereRaw('LOWER(student_code) = ?', [mb_strtolower((string) $normalizedRow['student_code'], 'UTF-8')])
                ->first();

            if (!$student) {
                $errors[] = 'Dòng ' . ($index + 2) . ': không tìm thấy học sinh ' . $normalizedRow['student_code'] . '.';
                continue;
            }

            $parentPhone = filled($normalizedRow['parent_phone'] ?? null)
                ? trim((string) $normalizedRow['parent_phone'])
                : null;
            $parentName = filled($normalizedRow['parent_name'] ?? null)
                ? trim((string) $normalizedRow['parent_name'])
                : null;

            $hasChanges = $student->parent_email !== $parentEmail
                || ($parentPhone !== null && $student->parent_phone !== $parentPhone)
                || ($parentName !== null && $student->parent_name !== $parentName);

            if (!$hasChanges) {
                $skipped++;
                continue;
            }

            $previousParentEmail = $student->parent_email;

            $updatedStudent = DB::transaction(function () use ($student, $parentEmail, $parentPhone, $parentName) {
                $student->parent_email = $parentEmail;

                if ($parentPhone !== null) {
                    $student->parent_phone = $parentPhone;
                }

                if ($parentName !== null) {
                    $student->parent_name = $parentName;
                }

                $student->save();

                return $student->fresh();
            });

            $parentEmailsToSync[] = $previousParentEmail;
            $parentEmailsToSync[] = $updatedStudent->parent_email;
            $updated++;
        }

        $message = 'Cập nhật email phụ huynh hoàn tất. Đã cập nhật: ' . $updated . ', bỏ qua: ' . $skipped . '.';

        $this->syncPendingParentEmails($parentEmailsToSync);

        $this->logAdminAudit('student.parent_email_imported', [
            'type' => 'parent_email_import',
            'label' => 'Import email phụ huynh',
        ], [
            'file_name' => $importFile->getClientOriginalName(),
            'updated_count' => $updated,
            'skipped_count' => $skipped,
            'error_count' => count($errors),
            'processed_rows' => count($rows),
        ], 'Import cập nhật email phụ huynh hàng loạt.');

        if (!empty($errors)) {
            return redirect()
                ->route('admin.tuition.students.index')
                ->with('warning', $message . ' Có ' . count($errors) . ' dòng lỗi.')
                ->with('parent_email_import_errors', array_slice($errors, 0, 10))
                ->with('open_students_modal', 'importParentEmailsModal');
        }

        return redirect()
            ->route('admin.tuition.students.index')
            ->with('success', $message)
            ->with('success_modal', [
                'icon' => 'success',
                'title' => 'Thành công!',
                'text' => $message,
                'confirmButtonText' => 'OK',
                'confirmButtonColor' => '#6d5efc',
                'iconColor' => '#8bd46e',
            ]);
    }

    public function export(Request $request)
    {
        $this->requireInternalUserAbility('canManageStudents');

        $search = trim((string) $request->get('search', ''));
        $schoolLevel = $request->get('school_level');
        $status = $request->get('status');
        $grade = $request->get('grade');
        $class = $request->get('class');
        $enrollmentStatus = $request->get('enrollment_status');
        $parentEmailStatus = $request->get('parent_email_status');

        $query = Student::query();

        $this->applyStudentFilters($query, [
            'search' => $search,
            'school_level' => $schoolLevel,
            'grade' => $grade,
            'class' => $class,
            'status' => $status,
            'enrollment_status' => $enrollmentStatus,
            'parent_email_status' => $parentEmailStatus,
        ]);

        $students = $query
            ->orderBy('school_level')
            ->orderBy('grade')
            ->orderBy('class_name')
            ->orderBy('fullname')
            ->get();

        $fileName = 'danh_sach_hoc_sinh_' . date('Ymd') . '.xls';
        $html = view('admin.tuition.students.export-excel', [
            'students' => $students,
            'search' => $search,
            'schoolLevel' => $schoolLevel,
            'grade' => $grade,
            'class' => $class,
            'status' => $status,
            'enrollmentStatus' => $enrollmentStatus,
            'schoolLevels' => Student::schoolLevelLabels(),
            'exportedAt' => now(),
        ])->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);

    }

    public function exportImportTemplate()
    {
        $this->requireInternalUserAbility('canManageStudents');

        $lines = [
            ['# HƯỚNG DẪN IMPORT HỌC SINH: điền dữ liệu từ dòng tiêu đề bên dưới, không đổi tên cột.'],
            ['# CỘT BẮT BUỘC: student_code, fullname, school_level, grade, class_name.'],
            ['# MÃ HỌC SINH ĐÚNG MẪU: MN24A004, TH25B005, CS24A004, PT23A007.'],
            ['# SCHOOL_LEVEL HỢP LỆ: mam_non, tieu_hoc, thcs, thpt.'],
            ['# ENROLLMENT_STATUS HỢP LỆ: studying, on_leave, graduated, dropped_out.'],
            ['# TUITION_POLICY HỢP LỆ: standard, discount, scholarship, exempt.'],
            ['# NGÀY SINH: dùng ddmmyyyy, dd/mm/yyyy hoặc YYYY-MM-DD.'],
            ['student_code', 'fullname', 'birthdate', 'gender', 'school_level', 'grade', 'class_name', 'cohort', 'email', 'phone', 'parent_name', 'parent_phone', 'parent_email', 'address', 'enrollment_status', 'tuition_policy', 'tuition_exemption_category', 'tuition_discount_percent', 'tuition_discount_amount', 'tuition_policy_note', 'portal_password'],
            ['__sample__', 'Trần Thanh Như', '27072019', 'Nữ', 'tieu_hoc', '1', '1B', '2025-2026', 'hocsinh@example.com', '0911000001', 'Trần Minh Hùng', '0831000001', 'phuhuynh@example.com', 'Khóm 1, Phường 1, TP Trà Vinh', 'studying', 'standard', '', '0', '0', 'Thay __sample__ bằng mã thật như TH25B005', '27072019'],
        ];

        $stream = fopen('php://temp', 'r+');

        foreach ($lines as $line) {
            fputcsv($stream, $line);
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return response("\xEF\xBB\xBF" . $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="mau_import_hoc_sinh_day_du.csv"',
        ]);
    }

    private function resolveImportUploadLimitKb(): int
    {
        $uploadLimitKb = $this->normalizePhpIniSizeToKb(ini_get('upload_max_filesize'));
        $postLimitKb = $this->normalizePhpIniSizeToKb(ini_get('post_max_size'));
        $limits = array_values(array_filter([$uploadLimitKb, $postLimitKb], fn ($value) => filled($value)));

        if ($limits === []) {
            return 5120;
        }

        return (int) min($limits);
    }

    private function formatKilobytesToUploadLabel(int $kilobytes): string
    {
        if ($kilobytes >= 1024 * 1024) {
            return rtrim(rtrim(number_format($kilobytes / (1024 * 1024), 2, '.', ''), '0'), '.') . ' GB';
        }

        if ($kilobytes >= 1024) {
            return rtrim(rtrim(number_format($kilobytes / 1024, 2, '.', ''), '0'), '.') . ' MB';
        }

        return $kilobytes . ' KB';
    }

    private function normalizePhpIniSizeToKb(string|false|null $value): ?int
    {
        if ($value === false || $value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $unit = strtoupper(substr($value, -1));
        $number = is_numeric($unit) ? (float) $value : (float) substr($value, 0, -1);

        if ($number <= 0) {
            return null;
        }

        return match ($unit) {
            'G' => (int) round($number * 1024 * 1024),
            'M' => (int) round($number * 1024),
            'K' => (int) round($number),
            default => (int) round($number / 1024),
        };
    }

    private function prepareLongRunningImport(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        if (function_exists('ini_set')) {
            @ini_set('max_execution_time', '0');
        }

        DB::disableQueryLog();
    }

    private function syncPendingParentEmails(array $emails): void
    {
        $normalizedEmails = collect($emails)
            ->filter(fn ($email) => filled($email))
            ->map(fn ($email) => $this->parentPortalService->normalizeEmail((string) $email))
            ->filter()
            ->unique()
            ->values();

        if ($normalizedEmails->isEmpty()) {
            return;
        }

        foreach ($normalizedEmails->chunk(50) as $chunk) {
            $this->parentPortalService->syncParentUsersForEmails($chunk->all());
        }
    }

    public function exportParentEmailWorklist(Request $request)
    {
        $this->requireInternalUserAbility('canManageStudents');

        $query = Student::query()
            ->select([
                'student_code',
                'fullname',
                'school_level',
                'grade',
                'class_name',
                'parent_name',
                'parent_phone',
                'parent_email',
                'status',
                'enrollment_status',
            ]);

        $this->applyStudentFilters($query, array_merge($request->only([
            'search',
            'school_level',
            'grade',
            'class',
            'status',
            'enrollment_status',
            'parent_email_status',
        ]), [
            'parent_email_status' => $request->get('parent_email_status', 'missing'),
        ]));

        $students = $query
            ->orderBy('school_level')
            ->orderBy('grade')
            ->orderBy('class_name')
            ->orderBy('fullname')
            ->get();

        $lines = [
            [
                'student_code',
                'fullname',
                'school_level',
                'grade',
                'class_name',
                'parent_name',
                'parent_phone',
                'current_parent_email',
                'new_parent_email',
                'new_parent_phone',
                'notes',
            ],
        ];

        foreach ($students as $student) {
            $lines[] = [
                $student->student_code,
                $student->fullname,
                $student->school_level_label,
                $student->grade,
                $student->class_name,
                $student->parent_name,
                $student->parent_phone,
                $student->parent_email,
                '',
                '',
                '',
            ];
        }

        $stream = fopen('php://temp', 'r+');

        foreach ($lines as $line) {
            fputcsv($stream, $line);
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        $fileName = 'cap_nhat_email_phu_huynh_' . now()->format('Ymd_His') . '.csv';

        return response("\xEF\xBB\xBF" . $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function show($id)
    {
        $this->requireInternalUserAbility('canManageStudents');

        $student = Student::with([
            'studentFees' => function ($studentFeesQuery) {
                $studentFeesQuery
                    ->statementVisible()
                    ->with([
                        'feeCollection.feeType',
                        'feeCollection.schoolYear',
                        'feeCollection.student',
                        'payments.receipt',
                        'payments.user',
                    ]);
            },
            'user:id,student_id,email,recovery_email,name,role',
            'parentAccount',
        ])->findOrFail($id);

        $today = Carbon::now()->startOfDay();
        $fees = $student->studentFees
            ->sortByDesc(function (StudentFee $fee) {
                $schoolYear = (int) ($fee->feeCollection?->schoolYear?->start_year ?? 0);
                $dueDate = (int) ($fee->feeCollection?->due_date?->getTimestamp() ?? 0);

                return sprintf('%04d-%010d-%05d', $schoolYear, $dueDate, $fee->id);
            })
            ->values();

        $payments = $fees
            ->flatMap(fn ($fee) => $fee->payments)
            ->sortByDesc(fn ($payment) => ($payment->paid_at ?? $payment->created_at)?->getTimestamp() ?? 0)
            ->values();

        $totalAmount = (float) $fees->sum('amount');
        $paidAmount = (float) $fees->sum('paid_amount');
        $remainingAmount = max($totalAmount - $paidAmount, 0);
        $progressPercent = $totalAmount > 0
            ? (int) round(($paidAmount / $totalAmount) * 100)
            : 0;
        $overdueItems = $fees->filter(function (StudentFee $fee) use ($today) {
            return (float) $fee->remaining_amount > 0
                && $fee->feeCollection?->due_date?->lt($today);
        })->count();

        $profileSummary = [
            'total_fee_items' => $fees->count(),
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'paid_items' => $fees->where('status', 'paid')->count(),
            'partial_items' => $fees->where('status', 'partial')->count(),
            'unpaid_items' => $fees->where('status', 'unpaid')->count(),
            'overdue_items' => $overdueItems,
            'progress_percent' => $progressPercent,
            'latest_payment' => $payments->first(),
            'total_payment_attempts' => $payments->count(),
            'completed_payments' => $payments->where('status', 'completed')->count(),
            'open_payments' => $payments->whereIn('status', ['pending', 'processing'])->count(),
            'cancelled_payments' => $payments->where('status', 'cancelled')->count(),
            'failed_payments' => $payments->where('status', 'failed')->count(),
            'receipts_count' => $payments->filter(fn ($payment) => $payment->receipt)->count(),
            'cash_collected' => (float) $payments
                ->where('status', 'completed')
                ->where('payment_method', 'cash')
                ->sum('amount'),
            'payos_collected' => (float) $payments
                ->where('status', 'completed')
                ->where('payment_method', 'payos')
                ->sum('amount'),
        ];

        $feeSummaryByYear = $fees
            ->groupBy(fn (StudentFee $fee) => $fee->feeCollection?->schoolYear?->name ?? trans('tuition_student_detail.fallbacks.no_school_year'))
            ->map(function ($yearFees, $schoolYearLabel) {
                return [
                    'school_year' => $schoolYearLabel,
                    'fee_items' => $yearFees->count(),
                    'total_amount' => (float) $yearFees->sum('amount'),
                    'paid_amount' => (float) $yearFees->sum('paid_amount'),
                    'remaining_amount' => (float) $yearFees->sum(fn (StudentFee $fee) => $fee->remaining_amount),
                    'paid_items' => $yearFees->where('status', 'paid')->count(),
                    'partial_items' => $yearFees->where('status', 'partial')->count(),
                    'unpaid_items' => $yearFees->where('status', 'unpaid')->count(),
                ];
            })
            ->values();

        $paymentSummaryByMethod = $payments
            ->groupBy(fn ($payment) => $payment->payment_method ?: 'unknown')
            ->map(function ($methodPayments, $method) {
                return [
                    'method' => $method,
                    'label' => $this->translatePaymentMethodLabel((string) $method),
                    'count' => $methodPayments->count(),
                    'completed_count' => $methodPayments->where('status', 'completed')->count(),
                    'amount' => (float) $methodPayments->where('status', 'completed')->sum('amount'),
                ];
            })
            ->sortByDesc('amount')
            ->values();

        $paymentSummaryByStatus = $payments
            ->groupBy(fn ($payment) => $payment->status ?: 'unknown')
            ->map(function ($statusPayments, $status) {
                return [
                    'status' => $status,
                    'label' => $this->translatePaymentStatusLabel((string) $status),
                    'count' => $statusPayments->count(),
                    'amount' => (float) $statusPayments->sum('amount'),
                ];
            })
            ->sortByDesc('count')
            ->values();

        $linkedAccountSummary = $this->buildLinkedAccountSummary($student);
        $schoolLevelOptions = Student::schoolLevelLabels();
        $gradeOptionsBySchoolLevel = Student::gradeOptionsBySchoolLevel();

        return view('admin.tuition.students.show', compact(
            'student',
            'fees',
            'payments',
            'profileSummary',
            'feeSummaryByYear',
            'paymentSummaryByMethod',
            'paymentSummaryByStatus',
            'linkedAccountSummary',
            'schoolLevelOptions',
            'gradeOptionsBySchoolLevel'
        ));
    }

    public function update(Request $request, $id)
    {
        $this->requireInternalUserAbility('canManageStudents');

        $student = Student::findOrFail($id);
        $before = $student->only([
            'student_code',
            'fullname',
            'school_level',
            'grade',
            'class_name',
            'status',
            'enrollment_status',
            'email',
            'parent_email',
        ]);

        $validated = $request->validate(
            $this->studentRules($id, $student->student_code),
            $this->studentMessages()
        );
        $validated = $this->normalizeStudentPayload($request, $validated, $student->student_code);
        $accountPassword = $validated['portal_password'] ?? $validated['account_password'] ?? null;
        $studentPayload = $this->extractStudentPayload($validated);

        $previousParentEmail = $student->parent_email;

        [$student, $changedFields] = DB::transaction(function () use ($student, $studentPayload, $accountPassword, $before, $previousParentEmail) {
            $student->update($studentPayload);
            $after = $student->only(array_keys($before));
            $changedFields = collect($after)
                ->filter(fn ($value, $field) => ($before[$field] ?? null) !== $value)
                ->keys()
                ->values()
                ->all();
            $student = $student->fresh();
            $this->syncStudentUserAccount($student, $accountPassword, false);
            if ($this->shouldSyncStudentFeeAssignments($changedFields)) {
                $this->syncStudentFeeAssignments($student);
            }
            $this->cleanupUnexpectedHistoricalStudentFees($student);
            $this->parentPortalService->syncParentUsersForEmails([$previousParentEmail, $student->parent_email]);

            return [$student->fresh(), $changedFields];
        });

        $this->logAdminAudit('student.updated', $student, [
            'student_code' => $student->student_code,
            'changed_fields' => $changedFields,
        ], 'Cập nhật hồ sơ học sinh.');

        return redirect()
            ->back()
            ->with('success_modal', [
                'icon' => 'success',
                'title' => trans('tuition_student_detail.messages.updated_title'),
                'text' => trans('tuition_student_detail.messages.updated_text'),
                'confirmButtonText' => trans('tuition_student_detail.actions.ok'),
                'confirmButtonColor' => '#6d5efc',
            ]);
    }

    public function destroy($id)
    {
        $this->requireInternalUserAbility('canManageStudents');

        $student = Student::with(['studentFees.payments.receipt', 'parentAccount'])->findOrFail($id);
        $parentEmail = $student->parent_email;
        $paymentCount = $student->studentFees->sum(fn (StudentFee $studentFee) => $studentFee->payments->count());
        $receiptCount = $student->studentFees->sum(
            fn (StudentFee $studentFee) => $studentFee->payments->filter(fn ($payment) => $payment->receipt)->count()
        );
        $hasLinkedUser = $student->user()->exists();

        DB::transaction(function () use ($student, $parentEmail) {
            foreach ($student->studentFees as $studentFee) {
                foreach ($studentFee->payments as $payment) {
                    $payment->receipt?->delete();
                    $payment->delete();
                }
            }

            StudentFee::where('student_id', $student->id)->delete();
            $student->user()->delete();
            $student->delete();
            $this->parentPortalService->syncParentUsersForEmails([$parentEmail]);
        });

        $this->logAdminAudit('student.deleted', $student, [
            'student_code' => $student->student_code,
            'deleted_student_fee_count' => $student->studentFees->count(),
            'deleted_payment_count' => $paymentCount,
            'deleted_receipt_count' => $receiptCount,
            'deleted_linked_user' => $hasLinkedUser,
            'deleted_linked_parent_account' => $student->parentAccount !== null,
        ], 'Xóa học sinh và dữ liệu liên quan.');

        return redirect()
            ->route('admin.tuition.students.index')
            ->with('success', trans('tuition_student_detail.messages.deleted'));
    }

    private function enrollmentOptions(): array
    {
        return [
            'studying' => 'Đang học',
            'on_leave' => 'Bảo lưu',
            'graduated' => 'Đã tốt nghiệp',
            'dropped_out' => 'Nghỉ học',
        ];
    }

    private function studentRules(
        ?int $ignoreId = null,
        ?string $existingStudentCode = null,
        bool $allowLegacyStudentCode = false
    ): array
    {
        return [
            'student_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('students', 'student_code')->ignore($ignoreId),
                function (string $attribute, mixed $value, \Closure $fail) use ($existingStudentCode, $allowLegacyStudentCode) {
                    $studentCode = trim((string) $value);

                    if ($this->isStandardStudentCode($studentCode)) {
                        return;
                    }

                    if ($existingStudentCode !== null && strcasecmp(trim($existingStudentCode), $studentCode) === 0) {
                        return;
                    }

                    if ($allowLegacyStudentCode) {
                        return;
                    }

                    $fail('Mã học sinh phải theo dạng MN24A004, TH25B005, CS24A004 hoặc PT23A007.');
                },
            ],
            'fullname' => 'required|string|max:255',
            'birthdate' => 'nullable|string|max:20',
            'gender' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'parent_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'class_name' => 'required|string|max:50',
            'school_level' => ['nullable', 'string', Rule::in(array_keys(Student::schoolLevelLabels()))],
            'grade' => ['required', 'string', 'max:20', Rule::in(Student::allGradeOptions())],
            'cohort' => 'nullable|string|max:50',
            'parent_name' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'status' => 'nullable|boolean',
            'enrollment_status' => 'nullable|in:studying,on_leave,graduated,dropped_out',
            'tuition_policy' => 'nullable|in:standard,discount,scholarship,exempt',
            'tuition_exemption_category' => 'nullable|string|max:255',
            'tuition_discount_percent' => 'nullable|numeric|min:0|max:100',
            'tuition_discount_amount' => 'nullable|numeric|min:0',
            'tuition_policy_note' => 'nullable|string|max:1000',
            'portal_password' => 'nullable|string|min:6|max:255',
            'account_password' => 'nullable|string|min:6',
        ];
    }

    private function studentMessages(): array
    {
        return [
            'student_code.unique' => trans('tuition_student_detail.validation.student_code_unique'),
            'student_code.regex' => 'Mã học sinh phải theo dạng MN24A004, TH25B005, CS24A004 hoặc PT23A007.',
            'email.unique' => trans('tuition_student_detail.validation.student_email_unique'),
            'email.email' => trans('tuition_student_detail.validation.student_email_invalid'),
            'parent_email.email' => trans('tuition_student_detail.validation.parent_email_invalid'),
        ];
    }

    private function normalizeStudentPayload(Request $request, array $validated, ?string $existingStudentCode = null): array
    {
        $validated['birthdate'] = $this->normalizeBirthdateInput($validated['birthdate'] ?? null);
        $validated['enrollment_status'] = $validated['enrollment_status']
            ?? ($request->boolean('status', true) ? 'studying' : 'dropped_out');

        return $this->normalizeSharedStudentPayload($validated, $existingStudentCode);
    }

    private function normalizeImportedStudentPayload(
        array $validated,
        ?string $existingStudentCode = null,
        bool $allowLegacyStudentCode = false
    ): array
    {
        $validated['birthdate'] = $this->normalizeBirthdateInput($validated['birthdate'] ?? null, false);
        $validated['enrollment_status'] = $validated['enrollment_status']
            ?? ((bool) ($validated['status'] ?? true) ? 'studying' : 'dropped_out');

        return $this->normalizeSharedStudentPayload($validated, $existingStudentCode, $allowLegacyStudentCode);
    }

    private function extractStudentPayload(array $validated): array
    {
        unset($validated['portal_password']);
        unset($validated['account_password']);

        return $validated;
    }

    private function applyStudentFilters($query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $schoolLevel = $filters['school_level'] ?? null;
        $grade = $filters['grade'] ?? null;
        $class = $filters['class'] ?? null;
        $status = $filters['status'] ?? null;
        $enrollmentStatus = $filters['enrollment_status'] ?? null;
        $parentEmailStatus = $filters['parent_email_status'] ?? null;
        $tuitionStatus = $filters['tuition_status'] ?? null;

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('student_code', 'like', "%{$search}%")
                    ->orWhere('fullname', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('class_name', 'like', "%{$search}%")
                    ->orWhere('grade', 'like', "%{$search}%")
                    ->orWhere('cohort', 'like', "%{$search}%")
                    ->orWhere('parent_name', 'like', "%{$search}%")
                    ->orWhere('parent_phone', 'like', "%{$search}%")
                    ->orWhere('parent_email', 'like', "%{$search}%");
            });
        }

        if (filled($schoolLevel)) {
            $query->where('school_level', $schoolLevel);
        }

        if (filled($grade)) {
            $query->where('grade', $grade);
        }

        if (filled($class)) {
            $query->where('class_name', $class);
        }

        if ($status !== null && $status !== '') {
            $query->where('status', (bool) $status);
        }

        if (filled($enrollmentStatus)) {
            $query->where('enrollment_status', $enrollmentStatus);
        }

        if ($parentEmailStatus === 'missing') {
            $query->where(function ($builder) {
                $builder->whereNull('parent_email')
                    ->orWhereRaw("TRIM(COALESCE(parent_email, '')) = ''");
            });
        }

        if ($parentEmailStatus === 'filled') {
            $query->whereNotNull('parent_email')
                ->whereRaw("TRIM(parent_email) <> ''");
        }

        if ($tuitionStatus === 'debt') {
            $query->whereRaw('COALESCE(fee_summary.visible_total_amount, 0) > COALESCE(fee_summary.visible_paid_amount, 0)');
        }

        if ($tuitionStatus === 'settled') {
            $query->whereRaw('COALESCE(fee_summary.visible_fee_items, 0) > 0')
                ->whereRaw('COALESCE(fee_summary.visible_total_amount, 0) <= COALESCE(fee_summary.visible_paid_amount, 0)');
        }

        if ($tuitionStatus === 'no_fees') {
            $query->whereRaw('COALESCE(fee_summary.visible_fee_items, 0) = 0');
        }
    }

    private function buildVisibleStudentFeeSummarySubquery(?int $activeSchoolYearId)
    {
        return DB::table('student_fees')
            ->join('fee_collections', 'fee_collections.id', '=', 'student_fees.fee_collection_id')
            ->where(function ($query) {
                $query->whereNull('fee_collections.student_id')
                    ->orWhereColumn('fee_collections.student_id', 'student_fees.student_id');
            })
            ->when($activeSchoolYearId !== null, function ($query) use ($activeSchoolYearId) {
                $query->where(function ($schoolYearQuery) use ($activeSchoolYearId) {
                    $schoolYearQuery
                        ->where('fee_collections.school_year_id', $activeSchoolYearId)
                        ->orWhereNull('fee_collections.school_year_id');
                });
            })
            ->selectRaw('student_fees.student_id')
            ->selectRaw('COUNT(*) as visible_fee_items')
            ->selectRaw("SUM(CASE WHEN student_fees.status = 'paid' THEN 1 ELSE 0 END) as visible_paid_items")
            ->selectRaw("SUM(CASE WHEN student_fees.status = 'partial' THEN 1 ELSE 0 END) as visible_partial_items")
            ->selectRaw("SUM(CASE WHEN student_fees.status = 'unpaid' THEN 1 ELSE 0 END) as visible_unpaid_items")
            ->selectRaw('COALESCE(SUM(student_fees.amount), 0) as visible_total_amount')
            ->selectRaw('COALESCE(SUM(student_fees.paid_amount), 0) as visible_paid_amount')
            ->groupBy('student_fees.student_id');
    }

    private function constrainVisibleStudentFeesToActiveSchoolYear(Builder $query, ?int $activeSchoolYearId): Builder
    {
        $query->statementVisible();

        if ($activeSchoolYearId === null) {
            return $query;
        }

        return $query->whereHas('feeCollection', function (Builder $feeCollectionQuery) use ($activeSchoolYearId) {
            $feeCollectionQuery->where(function (Builder $schoolYearQuery) use ($activeSchoolYearId) {
                $schoolYearQuery
                    ->where('school_year_id', $activeSchoolYearId)
                    ->orWhereNull('school_year_id');
            });
        });
    }

    private function hydrateStudentSummaries(Collection $students): Collection
    {
        return $students->map(function (Student $student) {
            $totalAmount = max((float) ($student->visible_total_amount ?? 0), 0);
            $paidAmount = min(max((float) ($student->visible_paid_amount ?? 0), 0), $totalAmount);
            $remainingAmount = max($totalAmount - $paidAmount, 0);
            $feeItems = (int) ($student->visible_fee_items ?? 0);
            $progressPercent = $totalAmount > 0
                ? (int) round(($paidAmount / $totalAmount) * 100)
                : 0;

            $progressState = 'none';
            $tuitionState = 'no_fees';

            if ($feeItems > 0) {
                if ($remainingAmount <= 0.0) {
                    $progressState = 'complete';
                    $tuitionState = 'settled';
                } elseif ($paidAmount > 0.0) {
                    $progressState = 'partial';
                    $tuitionState = 'debt';
                } else {
                    $progressState = 'unpaid';
                    $tuitionState = 'debt';
                }
            }

            $student->setAttribute('summary', [
                'fee_items' => $feeItems,
                'paid_items' => (int) ($student->visible_paid_items ?? 0),
                'partial_items' => (int) ($student->visible_partial_items ?? 0),
                'unpaid_items' => (int) ($student->visible_unpaid_items ?? 0),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'progress_percent' => $progressPercent,
                'progress_state' => $progressState,
                'tuition_state' => $tuitionState,
            ]);

            return $student;
        });
    }

    private function buildStudentsOverviewFromQuery($query): array
    {
        $overview = DB::query()
            ->fromSub((clone $query)->toBase(), 'students_snapshot')
            ->selectRaw('COUNT(*) as total_students')
            ->selectRaw("SUM(CASE WHEN enrollment_status = 'studying' THEN 1 ELSE 0 END) as studying_students")
            ->selectRaw('SUM(CASE WHEN
                (CASE
                    WHEN COALESCE(visible_total_amount, 0) <= 0 THEN 0
                    WHEN COALESCE(visible_paid_amount, 0) <= 0 THEN COALESCE(visible_total_amount, 0)
                    WHEN COALESCE(visible_paid_amount, 0) >= COALESCE(visible_total_amount, 0) THEN 0
                    ELSE COALESCE(visible_total_amount, 0) - COALESCE(visible_paid_amount, 0)
                END) > 0
            THEN 1 ELSE 0 END) as debt_students')
            ->selectRaw('SUM(CASE WHEN COALESCE(visible_fee_items, 0) > 0 AND
                (CASE
                    WHEN COALESCE(visible_total_amount, 0) <= 0 THEN 0
                    WHEN COALESCE(visible_paid_amount, 0) <= 0 THEN COALESCE(visible_total_amount, 0)
                    WHEN COALESCE(visible_paid_amount, 0) >= COALESCE(visible_total_amount, 0) THEN 0
                    ELSE COALESCE(visible_total_amount, 0) - COALESCE(visible_paid_amount, 0)
                END) <= 0
            THEN 1 ELSE 0 END) as settled_students')
            ->selectRaw('SUM(CASE WHEN COALESCE(visible_fee_items, 0) = 0 THEN 1 ELSE 0 END) as no_fee_students')
            ->selectRaw('COALESCE(SUM(CASE WHEN COALESCE(visible_total_amount, 0) < 0 THEN 0 ELSE COALESCE(visible_total_amount, 0) END), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(CASE
                WHEN COALESCE(visible_paid_amount, 0) <= 0 THEN 0
                WHEN COALESCE(visible_total_amount, 0) <= 0 THEN 0
                WHEN COALESCE(visible_paid_amount, 0) >= COALESCE(visible_total_amount, 0) THEN COALESCE(visible_total_amount, 0)
                ELSE COALESCE(visible_paid_amount, 0)
            END), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(CASE
                WHEN COALESCE(visible_total_amount, 0) <= 0 THEN 0
                WHEN COALESCE(visible_paid_amount, 0) <= 0 THEN COALESCE(visible_total_amount, 0)
                WHEN COALESCE(visible_paid_amount, 0) >= COALESCE(visible_total_amount, 0) THEN 0
                ELSE COALESCE(visible_total_amount, 0) - COALESCE(visible_paid_amount, 0)
            END), 0) as remaining_amount')
            ->first();

        return [
            'total_students' => (int) ($overview->total_students ?? 0),
            'studying_students' => (int) ($overview->studying_students ?? 0),
            'debt_students' => (int) ($overview->debt_students ?? 0),
            'settled_students' => (int) ($overview->settled_students ?? 0),
            'no_fee_students' => (int) ($overview->no_fee_students ?? 0),
            'total_amount' => (float) ($overview->total_amount ?? 0),
            'paid_amount' => (float) ($overview->paid_amount ?? 0),
            'remaining_amount' => (float) ($overview->remaining_amount ?? 0),
        ];
    }

    private function shouldKeepStudentAccountActive(string $enrollmentStatus): bool
    {
        return $enrollmentStatus !== 'dropped_out';
    }

    private function syncStudentUserAccount(Student $student, ?string $accountPassword = null, bool $createDefaultPassword = false): void
    {
        $portalPassword = filled($accountPassword)
            ? trim((string) $accountPassword)
            : null;

        if ($portalPassword === null && $createDefaultPassword && blank($student->portal_password)) {
            $portalPassword = $this->resolveStudentDefaultPassword($student);
        }

        if ($portalPassword !== null) {
            $student->forceFill([
                'portal_password' => $portalPassword,
            ])->save();
        }
    }

    private function resolveStudentDefaultPassword(Student $student): string
    {
        return $student->birthdate?->format('dmY') ?: $student->student_code;
    }

    private function syncStudentFeeAssignments(Student $student): void
    {
        if ($student->enrollment_status === 'on_leave') {
            $this->operationalDataCleanupService->cleanupOnLeaveStudentOpenFees($student, auth()->id());

            return;
        }

        if (in_array($student->enrollment_status, ['graduated', 'dropped_out'], true)) {
            return;
        }

        $gradeScopes = $this->resolveApplicableFeeCollectionGrades($student);
        $minimumAutomaticAssignmentYear = $this->resolveCurrentActiveSchoolYearStart();

        $applicableCollections = FeeCollection::with('feeType')
            ->where('is_active', true)
            ->when($minimumAutomaticAssignmentYear !== null, function ($query) use ($minimumAutomaticAssignmentYear) {
                $query->where(function ($schoolYearQuery) use ($minimumAutomaticAssignmentYear) {
                    $schoolYearQuery
                        ->whereHas('schoolYear', function ($builder) use ($minimumAutomaticAssignmentYear) {
                            $builder->where('start_year', '>=', $minimumAutomaticAssignmentYear);
                        })
                        ->orWhereNull('school_year_id');
                });
            })
            ->where(function ($query) use ($gradeScopes, $student) {
                $query
                    ->where(function ($scopeQuery) use ($gradeScopes) {
                        $scopeQuery
                            ->whereNull('student_id')
                            ->where(function ($gradeQuery) use ($gradeScopes) {
                                $gradeQuery->whereNull('grade');

                                foreach ($gradeScopes as $gradeScope) {
                                    $gradeQuery->orWhere('grade', $gradeScope);
                                }
                            });
                    })
                    ->orWhere('student_id', $student->id);
            })
            ->get();

        $existingFees = StudentFee::with(['feeCollection.feeType', 'payments'])
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('fee_collection_id');

        foreach ($applicableCollections as $feeCollection) {
            $amount = $this->calculateStudentFeeAmount($student, $feeCollection);
            $studentFee = $existingFees->get($feeCollection->id);

            if ($studentFee) {
                $paidAmount = $this->studentFeeBalanceService->calculateEffectivePaidAmount($studentFee);

                // Never reduce the fee below money that was already collected.
                $studentFee->amount = max($amount, $paidAmount);
                $studentFee->paid_amount = $paidAmount;
                $studentFee->status = $this->resolveStudentFeeStatus($studentFee->paid_amount, (float) $studentFee->amount);
                $studentFee->save();
                continue;
            }

            StudentFee::create([
                'student_id' => $student->id,
                'fee_collection_id' => $feeCollection->id,
                'amount' => $amount,
                'paid_amount' => 0,
                'status' => $amount > 0 ? 'unpaid' : 'paid',
            ]);
        }

        $validCollectionIds = $applicableCollections->pluck('id')->all();

        StudentFee::with('payments')
            ->where('student_id', $student->id)
            ->whereNotIn('fee_collection_id', $validCollectionIds)
            ->get()
            ->each(function (StudentFee $studentFee) {
                if ($studentFee->payments->isEmpty()) {
                    $studentFee->delete();
                }
            });
    }

    private function shouldSyncStudentFeeAssignments(array $changedFields): bool
    {
        return !empty(array_intersect($changedFields, [
            'school_level',
            'grade',
            'cohort',
            'enrollment_status',
            'tuition_policy',
            'tuition_exemption_category',
            'tuition_discount_percent',
            'tuition_discount_amount',
        ]));
    }

    private function resolveCurrentActiveSchoolYear(): ?SchoolYear
    {
        return Cache::remember('admin.tuition.current_active_school_year', now()->addMinutes(5), function () {
            return SchoolYear::query()
                ->where('is_active', true)
                ->orderByDesc('start_year')
                ->first();
        });
    }

    private function resolveCurrentActiveSchoolYearId(): ?int
    {
        return $this->resolveCurrentActiveSchoolYear()?->id;
    }

    private function resolveCurrentActiveSchoolYearStart(): ?int
    {
        return $this->resolveCurrentActiveSchoolYear()?->start_year;
    }

    private function resolveStudentCohortAnchorYear(?string $cohort): ?int
    {
        $cohort = trim((string) $cohort);

        if ($cohort === '') {
            return null;
        }

        if (preg_match('/^(\\d{4})\\s*[-\\/]\\s*(\\d{4})$/', $cohort, $matches) === 1) {
            return (int) $matches[1];
        }

        if (preg_match('/(20\\d{2})/', $cohort, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function cleanupUnexpectedHistoricalStudentFees(Student $student): int
    {
        $currentActiveSchoolYearStart = $this->resolveCurrentActiveSchoolYearStart();
        $cohortAnchorYear = $this->resolveStudentCohortAnchorYear($student->cohort);

        if ($currentActiveSchoolYearStart === null || $cohortAnchorYear === null || $cohortAnchorYear < $currentActiveSchoolYearStart) {
            return 0;
        }

        $deletedCount = 0;

        StudentFee::with(['payments', 'adjustments', 'incomingCreditTransfers', 'outgoingCreditTransfers'])
            ->where('student_id', $student->id)
            ->whereHas('feeCollection.schoolYear', function ($query) use ($currentActiveSchoolYearStart) {
                $query->where('start_year', '<', $currentActiveSchoolYearStart);
            })
            ->get()
            ->each(function (StudentFee $studentFee) use (&$deletedCount) {
                if (
                    $studentFee->payments->isNotEmpty()
                    || $studentFee->adjustments->isNotEmpty()
                    || $studentFee->incomingCreditTransfers->isNotEmpty()
                    || $studentFee->outgoingCreditTransfers->isNotEmpty()
                ) {
                    return;
                }

                $studentFee->delete();
                $deletedCount++;
            });

        return $deletedCount;
    }

    private function normalizeSharedStudentPayload(
        array $validated,
        ?string $existingStudentCode = null,
        bool $allowLegacyStudentCode = false
    ): array
    {
        $validated['student_code'] = trim((string) $validated['student_code']);
        $validated['fullname'] = trim((string) $validated['fullname']);
        $validated['gender'] = filled($validated['gender'] ?? null) ? trim((string) $validated['gender']) : null;
        $validated['email'] = filled($validated['email'] ?? null) ? trim(mb_strtolower((string) $validated['email'])) : null;
        $validated['phone'] = filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null;
        $validated['class_name'] = trim((string) $validated['class_name']);
        $validated['grade'] = trim((string) $validated['grade']);
        $validated['school_level'] = filled($validated['school_level'] ?? null)
            ? trim((string) $validated['school_level'])
            : Student::inferSchoolLevelFromGrade($validated['grade']);
        $validated['cohort'] = filled($validated['cohort'] ?? null) ? trim((string) $validated['cohort']) : null;
        $validated['parent_name'] = filled($validated['parent_name'] ?? null) ? trim((string) $validated['parent_name']) : null;
        $validated['parent_phone'] = filled($validated['parent_phone'] ?? null) ? trim((string) $validated['parent_phone']) : null;
        $validated['parent_email'] = filled($validated['parent_email'] ?? null) ? trim(mb_strtolower((string) $validated['parent_email'])) : null;
        $validated['address'] = filled($validated['address'] ?? null) ? trim((string) $validated['address']) : null;
        $validated['status'] = $this->shouldKeepStudentAccountActive($validated['enrollment_status']);
        $validated['tuition_exemption_category'] = filled($validated['tuition_exemption_category'] ?? null)
            ? trim((string) $validated['tuition_exemption_category'])
            : null;
        $validated['tuition_policy'] = $validated['tuition_policy'] ?? 'standard';
        $validated['tuition_discount_percent'] = (float) ($validated['tuition_discount_percent'] ?? 0);
        $validated['tuition_discount_amount'] = (float) ($validated['tuition_discount_amount'] ?? 0);
        $validated['tuition_policy_note'] = filled($validated['tuition_policy_note'] ?? null)
            ? trim((string) $validated['tuition_policy_note'])
            : null;

        $allowedGrades = Student::gradeOptionsBySchoolLevel()[$validated['school_level']] ?? [];

        if ($validated['school_level'] === null) {
            throw ValidationException::withMessages([
                'school_level' => 'Vui lòng chọn cấp học hợp lệ.',
            ]);
        }

        if (!in_array($validated['grade'], $allowedGrades, true)) {
            throw ValidationException::withMessages([
                'grade' => 'Khối/lớp không phù hợp với cấp học đã chọn.',
            ]);
        }

        $expectedStudentCodePrefix = $this->expectedStudentCodePrefix($validated['school_level']);
        $preservesExistingLegacyCode = $existingStudentCode !== null
            && strcasecmp(trim($existingStudentCode), $validated['student_code']) === 0
            && !$this->isStandardStudentCode($validated['student_code']);
        $skipModernStudentCodeChecks = !$this->isStandardStudentCode($validated['student_code'])
            && ($allowLegacyStudentCode || $preservesExistingLegacyCode);

        if (
            !$skipModernStudentCodeChecks
            && $expectedStudentCodePrefix !== null
            && !str_starts_with($validated['student_code'], $expectedStudentCodePrefix)
        ) {
            throw ValidationException::withMessages([
                'student_code' => 'Mã học sinh không đúng với cấp học đã chọn. ' . Student::schoolLevelLabels()[$validated['school_level']] . ' phải dùng mã bắt đầu bằng ' . $expectedStudentCodePrefix . '.',
            ]);
        }

        if ($validated['tuition_policy'] === 'standard') {
            $validated['tuition_exemption_category'] = null;
        }

        if (in_array($validated['tuition_policy'], ['standard', 'exempt'], true)) {
            $validated['tuition_discount_percent'] = 0;
            $validated['tuition_discount_amount'] = 0;
        }

        return $validated;
    }

    private function expectedStudentCodePrefix(?string $schoolLevel): ?string
    {
        return match ($schoolLevel) {
            'mam_non' => 'MN',
            'tieu_hoc' => 'TH',
            'thcs' => 'CS',
            'thpt' => 'PT',
            default => null,
        };
    }

    private function isStandardStudentCode(?string $studentCode): bool
    {
        return is_string($studentCode)
            && preg_match('/^(MN|TH|CS|PT)\d{2}[A-Z]\d{3}$/', trim($studentCode)) === 1;
    }

    private function buildStudentImportResultModalHtml(
        int $created,
        int $updated,
        int $skipped,
        array $createdCodes,
        array $updatedCodes,
        array $skippedCodes,
        int $errorCount = 0,
        bool $hasErrors = false
    ): string {
        $parts = [
            '<div style="text-align:left;font-size:15px;line-height:1.7;">',
            '<div><strong>Thêm mới:</strong> ' . $created . '</div>',
            '<div><strong>Cập nhật:</strong> ' . $updated . '</div>',
            '<div><strong>Không đổi:</strong> ' . $skipped . '</div>',
        ];

        if ($errorCount > 0) {
            $parts[] = '<div><strong>Lỗi:</strong> ' . $errorCount . '</div>';
        }

        if (!empty($createdCodes)) {
            $parts[] = '<div style="margin-top:12px;"><strong>Mã đã thêm mới</strong><br>' . $this->buildStudentCodeBadgesHtml($createdCodes) . '</div>';
        }

        if (!empty($updatedCodes)) {
            $parts[] = '<div style="margin-top:12px;"><strong>Mã đã cập nhật</strong><br>' . $this->buildStudentCodeBadgesHtml($updatedCodes) . '</div>';
        }

        if (!empty($skippedCodes)) {
            $parts[] = '<div style="margin-top:12px;"><strong>Mã không đổi</strong><br>' . $this->buildStudentCodeBadgesHtml($skippedCodes) . '</div>';
        }

        if ($hasErrors) {
            $parts[] = '<div style="margin-top:12px;color:#92400e;">Xem danh sách dòng lỗi ngay trên trang để sửa rồi import lại.</div>';
        }

        $parts[] = '</div>';

        return implode('', $parts);
    }

    private function buildStudentCodeBadgesHtml(array $codes): string
    {
        return collect($codes)
            ->filter()
            ->unique()
            ->map(function ($code) {
                return '<span style="display:inline-flex;align-items:center;margin:6px 6px 0 0;padding:6px 10px;border-radius:999px;background:rgba(109,94,252,0.1);color:#4338ca;font-weight:700;font-size:13px;">' . e((string) $code) . '</span>';
            })
            ->implode('');
    }

    private function detectImportedStudentChanges(Student $student, array $studentPayload, ?string $accountPassword): array
    {
        $currentState = [
            'student_code' => trim((string) $student->student_code),
            'fullname' => trim((string) $student->fullname),
            'birthdate' => $student->birthdate?->format('Y-m-d'),
            'gender' => filled($student->gender) ? trim((string) $student->gender) : null,
            'email' => filled($student->email) ? trim(mb_strtolower((string) $student->email, 'UTF-8')) : null,
            'phone' => filled($student->phone) ? trim((string) $student->phone) : null,
            'class_name' => trim((string) $student->class_name),
            'grade' => trim((string) $student->grade),
            'school_level' => filled($student->school_level) ? trim((string) $student->school_level) : null,
            'cohort' => filled($student->cohort) ? trim((string) $student->cohort) : null,
            'parent_name' => filled($student->parent_name) ? trim((string) $student->parent_name) : null,
            'parent_phone' => filled($student->parent_phone) ? trim((string) $student->parent_phone) : null,
            'parent_email' => filled($student->parent_email) ? trim(mb_strtolower((string) $student->parent_email, 'UTF-8')) : null,
            'address' => filled($student->address) ? trim((string) $student->address) : null,
            'status' => (bool) $student->status,
            'enrollment_status' => filled($student->enrollment_status) ? trim((string) $student->enrollment_status) : null,
            'tuition_policy' => filled($student->tuition_policy) ? trim((string) $student->tuition_policy) : null,
            'tuition_exemption_category' => filled($student->tuition_exemption_category) ? trim((string) $student->tuition_exemption_category) : null,
            'tuition_discount_percent' => round((float) $student->tuition_discount_percent, 2),
            'tuition_discount_amount' => round((float) $student->tuition_discount_amount, 2),
            'tuition_policy_note' => filled($student->tuition_policy_note) ? trim((string) $student->tuition_policy_note) : null,
        ];

        $incomingState = [
            'student_code' => trim((string) ($studentPayload['student_code'] ?? '')),
            'fullname' => trim((string) ($studentPayload['fullname'] ?? '')),
            'birthdate' => $studentPayload['birthdate'] ?? null,
            'gender' => filled($studentPayload['gender'] ?? null) ? trim((string) $studentPayload['gender']) : null,
            'email' => filled($studentPayload['email'] ?? null) ? trim(mb_strtolower((string) $studentPayload['email'], 'UTF-8')) : null,
            'phone' => filled($studentPayload['phone'] ?? null) ? trim((string) $studentPayload['phone']) : null,
            'class_name' => trim((string) ($studentPayload['class_name'] ?? '')),
            'grade' => trim((string) ($studentPayload['grade'] ?? '')),
            'school_level' => filled($studentPayload['school_level'] ?? null) ? trim((string) $studentPayload['school_level']) : null,
            'cohort' => filled($studentPayload['cohort'] ?? null) ? trim((string) $studentPayload['cohort']) : null,
            'parent_name' => filled($studentPayload['parent_name'] ?? null) ? trim((string) $studentPayload['parent_name']) : null,
            'parent_phone' => filled($studentPayload['parent_phone'] ?? null) ? trim((string) $studentPayload['parent_phone']) : null,
            'parent_email' => filled($studentPayload['parent_email'] ?? null) ? trim(mb_strtolower((string) $studentPayload['parent_email'], 'UTF-8')) : null,
            'address' => filled($studentPayload['address'] ?? null) ? trim((string) $studentPayload['address']) : null,
            'status' => (bool) ($studentPayload['status'] ?? true),
            'enrollment_status' => filled($studentPayload['enrollment_status'] ?? null) ? trim((string) $studentPayload['enrollment_status']) : null,
            'tuition_policy' => filled($studentPayload['tuition_policy'] ?? null) ? trim((string) $studentPayload['tuition_policy']) : null,
            'tuition_exemption_category' => filled($studentPayload['tuition_exemption_category'] ?? null) ? trim((string) $studentPayload['tuition_exemption_category']) : null,
            'tuition_discount_percent' => round((float) ($studentPayload['tuition_discount_percent'] ?? 0), 2),
            'tuition_discount_amount' => round((float) ($studentPayload['tuition_discount_amount'] ?? 0), 2),
            'tuition_policy_note' => filled($studentPayload['tuition_policy_note'] ?? null) ? trim((string) $studentPayload['tuition_policy_note']) : null,
        ];

        $changedFields = collect($incomingState)
            ->filter(function ($value, $field) use ($currentState) {
                return ($currentState[$field] ?? null) !== $value;
            })
            ->keys()
            ->values()
            ->all();

        $normalizedPassword = filled($accountPassword) ? trim((string) $accountPassword) : null;
        $passwordChanged = $normalizedPassword !== null
            && trim((string) $student->portal_password) !== $normalizedPassword;

        if ($passwordChanged) {
            $changedFields[] = 'portal_password';
        }

        return [
            'has_changes' => !empty($changedFields),
            'changed_fields' => array_values(array_unique($changedFields)),
        ];
    }

    private function resolveApplicableFeeCollectionGrades(Student $student): array
    {
        return collect([
            filled($student->school_level) ? trim((string) $student->school_level) : null,
            filled($student->grade) ? trim((string) $student->grade) : null,
        ])
            ->filter()
            ->unique()
            ->values()
            ->all();
    }


    private function buildLinkedAccountSummary(Student $student): array
    {
        $parentAccount = $student->parentAccount;

        return [
            'login_identifier' => $student->student_code,
            'default_password' => $student->birthdate?->format('dmY') ?: $student->student_code,
            'parent_account_id' => $parentAccount?->id,
            'name' => $parentAccount?->name ?: $student->parent_name,
            'email' => $parentAccount?->email ?: $student->parent_email,
            'role' => $parentAccount?->role,
            'role_label' => $parentAccount?->role_label,
            'avatar' => $parentAccount?->avatar,
            'created_at' => $parentAccount?->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $parentAccount?->updated_at?->format('d/m/Y H:i:s'),
        ];
    }

    private function translatePaymentMethodLabel(string $method): string
    {
        return match ($method) {
            'cash' => trans('tuition_student_detail.payment_methods.cash'),
            'payos' => trans('tuition_student_detail.payment_methods.payos'),
            default => strtoupper($method ?: 'N/A'),
        };
    }

    private function translatePaymentStatusLabel(string $status): string
    {
        return match ($status) {
            'completed' => trans('tuition_student_detail.payment_statuses.completed'),
            'refunded' => trans('tuition_student_detail.payment_statuses.refunded'),
            'processing' => trans('tuition_student_detail.payment_statuses.processing'),
            'pending' => trans('tuition_student_detail.payment_statuses.pending'),
            'cancelled' => trans('tuition_student_detail.payment_statuses.cancelled'),
            'failed' => trans('tuition_student_detail.payment_statuses.failed'),
            default => strtoupper($status ?: 'N/A'),
        };
    }


    private function calculateStudentFeeAmount(Student $student, FeeCollection $feeCollection): float
    {
        $baseAmount = (float) $feeCollection->effective_amount;

        if (!$this->isTuitionFeeCollection($feeCollection)) {
            return $baseAmount;
        }

        if ($student->tuition_policy === 'exempt') {
            return 0;
        }

        $amount = $baseAmount;

        if ($student->tuition_discount_percent > 0) {
            $amount -= $baseAmount * ((float) $student->tuition_discount_percent / 100);
        }

        if ($student->tuition_discount_amount > 0) {
            $amount -= (float) $student->tuition_discount_amount;
        }

        return max(0, round($amount, 2));
    }

    private function isTuitionFeeCollection(FeeCollection $feeCollection): bool
    {
        $feeTypeName = mb_strtolower((string) $feeCollection->feeType?->name, 'UTF-8');

        return str_contains($feeTypeName, 'học phí') || str_contains($feeTypeName, 'hoc phi');
    }

    private function resolveStudentFeeStatus(float $paidAmount, float $amount): string
    {
        if ($amount <= 0 || $paidAmount >= $amount) {
            return 'paid';
        }

        if ($paidAmount > 0) {
            return 'partial';
        }

        return 'unpaid';
    }


    private function formatCurrencyForCsv(float $amount): string
    {
        return number_format($amount, 0, ',', '.') . ' đ';
    }

    private function formatStudentFeeStatus(?string $status): string
    {
        return match ($status) {
            'paid' => 'Đã đóng',
            'partial' => 'Đóng một phần',
            'unpaid' => 'Chưa đóng',
            null, '' => 'Tất cả',
            default => 'Không xác định',
        };
    }

    private function parseImportFile(string $path, ?string $originalName = null): array
    {
        $extension = mb_strtolower(pathinfo((string) $originalName, PATHINFO_EXTENSION), 'UTF-8');

        if ($extension === 'xlsx') {
            return $this->parseXlsxImportFile($path);
        }

        return $this->parseDelimitedImportFile($path);
    }

    private function parseDelimitedImportFile(string $path): array
    {
        $handle = fopen($path, 'r');

        if (!$handle) {
            return [];
        }

        $sampleLine = fgets($handle);
        rewind($handle);

        if ($sampleLine === false) {
            fclose($handle);
            return [];
        }

        $delimiter = $this->detectDelimiter($sampleLine);
        $headers = null;

        while (($candidateHeaders = fgetcsv($handle, 0, $delimiter)) !== false) {
            $candidateHeaders = $this->expandSingleCellImportRow($candidateHeaders);

            if ($this->isCommentImportRow($candidateHeaders)) {
                continue;
            }

            if (count(array_filter($candidateHeaders, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $headers = $candidateHeaders;
            break;
        }

        if (!$headers) {
            fclose($handle);
            return [];
        }

        $headers = $this->normalizeImportHeaders($headers);

        $rows = [];

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $data = $this->expandSingleCellImportRow($data);

            if ($this->isCommentImportRow($data)) {
                continue;
            }

            if (count(array_filter($data, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = isset($data[$index]) ? trim((string) $data[$index]) : null;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }
    private function parseXlsxImportFile(string $path): array
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();

            if ($zip->open($path) === true) {
                try {
                    return $this->parseXlsxImportFileFromLoader(function (string $entry) use ($zip): ?string {
                        $content = $zip->getFromName($entry);

                        return is_string($content) ? $content : null;
                    });
                } finally {
                    $zip->close();
                }
            }
        }

        if (!in_array('phar', stream_get_wrappers(), true)) {
            return [];
        }

        try {
            new \PharData($path);
        } catch (\Throwable) {
            return [];
        }

        return $this->parseXlsxImportFileFromLoader(function (string $entry) use ($path): ?string {
            $pharPath = 'phar://' . str_replace('\\', '/', $path) . '/' . ltrim($entry, '/');
            $content = @file_get_contents($pharPath);

            return is_string($content) ? $content : null;
        });
    }

    private function parseXlsxImportFileFromLoader(callable $entryLoader): array
    {
        $workbookXml = $entryLoader('xl/workbook.xml');
        $relationsXml = $entryLoader('xl/_rels/workbook.xml.rels');

        if (!is_string($workbookXml) || !is_string($relationsXml)) {
            return [];
        }

        $sharedStrings = $this->extractXlsxSharedStringsFromXml($entryLoader('xl/sharedStrings.xml'));
        $worksheetPath = $this->resolveFirstWorksheetPathFromXml($workbookXml, $relationsXml);

        if ($worksheetPath === null) {
            return [];
        }

        $worksheetXml = $entryLoader($worksheetPath);

        if (!is_string($worksheetXml) || trim($worksheetXml) === '') {
            return [];
        }

        $rows = $this->extractRowsFromWorksheetXml($worksheetXml, $sharedStrings);

        if (count($rows) === 0) {
            return [];
        }

        $headers = $this->normalizeImportHeaders($rows[0]);
        $normalizedRows = [];

        foreach (array_slice($rows, 1) as $dataRow) {
            if (count(array_filter($dataRow, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = isset($dataRow[$index]) ? trim((string) $dataRow[$index]) : null;
            }

            $normalizedRows[] = $row;
        }

        return $normalizedRows;
    }

    private function normalizeImportHeaders(array $headers): array
    {
        return array_map(function ($header) {
            $header = (string) $header;
            $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);

            $header = trim(mb_strtolower($header, 'UTF-8'));

            return match ($header) {
                'dob' => 'birthdate',
                'class' => 'class_name',
                'school_year', 'academic_year' => 'cohort',
                'student_email' => 'email',
                'student_phone' => 'phone',
                'parent_contact', 'guardian_phone', 'guardian_contact' => 'parent_phone',
                'guardian_name' => 'parent_name',
                'guardian_email' => 'parent_email',
                'tuition_discount' => 'tuition_discount_percent',
                default => $header,
            };
        }, $headers);
    }

    private function detectDelimiter(string $line): string
    {
        $delimiters = [',', ';', "\t", '|'];
        $bestDelimiter = ',';
        $bestCount = 0;

        foreach ($delimiters as $delimiter) {
            $count = substr_count($line, $delimiter);
            if ($count > $bestCount) {
                $bestCount = $count;
                $bestDelimiter = $delimiter;
            }
        }

        return $bestDelimiter;
    }

    private function normalizeImportedStudentRow(array $row): array
    {
        return array_map(function ($value) {
            return is_string($value) ? trim($value) : $value;
        }, [
            'student_code' => $row['student_code'] ?? $row['mã học sinh'] ?? $row['ma hoc sinh'] ?? $row['mshs'] ?? '',
            'fullname' => $row['fullname'] ?? $row['họ và tên'] ?? $row['ho va ten'] ?? $row['full_name'] ?? '',
            'birthdate' => $this->normalizeImportDate($row['birthdate'] ?? $row['dob'] ?? $row['ngày sinh'] ?? $row['ngay sinh'] ?? null),
            'gender' => $this->normalizeImportGender($row['gender'] ?? $row['giới tính'] ?? $row['gioi tinh'] ?? null),
            'email' => $row['email'] ?? $row['email_hoc_sinh'] ?? $row['student_email'] ?? $row['email học sinh'] ?? $row['email hoc sinh'] ?? null,
            'phone' => $row['phone'] ?? $row['student_phone'] ?? $row['số điện thoại học sinh'] ?? $row['so dien thoai hoc sinh'] ?? null,
            'school_level' => $this->normalizeImportSchoolLevel($row['school_level'] ?? $row['cấp học'] ?? $row['cap hoc'] ?? null),
            'class_name' => $row['class_name'] ?? $row['class'] ?? $row['lớp'] ?? $row['lop'] ?? '',
            'grade' => $row['grade'] ?? $row['khối'] ?? $row['khoi'] ?? '',
            'cohort' => $row['cohort'] ?? $row['academic_year'] ?? $row['school_year'] ?? $row['niên khóa'] ?? $row['nien khoa'] ?? null,
            'parent_name' => $row['parent_name'] ?? $row['tên phụ huynh'] ?? $row['ten phu huynh'] ?? null,
            'parent_phone' => $row['parent_phone'] ?? $row['parent_contact'] ?? $row['guardian_phone'] ?? $row['guardian_contact'] ?? $row['số điện thoại phụ huynh'] ?? $row['so dien thoai phu huynh'] ?? null,
            'parent_email' => $row['parent_email'] ?? $row['email phụ huynh'] ?? $row['email phu huynh'] ?? null,
            'address' => $row['address'] ?? $row['địa chỉ'] ?? $row['dia chi'] ?? null,
            'status' => $this->normalizeImportStatus($row['status'] ?? $row['trạng thái'] ?? $row['trang thai'] ?? null),
            'enrollment_status' => $this->normalizeImportEnrollmentStatus($row['enrollment_status'] ?? $row['trạng thái đào tạo'] ?? $row['trang thai dao tao'] ?? null),
            'tuition_policy' => $this->normalizeImportPolicy($row['tuition_policy'] ?? $row['chính sách học phí'] ?? $row['chinh sach hoc phi'] ?? null),
            'tuition_exemption_category' => $row['tuition_exemption_category'] ?? $row['đối tượng miễn giảm'] ?? $row['doi tuong mien giam'] ?? null,
            'tuition_discount_percent' => $this->normalizeImportNumber($row['tuition_discount_percent'] ?? $row['tuition_discount'] ?? $row['miễn giảm %'] ?? $row['mien giam %'] ?? 0),
            'tuition_discount_amount' => $row['tuition_discount_amount'] ?? $row['giảm trực tiếp'] ?? $row['giam truc tiep'] ?? 0,
            'tuition_policy_note' => $row['tuition_policy_note'] ?? $row['ghi chú chính sách'] ?? $row['ghi chu chinh sach'] ?? null,
            'portal_password' => $row['portal_password'] ?? $row['mật khẩu cổng hs'] ?? $row['mat khau cong hs'] ?? null,
        ]);
    }
    private function normalizeParentEmailImportRow(array $row): array
    {
        return array_map(function ($value) {
            return is_string($value) ? trim($value) : $value;
        }, [
            'student_code' => $row['student_code'] ?? $row['mã học sinh'] ?? $row['ma hoc sinh'] ?? $row['mshs'] ?? '',
            'parent_name' => $row['new_parent_name'] ?? $row['parent_name'] ?? $row['tên phụ huynh'] ?? $row['ten phu huynh'] ?? null,
            'parent_phone' => $row['new_parent_phone'] ?? $row['parent_phone'] ?? $row['số điện thoại phụ huynh'] ?? $row['so dien thoai phu huynh'] ?? null,
            'parent_email' => $row['new_parent_email'] ?? $row['parent_email'] ?? $row['email phụ huynh'] ?? $row['email phu huynh'] ?? null,
        ]);
    }

    private function normalizeImportDate($value): ?string
    {
        return $this->normalizeBirthdateInput($value, false);
    }

    private function normalizeImportGender($value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $normalized = mb_strtolower($value, 'UTF-8');

        return match ($normalized) {
            'male', 'nam', 'boy' => 'Nam',
            'female', 'nữ', 'nu', 'girl' => 'Nữ',
            default => $value,
        };
    }

    private function normalizeImportNumber($value): float|int|string|null
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = str_replace('%', '', $value);
        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? (float) $value : $value;
    }

    private function normalizeBirthdateInput($value, bool $throwOnInvalid = true): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && strlen((string) (int) $value) <= 5) {
            $excelDate = (int) round((float) $value);

            if ($excelDate >= 20000 && $excelDate <= 60000) {
                return Carbon::create(1899, 12, 30)->addDays($excelDate)->format('Y-m-d');
            }
        }

        $formats = ['dmY', 'Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'm/d/Y'];

        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            if ($throwOnInvalid) {
                throw ValidationException::withMessages([
                    'birthdate' => 'Ngày sinh phải nhập theo định dạng ddmmyyyy hoặc YYYY-MM-DD.',
                ]);
            }

            return null;
        }
    }

    private function normalizeImportStatus($value): bool
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');

        return !in_array($value, ['0', 'false', 'inactive', 'ngừng', 'ngung', 'không hoạt động', 'khong hoat dong'], true);
    }

    private function normalizeImportPolicy($value): string
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');

        return match ($value) {
            'discount', 'mien giam', 'miễn giảm' => 'discount',
            'scholarship', 'hoc bong', 'học bổng' => 'scholarship',
            'exempt', 'mien 100', 'miễn 100%', 'mien hoc phi', 'miễn học phí' => 'exempt',
            default => 'standard',
        };
    }

    private function normalizeImportSchoolLevel($value): ?string
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');

        return match ($value) {
            '', 'null' => null,
            'mam_non', 'mầm non', 'mam non' => 'mam_non',
            'tieu_hoc', 'tiểu học', 'tieu hoc' => 'tieu_hoc',
            'thcs' => 'thcs',
            'thpt' => 'thpt',
            default => $value,
        };
    }

    private function normalizeImportEnrollmentStatus($value): ?string
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');

        return match ($value) {
            '', 'null' => null,
            'studying', 'đang học', 'dang hoc' => 'studying',
            'on_leave', 'bảo lưu', 'bao luu' => 'on_leave',
            'graduated', 'đã tốt nghiệp', 'da tot nghiep' => 'graduated',
            'dropped_out', 'nghỉ học', 'nghi hoc' => 'dropped_out',
            default => $value,
        };
    }
    private function isImportRowEmpty(array $row): bool
    {
        $studentCode = mb_strtolower(trim((string) ($row['student_code'] ?? '')), 'UTF-8');

        if (in_array($studentCode, ['__sample__', '__example__'], true)) {
            return true;
        }

        foreach ($row as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    private function isCommentImportRow(array $row): bool
    {
        foreach ($row as $value) {
            $value = trim((string) $value);

            if ($value === '') {
                continue;
            }

            return str_starts_with($value, '#');
        }

        return false;
    }

    private function expandSingleCellImportRow(array $row): array
    {
        $values = array_values($row);

        if (count($values) !== 1) {
            return $values;
        }

        $cell = trim((string) ($values[0] ?? ''));

        if ($cell === '' || $this->isCommentImportRow([$cell])) {
            return $values;
        }

        $delimiter = $this->detectDelimiter($cell);

        if (substr_count($cell, $delimiter) < 1) {
            return $values;
        }

        return array_map(
            fn ($value) => is_string($value) ? trim($value) : $value,
            str_getcsv($cell, $delimiter)
        );
    }
    private function extractXlsxSharedStringsFromXml(?string $sharedStringsXml): array
    {
        if (!is_string($sharedStringsXml) || trim($sharedStringsXml) === '') {
            return [];
        }

        $sharedStrings = @simplexml_load_string($sharedStringsXml);

        if (!$sharedStrings) {
            return [];
        }

        $root = $this->getSpreadsheetXmlRoot($sharedStrings);
        $values = [];

        foreach ($root->si as $item) {
            $itemRoot = $this->getSpreadsheetXmlRoot($item);

            if (isset($itemRoot->t)) {
                $values[] = trim((string) $itemRoot->t);
                continue;
            }

            $text = '';

            foreach ($itemRoot->r as $run) {
                $runRoot = $this->getSpreadsheetXmlRoot($run);
                $text .= (string) ($runRoot->t ?? '');
            }

            $values[] = trim($text);
        }

        return $values;
    }

    private function resolveFirstWorksheetPathFromXml(string $workbookXml, string $relationsXml): ?string
    {
        $workbook = @simplexml_load_string($workbookXml);
        $relations = @simplexml_load_string($relationsXml);

        if (!$workbook || !$relations) {
            return null;
        }

        $workbookRoot = $this->getSpreadsheetXmlRoot($workbook);
        $relationsRoot = $this->getSpreadsheetXmlRoot($relations);

        if (!isset($workbookRoot->sheets->sheet[0])) {
            return null;
        }

        $relationshipId = (string) ($workbookRoot->sheets->sheet[0]->attributes('r', true)->id ?? '');

        if ($relationshipId === '') {
            return null;
        }

        foreach ($relationsRoot->Relationship as $relationship) {
            $attributes = $relationship->attributes();

            if ((string) ($attributes['Id'] ?? '') !== $relationshipId) {
                continue;
            }

            $target = (string) ($attributes['Target'] ?? '');

            if ($target === '') {
                return null;
            }

            $normalizedTarget = ltrim($target, '/');

            return str_starts_with($normalizedTarget, 'xl/')
                ? $normalizedTarget
                : 'xl/' . $normalizedTarget;
        }

        return null;
    }

    private function extractRowsFromWorksheetXml(string $worksheetXml, array $sharedStrings): array
    {
        $worksheet = @simplexml_load_string($worksheetXml);

        if (!$worksheet) {
            return [];
        }

        $worksheetRoot = $this->getSpreadsheetXmlRoot($worksheet);

        if (!isset($worksheetRoot->sheetData)) {
            return [];
        }

        $rows = [];

        foreach ($worksheetRoot->sheetData->row as $row) {
            $rowRoot = $this->getSpreadsheetXmlRoot($row);
            $values = [];

            foreach ($rowRoot->c as $cell) {
                $attributes = $cell->attributes();
                $cellReference = (string) ($attributes['r'] ?? '');
                $columnIndex = $this->xlsxColumnReferenceToIndex($cellReference);

                if ($columnIndex === null) {
                    continue;
                }

                $values[$columnIndex] = $this->extractXlsxCellValue($cell, $sharedStrings);
            }

            if (!empty($values)) {
                ksort($values);
                $rows[] = $this->expandSingleCellImportRow(array_values($values));
            }
        }

        return $rows;
    }

    private function getSpreadsheetXmlRoot(\SimpleXMLElement $element): \SimpleXMLElement
    {
        $namespaces = $element->getDocNamespaces(true);
        $defaultNamespace = $namespaces[''] ?? null;

        return $defaultNamespace ? $element->children($defaultNamespace) : $element;
    }

    private function extractXlsxCellValue(\SimpleXMLElement $cell, array $sharedStrings): string
    {
        $attributes = $cell->attributes();
        $type = (string) ($attributes['t'] ?? '');
        $cellRoot = $this->getSpreadsheetXmlRoot($cell);

        if ($type === 'inlineStr') {
            return trim((string) ($cellRoot->is->t ?? ''));
        }

        $value = (string) ($cellRoot->v ?? '');

        if ($type === 's') {
            $sharedStringIndex = (int) $value;

            return (string) ($sharedStrings[$sharedStringIndex] ?? '');
        }

        if ($type === 'b') {
            return $value === '1' ? '1' : '0';
        }

        return $value;
    }

    private function xlsxColumnReferenceToIndex(string $reference): ?int
    {
        if (!preg_match('/^[A-Z]+/i', $reference, $matches)) {
            return null;
        }

        $letters = strtoupper($matches[0]);
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }
}
