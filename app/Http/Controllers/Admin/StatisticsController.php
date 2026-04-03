<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StatisticsController extends Controller
{
    protected const PAYLOAD_CACHE_MINUTES = 5;

    public function index(Request $request)
    {
        $schoolYears = Cache::remember('admin.statistics.school_years', now()->addMinutes(5), function () {
            return SchoolYear::query()
                ->orderBy('start_year', 'desc')
                ->get();
        });

        $currentYear = $request->filled('school_year')
            ? $schoolYears->firstWhere('id', (int) $request->school_year)
            : $schoolYears->firstWhere('is_active', true);

        if (!$currentYear) {
            $currentYear = $schoolYears->first();
        }

        $stats = $this->emptyStats();
        $byGrade = collect();
        $byFeeType = collect();
        $byClass = collect();
        $topDebtors = collect();
        $monthlyStats = collect();
        $bhytMonthlyStats = collect();
        $collectionTrend = collect();
        $paymentMethodStats = collect();
        $feeStatusStats = collect();

        if ($currentYear) {
            $statisticsPayload = Cache::remember(
                'admin.statistics.payload.' . $currentYear->id . '.' . app()->getLocale(),
                now()->addMinutes(self::PAYLOAD_CACHE_MINUTES),
                fn () => $this->buildStatisticsPayload($currentYear)
            );

            $stats = $statisticsPayload['stats'];
            $byGrade = $statisticsPayload['byGrade'];
            $byFeeType = $statisticsPayload['byFeeType'];
            $byClass = $statisticsPayload['byClass'];
            $topDebtors = $statisticsPayload['topDebtors'];
            $monthlyStats = $statisticsPayload['monthlyStats'];
            $bhytMonthlyStats = $statisticsPayload['bhytMonthlyStats'];
            $collectionTrend = $statisticsPayload['collectionTrend'];
            $paymentMethodStats = $statisticsPayload['paymentMethodStats'];
            $feeStatusStats = $statisticsPayload['feeStatusStats'];
        }

        return view('admin.statistics.index', compact(
            'schoolYears',
            'currentYear',
            'stats',
            'byGrade',
            'byFeeType',
            'byClass',
            'topDebtors',
            'monthlyStats',
            'bhytMonthlyStats',
            'collectionTrend',
            'paymentMethodStats',
            'feeStatusStats'
        ));
    }

    protected function buildStatisticsPayload(SchoolYear $currentYear): array
    {
        $todayDate = now()->toDateString();
        $summary = $this->buildStatisticsSummary($currentYear, $todayDate);
        $studentSnapshots = $this->buildStudentDebtSnapshots($currentYear, $todayDate);
        $studentsWithDebt = $studentSnapshots
            ->filter(fn (array $student) => $student['remaining_amount'] > 0)
            ->values();
        $fullyUnpaidStudents = $studentsWithDebt
            ->filter(fn (array $student) => $student['is_fully_unpaid'])
            ->values();
        $overdueStudents = $studentsWithDebt
            ->filter(fn (array $student) => $student['overdue_items'] > 0)
            ->values();

        $assignedStudents = (int) ($summary['assigned_students'] ?? 0);
        $studentsWithDebtCount = $studentsWithDebt->count();
        $studentsFullyUnpaidCount = $fullyUnpaidStudents->count();
        $studentsWithPartialDebtCount = $studentsWithDebtCount - $studentsFullyUnpaidCount;
        $totalExpected = (float) ($summary['total_expected'] ?? 0);
        $totalCollected = (float) ($summary['total_collected'] ?? 0);
        $totalOutstanding = (float) ($summary['total_outstanding'] ?? 0);

        $stats = [
            'total_students' => $this->totalActiveStudents(),
            'assigned_students' => $assignedStudents,
            'students_clear' => max(0, $assignedStudents - $studentsWithDebtCount),
            'students_with_debt' => $studentsWithDebtCount,
            'students_with_partial_debt' => $studentsWithPartialDebtCount,
            'students_fully_unpaid' => $studentsFullyUnpaidCount,
            'overdue_students' => $overdueStudents->count(),
            'bhyt_unpaid_students' => (int) ($summary['bhyt_unpaid_students'] ?? 0),
            'total_fee_items' => (int) ($summary['total_fee_items'] ?? 0),
            'paid_fee_items' => (int) ($summary['paid_fee_items'] ?? 0),
            'partial_fee_items' => (int) ($summary['partial_fee_items'] ?? 0),
            'unpaid_fee_items' => (int) ($summary['unpaid_fee_items'] ?? 0),
            'overdue_fee_items' => (int) ($summary['overdue_fee_items'] ?? 0),
            'total_expected' => $totalExpected,
            'total_collected' => $totalCollected,
            'total_outstanding' => $totalOutstanding,
            'overdue_amount' => (float) ($summary['overdue_amount'] ?? 0),
            'bhyt_unpaid_amount' => (float) ($summary['bhyt_unpaid_amount'] ?? 0),
            'progress_percent' => $totalExpected > 0
                ? round(($totalCollected / $totalExpected) * 100, 1)
                : 0,
            'average_expected_per_student' => $assignedStudents > 0
                ? round($totalExpected / $assignedStudents, 0)
                : 0,
            'average_collected_per_student' => $assignedStudents > 0
                ? round($totalCollected / $assignedStudents, 0)
                : 0,
            'average_outstanding_per_debt_student' => $studentsWithDebtCount > 0
                ? round($totalOutstanding / $studentsWithDebtCount, 0)
                : 0,
        ];

        return [
            'stats' => $stats,
            'byGrade' => $this->buildGradeStats($currentYear, $todayDate),
            'byFeeType' => $this->buildFeeTypeStats($currentYear, $todayDate),
            'byClass' => $this->buildClassStats($currentYear, $todayDate),
            'topDebtors' => $this->buildTopDebtors($studentSnapshots),
            'monthlyStats' => $this->buildMonthlyStats($currentYear, $todayDate),
            'bhytMonthlyStats' => $this->buildMonthlyStats($currentYear, $todayDate, $this->resolveHealthInsuranceFeeTypeIds()),
            'collectionTrend' => $this->buildCollectionTrend($currentYear),
            'paymentMethodStats' => $this->buildPaymentMethodStats($currentYear),
            'feeStatusStats' => collect([
                [
                    'key' => 'paid',
                    'label' => 'Đã hoàn tất',
                    'count' => (int) ($summary['paid_fee_items'] ?? 0),
                    'amount' => (float) ($summary['paid_amount_total'] ?? 0),
                ],
                [
                    'key' => 'partial',
                    'label' => 'Đóng một phần',
                    'count' => (int) ($summary['partial_fee_items'] ?? 0),
                    'amount' => (float) ($summary['partial_amount_total'] ?? 0),
                ],
                [
                    'key' => 'unpaid',
                    'label' => 'Chưa đóng',
                    'count' => (int) ($summary['unpaid_fee_items'] ?? 0),
                    'amount' => (float) ($summary['unpaid_amount_total'] ?? 0),
                ],
            ]),
        ];
    }

    protected function buildStatisticsSummary(SchoolYear $currentYear, string $todayDate): array
    {
        $remainingExpression = $this->statisticsRemainingExpression();

        $summaryRow = $this->makeStatisticsFeeBaseQuery($currentYear)
            ->selectRaw('COUNT(*) as total_fee_items')
            ->selectRaw('COUNT(DISTINCT student_fees.student_id) as assigned_students')
            ->selectRaw('COALESCE(SUM(student_fees.amount), 0) as total_expected')
            ->selectRaw('COALESCE(SUM(student_fees.paid_amount), 0) as total_collected')
            ->selectRaw("COALESCE(SUM({$remainingExpression}), 0) as total_outstanding")
            ->selectRaw("SUM(CASE WHEN {$remainingExpression} <= 0 THEN 1 ELSE 0 END) as paid_fee_items")
            ->selectRaw("SUM(CASE WHEN student_fees.paid_amount > 0 AND {$remainingExpression} > 0 THEN 1 ELSE 0 END) as partial_fee_items")
            ->selectRaw("SUM(CASE WHEN student_fees.paid_amount <= 0 AND {$remainingExpression} > 0 THEN 1 ELSE 0 END) as unpaid_fee_items")
            ->selectRaw(
                "SUM(CASE WHEN {$remainingExpression} > 0 AND fee_collections.due_date < ? THEN 1 ELSE 0 END) as overdue_fee_items",
                [$todayDate]
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN {$remainingExpression} > 0 AND fee_collections.due_date < ? THEN {$remainingExpression} ELSE 0 END), 0) as overdue_amount",
                [$todayDate]
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN {$remainingExpression} <= 0 THEN student_fees.amount ELSE 0 END), 0) as paid_amount_total"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN student_fees.paid_amount > 0 AND {$remainingExpression} > 0 THEN {$remainingExpression} ELSE 0 END), 0) as partial_amount_total"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN student_fees.paid_amount <= 0 AND {$remainingExpression} > 0 THEN {$remainingExpression} ELSE 0 END), 0) as unpaid_amount_total"
            )
            ->first();

        $healthInsuranceFeeTypeIds = $this->resolveHealthInsuranceFeeTypeIds();
        $bhytRow = $healthInsuranceFeeTypeIds === []
            ? (object) ['bhyt_unpaid_students' => 0, 'bhyt_unpaid_amount' => 0]
            : $this->makeStatisticsFeeBaseQuery($currentYear)
                ->whereIn('fee_collections.fee_type_id', $healthInsuranceFeeTypeIds)
                ->selectRaw(
                    "COUNT(DISTINCT CASE WHEN {$remainingExpression} > 0 THEN student_fees.student_id END) as bhyt_unpaid_students"
                )
                ->selectRaw(
                    "COALESCE(SUM(CASE WHEN {$remainingExpression} > 0 THEN {$remainingExpression} ELSE 0 END), 0) as bhyt_unpaid_amount"
                )
                ->first();

        return [
            'assigned_students' => (int) ($summaryRow->assigned_students ?? 0),
            'total_fee_items' => (int) ($summaryRow->total_fee_items ?? 0),
            'paid_fee_items' => (int) ($summaryRow->paid_fee_items ?? 0),
            'partial_fee_items' => (int) ($summaryRow->partial_fee_items ?? 0),
            'unpaid_fee_items' => (int) ($summaryRow->unpaid_fee_items ?? 0),
            'overdue_fee_items' => (int) ($summaryRow->overdue_fee_items ?? 0),
            'total_expected' => (float) ($summaryRow->total_expected ?? 0),
            'total_collected' => (float) ($summaryRow->total_collected ?? 0),
            'total_outstanding' => (float) ($summaryRow->total_outstanding ?? 0),
            'overdue_amount' => (float) ($summaryRow->overdue_amount ?? 0),
            'paid_amount_total' => (float) ($summaryRow->paid_amount_total ?? 0),
            'partial_amount_total' => (float) ($summaryRow->partial_amount_total ?? 0),
            'unpaid_amount_total' => (float) ($summaryRow->unpaid_amount_total ?? 0),
            'bhyt_unpaid_students' => (int) ($bhytRow->bhyt_unpaid_students ?? 0),
            'bhyt_unpaid_amount' => (float) ($bhytRow->bhyt_unpaid_amount ?? 0),
        ];
    }

    protected function buildStudentDebtSnapshots(SchoolYear $currentYear, string $todayDate): Collection
    {
        $remainingExpression = $this->statisticsRemainingExpression();

        return $this->makeStatisticsFeeBaseQuery($currentYear)
            ->selectRaw('student_fees.student_id as id')
            ->selectRaw('students.student_code')
            ->selectRaw('students.fullname')
            ->selectRaw('students.class_name')
            ->selectRaw('students.grade')
            ->selectRaw('COUNT(*) as fee_items')
            ->selectRaw("SUM(CASE WHEN student_fees.paid_amount <= 0 AND {$remainingExpression} > 0 THEN 1 ELSE 0 END) as unpaid_items")
            ->selectRaw("SUM(CASE WHEN student_fees.paid_amount > 0 AND {$remainingExpression} > 0 THEN 1 ELSE 0 END) as partial_items")
            ->selectRaw('COALESCE(SUM(student_fees.amount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(student_fees.paid_amount), 0) as paid_amount')
            ->selectRaw("COALESCE(SUM({$remainingExpression}), 0) as remaining_amount")
            ->selectRaw(
                "SUM(CASE WHEN {$remainingExpression} > 0 AND fee_collections.due_date < ? THEN 1 ELSE 0 END) as overdue_items",
                [$todayDate]
            )
            ->selectRaw(
                "MIN(CASE WHEN {$remainingExpression} > 0 AND fee_collections.due_date IS NOT NULL THEN fee_collections.due_date ELSE NULL END) as next_due_date"
            )
            ->groupBy(
                'student_fees.student_id',
                'students.student_code',
                'students.fullname',
                'students.class_name',
                'students.grade'
            )
            ->get()
            ->map(function ($row) {
                $totalAmount = (float) ($row->total_amount ?? 0);
                $paidAmount = (float) ($row->paid_amount ?? 0);
                $remainingAmount = (float) ($row->remaining_amount ?? 0);

                return [
                    'id' => (int) ($row->id ?? 0),
                    'student_code' => (string) ($row->student_code ?? 'N/A'),
                    'fullname' => (string) ($row->fullname ?? 'Chưa có tên'),
                    'class_name' => filled($row->class_name ?? null) ? (string) $row->class_name : 'Chưa phân lớp',
                    'grade' => filled($row->grade ?? null) ? (string) $row->grade : null,
                    'fee_items' => (int) ($row->fee_items ?? 0),
                    'unpaid_items' => (int) ($row->unpaid_items ?? 0),
                    'partial_items' => (int) ($row->partial_items ?? 0),
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'remaining_amount' => $remainingAmount,
                    'overdue_items' => (int) ($row->overdue_items ?? 0),
                    'latest_due_timestamp' => filled($row->next_due_date) ? strtotime((string) $row->next_due_date) : 0,
                    'is_fully_unpaid' => $totalAmount > 0 && $paidAmount <= 0 && $remainingAmount >= $totalAmount,
                    'progress_percent' => $totalAmount > 0 ? round(($paidAmount / $totalAmount) * 100, 1) : 0,
                ];
            })
            ->filter(fn (array $student) => $student['fee_items'] > 0)
            ->values();
    }

    protected function buildGradeStats(SchoolYear $currentYear, string $todayDate): Collection
    {
        return $this->applyStatisticsAggregateColumns(
            $this->makeStatisticsFeeBaseQuery($currentYear)
                ->whereNotNull('students.grade')
                ->where('students.grade', '<>', ''),
            $todayDate
        )
            ->addSelect('students.grade')
            ->groupBy('students.grade')
            ->orderBy('students.grade')
            ->get()
            ->map(function ($row) {
                $grade = trim((string) ($row->grade ?? ''));

                return $this->normalizeStatisticsBreakdownRow($row, [
                    'label' => 'Khối ' . $grade,
                ]);
            })
            ->values();
    }

    protected function buildFeeTypeStats(SchoolYear $currentYear, string $todayDate): Collection
    {
        return $this->applyStatisticsAggregateColumns(
            $this->makeStatisticsFeeBaseQuery($currentYear)
                ->leftJoin('fee_types', 'fee_types.id', '=', 'fee_collections.fee_type_id')
                ->whereNotNull('fee_collections.fee_type_id'),
            $todayDate
        )
            ->addSelect('fee_collections.fee_type_id')
            ->selectRaw('COALESCE(fee_types.name, \'Khoản thu\') as fee_type_name')
            ->groupBy('fee_collections.fee_type_id', 'fee_types.name')
            ->get()
            ->map(function ($row) {
                return $this->normalizeStatisticsBreakdownRow($row, [
                    'label' => (string) ($row->fee_type_name ?? 'Khoản thu'),
                ]);
            })
            ->filter(fn (array $item) => $item['count'] > 0)
            ->sortByDesc('outstanding')
            ->values();
    }

    protected function buildClassStats(SchoolYear $currentYear, string $todayDate): Collection
    {
        return $this->applyStatisticsAggregateColumns(
            $this->makeStatisticsFeeBaseQuery($currentYear),
            $todayDate
        )
            ->addSelect('students.class_name')
            ->groupBy('students.class_name')
            ->get()
            ->map(function ($row) {
                $label = filled($row->class_name ?? null)
                    ? (string) $row->class_name
                    : 'Chưa phân lớp';

                return $this->normalizeStatisticsBreakdownRow($row, [
                    'label' => $label,
                ], 'fee_count');
            })
            ->sortByDesc('outstanding')
            ->values();
    }

    protected function buildTopDebtors(Collection $studentSnapshots): Collection
    {
        return $studentSnapshots
            ->filter(fn (array $student) => $student['remaining_amount'] > 0)
            ->sort(function (array $left, array $right) {
                if ($left['overdue_items'] !== $right['overdue_items']) {
                    return $right['overdue_items'] <=> $left['overdue_items'];
                }

                if ($left['remaining_amount'] !== $right['remaining_amount']) {
                    return $right['remaining_amount'] <=> $left['remaining_amount'];
                }

                return strcmp($left['fullname'], $right['fullname']);
            })
            ->take(10)
            ->values();
    }

    protected function buildMonthlyStats(
        SchoolYear $currentYear,
        string $todayDate,
        ?array $feeTypeIds = null
    ): Collection {
        $remainingExpression = $this->statisticsRemainingExpression();

        $query = $this->makeStatisticsFeeBaseQuery($currentYear)
            ->whereNotNull('fee_collections.due_date')
            ->when(
                is_array($feeTypeIds),
                fn ($builder) => $feeTypeIds === []
                    ? $builder->whereRaw('1 = 0')
                    : $builder->whereIn('fee_collections.fee_type_id', $feeTypeIds)
            );

        return $query
            ->selectRaw("DATE_FORMAT(fee_collections.due_date, '%Y-%m') as month_key")
            ->selectRaw('COUNT(*) as fee_count')
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN {$remainingExpression} > 0 THEN student_fees.student_id END) as unpaid_students"
            )
            ->selectRaw(
                "SUM(CASE WHEN {$remainingExpression} > 0 AND fee_collections.due_date < ? THEN 1 ELSE 0 END) as overdue_items",
                [$todayDate]
            )
            ->selectRaw('COALESCE(SUM(student_fees.amount), 0) as expected_total')
            ->selectRaw('COALESCE(SUM(student_fees.paid_amount), 0) as collected_total')
            ->selectRaw("COALESCE(SUM({$remainingExpression}), 0) as outstanding_total")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get()
            ->map(fn ($row) => $this->normalizeStatisticsMonthlyRow($row))
            ->values();
    }

    protected function buildCollectionTrend(SchoolYear $currentYear): Collection
    {
        return $this->makeStatisticsPaymentBaseQuery($currentYear)
            ->selectRaw("DATE_FORMAT(COALESCE(payments.paid_at, payments.created_at), '%Y-%m') as month_key")
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(payments.amount), 0) as total_amount')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN payments.payment_method = 'cash' THEN payments.amount ELSE 0 END), 0) as cash_amount"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN payments.payment_method = 'payos' THEN payments.amount ELSE 0 END), 0) as payos_amount"
            )
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get()
            ->map(function ($row) {
                $monthKey = (string) ($row->month_key ?? '');

                return [
                    'month' => $monthKey,
                    'label' => $this->formatStatisticsMonthLabel($monthKey),
                    'count' => (int) ($row->payment_count ?? 0),
                    'amount' => (float) ($row->total_amount ?? 0),
                    'cash_amount' => (float) ($row->cash_amount ?? 0),
                    'payos_amount' => (float) ($row->payos_amount ?? 0),
                ];
            })
            ->values();
    }

    protected function buildPaymentMethodStats(SchoolYear $currentYear): Collection
    {
        $rows = $this->makeStatisticsPaymentBaseQuery($currentYear)
            ->whereNotNull('payments.payment_method')
            ->where('payments.payment_method', '<>', '')
            ->select('payments.payment_method')
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(payments.amount), 0) as total_amount')
            ->groupBy('payments.payment_method')
            ->get();

        $totalAmount = (float) $rows->sum(fn ($row) => (float) ($row->total_amount ?? 0));

        return $rows
            ->map(function ($row) use ($totalAmount) {
                $amount = (float) ($row->total_amount ?? 0);
                $method = (string) ($row->payment_method ?? '');

                return [
                    'key' => $method,
                    'label' => $this->formatPaymentMethodLabel($method),
                    'count' => (int) ($row->payment_count ?? 0),
                    'amount' => $amount,
                    'percent' => $totalAmount > 0 ? round(($amount / $totalAmount) * 100, 1) : 0,
                ];
            })
            ->filter(fn (array $item) => $item['count'] > 0 || $item['amount'] > 0)
            ->values();
    }

    protected function applyStatisticsAggregateColumns($query, string $todayDate)
    {
        $remainingExpression = $this->statisticsRemainingExpression();

        return $query
            ->selectRaw('COUNT(*) as fee_count')
            ->selectRaw('COUNT(DISTINCT student_fees.student_id) as student_count')
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN {$remainingExpression} > 0 THEN student_fees.student_id END) as debt_students"
            )
            ->selectRaw('COALESCE(SUM(student_fees.amount), 0) as expected_total')
            ->selectRaw('COALESCE(SUM(student_fees.paid_amount), 0) as collected_total')
            ->selectRaw("COALESCE(SUM({$remainingExpression}), 0) as outstanding_total")
            ->selectRaw(
                "SUM(CASE WHEN {$remainingExpression} > 0 AND fee_collections.due_date < ? THEN 1 ELSE 0 END) as overdue_items",
                [$todayDate]
            );
    }

    protected function normalizeStatisticsBreakdownRow($row, array $seed = [], string $countKey = 'count'): array
    {
        $expected = (float) ($row->expected_total ?? 0);
        $collected = (float) ($row->collected_total ?? 0);

        return array_merge($seed, [
            'student_count' => (int) ($row->student_count ?? 0),
            $countKey => (int) ($row->fee_count ?? 0),
            'debt_students' => (int) ($row->debt_students ?? 0),
            'overdue_items' => (int) ($row->overdue_items ?? 0),
            'expected' => $expected,
            'collected' => $collected,
            'outstanding' => (float) ($row->outstanding_total ?? 0),
            'percent' => $expected > 0 ? round(($collected / $expected) * 100, 1) : 0,
        ]);
    }

    protected function normalizeStatisticsMonthlyRow($row): array
    {
        $monthKey = (string) ($row->month_key ?? '');
        $expected = (float) ($row->expected_total ?? 0);
        $collected = (float) ($row->collected_total ?? 0);

        return [
            'month' => $monthKey,
            'label' => $this->formatStatisticsMonthLabel($monthKey),
            'fee_count' => (int) ($row->fee_count ?? 0),
            'unpaid_students' => (int) ($row->unpaid_students ?? 0),
            'overdue_items' => (int) ($row->overdue_items ?? 0),
            'expected' => $expected,
            'collected' => $collected,
            'outstanding' => (float) ($row->outstanding_total ?? 0),
            'percent' => $expected > 0 ? round(($collected / $expected) * 100, 1) : 0,
        ];
    }

    protected function makeStatisticsFeeBaseQuery(SchoolYear $currentYear)
    {
        return DB::table('student_fees')
            ->join('students', 'students.id', '=', 'student_fees.student_id')
            ->join('fee_collections', 'fee_collections.id', '=', 'student_fees.fee_collection_id')
            ->where('fee_collections.school_year_id', $currentYear->id)
            ->where(function ($query) {
                $query->whereNull('fee_collections.student_id')
                    ->orWhereColumn('fee_collections.student_id', 'student_fees.student_id');
            });
    }

    protected function makeStatisticsPaymentBaseQuery(SchoolYear $currentYear)
    {
        return DB::table('payments')
            ->join('student_fees', 'student_fees.id', '=', 'payments.student_fee_id')
            ->join('fee_collections', 'fee_collections.id', '=', 'student_fees.fee_collection_id')
            ->where('payments.status', 'completed')
            ->where('fee_collections.school_year_id', $currentYear->id)
            ->where(function ($query) {
                $query->whereNull('fee_collections.student_id')
                    ->orWhereColumn('fee_collections.student_id', 'student_fees.student_id');
            });
    }

    protected function resolveHealthInsuranceFeeTypeIds(): array
    {
        return Cache::remember('admin.statistics.health_insurance_fee_type_ids', now()->addMinutes(5), function () {
            return FeeType::query()
                ->select(['id', 'name'])
                ->get()
                ->filter(fn (FeeType $feeType) => $this->isHealthInsuranceFee($feeType))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        });
    }

    protected function totalActiveStudents(): int
    {
        return (int) Cache::remember('admin.statistics.total_active_students', now()->addMinutes(5), function () {
            return Student::query()
                ->where('status', true)
                ->count();
        });
    }

    protected function formatStatisticsMonthLabel(string $monthKey): string
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $monthKey)) {
            return $monthKey;
        }

        return 'Tháng ' . Carbon::createFromFormat('Y-m', $monthKey)->format('n/Y');
    }

    protected function formatPaymentMethodLabel(string $method): string
    {
        return match ($method) {
            'cash' => 'Tiền mặt',
            'payos' => 'PayOS',
            default => (string) Str::of($method)->replace('_', ' ')->title(),
        };
    }

    protected function statisticsRemainingExpression(): string
    {
        return 'GREATEST(student_fees.amount - student_fees.paid_amount, 0)';
    }

    protected function emptyStats(): array
    {
        return [
            'total_students' => 0,
            'assigned_students' => 0,
            'students_clear' => 0,
            'students_with_debt' => 0,
            'students_with_partial_debt' => 0,
            'students_fully_unpaid' => 0,
            'overdue_students' => 0,
            'bhyt_unpaid_students' => 0,
            'total_fee_items' => 0,
            'paid_fee_items' => 0,
            'partial_fee_items' => 0,
            'unpaid_fee_items' => 0,
            'overdue_fee_items' => 0,
            'total_expected' => 0,
            'total_collected' => 0,
            'total_outstanding' => 0,
            'overdue_amount' => 0,
            'bhyt_unpaid_amount' => 0,
            'progress_percent' => 0,
            'average_expected_per_student' => 0,
            'average_collected_per_student' => 0,
            'average_outstanding_per_debt_student' => 0,
        ];
    }

    protected function isHealthInsuranceFee($feeType): bool
    {
        $normalized = (string) Str::of((string) ($feeType->name ?? ''))
            ->ascii()
            ->lower()
            ->replace(' ', '')
            ->replace('-', '');

        return str_contains($normalized, 'bhyt')
            || str_contains($normalized, 'baohiemyte');
    }
}
