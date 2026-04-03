<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesInternalUserAbilities;
use App\Http\Controllers\Admin\Concerns\LogsAdminAudit;
use App\Http\Controllers\Controller;
use App\Jobs\SendFeeNoticeEmailJob;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\FeeType;
use App\Models\FeeCollection;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\PaymentReceipt;
use App\Services\FeeNoticeDispatchService;
use App\Services\FeeNoticePdfService;
use App\Services\PaymentTransferContentService;
use App\Services\PaymentReceiptEmailService;
use App\Services\PayOSService;
use App\Services\StudentFeeAdjustmentService;
use App\Services\StudentFeeBalanceService;
use App\Services\StudentFeeCreditTransferService;
use App\Services\TuitionPaymentRefundService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;

class AdminTuitionController extends Controller
{
    use AuthorizesInternalUserAbilities;
    use LogsAdminAudit;

    protected const FEE_COLLECTIONS_OVERVIEW_CACHE_MINUTES = 5;
    protected const PAYMENTS_RAW_COUNT_CACHE_MINUTES = 2;
    protected const RECEIPTS_RAW_COUNT_CACHE_MINUTES = 2;
    protected const STUDENT_FEE_PAYOS_SYNC_LIMIT = 5;
    protected const STUDENT_FEE_PAYOS_SYNC_COOLDOWN_MINUTES = 10;

    protected $payOSService;
    protected FeeNoticePdfService $feeNoticePdfService;
    protected StudentFeeAdjustmentService $studentFeeAdjustmentService;
    protected StudentFeeBalanceService $studentFeeBalanceService;
    protected StudentFeeCreditTransferService $studentFeeCreditTransferService;
    protected TuitionPaymentRefundService $tuitionPaymentRefundService;
    protected FeeNoticeDispatchService $feeNoticeDispatchService;
    protected PaymentReceiptEmailService $paymentReceiptEmailService;
    protected PaymentTransferContentService $paymentTransferContentService;

    public function __construct(
        PayOSService $payOSService,
        FeeNoticePdfService $feeNoticePdfService,
        StudentFeeAdjustmentService $studentFeeAdjustmentService,
        StudentFeeBalanceService $studentFeeBalanceService,
        StudentFeeCreditTransferService $studentFeeCreditTransferService,
        TuitionPaymentRefundService $tuitionPaymentRefundService,
        FeeNoticeDispatchService $feeNoticeDispatchService,
        PaymentReceiptEmailService $paymentReceiptEmailService,
        PaymentTransferContentService $paymentTransferContentService
    )
    {
        $this->payOSService = $payOSService;
        $this->feeNoticePdfService = $feeNoticePdfService;
        $this->studentFeeAdjustmentService = $studentFeeAdjustmentService;
        $this->studentFeeBalanceService = $studentFeeBalanceService;
        $this->studentFeeCreditTransferService = $studentFeeCreditTransferService;
        $this->tuitionPaymentRefundService = $tuitionPaymentRefundService;
        $this->feeNoticeDispatchService = $feeNoticeDispatchService;
        $this->paymentReceiptEmailService = $paymentReceiptEmailService;
        $this->paymentTransferContentService = $paymentTransferContentService;
    }

    /**
     * Fee Collections Management
     */
    public function feeCollectionsIndex(Request $request)
    {
        $this->requireInternalUserAbility('canManageFeeCollections');

        $schoolYearId = trim((string) $request->get('school_year', ''));
        $search = trim((string) $request->get('search', ''));

        $activeStudentScopeTotals = $this->getActiveStudentScopeTotals();
        $activeStudentTotal = (int) ($activeStudentScopeTotals['total'] ?? 0);
        $activeStudentsByGrade = collect($activeStudentScopeTotals['by_grade'] ?? []);
        $overview = Cache::remember(
            'admin.tuition.fee-collections.overview.' . md5(json_encode([
                'school_year' => $schoolYearId,
                'search' => $search,
                'active_student_total' => $activeStudentTotal,
                'active_students_by_grade' => $activeStudentsByGrade->all(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            now()->addMinutes(self::FEE_COLLECTIONS_OVERVIEW_CACHE_MINUTES),
            function () use ($schoolYearId, $search, $activeStudentTotal) {
                $overviewQuery = FeeCollection::query()
                    ->select([
                        'fee_collections.id',
                        'fee_collections.is_active',
                        'fee_collections.student_id',
                        'fee_collections.grade',
                        'fee_collections.due_date',
                    ]);

                $this->applyFeeCollectionFilters($overviewQuery, $schoolYearId, $search);

                return $this->buildFeeCollectionsOverview($overviewQuery, $activeStudentTotal);
            }
        );

        $query = FeeCollection::query()
            ->select([
                'fee_collections.id',
                'fee_collections.name',
                'fee_collections.school_year_id',
                'fee_collections.fee_type_id',
                'fee_collections.grade',
                'fee_collections.semester',
                'fee_collections.student_id',
                'fee_collections.due_date',
                'fee_collections.amount',
                'fee_collections.is_active',
                'fee_collections.created_at',
                'fee_collections.updated_at',
            ])
            ->leftJoin('school_years as sort_school_years', 'sort_school_years.id', '=', 'fee_collections.school_year_id')
            ->with([
                'schoolYear:id,name,start_year,end_year',
                'feeType:id,name,description,amount,is_active',
                'student:id,student_code,fullname,class_name,grade,status',
            ])
            ->withCount([
                'studentFees',
                'studentFees as paid_students_count' => fn ($query) => $query->where('status', 'paid'),
                'studentFees as partial_students_count' => fn ($query) => $query->where('status', 'partial'),
                'studentFees as unpaid_students_count' => fn ($query) => $query->where('status', 'unpaid'),
            ])
            ->withSum('studentFees as assigned_amount_total', 'amount')
            ->withSum('studentFees as collected_amount_total', 'paid_amount');

        $this->applyFeeCollectionFilters($query, $schoolYearId, $search);

        $feeCollections = $query
            ->orderByDesc('sort_school_years.start_year')
            ->orderByDesc('fee_collections.is_active')
            ->orderBy('fee_collections.due_date')
            ->orderBy('fee_collections.id')
            ->simplePaginate(15)
            ->withQueryString();

        $this->appendFeeCollectionMetrics(
            $feeCollections->getCollection(),
            $activeStudentTotal,
            $activeStudentsByGrade,
            now()->startOfDay()
        );

        $schoolYears = SchoolYear::orderBy('start_year', 'desc')
            ->get(['id', 'name', 'start_year', 'end_year', 'is_active']);
        $feeTypes = FeeType::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'amount', 'is_active']);
        $feeTypeOptions = $feeTypes
            ->concat($feeCollections->getCollection()->pluck('feeType'))
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
        $gradeOptions = $this->getStudentGradeOptions();
        $selectedStudentOption = $this->findFeeCollectionStudentOption(
            in_array(old('_fee_collection_form'), ['create_single', 'edit'], true)
                ? (int) old('student_id')
                : null
        );

        return view('admin.tuition.fee-collections.index', compact(
            'feeCollections',
            'schoolYears',
            'feeTypes',
            'feeTypeOptions',
            'overview',
            'gradeOptions',
            'search',
            'selectedStudentOption'
        ));
    }

    public function feeCollectionStudentSuggestions(Request $request)
    {
        $this->requireInternalUserAbility('canManageFeeCollections');

        $keyword = trim((string) $request->get('q', ''));

        if (mb_strlen($keyword, 'UTF-8') < 2) {
            return response()->json([]);
        }

        $suggestions = Cache::remember(
            'admin.tuition.fee-collections.student-suggestions.' . md5(mb_strtolower($keyword, 'UTF-8')),
            now()->addSeconds(20),
            function () use ($keyword) {
                return Student::query()
                    ->select(['id', 'student_code', 'fullname', 'class_name', 'grade'])
                    ->where('status', true)
                    ->where(function ($query) use ($keyword) {
                        $query->where('student_code', 'like', '%' . $keyword . '%')
                            ->orWhere('fullname', 'like', '%' . $keyword . '%')
                            ->orWhere('class_name', 'like', '%' . $keyword . '%')
                            ->orWhere('grade', 'like', '%' . $keyword . '%');
                    })
                    ->orderByRaw(
                        'CASE WHEN student_code LIKE ? THEN 0 WHEN fullname LIKE ? THEN 1 ELSE 2 END',
                        [$keyword . '%', $keyword . '%']
                    )
                    ->orderBy('fullname')
                    ->limit(12)
                    ->get()
                    ->map(fn (Student $student) => [
                        'id' => (int) $student->id,
                        'label' => $this->formatFeeCollectionStudentLabel($student),
                        'meta' => $this->formatFeeCollectionStudentMeta($student),
                    ])
                    ->all();
            }
        );

        return response()->json($suggestions);
    }

    public function feeCollectionsStore(Request $request)
    {
        $this->requireInternalUserAbility('canManageFeeCollections');

        $validated = $this->validateFeeCollectionPayload($request);

        $overlappingCollection = $this->findOverlappingFeeCollection(
            $validated['school_year_id'],
            $validated['fee_type_id'],
            $validated['grade'] ?? null,
            $validated['semester'] ?? null,
            $validated['student_id'] ?? null
        );

        if ($overlappingCollection) {
            return back()
                ->withInput()
                ->with('error', $this->buildFeeCollectionConflictMessage($overlappingCollection));
        }

        $feeCollection = FeeCollection::create([
            'name' => $validated['name'],
            'school_year_id' => $validated['school_year_id'],
            'fee_type_id' => $validated['fee_type_id'],
            'grade' => $validated['grade'] ?? null,
            'semester' => $validated['semester'] ?? null,
            'student_id' => $validated['student_id'] ?? null,
            'due_date' => $validated['due_date'],
            'amount' => $validated['amount'],
            'is_active' => $request->boolean('is_active', true),
        ]);
        $generatedStudentFeeCount = $feeCollection->is_active
            ? $this->generateStudentFeesForCollection($feeCollection)
            : 0;

        $this->logAdminAudit('fee_collection.created', $feeCollection, [
            'school_year_id' => $feeCollection->school_year_id,
            'fee_type_id' => $feeCollection->fee_type_id,
            'fee_type_name' => $feeCollection->feeType?->name,
            'grade' => $feeCollection->grade,
            'semester' => $feeCollection->semester,
            'student_id' => $feeCollection->student_id,
            'amount' => (float) $feeCollection->amount,
            'due_date' => optional($feeCollection->due_date)->toDateString(),
            'is_active' => (bool) $feeCollection->is_active,
            'auto_generated_student_fee_count' => $generatedStudentFeeCount,
        ], 'Tạo đợt thu mới.');

        $message = trans('tuition_fee_collections.messages.store_success');
        if ($generatedStudentFeeCount > 0) {
            $message .= ' ' . trans('tuition_fee_collections.messages.generate_success', ['count' => $generatedStudentFeeCount]);
        }

        return redirect()
            ->route('admin.tuition.fee-collections.index')
            ->with('success', $message)
            ->with('success_modal', $this->buildFeeCollectionSuccessModal($message));
    }

    public function feeCollectionsBulkStore(Request $request)
    {
        $this->requireInternalUserAbility('canManageFeeCollections');

        $validated = $request->validate([
            'school_year_id' => 'required|exists:school_years,id',
            'fee_type_ids' => 'nullable|array',
            'fee_type_ids.*' => 'exists:fee_types,id',
            'custom_fee_items' => 'nullable|string',
            'grade' => 'nullable|string|max:255',
            'semester' => ['nullable', 'regex:/^(1|2|month_(1[0-2]|[1-9]))$/'],
            'due_date' => 'required|date',
            'amount' => 'nullable|numeric|min:0',
        ]);

        $this->assertGradeExistsInStudents($validated['grade'] ?? null);
        $this->assertDueDateMatchesSchoolYear($validated['school_year_id'], $validated['due_date']);
        $this->assertDueDateMatchesSemester($validated['school_year_id'], $validated['semester'] ?? null, $validated['due_date']);

        $created = 0;
        $skipped = 0;
        $generatedStudentFeeCount = 0;
        $createdCollectionIds = [];
        $feeTypeIds = array_values(array_unique(array_map('intval', (array) ($validated['fee_type_ids'] ?? []))));
        $uniformAmount = array_key_exists('amount', $validated) && $validated['amount'] !== null
            ? (float) $validated['amount']
            : null;
        $customFeeItems = $this->parseCustomFeeItemsInput(
            (string) ($validated['custom_fee_items'] ?? ''),
            $uniformAmount
        );

        if ($feeTypeIds === [] && $customFeeItems === []) {
            throw ValidationException::withMessages([
                'fee_type_ids' => trans('tuition_fee_collections.validation.bulk_fee_types_or_custom_required'),
            ]);
        }

        $feeTypes = FeeType::whereIn('id', $feeTypeIds)->get()->keyBy('id');
        $bulkSelections = collect();

        foreach ($feeTypeIds as $feeTypeId) {
            if (!isset($feeTypes[$feeTypeId])) {
                continue;
            }

            $bulkSelections->push([
                'fee_type' => $feeTypes[$feeTypeId],
                'amount' => $uniformAmount ?? (float) $feeTypes[$feeTypeId]->amount,
            ]);
        }

        foreach ($customFeeItems as $customFeeItem) {
            $bulkSelections->push([
                'fee_type' => $this->resolveOrCreateFeeTypeByName($customFeeItem['name'], $customFeeItem['amount']),
                'amount' => $customFeeItem['amount'],
            ]);
        }

        $bulkSelections = $bulkSelections
            ->unique(fn (array $selection) => (int) $selection['fee_type']->id)
            ->values();

        foreach ($bulkSelections as $selection) {
            /** @var \App\Models\FeeType $feeType */
            $feeType = $selection['fee_type'];

            if (!$feeType->is_active) {
                $skipped++;
                continue;
            }

            if ($this->feeCollectionOverlaps(
                $validated['school_year_id'],
                $feeType->id,
                $validated['grade'] ?? null,
                $validated['semester'] ?? null
            )) {
                $skipped++;
                continue;
            }

            $feeCollection = FeeCollection::create([
                'school_year_id' => $validated['school_year_id'],
                'fee_type_id' => $feeType->id,
                'grade' => $validated['grade'] ?? null,
                'semester' => $validated['semester'] ?? null,
                'student_id' => null,
                'due_date' => $validated['due_date'],
                'amount' => (float) $selection['amount'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($feeCollection->is_active) {
                $generatedStudentFeeCount += $this->generateStudentFeesForCollection($feeCollection);
            }

            $created++;
            $createdCollectionIds[] = $feeCollection->id;
        }

        $this->logAdminAudit('fee_collection.bulk_created', [
            'type' => 'fee_collection_batch',
            'label' => 'Tạo hàng loạt đợt thu',
        ], [
            'school_year_id' => (int) $validated['school_year_id'],
            'fee_type_ids' => $feeTypeIds,
            'created_count' => $created,
            'skipped_count' => $skipped,
            'created_collection_ids' => $createdCollectionIds,
            'custom_fee_items' => collect($customFeeItems)
                ->map(fn (array $item) => [
                    'name' => $item['name'],
                    'amount' => $item['amount'],
                ])
                ->values()
                ->all(),
            'grade' => $validated['grade'] ?? null,
            'semester' => $validated['semester'] ?? null,
            'due_date' => $validated['due_date'],
            'amount' => $uniformAmount,
            'auto_generated_student_fee_count' => $generatedStudentFeeCount,
        ], 'Tạo hàng loạt đợt thu học phí.');

        if ($created === 0 && $skipped > 0) {
            return redirect()
                ->route('admin.tuition.fee-collections.index')
                ->with('warning', trans('tuition_fee_collections.messages.bulk_none_created'));
        }

        $message = $skipped > 0
            ? trans('tuition_fee_collections.messages.bulk_created_with_skipped', ['count' => $created, 'skipped' => $skipped])
            : trans('tuition_fee_collections.messages.bulk_created_only', ['count' => $created]);
        if ($generatedStudentFeeCount > 0) {
            $message .= ' ' . trans('tuition_fee_collections.messages.generate_success', ['count' => $generatedStudentFeeCount]);
        }
        return redirect()
            ->route('admin.tuition.fee-collections.index')
            ->with('success', $message)
            ->with('success_modal', $this->buildFeeCollectionSuccessModal($message));
    }

    public function feeCollectionsUpdate(Request $request, $id)
    {
        $this->requireInternalUserAbility('canManageFeeCollections');

        $feeCollection = FeeCollection::findOrFail($id);
        $validated = $this->validateFeeCollectionPayload($request, $feeCollection);
        $oldAmount = (float) $feeCollection->effective_amount;
        $before = $feeCollection->only([
            'name',
            'school_year_id',
            'fee_type_id',
            'grade',
            'semester',
            'student_id',
            'due_date',
            'amount',
            'is_active',
        ]);

        $overlappingCollection = $this->findOverlappingFeeCollection(
            $validated['school_year_id'],
            $validated['fee_type_id'],
            $validated['grade'] ?? null,
            $validated['semester'] ?? null,
            $validated['student_id'] ?? null,
            $feeCollection->id
        );

        if ($overlappingCollection) {
            return back()
                ->withInput()
                ->with('error', $this->buildFeeCollectionConflictMessage($overlappingCollection));
        }

        $feeCollection->update([
            'name' => $validated['name'],
            'school_year_id' => $validated['school_year_id'],
            'fee_type_id' => $validated['fee_type_id'],
            'grade' => $validated['grade'] ?? null,
            'semester' => $validated['semester'] ?? null,
            'student_id' => $validated['student_id'] ?? null,
            'due_date' => $validated['due_date'],
            'amount' => $validated['amount'],
            'is_active' => $request->boolean('is_active'),
        ]);

        $feeCollection = $feeCollection->fresh();
        $newAmount = (float) $feeCollection->effective_amount;
        $affectedStudentFees = 0;
        if ($oldAmount !== $newAmount) {
            $studentFees = StudentFee::where('fee_collection_id', $feeCollection->id)->get();
            $affectedStudentFees = $studentFees->count();

            $studentFees->each(function ($studentFee) use ($newAmount) {
                    $studentFee->amount = $newAmount;

                    if ($studentFee->paid_amount <= 0) {
                        $studentFee->status = 'unpaid';
                    } elseif ($studentFee->paid_amount >= $newAmount) {
                        $studentFee->status = 'paid';
                    } else {
                        $studentFee->status = 'partial';
                    }

                    $studentFee->save();
                });
        }

        $after = $feeCollection->only(array_keys($before));
        $changedFields = collect($after)
            ->filter(fn ($value, $field) => ($before[$field] ?? null) !== $value)
            ->keys()
            ->values()
            ->all();

        $this->logAdminAudit('fee_collection.updated', $feeCollection, [
            'changed_fields' => $changedFields,
            'old_amount' => $oldAmount,
            'new_amount' => $newAmount,
            'affected_student_fee_count' => $affectedStudentFees,
        ], 'Cập nhật đợt thu học phí.');

        return redirect()->route('admin.tuition.fee-collections.index')->with('success', trans('tuition_fee_collections.messages.update_success'));
    }

    public function feeCollectionsDestroy($id)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $feeCollection = FeeCollection::findOrFail($id);
        if ($feeCollection->studentFees()->exists()) {
            return redirect()
                ->route('admin.tuition.fee-collections.index')
                ->with('warning', trans('tuition_fee_collections.messages.delete_blocked'));
        }
        $feeCollection->delete();
        $this->logAdminAudit('fee_collection.deleted', $feeCollection, [
            'school_year_id' => $feeCollection->school_year_id,
            'fee_type_id' => $feeCollection->fee_type_id,
            'grade' => $feeCollection->grade,
            'semester' => $feeCollection->semester,
            'student_id' => $feeCollection->student_id,
            'amount' => (float) $feeCollection->amount,
        ], 'Xóa đợt thu học phí.');
        return redirect()->route('admin.tuition.fee-collections.index')->with('success', trans('tuition_fee_collections.messages.delete_success'));
    }

    public function feeCollectionsToggleActive(Request $request, $id)
    {
        $this->requireInternalUserAbility('canManageFeeCollections');

        $feeCollection = FeeCollection::findOrFail($id);
        $isActive = $request->boolean('is_active');

        $feeCollection->update([
            'is_active' => $isActive,
        ]);

        $this->logAdminAudit('fee_collection.activation_updated', $feeCollection->fresh(), [
            'is_active' => $isActive,
        ], $isActive ? 'Kích hoạt đợt thu học phí.' : 'Tạm dừng đợt thu học phí.');

        $message = $isActive
            ? trans('tuition_fee_collections.messages.toggle_activated')
            : trans('tuition_fee_collections.messages.toggle_paused');

        return redirect()
            ->route('admin.tuition.fee-collections.index')
            ->with('success', $message);
    }

    protected function applyFeeCollectionFilters(Builder $query, string $schoolYearId, string $search): Builder
    {
        if ($schoolYearId !== '') {
            $query->where('fee_collections.school_year_id', $schoolYearId);
        }

        if ($search === '') {
            return $query;
        }

        return $query->where(function ($builder) use ($search) {
            $builder
                ->where('fee_collections.name', 'like', "%{$search}%")
                ->orWhere('fee_collections.grade', 'like', "%{$search}%")
                ->orWhereHas('schoolYear', function ($schoolYearQuery) use ($search) {
                    $schoolYearQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('feeType', function ($feeTypeQuery) use ($search) {
                    $feeTypeQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                })
                ->orWhereHas('student', function ($studentQuery) use ($search) {
                    $studentQuery
                        ->where('fullname', 'like', "%{$search}%")
                        ->orWhere('student_code', 'like', "%{$search}%")
                        ->orWhere('class_name', 'like', "%{$search}%")
                        ->orWhere('grade', 'like', "%{$search}%");
                });
        });
    }

    protected function buildFeeCollectionsOverview(Builder $filteredQuery, int $activeStudentTotal): array
    {
        $studentFeeTotals = StudentFee::query()
            ->selectRaw('fee_collection_id, COUNT(*) as student_fees_count, COALESCE(SUM(amount), 0) as assigned_total, COALESCE(SUM(paid_amount), 0) as collected_total')
            ->groupBy('fee_collection_id');

        $activeStudentGradeTotals = Student::query()
            ->selectRaw('grade, COUNT(*) as total')
            ->where('status', true)
            ->whereNotNull('grade')
            ->groupBy('grade');

        $overview = DB::query()
            ->fromSub($filteredQuery->toBase(), 'filtered_fee_collections')
            ->leftJoinSub($studentFeeTotals->toBase(), 'student_fee_totals', function ($join) {
                $join->on('student_fee_totals.fee_collection_id', '=', 'filtered_fee_collections.id');
            })
            ->leftJoinSub($activeStudentGradeTotals->toBase(), 'active_student_grade_totals', function ($join) {
                $join->on('active_student_grade_totals.grade', '=', 'filtered_fee_collections.grade');
            })
            ->selectRaw('COUNT(*) as total_collections')
            ->selectRaw('COALESCE(SUM(CASE WHEN filtered_fee_collections.is_active = 1 THEN 1 ELSE 0 END), 0) as active_collections')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN filtered_fee_collections.due_date < ? THEN 1 ELSE 0 END), 0) as overdue_collections',
                [now()->startOfDay()->toDateString()]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN COALESCE(student_fee_totals.student_fees_count, 0) < CASE WHEN filtered_fee_collections.student_id IS NOT NULL THEN 1 WHEN filtered_fee_collections.grade IS NOT NULL THEN COALESCE(active_student_grade_totals.total, 0) ELSE ? END THEN 1 ELSE 0 END), 0) as need_generation',
                [$activeStudentTotal]
            )
            ->selectRaw('COALESCE(SUM(student_fee_totals.assigned_total), 0) as assigned_total')
            ->selectRaw('COALESCE(SUM(student_fee_totals.collected_total), 0) as collected_total')
            ->first();

        return [
            'total_collections' => (int) ($overview?->total_collections ?? 0),
            'active_collections' => (int) ($overview?->active_collections ?? 0),
            'overdue_collections' => (int) ($overview?->overdue_collections ?? 0),
            'need_generation' => (int) ($overview?->need_generation ?? 0),
            'assigned_total' => (float) ($overview?->assigned_total ?? 0),
            'collected_total' => (float) ($overview?->collected_total ?? 0),
        ];
    }

    protected function appendFeeCollectionMetrics(
        \Illuminate\Support\Collection $feeCollections,
        int $activeStudentTotal,
        \Illuminate\Support\Collection $activeStudentsByGrade,
        Carbon $today
    ): void {
        $feeCollections->each(function (FeeCollection $collection) use ($activeStudentTotal, $activeStudentsByGrade, $today) {
            $targetStudents = $collection->student_id
                ? 1
                : (filled($collection->grade)
                    ? (int) ($activeStudentsByGrade[$collection->grade] ?? 0)
                    : $activeStudentTotal);

            $generatedStudents = (int) ($collection->student_fees_count ?? 0);
            $missingStudents = max(0, $targetStudents - $generatedStudents);
            $assignedAmount = (float) ($collection->assigned_amount_total ?? 0);
            $collectedAmount = (float) ($collection->collected_amount_total ?? 0);
            $generationRate = $targetStudents > 0
                ? (int) round(($generatedStudents / $targetStudents) * 100)
                : 0;
            $collectionRate = $assignedAmount > 0
                ? (int) round(($collectedAmount / $assignedAmount) * 100)
                : 0;
            $daysUntilDue = $collection->due_date ? $today->diffInDays($collection->due_date, false) : null;

            $collection->target_students_count = $targetStudents;
            $collection->missing_students_count = $missingStudents;
            $collection->generation_rate = min(100, max(0, $generationRate));
            $collection->collection_rate = min(100, max(0, $collectionRate));
            $collection->outstanding_amount_total = max(0, $assignedAmount - $collectedAmount);
            $collection->due_status = is_null($daysUntilDue)
                ? 'unknown'
                : ($daysUntilDue < 0 ? 'overdue' : ($daysUntilDue <= 7 ? 'upcoming' : 'scheduled'));
            $collection->days_until_due = $daysUntilDue;
            $collection->can_generate_more = $targetStudents > $generatedStudents;
        });
    }

    protected function getActiveStudentScopeTotals(): array
    {
        $totals = Cache::remember('admin.tuition.active-student-scope-totals', now()->addMinutes(5), function () {
            $activeStudents = Student::query()->where('status', true);

            return [
                'total' => (clone $activeStudents)->count(),
                'by_grade' => (clone $activeStudents)
                    ->whereNotNull('grade')
                    ->select('grade', DB::raw('COUNT(*) as total'))
                    ->groupBy('grade')
                    ->pluck('total', 'grade')
                    ->map(fn ($total) => (int) $total)
                    ->all(),
            ];
        });

        return [
            'total' => (int) ($totals['total'] ?? 0),
            'by_grade' => $totals['by_grade'] ?? [],
        ];
    }

    protected function findFeeCollectionStudentOption(?int $studentId): ?Student
    {
        if (!$studentId) {
            return null;
        }

        return Student::query()
            ->select(['id', 'student_code', 'fullname', 'class_name', 'grade'])
            ->find($studentId);
    }

    protected function formatFeeCollectionStudentLabel(Student $student): string
    {
        $studentCode = trim((string) $student->student_code);
        $studentName = trim((string) $student->fullname);

        return $studentCode !== ''
            ? trim($studentCode . ' - ' . $studentName)
            : $studentName;
    }

    protected function formatFeeCollectionStudentMeta(Student $student): string
    {
        $gradePrefix = app()->getLocale() === 'en' ? 'Grade ' : 'Khối ';

        return collect([
            filled($student->class_name) ? trim((string) $student->class_name) : null,
            filled($student->grade) ? $gradePrefix . trim((string) $student->grade) : null,
        ])
            ->filter()
            ->implode(' · ');
    }

    protected function feeCollectionOverlaps($schoolYearId, $feeTypeId, $grade = null, $semester = null, $studentId = null, $ignoreId = null): bool
    {
        return $this->findOverlappingFeeCollection($schoolYearId, $feeTypeId, $grade, $semester, $studentId, $ignoreId) !== null;
    }

    protected function findOverlappingFeeCollection($schoolYearId, $feeTypeId, $grade = null, $semester = null, $studentId = null, $ignoreId = null): ?FeeCollection
    {
        $query = FeeCollection::query()
            ->with(['feeType', 'schoolYear', 'student'])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where('school_year_id', $schoolYearId)
            ->where('fee_type_id', $feeTypeId);

        if (filled($studentId)) {
            return $query
                ->where('student_id', $studentId)
                ->get()
                ->first(fn (FeeCollection $collection) => $this->feeCollectionTermsOverlap($collection->semester, $semester));
        }

        return $query
            ->whereNull('student_id')
            ->where(function ($query) use ($grade) {
                if (filled($grade)) {
                    return $query->whereNull('grade')->orWhere('grade', $grade);
                }

                return $query;
            })
            ->get()
            ->first(fn (FeeCollection $collection) => $this->feeCollectionTermsOverlap($collection->semester, $semester));
    }

    protected function feeCollectionTermsOverlap(?string $existingTerm, ?string $requestedTerm): bool
    {
        if (blank($existingTerm) || blank($requestedTerm)) {
            return true;
        }

        return collect($this->expandFeeCollectionTermOverlapKeys($existingTerm))
            ->intersect($this->expandFeeCollectionTermOverlapKeys($requestedTerm))
            ->isNotEmpty();
    }

    /**
     * @return array<int, string>
     */
    protected function expandFeeCollectionTermOverlapKeys(?string $term): array
    {
        if (blank($term)) {
            return ['full_year'];
        }

        $term = trim((string) $term);

        if ($term === '1') {
            return ['semester_1', 'month_8', 'month_9', 'month_10', 'month_11', 'month_12'];
        }

        if ($term === '2') {
            return ['semester_2', 'month_1', 'month_2', 'month_3', 'month_4', 'month_5', 'month_6', 'month_7'];
        }

        if (preg_match('/^month_(1[0-2]|[1-9])$/', $term, $matches) === 1) {
            $month = (int) $matches[1];

            return [
                'month_' . $month,
                $month >= 8 ? 'semester_1' : 'semester_2',
            ];
        }

        return [$term];
    }

    protected function buildFeeCollectionConflictMessage(FeeCollection $feeCollection): string
    {
        $statusText = $feeCollection->is_active
            ? trans('tuition_fee_collections.validation.conflict_status_active')
            : trans('tuition_fee_collections.validation.conflict_status_paused');

        return trans('tuition_fee_collections.validation.conflict_message', [
            'name' => $feeCollection->display_name,
            'status' => $statusText,
        ]);
    }

    protected function validateFeeCollectionPayload(Request $request, ?FeeCollection $feeCollection = null): array
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'school_year_id' => 'required|exists:school_years,id',
            'fee_type_id' => 'nullable|exists:fee_types,id',
            'fee_type_search' => 'nullable|string|max:255',
            'custom_fee_type_name' => 'nullable|string|max:255',
            'grade' => 'nullable|string|max:255',
            'semester' => ['nullable', 'regex:/^(1|2|month_(1[0-2]|[1-9]))$/'],
            'student_id' => 'nullable|exists:students,id',
            'due_date' => 'required|date',
            'amount' => 'nullable|numeric|min:0',
        ]);

        $this->assertGradeExistsInStudents($validated['grade'] ?? null);
        $this->assertDueDateMatchesSchoolYear($validated['school_year_id'], $validated['due_date']);
        $this->assertDueDateMatchesSemester($validated['school_year_id'], $validated['semester'] ?? null, $validated['due_date']);

        $feeType = $this->resolveFeeTypeFromPayload($validated);
        if (!$feeType->is_active) {
            throw ValidationException::withMessages([
                'fee_type_id' => trans('tuition_fee_collections.validation.fee_type_inactive'),
            ]);
        }

        if (filled($validated['student_id'] ?? null)) {
            $student = Student::findOrFail($validated['student_id']);

            if (!$student->status) {
                throw ValidationException::withMessages([
                    'student_id' => trans('tuition_fee_collections.validation.inactive_student'),
                ]);
            }

            $validated['grade'] = null;
        }

        $validated['fee_type_id'] = $feeType->id;
        $validated['amount'] = array_key_exists('amount', $validated) && $validated['amount'] !== null
            ? (float) $validated['amount']
            : (float) ($feeType->amount ?? 0);
        $validated['name'] = filled($validated['name'] ?? null) ? trim((string) $validated['name']) : null;
        $validated['fee_type_search'] = $this->normalizeFeeTypeName($validated['fee_type_search'] ?? null);
        $validated['custom_fee_type_name'] = $this->normalizeFeeTypeName($validated['custom_fee_type_name'] ?? null);

        if ($feeCollection && $feeCollection->studentFees()->exists()) {
            $scopeChanged = (int) $feeCollection->school_year_id !== (int) $validated['school_year_id']
                || (int) $feeCollection->fee_type_id !== (int) $validated['fee_type_id']
                || (string) ($feeCollection->grade ?? '') !== (string) ($validated['grade'] ?? '')
                || (string) ($feeCollection->semester ?? '') !== (string) ($validated['semester'] ?? '')
                || (int) ($feeCollection->student_id ?? 0) !== (int) ($validated['student_id'] ?? 0);

            if ($scopeChanged) {
                throw ValidationException::withMessages([
                    'fee_type_id' => trans('tuition_fee_collections.validation.locked_scope'),
                ]);
            }

            $maxPaidAmount = (float) $feeCollection->studentFees()->max('paid_amount');
            if ($validated['amount'] < $maxPaidAmount) {
                throw ValidationException::withMessages([
                    'amount' => trans('tuition_fee_collections.validation.amount_lower_than_paid'),
                ]);
            }
        }

        return $validated;
    }

    protected function resolveFeeTypeFromPayload(array $validated): FeeType
    {
        $customFeeTypeName = $this->normalizeFeeTypeName($validated['custom_fee_type_name'] ?? null);
        $feeTypeSearch = $this->normalizeFeeTypeName($validated['fee_type_search'] ?? null);

        if ($customFeeTypeName) {
            return $this->resolveOrCreateFeeTypeByName(
                $customFeeTypeName,
                array_key_exists('amount', $validated) && $validated['amount'] !== null
                    ? (float) $validated['amount']
                    : null
            );
        }

        if ($feeTypeSearch) {
            return $this->resolveOrCreateFeeTypeByName(
                $feeTypeSearch,
                array_key_exists('amount', $validated) && $validated['amount'] !== null
                    ? (float) $validated['amount']
                    : null
            );
        }

        if (!filled($validated['fee_type_id'] ?? null)) {
            throw ValidationException::withMessages([
                'fee_type_id' => trans('tuition_fee_collections.validation.fee_type_required'),
            ]);
        }

        return FeeType::findOrFail($validated['fee_type_id']);
    }

    protected function resolveOrCreateFeeTypeByName(string $name, ?float $fallbackAmount = null): FeeType
    {
        $normalizedName = $this->normalizeFeeTypeName($name);

        $existingFeeType = FeeType::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($normalizedName, 'UTF-8')])
            ->first();

        if ($existingFeeType) {
            if (!$existingFeeType->is_active) {
                $existingFeeType->is_active = true;
                $existingFeeType->save();
            }

            return $existingFeeType;
        }

        if ($fallbackAmount === null) {
            throw ValidationException::withMessages([
                'amount' => trans('tuition_fee_collections.validation.custom_fee_type_amount_required'),
            ]);
        }

        return FeeType::create([
            'name' => $normalizedName,
            'description' => null,
            'amount' => $fallbackAmount,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<int, array{name: string, amount: float}>
     */
    protected function parseCustomFeeItemsInput(string $input, ?float $fallbackAmount = null): array
    {
        $normalizedInput = trim($input);

        if ($normalizedInput === '') {
            return [];
        }

        $items = [];
        $lines = preg_split('/\r\n|\r|\n/', $normalizedInput) ?: [];

        foreach ($lines as $index => $line) {
            $trimmedLine = trim($line);

            if ($trimmedLine === '') {
                continue;
            }

            $namePart = $trimmedLine;
            $amountPart = null;

            foreach (['|', ';', "\t"] as $separator) {
                if (str_contains($trimmedLine, $separator)) {
                    [$namePart, $amountPart] = array_pad(explode($separator, $trimmedLine, 2), 2, null);
                    break;
                }
            }

            $name = $this->normalizeFeeTypeName($namePart);
            $amount = $this->normalizeFlexibleMoneyValue($amountPart);

            if ($name === null) {
                throw ValidationException::withMessages([
                    'custom_fee_items' => trans('tuition_fee_collections.validation.custom_fee_item_invalid', [
                        'line' => $index + 1,
                    ]),
                ]);
            }

            if ($amount === null) {
                $amount = $fallbackAmount;
            }

            if ($amount === null) {
                throw ValidationException::withMessages([
                    'custom_fee_items' => trans('tuition_fee_collections.validation.custom_fee_item_amount_required', [
                        'line' => $index + 1,
                    ]),
                ]);
            }

            $items[] = [
                'name' => $name,
                'amount' => $amount,
            ];
        }

        return collect($items)
            ->unique(fn (array $item) => mb_strtolower($item['name'], 'UTF-8'))
            ->values()
            ->all();
    }

    protected function normalizeFeeTypeName(?string $value): ?string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim((string) $value));

        return $normalized !== '' ? $normalized : null;
    }

    protected function normalizeFlexibleMoneyValue(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $digitsOnly = preg_replace('/[^\d]/u', '', (string) $value);

        if ($digitsOnly === '') {
            return null;
        }

        return (float) $digitsOnly;
    }

    protected function getStudentGradeOptions(): \Illuminate\Support\Collection
    {
        return Student::query()
            ->where('status', true)
            ->whereNotNull('grade')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade')
            ->filter(fn ($grade) => filled($grade))
            ->values();
    }

    protected function assertGradeExistsInStudents(?string $grade): void
    {
        if (blank($grade)) {
            return;
        }

        $gradeOptions = $this->getStudentGradeOptions();

        if ($gradeOptions->isEmpty()) {
            return;
        }

        if (!$gradeOptions->contains((string) $grade)) {
            throw ValidationException::withMessages([
                'grade' => trans('tuition_fee_collections.validation.grade_must_exist'),
            ]);
        }
    }

    protected function assertDueDateMatchesSemester(int $schoolYearId, ?string $semester, string $dueDate): void
    {
        if (blank($semester)) {
            return;
        }

        $schoolYear = SchoolYear::findOrFail($schoolYearId);
        $due = Carbon::parse($dueDate)->startOfDay();

        if (preg_match('/^month_(1[0-2]|[1-9])$/', (string) $semester, $matches) === 1) {
            $month = (int) $matches[1];
            $year = $month >= 8 ? (int) $schoolYear->start_year : (int) $schoolYear->end_year;

            $startBoundary = Carbon::create($year, $month, 1)->startOfDay();
            $endBoundary = (clone $startBoundary)->endOfMonth()->endOfDay();
        } elseif ((string) $semester === '1') {
            $startBoundary = Carbon::create($schoolYear->start_year, 8, 1)->startOfDay();
            $endBoundary = Carbon::create($schoolYear->start_year, 12, 31)->endOfDay();
        } else {
            $startBoundary = Carbon::create($schoolYear->end_year, 1, 1)->startOfDay();
            $endBoundary = Carbon::create($schoolYear->end_year, 7, 31)->endOfDay();
        }

        if ($due->lt($startBoundary) || $due->gt($endBoundary)) {
            throw ValidationException::withMessages([
                'due_date' => trans('tuition_fee_collections.validation.due_date_semester'),
            ]);
        }
    }

    protected function assertDueDateMatchesSchoolYear(int $schoolYearId, string $dueDate): void
    {
        $schoolYear = SchoolYear::findOrFail($schoolYearId);
        $due = Carbon::parse($dueDate)->startOfDay();
        $startBoundary = Carbon::create($schoolYear->start_year, 8, 1)->startOfDay();
        $endBoundary = Carbon::create($schoolYear->end_year, 7, 31)->endOfDay();

        if ($due->lt($startBoundary) || $due->gt($endBoundary)) {
            throw ValidationException::withMessages([
                'due_date' => trans('tuition_fee_collections.validation.due_date_school_year'),
            ]);
        }
    }

    /**
     * Generate student fees from fee collections
     */
    public function generateStudentFees(Request $request)
    {
        $this->requireInternalUserAbility('canManageFeeCollections');

        $request->validate([
            'fee_collection_id' => 'required|exists:fee_collections,id',
        ]);

        $feeCollection = FeeCollection::with('feeType')->findOrFail($request->fee_collection_id);

        if (!$feeCollection->is_active) {
            return redirect()
                ->route('admin.tuition.fee-collections.index')
                ->with('warning', trans('tuition_fee_collections.messages.generate_inactive'));
        }

        $students = $this->resolveTargetStudentsForFeeCollection($feeCollection);
        $count = $this->generateStudentFeesForCollection($feeCollection, $students);

        $this->logAdminAudit('fee_collection.generated', $feeCollection, [
            'target_student_count' => $students->count(),
            'generated_student_fee_count' => $count,
            'scope_grade' => $feeCollection->grade,
            'student_id' => $feeCollection->student_id,
        ], 'Phát sinh học phí từ đợt thu.');

        return redirect()->route('admin.tuition.student-fees.index')
            ->with('success', trans('tuition_fee_collections.messages.generate_success', ['count' => $count]));
    }

    protected function resolveTargetStudentsForFeeCollection(FeeCollection $feeCollection)
    {
        $studentQuery = Student::query()->where('status', true);

        if ($feeCollection->student_id) {
            $studentQuery->where('id', $feeCollection->student_id);
        } elseif ($feeCollection->grade) {
            $studentQuery->where('grade', $feeCollection->grade);
        }

        return $studentQuery->get();
    }

    protected function generateStudentFeesForCollection(FeeCollection $feeCollection, $students = null): int
    {
        $students = $students ?? $this->resolveTargetStudentsForFeeCollection($feeCollection);
        $count = 0;

        foreach ($students as $student) {
            $exists = StudentFee::where('student_id', $student->id)
                ->where('fee_collection_id', $feeCollection->id)
                ->exists();

            if ($exists) {
                continue;
            }

            StudentFee::create([
                'student_id' => $student->id,
                'fee_collection_id' => $feeCollection->id,
                'amount' => $feeCollection->effective_amount,
                'paid_amount' => 0,
                'status' => 'unpaid',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Student Fees Management
     */
    public function studentFeesIndex(Request $request)
    {
        $this->requireInternalUserAbility('canViewStudentFees');

        $filters = $this->extractStudentFeesIndexFilters($request);
        $shouldSyncPayOS = $request->boolean('sync_payos');
        $status = $filters['status'];
        $search = $filters['search'];
        $grade = $filters['grade'];
        $class = $filters['class'];

        $perPage = 20;
        $studentFeeGroups = $this->filteredVisibleStudentFeesQuery($filters)
            ->selectRaw('student_fees.student_id, MAX(student_fees.created_at) as latest_created_at, MAX(student_fees.id) as latest_student_fee_id')
            ->groupBy('student_fees.student_id')
            ->orderByDesc('latest_created_at')
            ->orderByDesc('latest_student_fee_id')
            ->simplePaginate($perPage)
            ->withQueryString();

        $pageStudentIds = $studentFeeGroups->getCollection()
            ->pluck('student_id')
            ->filter()
            ->map(fn ($studentId) => (int) $studentId)
            ->values()
            ->all();

        if ($shouldSyncPayOS) {
            $studentFeeIds = $this->filteredVisibleStudentFeesQuery($filters)
                ->whereIn('student_fees.student_id', $pageStudentIds)
                ->pluck('student_fees.id')
                ->all();

            $didSyncPayOS = $this->syncPendingPayOSStudentFees($studentFeeIds);
            $redirectQuery = $request->query();
            unset($redirectQuery['sync_payos']);

            return redirect()
                ->route('admin.tuition.student-fees.index', $redirectQuery)
                ->with(
                    $didSyncPayOS ? 'success' : 'warning',
                    $didSyncPayOS
                        ? 'Đã làm mới trạng thái PayOS cho các khoản thu đang hiển thị.'
                        : 'Không có giao dịch PayOS chờ phù hợp để làm mới ngay trên trang này.'
                );
        }

        $studentFeeGroupsCollection = $this->loadStudentFeeGroupSummaries($filters, $pageStudentIds)
            ->keyBy(fn (array $group) => (int) ($group['student']?->id ?? $group['summary']['student_id'] ?? 0));

        $studentFeeGroups->setCollection(
            collect($pageStudentIds)
                ->map(fn (int $studentId) => $studentFeeGroupsCollection->get($studentId))
                ->filter()
                ->values()
        );

        $schoolYears = SchoolYear::orderBy('start_year', 'desc')->get();
        $gradeOptions = $this->getStudentGradeOptions();
        $classOptions = Student::query()
            ->when($grade !== '', fn ($builder) => $builder->where('grade', $grade))
            ->whereNotNull('class_name')
            ->distinct()
            ->orderBy('class_name')
            ->pluck('class_name')
            ->filter()
            ->values();

        return view('admin.tuition.student-fees.index', compact(
            'studentFeeGroups',
            'schoolYears',
            'gradeOptions',
            'classOptions',
            'search',
            'status',
            'grade',
            'class'
        ));
    }

    public function studentFeeGroupDetails(Request $request, Student $student)
    {
        $this->requireInternalUserAbility('canViewStudentFees');

        $filters = $this->extractStudentFeesIndexFilters($request);
        $studentFees = $this->loadStudentFeeDetailsForStudent((int) $student->id, $filters);
        $resolvedStudent = $studentFees->first()?->student ?? $student;
        $summary = $this->buildStudentFeeGroupSummary($resolvedStudent, $studentFees);

        return view('admin.tuition.student-fees.partials.group-details', [
            'student' => $resolvedStudent,
            'studentFees' => $studentFees,
            'summary' => $summary,
        ]);
    }

    protected function extractStudentFeesIndexFilters(Request $request): array
    {
        return [
            'school_year' => trim((string) $request->get('school_year', '')),
            'status' => trim((string) $request->get('status', '')),
            'search' => trim((string) $request->get('search', '')),
            'grade' => trim((string) $request->get('grade', '')),
            'class' => trim((string) $request->get('class', '')),
        ];
    }

    protected function loadStudentFeeGroupSummaries(array $filters, array $pageStudentIds): \Illuminate\Support\Collection
    {
        if ($pageStudentIds === []) {
            return collect();
        }

        $query = $this->studentFeeBalanceService->applyBalanceAggregates(
            $this->filteredVisibleStudentFeesQuery($filters)
                ->whereIn('student_fees.student_id', $pageStudentIds)
        )->with($this->studentFeeSummaryRelations());

        $studentFees = $query
            ->orderByDesc('student_fees.created_at')
            ->orderByDesc('student_fees.id')
            ->get();

        return $studentFees
            ->groupBy('student_id')
            ->map(function ($groupedStudentFees) {
                $student = $groupedStudentFees->first()?->student;
                $decoratedStudentFees = $this->sortStudentFeesForDisplay(
                    $this->decorateStudentFees($groupedStudentFees)
                );

                return [
                    'student' => $student,
                    'summary' => $this->buildStudentFeeGroupSummary($student, $decoratedStudentFees),
                ];
            })
            ->values();
    }

    protected function loadStudentFeeDetailsForStudent(int $studentId, array $filters): \Illuminate\Support\Collection
    {
        $query = $this->studentFeeBalanceService->applyBalanceAggregates(
            $this->filteredVisibleStudentFeesQuery($filters)
                ->where('student_fees.student_id', $studentId)
        )
        ->with($this->studentFeeDetailRelations())
        ->withCount([
            'payments',
            'adjustments',
            'incomingCreditTransfers',
            'outgoingCreditTransfers',
        ]);

        return $this->sortStudentFeesForDisplay(
            $this->decorateStudentFees(
                $query
                    ->orderByDesc('student_fees.created_at')
                    ->orderByDesc('student_fees.id')
                    ->get()
            )
        );
    }

    protected function applyStudentFeesIndexFilters(Builder $query, array $filters): Builder
    {
        $schoolYearId = trim((string) ($filters['school_year'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        $grade = trim((string) ($filters['grade'] ?? ''));
        $class = trim((string) ($filters['class'] ?? ''));

        if ($schoolYearId !== '') {
            $query->whereHas('feeCollection', function ($feeCollectionQuery) use ($schoolYearId) {
                $feeCollectionQuery->where('school_year_id', $schoolYearId);
            });
        }

        if ($search !== '') {
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->whereHas('student', function ($studentQuery) use ($search) {
                    $studentQuery->where('fullname', 'like', "%{$search}%")
                        ->orWhere('student_code', 'like', "%{$search}%")
                        ->orWhere('class_name', 'like', "%{$search}%");
                })->orWhereHas('feeCollection.feeType', function ($feeTypeQuery) use ($search) {
                    $feeTypeQuery->where('name', 'like', "%{$search}%");
                });
            });
        }

        if ($grade !== '') {
            $query->whereHas('student', function ($studentQuery) use ($grade) {
                $studentQuery->where('grade', $grade);
            });
        }

        if ($class !== '') {
            $query->whereHas('student', function ($studentQuery) use ($class) {
                $studentQuery->where('class_name', $class);
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        return $query;
    }

    protected function filteredVisibleStudentFeesQuery(array $filters): Builder
    {
        return $this->applyStudentFeesIndexFilters(
            StudentFee::query()->statementVisible(),
            $filters
        );
    }

    protected function studentFeeSummaryRelations(): array
    {
        return array_merge([
            'student:id,student_code,fullname,class_name,grade,email,parent_email,school_level',
            'feeCollection:id,name,school_year_id,fee_type_id,due_date',
            'feeCollection.feeType:id,name',
            'feeCollection.schoolYear:id,name,start_year',
        ], $this->latestStudentFeePaymentRelations());
    }

    protected function studentFeeDetailRelations(): array
    {
        return array_merge([
            'student:id,student_code,fullname,class_name,grade,email,parent_email,school_level',
            'feeCollection:id,name,school_year_id,fee_type_id,due_date,grade,semester,student_id',
            'feeCollection.feeType:id,name',
            'feeCollection.schoolYear:id,name,start_year',
            'latestAdjustment',
            'latestAdjustment.user:id,name',
        ], $this->latestStudentFeePaymentRelations());
    }

    protected function latestStudentFeePaymentRelations(): array
    {
        return [
            'latestPayment' => function ($paymentQuery) {
                $paymentQuery->select([
                    'payments.id',
                    'payments.student_fee_id',
                    'payments.payment_method',
                    'payments.transaction_id',
                    'payments.amount',
                    'payments.status',
                    'payments.paid_at',
                    'payments.created_at',
                ]);
            },
            'latestPayment.receipt:id,payment_id,receipt_number',
        ];
    }

    protected function buildStudentFeeGroupSummary(?Student $student, $studentFees): array
    {
        $studentFees = collect($studentFees)->values();
        $totalAmount = (float) $studentFees->sum(fn (StudentFee $studentFee) => $this->getFeeDisplayAmount($studentFee));
        $paidAmount = (float) $studentFees->sum(fn (StudentFee $studentFee) => $this->getFeeDisplayPaidAmount($studentFee));
        $remainingAmount = (float) $studentFees->sum(fn (StudentFee $studentFee) => $this->getFeeDisplayRemainingAmount($studentFee));
        $schoolYearNames = $studentFees
            ->map(fn (StudentFee $studentFee) => $studentFee->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->values();
        $nextDueDate = $studentFees
            ->filter(fn (StudentFee $studentFee) => $this->getFeeDisplayRemainingAmount($studentFee) > 0)
            ->map(fn (StudentFee $studentFee) => $studentFee->feeCollection?->due_date)
            ->filter()
            ->sortBy(fn ($date) => $date?->timestamp ?? PHP_INT_MAX)
            ->first();

        if (!$nextDueDate) {
            $nextDueDate = $studentFees
                ->map(fn (StudentFee $studentFee) => $studentFee->feeCollection?->due_date)
                ->filter()
                ->sortByDesc(fn ($date) => $date?->timestamp ?? 0)
                ->first();
        }

        $latestPayment = $studentFees
            ->map(fn (StudentFee $studentFee) => $studentFee->latestPayment)
            ->filter()
            ->sortByDesc(fn ($payment) => ($payment->paid_at ?: $payment->created_at)?->timestamp ?? 0)
            ->first();

        $outstandingCount = $studentFees
            ->filter(fn (StudentFee $studentFee) => $this->getFeeDisplayRemainingAmount($studentFee) > 0)
            ->count();
        $noticeStudentFeeId = $studentFees
            ->first(fn (StudentFee $studentFee) => $this->getFeeDisplayRemainingAmount($studentFee) > 0)?->id
            ?? $studentFees->first()?->id;

        return [
            'student_id' => $student?->id,
            'fee_count' => $studentFees->count(),
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'status' => $remainingAmount <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid'),
            'school_year_names' => $schoolYearNames,
            'next_due_date' => $nextDueDate,
            'latest_payment' => $latestPayment,
            'outstanding_count' => $outstandingCount,
            'notice_student_fee_id' => $noticeStudentFeeId,
        ];
    }

    protected function syncPendingPayOSStudentFees(array $studentFeeIds): bool
    {
        $studentFeeIds = array_values(array_unique(array_filter($studentFeeIds)));
        $didAttemptSync = false;
        $didUpdateStatuses = false;

        if ($studentFeeIds === []) {
            return false;
        }

        $pendingGroups = TuitionPayment::with([
            'studentFee.student',
            'studentFee.feeCollection.schoolYear',
            'studentFee.feeCollection.feeType',
            'receipt',
        ])
            ->whereIn('student_fee_id', $studentFeeIds)
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->where(function ($query) {
                $query->whereNotNull('order_code')
                    ->orWhereNotNull('transaction_id');
            })
            ->orderByDesc('created_at')
            ->get()
            ->mapToGroups(function (TuitionPayment $payment) {
                $lookupCode = $this->resolvePayOSLookupCode($payment);

                return $lookupCode ? [$lookupCode => $payment] : [];
            });

        foreach ($pendingGroups->take(self::STUDENT_FEE_PAYOS_SYNC_LIMIT) as $lookupCode => $payments) {
            if (!filled($lookupCode)) {
                continue;
            }

            $cacheKey = 'payos:student-fee-sync:' . $lookupCode;

            if (!Cache::add($cacheKey, true, now()->addMinutes(self::STUDENT_FEE_PAYOS_SYNC_COOLDOWN_MINUTES))) {
                continue;
            }

            $didAttemptSync = true;
            $result = $this->payOSService->getPaymentInfo((int) $lookupCode);

            if (!$result['success']) {
                Log::warning('Không thể đồng bộ PayOS từ trang học phí', [
                    'lookup_code' => $lookupCode,
                    'transaction_id' => $payments->first()?->transaction_id,
                    'order_code' => $payments->first()?->order_code,
                    'message' => $result['message'] ?? null,
                ]);
                continue;
            }

            $data = $this->normalizePayOSResponse($result['data']);
            $status = strtoupper((string) ($data['status'] ?? ''));
            $code = (string) ($data['code'] ?? '');

            if (in_array($status, ['PAID', 'COMPLETED'], true) || $code === '00') {
                $this->markPaymentGroupCompleted($payments);
                $didUpdateStatuses = true;
                continue;
            }

            if (in_array($status, ['CANCELLED', 'FAILED'], true)) {
                TuitionPayment::query()
                    ->whereIn('id', $payments->pluck('id'))
                    ->whereIn('status', ['pending', 'processing'])
                    ->update([
                        'status' => $status === 'CANCELLED' ? 'cancelled' : 'failed',
                    ]);
                $didUpdateStatuses = true;
            }
        }

        return $didAttemptSync || $didUpdateStatuses;
    }

    protected function resolvePayOSLookupCode(TuitionPayment $payment): ?string
    {
        foreach ([$payment->order_code, $payment->transaction_id] as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate !== '' && ctype_digit($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function markPaymentGroupCompleted($payments): void
    {
        $payments = collect($payments);
        $paymentIds = $payments->pluck('id')->filter()->values();
        $shouldQueueReceiptEmail = false;

        DB::transaction(function () use ($payments, &$shouldQueueReceiptEmail) {
            foreach ($payments as $payment) {
                $payment->loadMissing([
                    'studentFee.student',
                    'studentFee.feeCollection.schoolYear',
                    'studentFee.feeCollection.feeType',
                    'receipt',
                ]);

                if ($payment->status !== 'completed') {
                    $payment->update([
                        'status' => 'completed',
                        'paid_at' => $payment->paid_at ?: now(),
                    ]);
                    $shouldQueueReceiptEmail = true;

                    $studentFee = $payment->studentFee;

                    if ($studentFee) {
                        $this->syncStudentFeeBalances($studentFee);
                    }
                }

                if (!$payment->receipt && $payment->studentFee && $payment->studentFee->student) {
                    PaymentReceipt::create([
                        'payment_id' => $payment->id,
                        'receipt_number' => 'RCPT' . date('Ymd') . str_pad(PaymentReceipt::count() + 1, 5, '0', STR_PAD_LEFT),
                        'student_name' => $payment->studentFee->student->fullname,
                        'class_name' => $payment->studentFee->student->class_name ?? '',
                        'school_year' => $payment->studentFee->feeCollection->schoolYear->name ?? '',
                        'fee_type_name' => $payment->studentFee->feeCollection->feeType->name ?? '',
                        'amount' => $payment->amount,
                        'payment_date' => now()->toDateString(),
                    ]);
                }
            }
        });

        if ($shouldQueueReceiptEmail && $paymentIds->isNotEmpty()) {
            $completedPayments = TuitionPayment::query()
                ->with([
                    'receipt',
                    'studentFee.student',
                    'studentFee.feeCollection.schoolYear',
                    'studentFee.feeCollection.feeType',
                ])
                ->whereIn('id', $paymentIds)
                ->orderBy('id')
                ->get();

            $this->paymentReceiptEmailService->queueForPayments($completedPayments, [
                'source' => 'admin_payos_sync',
            ]);
        }
    }

    public function studentFeeNotice(Request $request, $id)
    {
        $this->requireInternalUserAbility('canViewStudentFees');

        return $this->renderStudentFeeNotice($request, $id);
    }

    public function publicStudentFeeNotice(Request $request, $id)
    {
        return $this->renderStudentFeeNotice($request, $id);
    }

    protected function renderStudentFeeNotice(Request $request, $id)
    {
        $payerVisibleNotice = $request->routeIs('tuition.student-fees.notice.public');
        $studentFeeQuery = StudentFee::with(['student', 'feeCollection.feeType', 'feeCollection.schoolYear']);

        if ($payerVisibleNotice) {
            $studentFeeQuery->payerVisible();
        }

        $studentFee = $studentFeeQuery->findOrFail($id);

        $student = $studentFee->student;
        $studentFees = $payerVisibleNotice
            ? $this->getStudentPayerVisibleFees($student)
            : $this->getStudentStatementFees($student);
        $outstandingFees = $studentFees
            ->filter(fn (StudentFee $fee) => $this->getFeeDisplayRemainingAmount($fee) > 0)
            ->values();
        $summary = [
            'total_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayAmount($fee)),
            'paid_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayPaidAmount($fee)),
            'remaining_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayRemainingAmount($fee)),
            'paid_items' => $studentFees->filter(fn (StudentFee $fee) => $this->getFeeDisplayStatus($fee) === 'paid')->count(),
            'partial_items' => $studentFees->filter(fn (StudentFee $fee) => $this->getFeeDisplayStatus($fee) === 'partial')->count(),
            'unpaid_items' => $studentFees->filter(fn (StudentFee $fee) => $this->getFeeDisplayStatus($fee) === 'unpaid')->count(),
        ];

        $noticePayment = $this->resolveStudentStatementNoticePayment($outstandingFees, $student, $request, $request->boolean('refresh_qr'));
        $paymentEntryUrl = $noticePayment['checkout_url'];
        $qrImageUrl = $noticePayment['qr_image_url'];
        $expiresAt = $noticePayment['expires_at'];
        $transactionId = $noticePayment['transaction_id'];
        $noticeNumber = 'PTHS-' . $student->student_code . '-' . now()->format('Ymd');
        $preparedBy = auth()->user()?->name ?? html_entity_decode('H&#7879; th&#7889;ng');
        $statusClass = $summary['remaining_amount'] <= 0 ? 'paid' : ($summary['paid_amount'] > 0 ? 'partial' : 'unpaid');
        $statusLabel = match ($statusClass) {
            'paid' => 'Đã hoàn tất',
            'partial' => 'Còn phải đóng',
            default => 'Chưa đóng',
        };
        $noticeRouteName = $request->routeIs('tuition.student-fees.notice.public')
            ? 'tuition.student-fees.notice.public'
            : 'admin.tuition.student-fees.notice';
        $noticeRouteParameters = ['id' => $studentFee->id];
        $publicBaseUrl = rtrim(config('app.url') ?: url('/'), '/');

        if ($noticeRouteName === 'tuition.student-fees.notice.public') {
            $pdfDownloadUrl = $publicBaseUrl . URL::temporarySignedRoute(
                $noticeRouteName,
                now()->addDays(7),
                array_merge($noticeRouteParameters, ['download' => 'pdf']),
                false
            );
            $shareViewUrl = $publicBaseUrl . URL::temporarySignedRoute(
                $noticeRouteName,
                now()->addDays(7),
                $noticeRouteParameters,
                false
            );
        } else {
            $pdfDownloadUrl = route($noticeRouteName, array_merge($noticeRouteParameters, [
                'download' => 'pdf',
            ]));
            $shareViewUrl = $publicBaseUrl . URL::temporarySignedRoute(
                'tuition.student-fees.notice.public',
                now()->addDays(7),
                $noticeRouteParameters,
                false
            );
        }

        if ($request->query('download') === 'pdf') {
            $pdf = $this->feeNoticePdfService->render($student, $studentFees, [
                'notice_number' => $noticeNumber,
                'prepared_by' => $preparedBy,
                'status_label' => $statusLabel,
                'checkout_url' => $paymentEntryUrl,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt,
                'transaction_id' => $transactionId,
                'summary' => $summary,
            ]);

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="bang-ke-hoc-phi-' . $student->student_code . '.pdf"',
            ]);
        }

        return view('tuition.fee-notice', compact(
            'student',
            'studentFees',
            'summary',
            'studentFee',
            'paymentEntryUrl',
            'qrImageUrl',
            'noticeNumber',
            'preparedBy',
            'statusClass',
            'statusLabel',
            'expiresAt',
            'transactionId',
            'pdfDownloadUrl',
            'shareViewUrl'
        ));
    }

    protected function resolveStudentStatementNoticePayment($outstandingFees, Student $student, Request $request, bool $forceRefresh = false): array
    {
        if ($outstandingFees->isEmpty()) {
            return [
                'checkout_url' => null,
                'qr_image_url' => null,
                'expires_at' => null,
                'transaction_id' => null,
            ];
        }

        $outstandingFeeIds = $outstandingFees->pluck('id')->sort()->values();
        $existingGroup = TuitionPayment::query()
            ->whereIn('student_fee_id', $outstandingFeeIds)
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->where('payment_data', 'like', '%admin_fee_notice_statement%')
            ->orderByDesc('id')
            ->get()
            ->groupBy('transaction_id')
            ->first(function ($payments) use ($outstandingFeeIds) {
                return $payments->pluck('student_fee_id')->sort()->values()->all() === $outstandingFeeIds->all();
            });

        $existingPayment = $existingGroup?->first();
        $existingPayload = $this->decodePaymentData($existingPayment?->payment_data);
        $existingExpiresAt = filled($existingPayload['expires_at'] ?? null)
            ? Carbon::parse($existingPayload['expires_at'])
            : null;

        if (
            !$forceRefresh
            && $existingPayment
            && filled($existingPayload['checkout_url'] ?? null)
            && $existingExpiresAt
            && $existingExpiresAt->isFuture()
        ) {
            return [
                'checkout_url' => $existingPayload['checkout_url'],
                'qr_image_url' => $this->resolveNoticeQrImageUrl(
                    $existingPayload['checkout_url'] ?? null,
                    $existingPayload['qr_code'] ?? null
                ) ?? ($existingPayload['qr_image_url'] ?? null),
                'expires_at' => $existingExpiresAt,
                'transaction_id' => $existingPayment->transaction_id,
            ];
        }

        return $this->createStudentStatementNoticePayment($outstandingFees, $student, $request);
    }

    protected function createStudentStatementNoticePayment($outstandingFees, Student $student, Request $request): array
    {
        DB::beginTransaction();

        try {
            $this->cancelPendingStatementNoticePayOSPayments($outstandingFees);

            $orderCode = generate_order_code();
            $expiresAt = now()->addDay();
            $amount = (int) round((float) $outstandingFees->sum(fn (StudentFee $fee) => $this->getFeeDisplayRemainingAmount($fee)));
            $payerName = trim((string) ($student->parent_name ?: $student->fullname));
            $payerRole = filled($student->parent_name) || filled($student->parent_email) || filled($student->parent_phone)
                ? 'Phụ huynh'
                : 'Học sinh';

            $payments = $outstandingFees->map(function (StudentFee $studentFee) use ($orderCode) {
                return TuitionPayment::create([
                    'order_id' => null,
                    'student_fee_id' => $studentFee->id,
                    'user_id' => auth()->id(),
                    'payment_method' => 'payos',
                    'amount' => $this->getFeeDisplayRemainingAmount($studentFee),
                    'status' => 'pending',
                    'transaction_id' => $orderCode,
                    'order_code' => (string) $orderCode,
                    'note' => 'Mã QR thanh toán từ phiếu thu tổng hợp',
                ]);
            });

            $paymentData = [
                'order_code' => $orderCode,
                'amount' => $amount,
                'description' => $this->paymentTransferContentService->buildForStudentFees($outstandingFees, $student),
                'items' => $outstandingFees->map(function (StudentFee $studentFee) {
                    return [
                        'name' => mb_substr((string) ($studentFee->feeCollection?->feeType?->name ?? 'Học phí'), 0, 20),
                        'quantity' => 1,
                        'price' => (int) round($this->getFeeDisplayRemainingAmount($studentFee)),
                    ];
                })->values()->all(),
                'buyer_name' => $payerName,
                'buyer_phone' => $student->parent_phone ?: $student->phone,
                'buyer_email' => $student->email,
                'expired_at' => $expiresAt->timestamp,
                'return_url' => $this->buildPublicPayOSReturnUrl($request),
                'cancel_url' => $this->buildPublicPayOSCancelUrl($request),
            ];

            $result = $this->payOSService->createPaymentLink($paymentData);

            if (!$result['success']) {
                throw new \RuntimeException((string) $result['message']);
            }

            $data = $this->normalizePayOSResponse($result['data']);
            $checkoutUrl = $data['checkoutUrl'] ?? $data['checkout_url'] ?? $data['link'] ?? $data['url'] ?? null;
            $qrCode = $data['qrCode'] ?? $data['qr_code'] ?? null;
            $qrImageUrl = $this->resolveNoticeQrImageUrl($checkoutUrl, $qrCode);

            if (!filled($checkoutUrl)) {
                throw new \RuntimeException('PayOS không trả về liên kết thanh toán.');
            }

            $payload = json_encode([
                'checkout_url' => $checkoutUrl,
                'qr_code' => $qrCode,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'source' => 'admin_fee_notice_statement',
                'payer_name' => $payerName,
                'payer_role' => $payerRole,
                'buyer_name' => $payerName,
            ], JSON_UNESCAPED_UNICODE);

            TuitionPayment::query()
                ->whereIn('id', $payments->pluck('id'))
                ->update(['payment_data' => $payload]);

            DB::commit();

            return [
                'checkout_url' => $checkoutUrl,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt,
                'transaction_id' => (string) $orderCode,
            ];
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Fee notice statement PayOS creation error: ' . $exception->getMessage(), [
                'student_id' => $student->id,
            ]);

            throw ValidationException::withMessages([
                'student_fee' => 'Không thể tạo mã QR thanh toán: ' . $exception->getMessage(),
            ]);
        }
    }

    protected function cancelPendingStatementNoticePayOSPayments($outstandingFees): void
    {
        $pendingGroups = TuitionPayment::query()
            ->whereIn('student_fee_id', $outstandingFees->pluck('id'))
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->get()
            ->groupBy('transaction_id');

        foreach ($pendingGroups as $transactionId => $payments) {
            if (filled($transactionId)) {
                $cancelResult = $this->payOSService->cancelPaymentLink((int) $transactionId, 'Tạo mã QR từ phiếu thu tổng hợp mới');

                if (!$cancelResult['success']) {
                    Log::warning('Không thể hủy liên kết PayOS cũ của phiếu thu tổng hợp', [
                        'transaction_id' => $transactionId,
                        'message' => $cancelResult['message'] ?? null,
                    ]);
                }
            }

            TuitionPayment::query()
                ->whereIn('id', $payments->pluck('id'))
                ->update([
                    'status' => 'cancelled',
                    'note' => 'Đã hủy do tạo mã QR phiếu thu tổng hợp mới',
                ]);
        }
    }

    protected function buildPublicPayOSReturnUrl(Request $request): string
    {
        return $this->currentAppBaseUrl($request) . route('tuition.payos.return', [], false);
    }

    protected function buildPublicPayOSCancelUrl(Request $request): string
    {
        return $this->currentAppBaseUrl($request) . route('home', [], false);
    }

    protected function currentAppBaseUrl(Request $request): string
    {
        $root = rtrim($request->getSchemeAndHttpHost(), '/');
        $basePath = trim($request->getBasePath(), '/');

        return $basePath === '' ? $root : $root . '/' . $basePath;
    }

    protected function decodePaymentData(null|string|array $paymentData): array
    {
        if (is_array($paymentData)) {
            return $paymentData;
        }

        if (!filled($paymentData)) {
            return [];
        }

        $decoded = json_decode((string) $paymentData, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function normalizePayOSResponse($payload): array
    {
        if (is_array($payload)) {
            return $payload;
        }

        if (is_object($payload)) {
            return json_decode(json_encode($payload), true) ?: [];
        }

        return [];
    }

    protected function resolveNoticeQrImageUrl(?string $checkoutUrl, ?string $qrCode): ?string
    {
        if (filled($qrCode) && preg_match('/^(https?:|data:)/', (string) $qrCode)) {
            return $qrCode;
        }

        if (filled($qrCode)) {
            return $this->buildQrImageUrl($qrCode);
        }

        if (filled($checkoutUrl)) {
            return $this->buildQrImageUrl($checkoutUrl);
        }

        return null;
    }

    protected function buildQrImageUrl(string $value): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . urlencode($value);
    }

    public function studentFeesUpdate(Request $request, $id)
    {
        $this->requireInternalUserAbility('canUpdateStudentFees');

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
        ]);

        $studentFee = StudentFee::findOrFail($id);
        $oldAmount = (float) $studentFee->amount;
        $paidAmount = $this->studentFeeBalanceService->calculateEffectivePaidAmount($studentFee);
        $requestedAmount = (float) $validated['amount'];

        if ($requestedAmount < $paidAmount) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền phải thu không được nhỏ hơn số tiền đã thu.',
            ]);
        }

        $studentFee->amount = $requestedAmount;
        $studentFee->paid_amount = min($requestedAmount, $paidAmount);
        $studentFee->status = $this->studentFeeBalanceService->resolveStoredStatus((float) $studentFee->paid_amount, $requestedAmount);
        $studentFee->save();

        $this->logAdminAudit('student_fee.updated', $studentFee->fresh(), [
            'old_amount' => $oldAmount,
            'new_amount' => $requestedAmount,
            'paid_amount' => (float) $studentFee->paid_amount,
            'status' => $studentFee->status,
        ], 'Cập nhật số phải thu của học sinh.');

        return redirect()->route('admin.tuition.student-fees.index')->with('success', 'Cập nhật học phí thành công');
    }

    public function studentFeeAdjustmentsStore(Request $request, $id)
    {
        $this->requireInternalUserAbility('canAdjustStudentFees');

        $validated = $request->validate([
            'adjustment_type' => 'required|in:discount,surcharge',
            'amount' => 'required|numeric|min:1000',
            'note' => 'required|string|max:500',
        ], [
            'note.required' => 'Vui lòng nhập lý do điều chỉnh.',
        ]);

        $studentFee = StudentFee::with([
            'student:id,student_code,fullname',
            'feeCollection:id,fee_type_id',
            'feeCollection.feeType:id,name',
            'payments:id,student_fee_id,status,amount',
        ])->findOrFail($id);

        $adjustment = $this->studentFeeAdjustmentService->apply(
            $studentFee,
            (string) $validated['adjustment_type'],
            (float) $validated['amount'],
            (string) $validated['note'],
            auth()->id()
        );

        $adjustment->loadMissing('user:id,name');

        $this->logAdminAudit('student_fee.adjusted', $studentFee->fresh(), [
            'student_fee_id' => $studentFee->id,
            'student_code' => $studentFee->student?->student_code,
            'adjustment_type' => $adjustment->adjustment_type,
            'amount' => (float) $adjustment->amount,
            'amount_delta' => (float) $adjustment->amount_delta,
            'previous_amount' => (float) $adjustment->previous_amount,
            'resulting_amount' => (float) $adjustment->resulting_amount,
            'note' => $adjustment->note,
        ], 'Điều chỉnh số phải thu sau phát sinh.');

        return redirect()
            ->route('admin.tuition.student-fees.index')
            ->with('success', 'Đã áp dụng điều chỉnh học phí.');
    }

    public function studentFeeCreditTransfersStore(Request $request, $id)
    {
        $this->requireInternalUserAbility('canTransferStudentFeeCredits');

        $validated = $request->validate([
            'destination_student_fee_id' => 'required|exists:student_fees,id',
            'amount' => 'required|numeric|min:1000',
            'note' => 'required|string|max:500',
        ], [
            'note.required' => 'Vui lòng nhập lý do chuyển số dư.',
        ]);

        $sourceStudentFee = StudentFee::with([
            'student:id,student_code,fullname',
            'feeCollection:id,fee_type_id',
            'feeCollection.feeType:id,name',
        ])->findOrFail($id);

        $destinationStudentFee = StudentFee::with([
            'student:id,student_code,fullname',
            'feeCollection:id,fee_type_id',
            'feeCollection.feeType:id,name',
        ])->findOrFail($validated['destination_student_fee_id']);

        $transfer = $this->studentFeeCreditTransferService->transfer(
            $sourceStudentFee,
            $destinationStudentFee,
            (float) $validated['amount'],
            (string) $validated['note'],
            auth()->id()
        );

        $this->logAdminAudit('student_fee.credit_transferred', $sourceStudentFee->fresh(), [
            'source_student_fee_id' => $sourceStudentFee->id,
            'destination_student_fee_id' => $destinationStudentFee->id,
            'student_code' => $sourceStudentFee->student?->student_code,
            'amount' => (float) $transfer->amount,
            'note' => $transfer->note,
            'source_fee_type' => $sourceStudentFee->feeCollection?->feeType?->name,
            'destination_fee_type' => $destinationStudentFee->feeCollection?->feeType?->name,
        ], 'Chuyển số đã thu giữa hai khoản học phí.');

        return redirect()
            ->route('admin.tuition.student-fees.index')
            ->with('success', 'Đã chuyển số dư giữa hai khoản thu.');
    }

    public function studentFeesDestroy($id)
    {
        $this->requireInternalUserAbility('canUpdateStudentFees');

        $studentFee = StudentFee::with(['student', 'feeCollection.feeType'])
            ->withCount(['payments', 'incomingCreditTransfers', 'outgoingCreditTransfers'])
            ->findOrFail($id);

        if ($studentFee->payments_count > 0 || $studentFee->incoming_credit_transfers_count > 0 || $studentFee->outgoing_credit_transfers_count > 0) {
            return redirect()
                ->route('admin.tuition.student-fees.index')
                ->with('warning', 'Không thể xóa khoản học phí đã có giao dịch hoặc lịch sử bù trừ. Hãy xử lý các nghiệp vụ liên quan trước.');
        }

        $studentFee->delete();
        $this->logAdminAudit('student_fee.deleted', $studentFee, [
            'amount' => (float) $studentFee->amount,
            'paid_amount' => (float) $studentFee->paid_amount,
            'status' => $studentFee->status,
        ], 'Xóa khoản học phí của học sinh.');
        return redirect()->route('admin.tuition.student-fees.index')->with('success', 'Xóa học phí thành công');
    }

    /**
     * Send fee notice email to parent
     */
    public function sendFeeNoticeEmail(Request $request, $id)
    {
        $this->requireInternalUserAbility('canSendFeeNotices');

        $request->validate([
            'email' => 'required|email',
            'notice_scope' => 'nullable|string|in:all_outstanding,single_fee',
        ]);

        $studentFee = StudentFee::with(['student', 'feeCollection.feeType', 'feeCollection.schoolYear'])
            ->findOrFail($id);

        $student = $studentFee->student;
        $noticeScope = trim((string) $request->input('notice_scope', 'all_outstanding'));
        $noticeFilters = $noticeScope === 'single_fee'
            ? $this->buildSingleFeeNoticeFilters($studentFee)
            : [];
        $source = $noticeScope === 'single_fee'
            ? 'student_fee_single'
            : 'student_fee_group';
        $context = $this->feeNoticeDispatchService->buildStudentNoticeContext($student, $noticeFilters);

        if ($context['outstanding_fees']->isEmpty() || (float) ($context['summary']['remaining_amount'] ?? 0) <= 0) {
            return back()->with('warning', html_entity_decode('H&#7885;c sinh n&#224;y &#273;&#227; &#273;&#243;ng &#273;&#7911; h&#7885;c ph&#237;. Kh&#244;ng th&#7875; g&#7917;i phi&#7871;u c&#243; QR thanh to&#225;n.'));
        }

        $email = $request->input('email', $context['recipient_email'] ?? $student->email);
        $dispatch = $this->feeNoticeDispatchService->createDispatchRecord($student, $email, [
            'refresh_qr' => $request->boolean('refresh_qr'),
            'initiator_user_id' => auth()->id(),
            'source' => $source,
            'base_url' => $this->currentAppBaseUrl($request),
            'notice_filters' => $noticeFilters,
        ]);

        SendFeeNoticeEmailJob::dispatchForRequest($student->id, $email, [
            'refresh_qr' => $request->boolean('refresh_qr'),
            'prepared_by' => auth()->user()?->name ?? html_entity_decode('H&#7879; th&#7889;ng'),
            'initiator_user_id' => auth()->id(),
            'source' => $source,
            'base_url' => $this->currentAppBaseUrl($request),
            'notice_filters' => $noticeFilters,
            'dispatch_key' => $dispatch->dispatch_key,
        ], $dispatch->dispatch_key);

        $this->logAdminAudit('fee_notice.sent', $studentFee->fresh(), [
            'student_id' => $student->id,
            'student_code' => $student->student_code,
            'email' => $email,
            'remaining_amount' => (float) ($context['summary']['remaining_amount'] ?? 0),
            'refresh_qr' => $request->boolean('refresh_qr'),
            'queued' => true,
            'dispatch_key' => $dispatch->dispatch_key,
            'notice_scope' => $noticeScope,
            'notice_filters' => $noticeFilters,
        ], 'Đã đưa phiếu nhắc nợ vào hàng đợi gửi email.');

        return back()->with('success_modal', $this->buildFeeNoticeQueuedModal(
            $student,
            $email,
            $request->boolean('refresh_qr')
        ));
    }

    /**
     * Send bulk fee notice emails
     */
    public function sendBulkFeeNoticeEmail(Request $request)
    {
        $this->requireInternalUserAbility('canSendFeeNotices');

        $request->validate([
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
            'selection_mode' => 'nullable|string|max:50',
            'email' => 'nullable|email',
            'source' => 'nullable|string|max:50',
            'reminder_scope' => 'nullable|string|max:50',
            'school_year' => 'nullable',
            'semester' => ['nullable', 'regex:/^(1|2|month_(1[0-2]|[1-9]))$/'],
            'school_level' => 'nullable|string|max:50',
            'grade' => 'nullable|string|max:50',
            'class' => 'nullable|string|max:50',
            'refresh_qr' => 'nullable|boolean',
        ]);

        $selectionMode = trim((string) $request->input('selection_mode', 'manual_selection'));
        $defaultEmail = $request->input('email');
        $source = trim((string) $request->input('source', 'student_fees'));
        $reminderScope = trim((string) $request->input('reminder_scope', 'manual_selection'));
        $refreshQr = $request->boolean('refresh_qr');
        $noticeFilters = $selectionMode === 'report_filters'
            ? $this->buildBulkFeeNoticeFiltersFromRequest($request)
            : [];
        $studentIds = $selectionMode === 'report_filters'
            ? $this->resolveReportReminderStudentIds($request, $reminderScope)
            : array_values(array_unique(array_map('intval', (array) $request->input('student_ids'))));

        if ($studentIds === []) {
            return back()->with('warning', 'Không có học sinh phù hợp để xếp hàng gửi nhắc nợ.');
        }

        $batchKey = (string) Str::uuid();
        $queuedCount = 0;
        $missingEmailCount = 0;
        $completedCount = 0;
        $skippedStudents = [];
        $dispatchKeys = [];

        $students = Student::whereIn('id', $studentIds)->get();

        foreach ($students as $student) {
            $context = $this->feeNoticeDispatchService->buildStudentNoticeContext($student, $noticeFilters);

            if ($context['outstanding_fees']->isEmpty() || (float) ($context['summary']['remaining_amount'] ?? 0) <= 0) {
                $completedCount++;
                $skippedStudents[] = $student->fullname . ' (' . html_entity_decode('&#273;&#227; &#273;&#243;ng &#273;&#7911;') . ')';
                continue;
            }

            $targetEmail = $defaultEmail ?: ($context['recipient_email'] ?? null);

            if (!filled($targetEmail)) {
                $missingEmailCount++;
                $skippedStudents[] = $student->fullname . ' (' . html_entity_decode('kh&#244;ng c&#243; email') . ')';
                continue;
            }

            $dispatch = $this->feeNoticeDispatchService->createDispatchRecord($student, $targetEmail, [
                'batch_key' => $batchKey,
                'refresh_qr' => $refreshQr,
                'initiator_user_id' => auth()->id(),
                'source' => $source,
                'reminder_scope' => $reminderScope,
                'base_url' => $this->currentAppBaseUrl($request),
                'notice_filters' => $noticeFilters,
            ]);

            SendFeeNoticeEmailJob::dispatchForRequest($student->id, $targetEmail, [
                'refresh_qr' => $refreshQr,
                'prepared_by' => auth()->user()?->name ?? html_entity_decode('H&#7879; th&#7889;ng'),
                'initiator_user_id' => auth()->id(),
                'source' => $source,
                'reminder_scope' => $reminderScope,
                'base_url' => $this->currentAppBaseUrl($request),
                'notice_filters' => $noticeFilters,
                'dispatch_key' => $dispatch->dispatch_key,
            ], $dispatch->dispatch_key);

            $queuedCount++;
            $dispatchKeys[] = $dispatch->dispatch_key;
        }

        $messageParts = [];

        if ($queuedCount > 0) {
            $messageParts[] = html_entity_decode('&#272;&#227; &#273;&#432;a ') . $queuedCount . html_entity_decode(' email v&#224;o h&#224;ng &#273;&#7907;i');
        }

        if ($missingEmailCount > 0) {
            $messageParts[] = $missingEmailCount . html_entity_decode(' h&#7885;c sinh ch&#432;a c&#243; email nh&#7853;n');
        }

        if ($completedCount > 0) {
            $messageParts[] = $completedCount . html_entity_decode(' h&#7885;c sinh &#273;&#227; &#273;&#243;ng &#273;&#7911; n&#234;n kh&#244;ng x&#7871;p h&#224;ng');
        }

        $finalMessage = implode(', ', $messageParts);

        $this->logAdminAudit('fee_notice.bulk_sent', [
            'type' => 'fee_notice_batch',
            'label' => 'Nhắc nợ hàng loạt',
        ], [
            'student_ids' => $studentIds,
            'requested_count' => count($studentIds),
            'queued_count' => $queuedCount,
            'batch_key' => $queuedCount > 0 ? $batchKey : null,
            'dispatch_keys' => $dispatchKeys,
            'missing_email_count' => $missingEmailCount,
            'completed_count' => $completedCount,
            'default_email' => $defaultEmail,
            'source' => $source,
            'reminder_scope' => $reminderScope,
            'selection_mode' => $selectionMode,
            'school_year' => $request->input('school_year'),
            'semester' => $request->input('semester'),
            'school_level' => $request->input('school_level'),
            'grade' => $request->input('grade'),
            'class' => $request->input('class'),
            'refresh_qr' => $refreshQr,
            'notice_filters' => $noticeFilters,
            'skipped_students' => $skippedStudents,
        ], 'Đã đưa phiếu nhắc nợ hàng loạt vào hàng đợi gửi email.');

        if ($missingEmailCount > 0 || $completedCount > 0) {
            return back()->with('warning', $finalMessage);
        }

        if ($queuedCount > 0) {
            return back()->with('success', $finalMessage);
        }

        return back()->with('warning', html_entity_decode('Kh&#244;ng c&#243; email n&#224;o &#273;&#432;&#7907;c x&#7871;p h&#224;ng t&#7915; y&#234;u c&#7847;u n&#224;y.'));
    }

    protected function resolveReportReminderStudentIds(Request $request, string $reminderScope): array
    {
        $today = now()->toDateString();

        return DB::table('student_fees')
            ->join('students', 'students.id', '=', 'student_fees.student_id')
            ->join('fee_collections', 'fee_collections.id', '=', 'student_fees.fee_collection_id')
            ->where(function ($query) {
                $query->whereNull('fee_collections.student_id')
                    ->orWhereColumn('fee_collections.student_id', 'student_fees.student_id');
            })
            ->when(filled($request->input('school_year')), fn ($query) => $query->where('fee_collections.school_year_id', $request->input('school_year')))
            ->when(filled($request->input('semester')), fn ($query) => $query->where('fee_collections.semester', $request->input('semester')))
            ->when(filled($request->input('school_level')), fn ($query) => $query->where('students.school_level', $request->input('school_level')))
            ->when(filled($request->input('grade')), fn ($query) => $query->where('students.grade', $request->input('grade')))
            ->when(filled($request->input('class')), fn ($query) => $query->where('students.class_name', $request->input('class')))
            ->groupBy('student_fees.student_id')
            ->havingRaw('COALESCE(SUM(GREATEST(student_fees.amount - student_fees.paid_amount, 0)), 0) > 0')
            ->when($reminderScope === 'filtered_overdue', function ($query) use ($today) {
                $query->havingRaw(
                    "SUM(CASE WHEN (student_fees.amount - student_fees.paid_amount) > 0 AND fee_collections.due_date < ? THEN 1 ELSE 0 END) > 0",
                    [$today]
                );
            })
            ->pluck('student_fees.student_id')
            ->map(fn ($studentId) => (int) $studentId)
            ->filter()
            ->values()
            ->all();
    }

    protected function buildFeeNoticeAttachment(Student $student, $studentFees, array $noticeData): array
    {
        $filename = 'bang-ke-hoc-phi-' . $student->student_code . '.pdf';

        try {
            return [
                'content' => $this->feeNoticePdfService->render($student, $studentFees, $noticeData),
                'filename' => $filename,
                'attached' => true,
            ];
        } catch (\Throwable $exception) {
            Log::error('Không thể tạo file PDF thông báo học phí.', [
                'student_id' => $student->id,
                'student_code' => $student->student_code,
                'message' => $exception->getMessage(),
            ]);

            return [
                'content' => null,
                'filename' => null,
                'attached' => false,
            ];
        }
    }

    protected function buildFeeNoticeQueuedModal(Student $student, string $email, bool $refreshQr = false): array
    {
        $usesParentEmail = filled($student->parent_email)
            && Str::lower(trim((string) $student->parent_email)) === Str::lower(trim($email));

        $recipientLabel = $usesParentEmail
            ? html_entity_decode('ph&#7909; huynh')
            : html_entity_decode('&#273;&#7883;a ch&#7881; nh&#7853;n');

        $message = html_entity_decode('Email phi&#7871;u h&#7885;c ph&#237; c&#7911;a h&#7885;c sinh ')
            . ($student->fullname ?: $student->student_code)
            . ' (' . $student->student_code . ') '
            . html_entity_decode('&#273;&#227; &#273;&#432;&#7907;c &#273;&#432;a v&#224;o h&#224;ng &#273;&#7907;i g&#7917;i &#273;&#7871;n ')
            . $recipientLabel . ': ' . $email . '.';

        if ($refreshQr) {
            $message .= ' ' . html_entity_decode('H&#7879; th&#7889;ng s&#7869; t&#7841;o m&#7899;i m&#227; QR tr&#432;&#7899;c khi g&#7917;i.');
        }

        return [
            'icon' => 'success',
            'title' => html_entity_decode('&#272;&#227; x&#7871;p h&#224;ng g&#7917;i email'),
            'text' => $message,
            'confirmButtonText' => html_entity_decode('&#272;&#227; r&#245;'),
            'confirmButtonColor' => '#0ea5e9',
        ];
    }

    protected function buildSingleFeeNoticeFilters(StudentFee $studentFee): array
    {
        return [
            'student_fee_ids' => [(int) $studentFee->id],
        ];
    }

    protected function buildBulkFeeNoticeFiltersFromRequest(Request $request): array
    {
        return array_filter([
            'school_year' => trim((string) $request->input('school_year', '')),
            'semester' => trim((string) $request->input('semester', '')),
        ], fn ($value) => filled($value));
    }

    protected function buildFeeCollectionSuccessModal(string $message): array
    {
        return [
            'icon' => 'success',
            'title' => html_entity_decode('Th&#224;nh c&#244;ng'),
            'text' => $message,
            'confirmButtonText' => 'OK',
            'confirmButtonColor' => '#6d5efc',
            'iconColor' => '#8bd46e',
        ];
    }

    protected function buildFeeNoticeMailMeta(array $noticePayment, string $noticeNumber): array
    {
        $expiresAt = $noticePayment['expires_at'] ?? null;

        return [
            'notice_number' => $noticeNumber,
            'checkout_url' => $noticePayment['checkout_url'] ?? null,
            'qr_image_url' => $noticePayment['qr_image_url'] ?? null,
            'transaction_id' => $noticePayment['transaction_id'] ?? null,
            'expires_at_label' => $expiresAt instanceof Carbon
                ? $expiresAt->format('d/m/Y H:i')
                : (filled($expiresAt) ? Carbon::parse($expiresAt)->format('d/m/Y H:i') : null),
        ];
    }

    protected function getStudentStatementFees(Student $student)
    {
        $studentFeesQuery = StudentFee::statementVisible()
            ->with(['student', 'feeCollection.feeType', 'feeCollection.schoolYear', 'payments'])
            ->where('student_id', $student->id);
        $this->studentFeeBalanceService->applyBalanceAggregates($studentFeesQuery);

        $studentFees = $studentFeesQuery->get();

        return $this->normalizeStudentFees($studentFees, $student);
    }

    protected function getStudentPayerVisibleFees(Student $student)
    {
        $studentFeesQuery = StudentFee::payerVisible()
            ->with(['student', 'feeCollection.feeType', 'feeCollection.schoolYear', 'payments'])
            ->where('student_id', $student->id);
        $this->studentFeeBalanceService->applyBalanceAggregates($studentFeesQuery);

        $studentFees = $studentFeesQuery->get();

        return $this->normalizeStudentFees($studentFees, $student);
    }

    protected function decorateStudentFees($studentFees): \Illuminate\Support\Collection
    {
        return collect($studentFees)
            ->map(function (StudentFee $studentFee) {
                $displayPaidAmount = $this->studentFeeBalanceService->calculateEffectivePaidAmount($studentFee);
                $displayAmount = max((float) $studentFee->amount, $displayPaidAmount);
                $displayRemainingAmount = max(0, $displayAmount - $displayPaidAmount);
                $displayStatus = $displayRemainingAmount <= 0 ? 'paid' : ($displayPaidAmount > 0 ? 'partial' : 'unpaid');
                $completedAt = collect($studentFee->payments ?? [])
                    ->where('status', 'completed')
                    ->map(fn ($payment) => $payment->paid_at ?: $payment->created_at)
                    ->filter()
                    ->sortByDesc(fn ($paidAt) => $paidAt?->timestamp ?? 0)
                    ->first();

                $studentFee->setAttribute('display_paid_amount', $displayPaidAmount);
                $studentFee->setAttribute('display_amount', $displayAmount);
                $studentFee->setAttribute('display_remaining_amount', $displayRemainingAmount);
                $studentFee->setAttribute('display_status', $displayStatus);
                $studentFee->setAttribute('display_completed_at', $completedAt);

                return $studentFee;
            })
            ->values();
    }

    protected function sortStudentFeesForDisplay($studentFees): \Illuminate\Support\Collection
    {
        return collect($studentFees)
            ->sortBy([
                fn (StudentFee $fee) => ($fee->display_status ?? $fee->status) === 'paid' ? 1 : 0,
                fn (StudentFee $fee) => ($fee->display_status ?? $fee->status) === 'partial' ? 0 : 1,
                fn (StudentFee $fee) => $fee->feeCollection?->due_date?->timestamp ?? PHP_INT_MAX,
                fn (StudentFee $fee) => ($fee->display_status ?? $fee->status) === 'paid'
                    ? -1 * (optional($fee->display_completed_at)->timestamp ?? 0)
                    : 0,
                fn (StudentFee $fee) => $fee->feeCollection?->schoolYear?->start_year ?? PHP_INT_MAX,
                fn (StudentFee $fee) => $fee->feeCollection?->feeType?->name ?? '',
            ])
            ->values();
    }

    protected function normalizeStudentFees($studentFees, ?Student $student = null): \Illuminate\Support\Collection
    {
        return $this->sortStudentFeesForDisplay(
            $this->decorateStudentFees(
                collect($studentFees)
            ->sortByDesc(function (StudentFee $studentFee) use ($student) {
                $feeCollection = $studentFee->feeCollection;
                $matchesGrade = $student && filled($feeCollection?->grade) && (string) $feeCollection->grade === (string) $student->grade;
                $specificity = $matchesGrade ? 2 : (filled($feeCollection?->grade) ? 1 : 0);
                $dueTimestamp = optional($feeCollection?->due_date)->timestamp ?? 0;

                return sprintf('%d-%010d-%010d', $specificity, $dueTimestamp, $studentFee->id);
            })
            ->unique(function (StudentFee $studentFee) {
                $feeCollection = $studentFee->feeCollection;
                $termKey = filled($feeCollection?->semester)
                    ? (string) $feeCollection->semester
                    : 'full_year';

                return implode('-', [
                    $studentFee->student_id,
                    $feeCollection?->school_year_id ?? 0,
                    $feeCollection?->fee_type_id ?? 0,
                    $termKey,
                ]);
            })
            )
        );
    }

    protected function getFeeDisplayAmount(StudentFee $studentFee): float
    {
        return (float) ($studentFee->display_amount ?? $studentFee->amount);
    }

    protected function getFeeDisplayPaidAmount(StudentFee $studentFee): float
    {
        return (float) ($studentFee->display_paid_amount ?? $studentFee->paid_amount);
    }

    protected function getFeeDisplayRemainingAmount(StudentFee $studentFee): float
    {
        return (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount);
    }

    protected function getFeeDisplayStatus(StudentFee $studentFee): string
    {
        return (string) ($studentFee->display_status ?? $studentFee->status ?? 'unpaid');
    }

    protected function syncStudentFeeBalances(StudentFee $studentFee): void
    {
        $this->forgetStudentFeeDisplayAttributes($studentFee);
        $this->studentFeeBalanceService->sync($studentFee);
    }

    /**
     * Manual payment recording
     */
    public function recordPayment(Request $request)
    {
        $this->requireInternalUserAbility('canRecordPayments');

        $request->validate([
            'student_fee_id' => 'required|exists:student_fees,id',
            'amount' => 'required|numeric|min:1000',
            'payment_method' => 'required|in:cash,payos',
        ]);

        $studentFee = StudentFee::with(['feeCollection.feeType', 'student', 'feeCollection.schoolYear'])
            ->findOrFail($request->student_fee_id);
        $remainingAmount = $this->getFeeDisplayRemainingAmount($studentFee);

        if ($remainingAmount <= 0 || $this->getFeeDisplayStatus($studentFee) === 'paid') {
            throw ValidationException::withMessages([
                'student_fee_id' => 'Khoản học phí này đã được thanh toán đủ, không thể ghi nhận thêm.',
            ]);
        }

        if ((float) $request->amount > $remainingAmount) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền thanh toán không được vượt quá số còn lại phải thu.',
            ]);
        }

        DB::beginTransaction();
        try {
            $payment = $this->completeStudentFeePayment($studentFee, (float) $request->amount, (string) $request->payment_method);

            DB::commit();
            $this->logAdminAudit('payment.recorded', $payment->fresh(), [
                'student_fee_id' => $studentFee->id,
                'student_code' => $studentFee->student?->student_code,
                'payment_method' => (string) $request->payment_method,
                'amount' => (float) $request->amount,
            ], 'Ghi nhận thanh toán thủ công.');
            return redirect()->route('admin.tuition.payments.index')->with('success', 'Ghi nhận thanh toán thành công');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    public function recordStudentBatchPayment(Request $request)
    {
        $this->requireInternalUserAbility('canRecordPayments');

        $request->validate([
            'student_id' => 'required|exists:students,id',
            'payment_method' => 'required|in:cash,payos',
        ]);

        $student = Student::findOrFail($request->student_id);
        $studentFees = $this->getStudentStatementFees($student)
            ->filter(function (StudentFee $fee) {
                return $this->getFeeDisplayStatus($fee) !== 'paid'
                    && $this->getFeeDisplayRemainingAmount($fee) > 0;
            })
            ->values();

        if ($studentFees->isEmpty()) {
            $message = 'Học sinh này không còn khoản nào cần thu thêm.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }

        DB::beginTransaction();
        try {
            $collectedCount = 0;
            $collectedTotal = 0.0;

            foreach ($studentFees as $studentFee) {
                $remainingAmount = $this->getFeeDisplayRemainingAmount($studentFee);

                if ($remainingAmount <= 0) {
                    continue;
                }

                $this->completeStudentFeePayment($studentFee, $remainingAmount, (string) $request->payment_method);
                $collectedCount++;
                $collectedTotal += $remainingAmount;
            }

            DB::commit();

            $message = 'Đã thu tất cả khoản còn nợ của học sinh ' . ($student->fullname ?? $student->student_code)
                . '. ' . $collectedCount . ' khoản đã chuyển sang trạng thái Đã hoàn tất, tổng thu '
                . number_format($collectedTotal, 0, ',', '.') . 'đ.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                ]);
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();

            $message = 'Có lỗi xảy ra khi thu tất cả: ' . $e->getMessage();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 500);
            }

            return back()->with('error', $message);
        }
    }

    protected function completeStudentFeePayment(StudentFee $studentFee, float $amount, string $paymentMethod): TuitionPayment
    {
        $recordedBy = auth()->user();
        $payerName = trim((string) ($recordedBy?->name ?? 'Nhà trường'));
        $payerRole = $recordedBy?->isAccountant() ? 'Kế toán' : 'Quản trị hệ thống';
        $payment = TuitionPayment::query()
            ->where('student_fee_id', $studentFee->id)
            ->where('payment_method', $paymentMethod)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if ($payment) {
            $payment->update([
                'amount' => $amount,
                'status' => 'completed',
                'paid_at' => now(),
                'payment_data' => json_encode([
                    'source' => 'admin_manual_payment',
                    'payer_name' => $payerName,
                    'payer_role' => $payerRole,
                ], JSON_UNESCAPED_UNICODE),
                'note' => trim(($payment->note ? $payment->note . ' | ' : '') . 'Đã xác nhận thu tiền tại trường'),
            ]);
        } else {
            $payment = TuitionPayment::create([
                'student_fee_id' => $studentFee->id,
                'user_id' => auth()->id(),
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'status' => 'completed',
                'transaction_id' => strtoupper($paymentMethod) . Str::upper(Str::random(8)),
                'paid_at' => now(),
                'payment_data' => json_encode([
                    'source' => 'admin_manual_payment',
                    'payer_name' => $payerName,
                    'payer_role' => $payerRole,
                ], JSON_UNESCAPED_UNICODE),
                'note' => 'Nhà trường ghi nhận thanh toán trực tiếp',
            ]);
        }

        $this->forgetStudentFeeDisplayAttributes($studentFee);
        $this->syncStudentFeeBalances($studentFee->fresh());

        if (!$payment->receipt) {
            PaymentReceipt::create([
                'payment_id' => $payment->id,
                'receipt_number' => 'RCPT' . date('Ymd') . str_pad(PaymentReceipt::count() + 1, 5, '0', STR_PAD_LEFT),
                'student_name' => $studentFee->student->fullname,
                'class_name' => $studentFee->student->class_name,
                'school_year' => $studentFee->feeCollection->schoolYear->name ?? '',
                'fee_type_name' => $studentFee->feeCollection->feeType->name ?? '',
                'amount' => $amount,
                'payment_date' => now()->toDateString(),
            ]);
        }

        $this->paymentReceiptEmailService->queueForPayment($payment, [
            'source' => 'admin_manual_payment',
        ]);

        return $payment;
    }

    protected function forgetStudentFeeDisplayAttributes(StudentFee $studentFee): void
    {
        foreach ([
            'display_paid_amount',
            'display_amount',
            'display_remaining_amount',
            'display_status',
            'display_completed_at',
        ] as $attribute) {
            $studentFee->offsetUnset($attribute);
        }
    }

    /**
     * Payments Management
     */
    public function paymentsIndex(Request $request)
    {
        $this->requireInternalUserAbility('canViewPayments');

        $search = trim((string) $request->get('search', ''));
        $status = trim((string) $request->get('status', ''));
        $method = trim((string) $request->get('method', ''));

        $query = TuitionPayment::query()
            ->with([
                'studentFee:id,student_id,fee_collection_id',
                'studentFee.student:id,fullname',
                'studentFee.feeCollection:id,fee_type_id',
                'studentFee.feeCollection.feeType:id,name',
            ]);

        if ($search) {
            $query->whereHas('studentFee.student', function($q) use ($search) {
                $q->where('fullname', 'like', "%{$search}%")
                  ->orWhere('student_code', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($method) {
            $query->where('payment_method', $method);
        }

        $rawPaymentCount = Cache::remember(
            'admin.tuition.payments.raw-count.' . md5(json_encode([
                'search' => $search,
                'status' => $status,
                'method' => $method,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            now()->addMinutes(self::PAYMENTS_RAW_COUNT_CACHE_MINUTES),
            fn () => (int) (clone $query)->count('payments.id')
        );

        $payments = $query
            ->orderByDesc('created_at')
            ->simplePaginate(30)
            ->withQueryString();

        return view('admin.tuition.payments.index', compact('payments', 'rawPaymentCount'));
    }

    public function paymentsShow($id)
    {
        $this->requireInternalUserAbility('canViewPayments');

        $payment = TuitionPayment::with(['studentFee.student', 'studentFee.feeCollection.feeType', 'receipt'])
            ->findOrFail($id);
        return view('admin.tuition.payments.show', compact('payment'));
    }

    public function paymentsRefund(Request $request, $id)
    {
        $this->requireInternalUserAbility('canRefundPayments');

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => 'Vui lòng nhập lý do hoàn tiền.',
        ]);

        $payment = TuitionPayment::with(['studentFee.student', 'studentFee.feeCollection.feeType', 'receipt'])
            ->findOrFail($id);
        $refundedPayment = $this->tuitionPaymentRefundService->refund($payment, (string) $validated['reason']);

        $this->logAdminAudit('payment.refunded', $refundedPayment, [
            'student_fee_id' => $refundedPayment->student_fee_id,
            'student_code' => $refundedPayment->studentFee?->student?->student_code,
            'transaction_id' => $refundedPayment->transaction_id,
            'amount' => (float) $refundedPayment->amount,
            'reason' => (string) $validated['reason'],
            'receipt_number' => $refundedPayment->receipt?->receipt_number,
        ], 'Hoàn tiền thủ công và đánh dấu biên lai hết hiệu lực.');

        return redirect()
            ->route('admin.tuition.payments.show', $refundedPayment->id)
            ->with('success', 'Đã hoàn tiền và cập nhật lại công nợ học phí.');
    }

    public function paymentsDestroy($id)
    {
        $this->requireInternalUserAbility('canDeletePayments');

        $payment = TuitionPayment::with(['studentFee.student', 'studentFee.feeCollection.feeType', 'receipt'])->findOrFail($id);
        $studentFee = $payment->studentFee;
        $wasCompleted = $payment->status === 'completed';

        DB::transaction(function () use ($payment, $studentFee, $wasCompleted) {
            $payment->delete();

            if ($studentFee && $wasCompleted) {
                $this->syncStudentFeeBalances($studentFee->fresh());
            }
        });

        $this->logAdminAudit('payment.deleted', $payment, [
            'student_fee_id' => $studentFee?->id,
            'student_code' => $studentFee?->student?->student_code,
            'transaction_id' => $payment->transaction_id,
            'amount' => (float) $payment->amount,
            'status' => $payment->status,
            'had_receipt' => $payment->receipt !== null,
            'was_completed' => $wasCompleted,
        ], 'Xóa bản ghi thanh toán.');

        return redirect()->route('admin.tuition.payments.index')->with('success', 'Xóa thanh toán thành công');
    }

    /**
     * Receipts Management
     */
    public function receiptsIndex(Request $request)
    {
        $this->requireInternalUserAbility('canViewReceipts');

        $search = trim((string) $request->get('search', ''));
        $perPage = 20;

        $receiptBaseQuery = $this->applyReceiptIndexFilters(
            $this->makeReceiptIndexBaseQuery(),
            $search
        );

        $rawReceiptCount = Cache::remember(
            'admin.tuition.receipts.raw-count.' . md5($search),
            now()->addMinutes(self::RECEIPTS_RAW_COUNT_CACHE_MINUTES),
            fn () => (int) (clone $receiptBaseQuery)->count('payments.id')
        );
        $groupExpressions = $this->receiptIndexGroupExpressions();

        $receipts = (clone $receiptBaseQuery)
            ->selectRaw($groupExpressions['type'] . ' as receipt_group_type')
            ->selectRaw($groupExpressions['student_id'] . ' as receipt_group_student_id')
            ->selectRaw($groupExpressions['transaction_id'] . ' as receipt_group_transaction_id')
            ->selectRaw($groupExpressions['receipt_id'] . ' as receipt_group_receipt_id')
            ->selectRaw('COUNT(DISTINCT payment_receipts.id) as receipt_count')
            ->selectRaw('MAX(payment_receipts.id) as latest_receipt_id')
            ->selectRaw('SUM(payments.amount) as total_amount')
            ->selectRaw('MAX(payment_receipts.payment_date) as payment_date')
            ->selectRaw("COALESCE(NULLIF(MAX(students.fullname), ''), MAX(payment_receipts.student_name)) as student_name")
            ->selectRaw("NULLIF(MAX(students.student_code), '') as student_code")
            ->selectRaw("COALESCE(NULLIF(MAX(students.class_name), ''), MAX(payment_receipts.class_name)) as class_name")
            ->selectRaw("GROUP_CONCAT(DISTINCT payment_receipts.receipt_number SEPARATOR '||') as receipt_numbers")
            ->selectRaw("COUNT(DISTINCT NULLIF(payment_receipts.fee_type_name, '')) as fee_type_count")
            ->selectRaw("GROUP_CONCAT(DISTINCT NULLIF(payment_receipts.fee_type_name, '') SEPARATOR '||') as fee_type_names")
            ->selectRaw("GROUP_CONCAT(DISTINCT NULLIF(payment_receipts.school_year, '') SEPARATOR '||') as school_year_labels")
            ->selectRaw(
                "CASE WHEN COUNT(DISTINCT COALESCE(NULLIF(payments.payment_method, ''), '__unknown__')) = 1 THEN MAX(payments.payment_method) ELSE 'mixed' END as payment_method"
            )
            ->selectRaw('SUM(CASE WHEN payment_receipts.voided_at IS NOT NULL THEN 1 ELSE 0 END) as voided_count')
            ->selectRaw('MAX(COALESCE(payments.paid_at, payments.created_at)) as latest_payment_at')
            ->selectRaw('MAX(payments.id) as latest_payment_id')
            ->groupByRaw(implode(', ', [
                $groupExpressions['type'],
                $groupExpressions['student_id'],
                $groupExpressions['transaction_id'],
                $groupExpressions['receipt_id'],
            ]))
            ->orderByDesc('latest_payment_at')
            ->orderByDesc('latest_payment_id')
            ->simplePaginate($perPage)
            ->withQueryString();

        $receipts->setCollection(
            $receipts->getCollection()
                ->map(fn ($group) => $this->mapReceiptIndexRow($group))
                ->values()
        );

        return view('admin.tuition.receipts.index', [
            'receipts' => $receipts,
            'search' => $search,
            'rawReceiptCount' => $rawReceiptCount,
        ]);
    }

    public function receiptsShow($id)
    {
        $this->requireInternalUserAbility('canViewReceipts');

        $receipt = PaymentReceipt::with([
            'payment.studentFee.student',
            'payment.studentFee.feeCollection.schoolYear',
            'payment.studentFee.feeCollection.feeType'
        ])->findOrFail($id);

        return view('admin.tuition.receipts.show', compact('receipt'));
    }

    protected function mapReceiptIndexRow($group): array
    {
        $transactionId = trim((string) data_get($group, 'receipt_group_transaction_id', ''));
        $latestReceiptId = (int) data_get($group, 'latest_receipt_id', 0);
        $latestPaymentId = (int) data_get($group, 'latest_payment_id', 0);
        $receiptNumbers = $this->splitReceiptIndexAggregateList(data_get($group, 'receipt_numbers'));
        $feeTypeNames = $this->splitReceiptIndexAggregateList(data_get($group, 'fee_type_names'));
        $schoolYearLabels = $this->splitReceiptIndexAggregateList(data_get($group, 'school_year_labels'));
        $receiptCount = max(
            (int) data_get($group, 'receipt_count', 0),
            count($receiptNumbers),
            $latestReceiptId > 0 ? 1 : 0
        );
        $feeTypeCount = max((int) data_get($group, 'fee_type_count', 0), count($feeTypeNames));
        $isGrouped = $receiptCount > 1 && $transactionId !== '';
        $paymentDateValue = data_get($group, 'payment_date');
        $paymentDate = filled($paymentDateValue) ? Carbon::parse((string) $paymentDateValue) : null;
        $displayReceiptNumber = $isGrouped
            ? 'GD-' . $transactionId
            : ($receiptNumbers[0] ?? ($latestPaymentId > 0 ? 'BL-' . $latestPaymentId : 'N/A'));
        $viewUrl = $isGrouped
            ? route('tuition.receipt.transaction', $transactionId)
            : route('admin.tuition.receipts.show', $latestReceiptId);
        $pdfUrl = $isGrouped
            ? route('tuition.receipt.transaction', ['transactionId' => $transactionId, 'download' => 'pdf'])
            : route('tuition.receipt', ['id' => $latestReceiptId, 'download' => 'pdf']);

        return [
            'display_receipt_number' => $displayReceiptNumber,
            'receipt_count' => $receiptCount,
            'receipt_numbers' => $receiptNumbers,
            'student_name' => (string) data_get($group, 'student_name', 'N/A'),
            'student_code' => (string) data_get($group, 'student_code', ''),
            'class_name' => (string) data_get($group, 'class_name', ''),
            'fee_type_count' => $feeTypeCount,
            'fee_type_names' => $feeTypeNames,
            'school_year_label' => implode(', ', $schoolYearLabels),
            'amount' => (float) data_get($group, 'total_amount', 0),
            'payment_method' => (string) data_get($group, 'payment_method', ''),
            'transaction_id' => $transactionId !== '' ? $transactionId : null,
            'payment_date' => $paymentDate,
            'voided_count' => (int) data_get($group, 'voided_count', 0),
            'is_grouped' => $isGrouped,
            'view_url' => $viewUrl,
            'pdf_url' => $pdfUrl,
        ];
    }

    protected function splitReceiptIndexAggregateList(?string $value): array
    {
        if (!filled($value)) {
            return [];
        }

        return collect(explode('||', (string) $value))
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function buildReceiptIndexGroupKey(TuitionPayment $payment): string
    {
        $studentId = (int) ($payment->studentFee?->student_id ?? 0);
        $transactionId = trim((string) ($payment->transaction_id ?? ''));

        if ($transactionId !== '') {
            return 'student:' . $studentId . '|transaction:' . $transactionId;
        }

        return 'receipt:' . (string) ($payment->receipt?->id ?? $payment->id);
    }

    protected function makeReceiptIndexBaseQuery(): Builder
    {
        return TuitionPayment::query()
            ->join('payment_receipts', 'payment_receipts.payment_id', '=', 'payments.id')
            ->leftJoin('student_fees', 'student_fees.id', '=', 'payments.student_fee_id')
            ->leftJoin('students', 'students.id', '=', 'student_fees.student_id');
    }

    protected function applyReceiptIndexFilters(Builder $query, string $search): Builder
    {
        return $query->when($search !== '', function (Builder $query) use ($search) {
            $keyword = '%' . $search . '%';

            $query->where(function (Builder $searchQuery) use ($keyword) {
                $searchQuery->where('payments.transaction_id', 'like', $keyword)
                    ->orWhere('payment_receipts.receipt_number', 'like', $keyword)
                    ->orWhere('payment_receipts.student_name', 'like', $keyword)
                    ->orWhere('payment_receipts.class_name', 'like', $keyword)
                    ->orWhere('payment_receipts.school_year', 'like', $keyword)
                    ->orWhere('payment_receipts.fee_type_name', 'like', $keyword)
                    ->orWhere('students.student_code', 'like', $keyword)
                    ->orWhere('students.fullname', 'like', $keyword)
                    ->orWhere('students.class_name', 'like', $keyword);
            });
        });
    }

    protected function receiptIndexGroupExpressions(): array
    {
        $hasTransactionExpression = "COALESCE(payments.transaction_id, '') <> ''";

        return [
            'type' => "CASE WHEN {$hasTransactionExpression} THEN 'transaction' ELSE 'receipt' END",
            'student_id' => 'COALESCE(student_fees.student_id, 0)',
            'transaction_id' => "CASE WHEN {$hasTransactionExpression} THEN payments.transaction_id ELSE NULL END",
            'receipt_id' => "CASE WHEN {$hasTransactionExpression} THEN NULL ELSE COALESCE(payment_receipts.id, payments.id) END",
        ];
    }

    protected function normalizeReceiptIndexGroupDescriptor($group): array
    {
        $type = (string) data_get($group, 'receipt_group_type', 'receipt');
        $studentId = (int) data_get($group, 'receipt_group_student_id', 0);
        $transactionId = trim((string) data_get($group, 'receipt_group_transaction_id', ''));
        $receiptId = (int) data_get($group, 'receipt_group_receipt_id', 0);

        if ($type === 'transaction' && $transactionId !== '') {
            return [
                'type' => 'transaction',
                'student_id' => $studentId,
                'transaction_id' => $transactionId,
                'receipt_id' => null,
                'key' => 'student:' . $studentId . '|transaction:' . $transactionId,
            ];
        }

        return [
            'type' => 'receipt',
            'student_id' => $studentId,
            'transaction_id' => null,
            'receipt_id' => $receiptId,
            'key' => $receiptId > 0 ? 'receipt:' . $receiptId : '',
        ];
    }

    protected function applyReceiptIndexPageGroupFilter(Builder $query, $groups): Builder
    {
        $groups = collect($groups)
            ->filter(fn (array $group) => ($group['type'] ?? '') === 'transaction'
                ? filled($group['transaction_id'] ?? null)
                : filled($group['receipt_id'] ?? null))
            ->values();

        if ($groups->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $pageQuery) use ($groups) {
            foreach ($groups as $group) {
                $pageQuery->orWhere(function (Builder $groupQuery) use ($group) {
                    if (($group['type'] ?? '') === 'transaction') {
                        $studentId = (int) ($group['student_id'] ?? 0);

                        if ($studentId > 0) {
                            $groupQuery->where('student_fees.student_id', $studentId);
                        } else {
                            $groupQuery->whereNull('student_fees.student_id');
                        }

                        $groupQuery->where('payments.transaction_id', (string) $group['transaction_id']);

                        return;
                    }

                    $groupQuery->where('payment_receipts.id', (int) $group['receipt_id']);
                });
            }
        });
    }

    protected function buildReceiptIndexGroup($paymentGroup): array
    {
        $payments = collect($paymentGroup)->values();
        $firstPayment = $payments->first();
        $student = $firstPayment?->studentFee?->student;
        $receipts = $payments->pluck('receipt')->filter()->unique('id')->values();
        $latestReceipt = $receipts
            ->sortByDesc(fn (PaymentReceipt $receipt) => sprintf('%020d-%020d', (int) ($receipt->payment_date?->getTimestamp() ?? 0), (int) $receipt->id))
            ->first();
        $latestPayment = $payments
            ->sortByDesc(fn (TuitionPayment $payment) => sprintf('%020d-%020d', (int) (($payment->paid_at ?? $payment->created_at)?->getTimestamp() ?? 0), (int) $payment->id))
            ->first();
        $feeTypeNames = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name ?: $payment->receipt?->fee_type_name)
            ->filter()
            ->unique()
            ->values();
        $schoolYears = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name ?: $payment->receipt?->school_year)
            ->filter()
            ->unique()
            ->values();
        $paymentMethods = $payments
            ->map(fn (TuitionPayment $payment) => (string) ($payment->payment_method ?? ''))
            ->filter()
            ->unique()
            ->values();
        $transactionId = trim((string) ($latestPayment?->transaction_id ?? ''));
        $receiptCount = $receipts->count();
        $isGrouped = $receiptCount > 1 && $transactionId !== '';
        $displayReceiptNumber = $isGrouped
            ? 'GD-' . $transactionId
            : (string) ($latestReceipt?->receipt_number ?? ('BL-' . ($latestPayment?->id ?? 'N/A')));
        $viewUrl = $isGrouped
            ? route('tuition.receipt.transaction', $transactionId)
            : route('admin.tuition.receipts.show', $latestReceipt?->id ?? $latestPayment?->receipt?->id);
        $pdfUrl = $isGrouped
            ? route('tuition.receipt.transaction', ['transactionId' => $transactionId, 'download' => 'pdf'])
            : route('tuition.receipt', ['id' => $latestReceipt?->id ?? $latestPayment?->receipt?->id, 'download' => 'pdf']);
        $paymentDate = $latestReceipt?->payment_date ?: ($latestPayment?->paid_at ?? $latestPayment?->created_at);
        $sortTimestamp = (int) (($paymentDate?->getTimestamp() ?? 0));
        $sortId = (int) ($latestReceipt?->id ?? $latestPayment?->id ?? 0);

        return [
            'display_receipt_number' => $displayReceiptNumber,
            'receipt_count' => $receiptCount,
            'receipt_numbers' => $receipts->pluck('receipt_number')->filter()->values()->all(),
            'student_name' => (string) ($student?->fullname ?? ($latestReceipt?->student_name ?? 'N/A')),
            'student_code' => (string) ($student?->student_code ?? ''),
            'class_name' => (string) ($student?->class_name ?? ($latestReceipt?->class_name ?? '')),
            'fee_type_count' => (int) $feeTypeNames->count(),
            'fee_type_names' => $feeTypeNames->all(),
            'school_year_label' => (string) $schoolYears->join(', '),
            'amount' => (float) $payments->sum('amount'),
            'payment_method' => $paymentMethods->count() === 1 ? (string) $paymentMethods->first() : 'mixed',
            'transaction_id' => $transactionId !== '' ? $transactionId : null,
            'payment_date' => $paymentDate,
            'voided_count' => (int) $receipts->filter(fn (PaymentReceipt $receipt) => filled($receipt->voided_at))->count(),
            'is_grouped' => $isGrouped,
            'view_url' => $viewUrl,
            'pdf_url' => $pdfUrl,
            'sort_timestamp' => $sortTimestamp,
            'sort_id' => $sortId,
        ];
    }

    protected function paginateReceiptGroups(Request $request, $groups, int $perPage = 20): LengthAwarePaginator
    {
        $items = collect($groups)->values();
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $items->forPage($currentPage, $perPage)->values(),
            $items->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
