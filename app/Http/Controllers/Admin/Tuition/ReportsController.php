<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Admin\Concerns\AuthorizesInternalUserAbilities;
use App\Http\Controllers\Controller;
use App\Models\FeeCollection;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\FeeNoticeDispatchService;
use App\Services\FeeNoticePdfService;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportsController extends Controller
{
    use AuthorizesInternalUserAbilities;

    protected const REPORT_PAYLOAD_CACHE_MINUTES = 5;

    public function __construct(
        protected FeeNoticeDispatchService $feeNoticeDispatchService,
        protected FeeNoticePdfService $feeNoticePdfService
    ) {
    }

    public function index(Request $request)
    {
        $this->requireInternalUserAbility('canViewTuitionReports');

        $schoolYears = $this->getSchoolYears();
        $filters = $this->resolveReportFilters($request, $schoolYears);
        $reportPayload = $this->resolveReportPayload($filters);

        return view('admin.tuition.reports.index', array_merge([
            'schoolYears' => $schoolYears,
            'semesterOptions' => $this->getSemesterOptions(),
            'selectedSchoolYearId' => $filters['school_year'],
            'selectedSemester' => $filters['semester'],
            'selectedSchoolLevel' => $filters['school_level'],
            'selectedGrade' => $filters['grade'],
            'selectedClass' => $filters['class'],
        ], $reportPayload));
    }

    public function exportFeeNotices(Request $request): BinaryFileResponse|RedirectResponse
    {
        $this->requireInternalUserAbility('canSendFeeNotices');

        $schoolYears = $this->getSchoolYears();
        $filters = $this->resolveReportFilters($request, $schoolYears);
        $scope = trim((string) $request->get('scope', 'filtered_debtors'));
        $scope = in_array($scope, ['filtered_debtors', 'filtered_overdue'], true) ? $scope : 'filtered_debtors';
        $reportPayload = $this->resolveReportPayload($filters);

        $targets = collect($scope === 'filtered_overdue'
            ? ($reportPayload['overdueReminderTargets'] ?? [])
            : ($reportPayload['reminderTargets'] ?? []))
            ->values();

        if ($targets->isEmpty()) {
            return $this->redirectToReportsWithFlash(
                $filters,
                'warning',
                'Khong co hoc sinh nao con no phu hop de xuat phieu thong bao PDF.'
            );
        }

        if (!class_exists(\ZipArchive::class) && !in_array('phar', stream_get_wrappers(), true)) {
            return $this->redirectToReportsWithFlash(
                $filters,
                'error',
                'May chu chua ho tro tao file ZIP de tai nhieu phieu PDF cung luc.'
            );
        }

        @set_time_limit(0);

        $students = Student::query()
            ->whereIn('id', $targets->pluck('student_id')->filter()->values())
            ->get()
            ->keyBy('id');

        $zipPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            . 'fee-notice-batch-' . Str::uuid() . '.zip';
        $archive = $this->openFeeNoticeArchive($zipPath);

        if ($archive === null) {
            return $this->redirectToReportsWithFlash(
                $filters,
                'error',
                'Khong the khoi tao file ZIP chua phieu thong bao.'
            );
        }

        $preparedBy = trim((string) ($request->user()?->name ?? 'He thong'));
        $exportedCount = 0;
        $generatedAt = now();
        $noticeFilters = $this->buildReportNoticeFilters($filters);

        foreach ($targets as $target) {
            $studentId = (int) ($target['student_id'] ?? 0);
            $student = $students->get($studentId);

            if (!$student) {
                continue;
            }

            $context = $this->feeNoticeDispatchService->buildStudentNoticeContext($student, $noticeFilters);

            if ($context['student_fees']->isEmpty() || (float) ($context['summary']['remaining_amount'] ?? 0) <= 0) {
                continue;
            }

            $pdfContent = $this->feeNoticePdfService->render($student, $context['student_fees'], [
                'notice_number' => 'PTHS-' . $student->student_code . '-' . $generatedAt->format('Ymd'),
                'prepared_by' => $preparedBy !== '' ? $preparedBy : 'He thong',
                'summary' => $context['summary'],
            ]);

            $this->addFeeNoticeArchiveEntry(
                $archive,
                $this->buildFeeNoticeArchiveEntryPath($student, $target),
                $pdfContent
            );

            $exportedCount++;
        }

        $this->closeFeeNoticeArchive($archive);

        if ($exportedCount === 0) {
            @unlink($zipPath);

            return $this->redirectToReportsWithFlash(
                $filters,
                'warning',
                'Khong co hoc sinh nao con no thuc te de tao phieu thong bao PDF.'
            );
        }

        return response()
            ->download(
                $zipPath,
                $this->buildFeeNoticeArchiveFilename($filters, $scope, $generatedAt),
                ['Content-Type' => 'application/zip']
            )
            ->deleteFileAfterSend(true);
    }

    protected function getSchoolYears(): Collection
    {
        return Cache::remember('admin.tuition.reports.school_years', now()->addMinutes(5), function () {
            return SchoolYear::query()
                ->orderByDesc('start_year')
                ->orderByDesc('id')
                ->get();
        });
    }

    protected function resolveReportFilters(Request $request, Collection $schoolYears): array
    {
        $defaultSchoolYear = $schoolYears->firstWhere('is_active', true) ?? $schoolYears->first();

        return [
            'school_year' => trim((string) $request->get('school_year', (string) ($defaultSchoolYear?->id ?? ''))),
            'semester' => trim((string) $request->get('semester', '')),
            'school_level' => trim((string) $request->get('school_level', '')),
            'grade' => trim((string) $request->get('grade', '')),
            'class' => trim((string) $request->get('class', '')),
        ];
    }

    protected function resolveReportPayload(array $filters): array
    {
        $cacheKey = 'admin.tuition.reports.' . md5(json_encode([
            'locale' => app()->getLocale(),
            'school_year' => $filters['school_year'] ?? '',
            'semester' => $filters['semester'] ?? '',
            'school_level' => $filters['school_level'] ?? '',
            'grade' => $filters['grade'] ?? '',
            'class' => $filters['class'] ?? '',
        ], JSON_UNESCAPED_UNICODE));

        return Cache::remember($cacheKey, now()->addMinutes(self::REPORT_PAYLOAD_CACHE_MINUTES), function () use ($filters) {
            return $this->buildReportPayload(
                (string) ($filters['school_year'] ?? ''),
                (string) ($filters['semester'] ?? ''),
                (string) ($filters['school_level'] ?? ''),
                (string) ($filters['grade'] ?? ''),
                (string) ($filters['class'] ?? '')
            );
        });
    }

    protected function buildReportRouteParameters(array $filters): array
    {
        return Arr::where($filters, fn ($value) => filled($value));
    }

    protected function redirectToReportsWithFlash(array $filters, string $level, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.tuition.reports.index', $this->buildReportRouteParameters($filters))
            ->with($level, $message);
    }

    protected function buildFeeNoticeArchiveEntryPath(Student $student, array $target): string
    {
        $gradeSegment = $this->sanitizeArchiveSegment(
            filled($target['grade'] ?? null) ? 'Khoi-' . $target['grade'] : null,
            'Khoi-chua-phan'
        );
        $classSegment = $this->sanitizeArchiveSegment(
            filled($target['class_name'] ?? null) ? 'Lop-' . $target['class_name'] : null,
            'Lop-chua-xep'
        );
        $studentCode = $this->sanitizeArchiveSegment($student->student_code, 'HS');
        $studentName = $this->sanitizeArchiveSegment($student->fullname, 'hoc-sinh');

        return $gradeSegment . '/' . $classSegment . '/' . $studentCode . '-' . $studentName . '.pdf';
    }

    protected function buildFeeNoticeArchiveFilename(array $filters, string $scope, \Carbon\CarbonInterface $generatedAt): string
    {
        $segments = ['phieu-thong-bao-thanh-toan'];

        if (filled($filters['school_year'] ?? null)) {
            $segments[] = 'nam-hoc-' . $this->sanitizeArchiveSegment((string) $filters['school_year'], 'mac-dinh');
        }

        if (filled($filters['semester'] ?? null)) {
            $segments[] = 'ky-thu-' . $this->sanitizeArchiveSegment(
                $this->resolveSemesterLabel((string) $filters['semester']),
                'mac-dinh'
            );
        }

        if (filled($filters['class'] ?? null)) {
            $segments[] = 'lop-' . $this->sanitizeArchiveSegment((string) $filters['class'], 'mac-dinh');
        } elseif (filled($filters['grade'] ?? null)) {
            $segments[] = 'khoi-' . $this->sanitizeArchiveSegment((string) $filters['grade'], 'mac-dinh');
        } else {
            $segments[] = 'toan-truong';
        }

        if ($scope === 'filtered_overdue') {
            $segments[] = 'qua-han';
        }

        $segments[] = $generatedAt->format('Ymd-His');

        return implode('-', array_filter($segments)) . '.zip';
    }

    protected function sanitizeArchiveSegment(?string $value, string $fallback): string
    {
        $normalized = Str::slug(trim((string) $value), '-');

        return $normalized !== '' ? $normalized : $fallback;
    }

    protected function openFeeNoticeArchive(string $archivePath): \ZipArchive|\PharData|null
    {
        if (class_exists(\ZipArchive::class)) {
            $archive = new \ZipArchive();
            $openResult = $archive->open($archivePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

            return $openResult === true ? $archive : null;
        }

        if (!in_array('phar', stream_get_wrappers(), true)) {
            return null;
        }

        try {
            return new \PharData($archivePath, 0, null, \Phar::ZIP);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function addFeeNoticeArchiveEntry(\ZipArchive|\PharData $archive, string $entryPath, string $content): void
    {
        if ($archive instanceof \ZipArchive) {
            $archive->addFromString($entryPath, $content);

            return;
        }

        $archive[$entryPath] = $content;
    }

    protected function closeFeeNoticeArchive(\ZipArchive|\PharData $archive): void
    {
        if ($archive instanceof \ZipArchive) {
            $archive->close();
        }
    }

    protected function buildReportPayload(string $schoolYearId, string $semester, string $schoolLevel, string $grade, string $class): array
    {
        $todayDate = now()->toDateString();
        $schoolLevelLabels = Student::schoolLevelLabels();
        $baseQuery = $this->buildReportBaseQuery($schoolYearId, $semester, $schoolLevel, $grade, $class);
        $remainingAmountExpression = $this->remainingAmountExpression();

        $overview = $this->normalizeReportSummaryRow(
            $this->applyReportAggregateColumns(clone $baseQuery, $todayDate)->first()
        );

        $schoolLevelBreakdown = $this->applyReportAggregateColumns(clone $baseQuery, $todayDate)
            ->addSelect('students.school_level')
            ->groupBy('students.school_level')
            ->orderBy('students.school_level')
            ->get()
            ->map(function ($row) use ($schoolLevelLabels) {
                $schoolLevelKey = (string) ($row->school_level ?? '');

                return $this->normalizeReportSummaryRow($row, [
                    'school_level' => $schoolLevelKey,
                    'label' => $schoolLevelLabels[$schoolLevelKey] ?? 'Chua cap nhat',
                ]);
            })
            ->sortBy('label')
            ->values();

        $gradeBreakdown = $this->applyReportAggregateColumns(clone $baseQuery, $todayDate)
            ->addSelect('students.school_level')
            ->addSelect('students.grade')
            ->groupBy('students.school_level', 'students.grade')
            ->orderBy('students.school_level')
            ->orderBy('students.grade')
            ->get()
            ->map(function ($row) use ($schoolLevelLabels) {
                $schoolLevelKey = (string) ($row->school_level ?? '');
                $gradeLabel = (string) ($row->grade ?? '');

                return $this->normalizeReportSummaryRow($row, [
                    'school_level' => $schoolLevelKey,
                    'school_level_label' => $schoolLevelLabels[$schoolLevelKey] ?? 'Chua cap nhat',
                    'grade' => $gradeLabel,
                    'label' => $gradeLabel !== '' ? 'Khoi ' . $gradeLabel : 'Chua phan khoi',
                ]);
            })
            ->values();

        $classBreakdown = $this->applyReportAggregateColumns(clone $baseQuery, $todayDate)
            ->addSelect('students.school_level')
            ->addSelect('students.grade')
            ->addSelect('students.class_name')
            ->groupBy('students.school_level', 'students.grade', 'students.class_name')
            ->orderBy('students.school_level')
            ->orderBy('students.grade')
            ->orderBy('students.class_name')
            ->get()
            ->map(function ($row) use ($schoolLevelLabels) {
                $schoolLevelKey = (string) ($row->school_level ?? '');
                $gradeLabel = (string) ($row->grade ?? '');
                $className = (string) ($row->class_name ?? '');

                return $this->normalizeReportSummaryRow($row, [
                    'school_level' => $schoolLevelKey,
                    'school_level_label' => $schoolLevelLabels[$schoolLevelKey] ?? 'Chua cap nhat',
                    'grade' => $gradeLabel,
                    'class_name' => $className,
                    'label' => $className !== '' ? $className : 'Chua xep lop',
                ]);
            })
            ->values();

        $studentDebtBreakdown = $this->applyReportAggregateColumns(clone $baseQuery, $todayDate)
            ->addSelect('student_fees.student_id')
            ->addSelect('students.student_code')
            ->selectRaw('students.fullname as student_name')
            ->addSelect('students.school_level')
            ->addSelect('students.grade')
            ->addSelect('students.class_name')
            ->selectRaw('students.email as student_email')
            ->addSelect('students.parent_email')
            ->groupBy(
                'student_fees.student_id',
                'students.student_code',
                'students.fullname',
                'students.school_level',
                'students.grade',
                'students.class_name',
                'students.email',
                'students.parent_email'
            )
            ->havingRaw('COALESCE(SUM(' . $remainingAmountExpression . '), 0) > 0')
            ->orderByDesc('remaining_total')
            ->get()
            ->map(function ($row) use ($schoolLevelLabels) {
                $schoolLevelKey = (string) ($row->school_level ?? '');

                return $this->normalizeReportSummaryRow($row, [
                    'student_id' => (int) ($row->student_id ?? 0),
                    'student_code' => (string) ($row->student_code ?? ''),
                    'student_name' => (string) ($row->student_name ?? ''),
                    'school_level' => $schoolLevelKey,
                    'school_level_label' => $schoolLevelLabels[$schoolLevelKey] ?? 'Chua cap nhat',
                    'grade' => (string) ($row->grade ?? ''),
                    'class_name' => (string) ($row->class_name ?? ''),
                    'recipient_email' => filled($row->parent_email ?? null)
                        ? (string) $row->parent_email
                        : (filled($row->student_email ?? null) ? (string) $row->student_email : null),
                ]);
            })
            ->values();

        return [
            'schoolLevelLabels' => $schoolLevelLabels,
            'gradeOptions' => $this->resolveGradeOptions($schoolLevel),
            'classOptions' => $this->resolveClassOptions($schoolLevel, $grade),
            'overview' => $overview,
            'schoolLevelBreakdown' => $schoolLevelBreakdown,
            'gradeBreakdown' => $gradeBreakdown,
            'classBreakdown' => $classBreakdown,
            'topDebtors' => $studentDebtBreakdown->take(12)->values(),
            'reminderTargets' => $studentDebtBreakdown,
            'overdueReminderTargets' => $studentDebtBreakdown
                ->filter(fn (array $row) => (int) ($row['overdue_items'] ?? 0) > 0)
                ->values(),
        ];
    }

    protected function resolveClassOptions(string $schoolLevel, string $grade): Collection
    {
        return Student::query()
            ->when($schoolLevel !== '', fn ($builder) => $builder->where('school_level', $schoolLevel))
            ->when($grade !== '', fn ($builder) => $builder->where('grade', $grade))
            ->whereNotNull('class_name')
            ->distinct()
            ->orderBy('class_name')
            ->pluck('class_name')
            ->filter()
            ->values();
    }

    protected function resolveGradeOptions(string $schoolLevel): Collection
    {
        return Student::query()
            ->when($schoolLevel !== '', fn ($builder) => $builder->where('school_level', $schoolLevel))
            ->whereNotNull('grade')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade')
            ->filter()
            ->values();
    }

    protected function buildReportBaseQuery(
        string $schoolYearId,
        string $semester,
        string $schoolLevel,
        string $grade,
        string $class
    ): QueryBuilder {
        return DB::table('student_fees')
            ->join('students', 'students.id', '=', 'student_fees.student_id')
            ->join('fee_collections', 'fee_collections.id', '=', 'student_fees.fee_collection_id')
            ->where(function ($query) {
                $query->whereNull('fee_collections.student_id')
                    ->orWhereColumn('fee_collections.student_id', 'student_fees.student_id');
            })
            ->when($schoolYearId !== '', fn ($query) => $query->where('fee_collections.school_year_id', $schoolYearId))
            ->when($semester !== '', fn ($query) => $query->where('fee_collections.semester', $semester))
            ->when($schoolLevel !== '', fn ($query) => $query->where('students.school_level', $schoolLevel))
            ->when($grade !== '', fn ($query) => $query->where('students.grade', $grade))
            ->when($class !== '', fn ($query) => $query->where('students.class_name', $class));
    }

    protected function getSemesterOptions(): Collection
    {
        return collect([
            ['value' => '', 'label' => html_entity_decode('T&#7845;t c&#7843;')],
            ['value' => '1', 'label' => $this->resolveSemesterLabel('1')],
            ['value' => '2', 'label' => $this->resolveSemesterLabel('2')],
        ])->concat(
            collect(range(1, 12))->map(fn (int $month) => [
                'value' => 'month_' . $month,
                'label' => $this->resolveSemesterLabel('month_' . $month),
            ])
        );
    }

    protected function resolveSemesterLabel(string $semester): string
    {
        return (new FeeCollection([
            'semester' => $semester,
        ]))->semester_label;
    }

    protected function buildReportNoticeFilters(array $filters): array
    {
        return Arr::where([
            'school_year' => $filters['school_year'] ?? '',
            'semester' => $filters['semester'] ?? '',
        ], fn ($value) => filled($value));
    }

    protected function remainingAmountExpression(): string
    {
        return 'CASE WHEN (student_fees.amount - student_fees.paid_amount) > 0 '
            . 'THEN (student_fees.amount - student_fees.paid_amount) ELSE 0 END';
    }

    protected function applyReportAggregateColumns(QueryBuilder $query, string $todayDate): QueryBuilder
    {
        $remainingAmountExpression = $this->remainingAmountExpression();

        return $query
            ->selectRaw('COUNT(*) as fee_items')
            ->selectRaw('COUNT(DISTINCT student_fees.student_id) as students_count')
            ->selectRaw('COALESCE(SUM(student_fees.amount), 0) as expected_total')
            ->selectRaw('COALESCE(SUM(student_fees.paid_amount), 0) as paid_total')
            ->selectRaw('COALESCE(SUM(' . $remainingAmountExpression . '), 0) as remaining_total')
            ->selectRaw(
                "SUM(CASE WHEN (student_fees.amount - student_fees.paid_amount) > 0 AND fee_collections.due_date < ? THEN 1 ELSE 0 END) as overdue_items",
                [$todayDate]
            )
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN (student_fees.amount - student_fees.paid_amount) > 0 AND fee_collections.due_date < ? THEN student_fees.student_id END) as overdue_students",
                [$todayDate]
            );
    }

    protected function normalizeReportSummaryRow($row, array $seed = []): array
    {
        $expectedTotal = (float) ($row->expected_total ?? 0);
        $paidTotal = (float) ($row->paid_total ?? 0);

        return array_merge($seed, [
            'students_count' => (int) ($row->students_count ?? 0),
            'fee_items' => (int) ($row->fee_items ?? 0),
            'expected_total' => $expectedTotal,
            'paid_total' => $paidTotal,
            'remaining_total' => (float) ($row->remaining_total ?? 0),
            'overdue_items' => (int) ($row->overdue_items ?? 0),
            'overdue_students' => (int) ($row->overdue_students ?? 0),
            'collection_rate' => $expectedTotal > 0
                ? (int) round(($paidTotal / $expectedTotal) * 100)
                : 0,
        ]);
    }
}
