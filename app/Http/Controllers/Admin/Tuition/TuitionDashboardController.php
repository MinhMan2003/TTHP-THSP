<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Admin\Concerns\AuthorizesInternalUserAbilities;
use App\Http\Controllers\Controller;
use App\Models\FeeCollection;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\TuitionPayment;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TuitionDashboardController extends Controller
{
    use AuthorizesInternalUserAbilities;

    private const SNAPSHOT_CACHE_MINUTES = 5;

    public function index()
    {
        $this->requireInternalUserAbility('canViewTuitionDashboard');

        $currentYear = $this->resolveCurrentSchoolYear();
        $snapshot = $this->buildDashboardSnapshot($currentYear);

        return view('admin.tuition.dashboard.index', [
            'stats' => $snapshot['stats'],
            'currentYear' => $currentYear,
            'recentPayments' => $snapshot['recentPayments'],
            'pendingCount' => $snapshot['pendingCount'],
            'reminderStudents' => $snapshot['reminderStudents'],
        ]);
    }

    private function resolveCurrentSchoolYear(): ?SchoolYear
    {
        return Cache::remember('tuition.dashboard.active_school_year', now()->addMinutes(5), function () {
            return SchoolYear::where('is_active', true)->first() ?? SchoolYear::latest('start_year')->first();
        });
    }

    private function buildDashboardSnapshot(?SchoolYear $currentYear): array
    {
        $yearCacheKey = $currentYear?->id ?? 'none';

        return Cache::remember("tuition.dashboard.snapshot.{$yearCacheKey}", now()->addMinutes(self::SNAPSHOT_CACHE_MINUTES), function () use ($currentYear) {
            $studentDebtSnapshots = $this->buildStudentDebtSnapshots($currentYear);
            $recentPayments = $this->loadRecentPayments();
            $pendingCount = $this->loadPendingPaymentCount();

            return [
                'stats' => $this->getStatistics($currentYear, $pendingCount, $studentDebtSnapshots),
                'recentPayments' => $recentPayments,
                'pendingCount' => $pendingCount,
                'reminderStudents' => $this->buildReminderStudents($studentDebtSnapshots),
            ];
        });
    }

    private function getStatistics(?SchoolYear $currentYear, int $pendingCount = 0, ?Collection $studentDebtSnapshots = null): array
    {
        $studentDebtSnapshots ??= collect();
        $studentsWithDebt = $studentDebtSnapshots->filter(fn (array $student) => $student['remaining_amount'] > 0);
        $fullyUnpaidStudents = $studentsWithDebt->filter(fn (array $student) => $student['is_fully_unpaid']);
        $totalExpected = (float) $studentDebtSnapshots->sum('total_amount');
        $totalCollected = (float) $studentDebtSnapshots->sum('paid_amount');

        return [
            'total_students' => Student::where('status', true)->count(),
            'total_fee_collections' => $currentYear ? FeeCollection::where('school_year_id', $currentYear->id)->count() : 0,
            'total_expected' => $totalExpected,
            'total_collected' => $totalCollected,
            'unpaid_count' => $studentsWithDebt->count(),
            'full_unpaid_student_count' => $fullyUnpaidStudents->count(),
            'partial_student_count' => $studentsWithDebt->count() - $fullyUnpaidStudents->count(),
            'pending_count' => $pendingCount,
        ];
    }

    private function loadRecentPayments(): Collection
    {
        return TuitionPayment::query()
            ->leftJoin('student_fees', 'student_fees.id', '=', 'payments.student_fee_id')
            ->leftJoin('students', 'students.id', '=', 'student_fees.student_id')
            ->leftJoin('fee_collections', 'fee_collections.id', '=', 'student_fees.fee_collection_id')
            ->leftJoin('fee_types', 'fee_types.id', '=', 'fee_collections.fee_type_id')
            ->select([
                'payments.id',
                'payments.payment_method',
                'payments.transaction_id',
                'payments.amount',
                'payments.status',
                'payments.payment_data',
                'payments.refunded_at',
                'payments.note',
                'payments.created_at',
            ])
            ->selectRaw('students.fullname as student_fullname')
            ->selectRaw('fee_types.name as fee_type_name')
            ->latest('payments.created_at')
            ->limit(10)
            ->get();
    }

    private function loadPendingPaymentCount(): int
    {
        return TuitionPayment::query()
            ->where('status', 'pending')
            ->count();
    }

    private function buildStudentDebtSnapshots(?SchoolYear $currentYear): Collection
    {
        $today = now()->toDateString();

        return $this->dashboardFeeBaseQuery($currentYear)
            ->join('students', 'students.id', '=', 'student_fees.student_id')
            ->where('students.status', true)
            ->selectRaw('student_fees.student_id as id')
            ->selectRaw('students.student_code')
            ->selectRaw('students.fullname')
            ->selectRaw('students.class_name')
            ->selectRaw('COUNT(*) as fee_items')
            ->selectRaw("SUM(CASE WHEN student_fees.status = 'paid' THEN 1 ELSE 0 END) as paid_items")
            ->selectRaw("SUM(CASE WHEN student_fees.status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_items")
            ->selectRaw("SUM(CASE WHEN student_fees.status = 'partial' THEN 1 ELSE 0 END) as partial_items")
            ->selectRaw('COALESCE(SUM(student_fees.amount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(student_fees.paid_amount), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(CASE
                WHEN student_fees.amount - student_fees.paid_amount > 0 THEN student_fees.amount - student_fees.paid_amount
                ELSE 0
            END), 0) as remaining_amount')
            ->selectRaw(
                "SUM(CASE WHEN (student_fees.amount - student_fees.paid_amount) > 0 AND fee_collections.due_date < ? THEN 1 ELSE 0 END) as overdue_items",
                [$today]
            )
            ->selectRaw(
                "MIN(CASE WHEN (student_fees.amount - student_fees.paid_amount) > 0 AND fee_collections.due_date IS NOT NULL THEN fee_collections.due_date ELSE NULL END) as latest_due_date"
            )
            ->groupBy('student_fees.student_id', 'students.student_code', 'students.fullname', 'students.class_name')
            ->get()
            ->map(function ($row) {
                $totalAmount = (float) ($row->total_amount ?? 0);
                $paidAmount = (float) ($row->paid_amount ?? 0);
                $remainingAmount = (float) ($row->remaining_amount ?? 0);

                return [
                    'id' => (int) $row->id,
                    'student_code' => (string) ($row->student_code ?? ''),
                    'fullname' => (string) ($row->fullname ?? ''),
                    'class_name' => (string) ($row->class_name ?? ''),
                    'fee_items' => (int) ($row->fee_items ?? 0),
                    'paid_items' => (int) ($row->paid_items ?? 0),
                    'unpaid_items' => (int) ($row->unpaid_items ?? 0),
                    'partial_items' => (int) ($row->partial_items ?? 0),
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'remaining_amount' => $remainingAmount,
                    'overdue_items' => (int) ($row->overdue_items ?? 0),
                    'latest_due_timestamp' => filled($row->latest_due_date) ? strtotime((string) $row->latest_due_date) : 0,
                    'is_fully_unpaid' => $totalAmount > 0 && $paidAmount <= 0 && $remainingAmount >= $totalAmount,
                ];
            })
            ->values();
    }

    private function buildReminderStudents(Collection $studentDebtSnapshots): Collection
    {
        return $studentDebtSnapshots
            ->filter(fn (array $student) => $student['remaining_amount'] > 0)
            ->sort(function (array $left, array $right) {
                if ($left['is_fully_unpaid'] !== $right['is_fully_unpaid']) {
                    return $left['is_fully_unpaid'] ? -1 : 1;
                }

                if ($left['overdue_items'] !== $right['overdue_items']) {
                    return $right['overdue_items'] <=> $left['overdue_items'];
                }

                if ($left['remaining_amount'] !== $right['remaining_amount']) {
                    return $right['remaining_amount'] <=> $left['remaining_amount'];
                }

                return $left['latest_due_timestamp'] <=> $right['latest_due_timestamp'];
            })
            ->take(8)
            ->values();
    }

    private function dashboardFeeBaseQuery(?SchoolYear $currentYear): QueryBuilder
    {
        return DB::table('student_fees')
            ->join('fee_collections', 'fee_collections.id', '=', 'student_fees.fee_collection_id')
            ->where(function ($query) {
                $query->whereNull('fee_collections.student_id')
                    ->orWhereColumn('fee_collections.student_id', 'student_fees.student_id');
            })
            ->when($currentYear, function ($query) use ($currentYear) {
                $query->where('fee_collections.school_year_id', $currentYear->id);
            });
    }
}
