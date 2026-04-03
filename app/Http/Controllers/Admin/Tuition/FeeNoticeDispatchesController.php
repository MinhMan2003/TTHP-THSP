<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Admin\Concerns\AuthorizesInternalUserAbilities;
use App\Http\Controllers\Controller;
use App\Jobs\SendFeeNoticeEmailJob;
use App\Models\FeeNoticeDispatch;
use App\Models\Student;
use App\Services\FeeNoticeDispatchService;
use App\Services\FeeNoticeTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FeeNoticeDispatchesController extends Controller
{
    use AuthorizesInternalUserAbilities;

    private const OVERVIEW_CACHE_MINUTES = 5;

    public function __construct(
        private readonly FeeNoticeDispatchService $feeNoticeDispatchService,
        private readonly FeeNoticeTemplateService $feeNoticeTemplateService
    ) {
    }

    public function index(Request $request)
    {
        $this->requireInternalUserAbility('canViewFeeNoticeDispatches');

        $search = trim((string) $request->get('search', ''));
        $status = trim((string) $request->get('status', ''));
        $source = trim((string) $request->get('source', ''));
        $dateFrom = trim((string) $request->get('date_from', ''));
        $dateTo = trim((string) $request->get('date_to', ''));
        $filterState = [
            'search' => $search,
            'status' => $status,
            'source' => $source,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $query = FeeNoticeDispatch::query()
            ->with([
                'student:id,student_code,fullname,class_name,grade,school_level,parent_email,email',
                'initiatedBy:id,name,email,role',
            ])
            ->when($search !== '', function ($builder) use ($search) {
                $builder->where(function ($searchQuery) use ($search) {
                    $searchQuery
                        ->where('dispatch_key', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('subject_snapshot', 'like', "%{$search}%")
                        ->orWhere('error_message', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($studentQuery) use ($search) {
                            $studentQuery
                                ->where('student_code', 'like', "%{$search}%")
                                ->orWhere('fullname', 'like', "%{$search}%")
                                ->orWhere('class_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($source !== '', fn ($builder) => $builder->where('trigger_source', $source))
            ->when($dateFrom !== '', fn ($builder) => $builder->whereDate('queued_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($builder) => $builder->whereDate('queued_at', '<=', $dateTo));

        $overview = Cache::remember(
            'admin.tuition.fee_notice_dispatches.overview.' . md5(json_encode($filterState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            now()->addMinutes(self::OVERVIEW_CACHE_MINUTES),
            function () use ($query) {
                $snapshot = DB::query()
                    ->fromSub((clone $query)->toBase(), 'dispatch_snapshot')
                    ->selectRaw('COUNT(*) as total')
                    ->selectRaw("SUM(CASE WHEN status = '" . FeeNoticeDispatch::STATUS_QUEUED . "' THEN 1 ELSE 0 END) as queued")
                    ->selectRaw("SUM(CASE WHEN status = '" . FeeNoticeDispatch::STATUS_PROCESSING . "' THEN 1 ELSE 0 END) as processing")
                    ->selectRaw("SUM(CASE WHEN status = '" . FeeNoticeDispatch::STATUS_SENT . "' THEN 1 ELSE 0 END) as sent")
                    ->selectRaw("SUM(CASE WHEN status = '" . FeeNoticeDispatch::STATUS_FAILED . "' THEN 1 ELSE 0 END) as failed")
                    ->selectRaw("SUM(CASE WHEN status = '" . FeeNoticeDispatch::STATUS_SKIPPED . "' THEN 1 ELSE 0 END) as skipped")
                    ->first();

                return [
                    'total' => (int) ($snapshot->total ?? 0),
                    'queued' => (int) ($snapshot->queued ?? 0),
                    'processing' => (int) ($snapshot->processing ?? 0),
                    'sent' => (int) ($snapshot->sent ?? 0),
                    'failed' => (int) ($snapshot->failed ?? 0),
                    'skipped' => (int) ($snapshot->skipped ?? 0),
                ];
            }
        );

        $dispatches = $query
            ->orderByDesc('queued_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $sourceOptions = collect(Cache::remember(
            'admin.tuition.fee_notice_dispatches.sources',
            now()->addMinutes(5),
            fn () => FeeNoticeDispatch::query()
                ->whereNotNull('trigger_source')
                ->where('trigger_source', '!=', '')
                ->distinct()
                ->orderBy('trigger_source')
                ->pluck('trigger_source')
                ->all()
        ));

        $templateLabels = collect($this->feeNoticeTemplateService->definitions())
            ->mapWithKeys(fn (array $definition, string $templateKey) => [$templateKey => $definition['label']])
            ->all();

        return view('admin.tuition.fee-notice-dispatches.index', [
            'dispatches' => $dispatches,
            'overview' => $overview,
            'search' => $search,
            'status' => $status,
            'source' => $source,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'statusOptions' => FeeNoticeDispatch::statusLabels(),
            'sourceOptions' => $sourceOptions,
            'templateLabels' => $templateLabels,
        ]);
    }

    public function retry(Request $request, FeeNoticeDispatch $dispatch): RedirectResponse
    {
        $this->requireInternalUserAbility('canSendFeeNotices');

        $result = $this->queueRetryDispatch($dispatch, $request->user()?->id, $request->user()?->name);

        return $this->redirectToIndexWithFilters($request)->with($result['flash_type'], $result['message']);
    }

    public function retryBulk(Request $request): RedirectResponse
    {
        $this->requireInternalUserAbility('canSendFeeNotices');

        $validated = $request->validate([
            'dispatch_ids' => 'required|array|min:1',
            'dispatch_ids.*' => 'integer|exists:fee_notice_dispatches,id',
        ]);

        $dispatches = FeeNoticeDispatch::query()
            ->with('student:id,student_code,fullname,parent_email,email')
            ->whereIn('id', $validated['dispatch_ids'])
            ->get();

        $queuedCount = 0;
        $skippedMessages = [];

        foreach ($dispatches as $dispatch) {
            $result = $this->queueRetryDispatch($dispatch, $request->user()?->id, $request->user()?->name);

            if ($result['queued']) {
                $queuedCount++;
                continue;
            }

            $skippedMessages[] = $result['message'];
        }

        if ($queuedCount === 0) {
            return $this->redirectToIndexWithFilters($request)
                ->with('warning', implode(' ', array_unique($skippedMessages)));
        }

        $message = 'Đã xếp hàng gửi lại ' . $queuedCount . ' email nhắc nợ.';

        if ($skippedMessages !== []) {
            $message .= ' Một số bản ghi bị bỏ qua: ' . implode(' ', array_unique($skippedMessages));

            return $this->redirectToIndexWithFilters($request)
                ->with('warning', $message);
        }

        return $this->redirectToIndexWithFilters($request)
            ->with('success', $message);
    }

    protected function queueRetryDispatch(FeeNoticeDispatch $dispatch, ?int $initiatorUserId, ?string $preparedBy): array
    {
        if (in_array($dispatch->status, [FeeNoticeDispatch::STATUS_QUEUED, FeeNoticeDispatch::STATUS_PROCESSING], true)) {
            return [
                'queued' => false,
                'flash_type' => 'warning',
                'message' => 'Một email đang chờ xử lý hoặc đang gửi nên chưa thể xếp hàng lại.',
            ];
        }

        $student = $dispatch->student instanceof Student ? $dispatch->student : null;

        if (!$student) {
            return [
                'queued' => false,
                'flash_type' => 'warning',
                'message' => 'Có bản ghi không thể gửi lại vì học sinh đã không còn trong hệ thống.',
            ];
        }

        $email = $dispatch->email ?: ($student->parent_email ?: $student->email);

        if (!filled($email)) {
            return [
                'queued' => false,
                'flash_type' => 'warning',
                'message' => 'Có bản ghi không thể gửi lại vì học sinh hiện không có email nhận thông báo.',
            ];
        }

        $retryDispatch = $this->feeNoticeDispatchService->createDispatchRecord($student, $email, [
            'batch_key' => $dispatch->batch_key,
            'refresh_qr' => (bool) data_get($dispatch->metadata, 'refresh_qr', false),
            'initiator_user_id' => $initiatorUserId,
            'source' => $dispatch->trigger_source ?: 'manual_retry',
            'reminder_scope' => $dispatch->reminder_scope,
            'base_url' => data_get($dispatch->metadata, 'base_url', config('app.url')),
            'retry_of_dispatch_key' => $dispatch->dispatch_key,
            'template_key' => $dispatch->template_key,
            'notice_filters' => data_get($dispatch->metadata, 'notice_filters', []),
        ]);

        SendFeeNoticeEmailJob::dispatchForRequest($student->id, $email, [
            'refresh_qr' => (bool) data_get($dispatch->metadata, 'refresh_qr', false),
            'prepared_by' => $preparedBy ?: 'Hệ thống',
            'initiator_user_id' => $initiatorUserId,
            'source' => $dispatch->trigger_source ?: 'manual_retry',
            'reminder_scope' => $dispatch->reminder_scope,
            'base_url' => data_get($dispatch->metadata, 'base_url', config('app.url')),
            'dispatch_key' => $retryDispatch->dispatch_key,
            'template_key' => $dispatch->template_key,
            'notice_filters' => data_get($dispatch->metadata, 'notice_filters', []),
        ], $retryDispatch->dispatch_key);

        return [
            'queued' => true,
            'flash_type' => 'success',
            'message' => 'Đã xếp hàng gửi lại email nhắc nợ.',
        ];
    }

    protected function redirectToIndexWithFilters(Request $request): RedirectResponse
    {
        return redirect()->route('admin.tuition.fee-notice-dispatches.index', $request->only([
            'search',
            'status',
            'source',
            'date_from',
            'date_to',
        ]));
    }
}
