<?php

namespace App\Services;

use App\Jobs\SendFeeNoticeEmailJob;
use App\Models\FeeNoticeDispatch;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MailQueueHealthService
{
    public const CACHE_KEY = 'tuition:mail-queue-health:last-snapshot';

    public const STALE_JOB_MINUTES = 15;

    public const STALE_DISPATCH_MINUTES = 15;

    public const RECENT_FAILURE_WINDOW_MINUTES = 60;

    public const RECENT_FAILURE_WARNING_COUNT = 3;

    public const RECENT_FAILURE_CRITICAL_COUNT = 8;

    public const PENDING_DELAY_WARNING_COUNT = 3;

    public const PENDING_DELAY_CRITICAL_COUNT = 10;

    public const STALE_DISPATCH_WARNING_COUNT = 1;

    public const STALE_DISPATCH_CRITICAL_COUNT = 5;

    public const FAIL_RATE_WINDOW_HOURS = 24;

    public const FAIL_RATE_MIN_DISPATCHES = 10;

    public const FAIL_RATE_WARNING_PERCENT = 20.0;

    public const FAIL_RATE_CRITICAL_PERCENT = 40.0;

    public function snapshot(array $filters = []): array
    {
        $queue = trim((string) ($filters['queue'] ?? ''));
        $mailType = trim((string) ($filters['mail_type'] ?? ''));
        $dispatchSource = trim((string) ($filters['dispatch_source'] ?? ''));
        $checkedAt = now();

        $pendingDelayedCount = $this->countPendingDelayedJobs($queue);
        $recentFailedJobsCount = $this->countRecentFailedJobs($queue);
        $staleDispatches = $this->recentDispatchesQuery($mailType, $dispatchSource)
            ->where(function ($builder) {
                $builder
                    ->where(function ($query) {
                        $query
                            ->where('status', FeeNoticeDispatch::STATUS_QUEUED)
                            ->where('queued_at', '<=', now()->subMinutes(self::STALE_DISPATCH_MINUTES));
                    })
                    ->orWhere(function ($query) {
                        $query
                            ->where('status', FeeNoticeDispatch::STATUS_PROCESSING)
                            ->where('processing_started_at', '<=', now()->subMinutes(self::STALE_DISPATCH_MINUTES));
                    });
            })
            ->get(['status', 'queued_at', 'processing_started_at', 'metadata']);
        $staleDispatchesCount = $staleDispatches
            ->filter(fn (FeeNoticeDispatch $dispatch) => $queue === '' || $this->resolveDispatchQueue($dispatch) === $queue)
            ->count();

        $dispatches24h = $this->recentDispatchesQuery($mailType, $dispatchSource)
            ->where('queued_at', '>=', now()->subHours(self::FAIL_RATE_WINDOW_HOURS))
            ->get(['status', 'queued_at', 'metadata']);
        $dispatches24h = $dispatches24h
            ->filter(fn (FeeNoticeDispatch $dispatch) => $queue === '' || $this->resolveDispatchQueue($dispatch) === $queue)
            ->values();

        $dispatchTotal24h = $dispatches24h->count();
        $dispatchSent24h = $dispatches24h->where('status', FeeNoticeDispatch::STATUS_SENT)->count();
        $dispatchFailed24h = $dispatches24h->where('status', FeeNoticeDispatch::STATUS_FAILED)->count();
        $dispatchQueued24h = $dispatches24h->where('status', FeeNoticeDispatch::STATUS_QUEUED)->count();
        $dispatchProcessing24h = $dispatches24h->where('status', FeeNoticeDispatch::STATUS_PROCESSING)->count();
        $failureRate24h = $dispatchTotal24h > 0
            ? round(($dispatchFailed24h / $dispatchTotal24h) * 100, 1)
            : 0.0;

        $alerts = collect();

        if ($pendingDelayedCount >= self::PENDING_DELAY_WARNING_COUNT) {
            $alerts->push([
                'severity' => $pendingDelayedCount >= self::PENDING_DELAY_CRITICAL_COUNT ? 'critical' : 'warning',
                'title' => 'Job chờ quá lâu trong queue',
                'message' => 'Có ' . $pendingDelayedCount . ' job mail đã chờ quá ' . self::STALE_JOB_MINUTES . ' phút trong bảng jobs.',
                'metric' => $pendingDelayedCount,
            ]);
        }

        if ($recentFailedJobsCount >= self::RECENT_FAILURE_WARNING_COUNT) {
            $alerts->push([
                'severity' => $recentFailedJobsCount >= self::RECENT_FAILURE_CRITICAL_COUNT ? 'critical' : 'warning',
                'title' => 'Failed job tăng nhanh trong 60 phút',
                'message' => 'Có ' . $recentFailedJobsCount . ' failed job mail mới trong ' . self::RECENT_FAILURE_WINDOW_MINUTES . ' phút gần nhất.',
                'metric' => $recentFailedJobsCount,
            ]);
        }

        if ($staleDispatchesCount >= self::STALE_DISPATCH_WARNING_COUNT) {
            $alerts->push([
                'severity' => $staleDispatchesCount >= self::STALE_DISPATCH_CRITICAL_COUNT ? 'critical' : 'warning',
                'title' => 'Dispatch có dấu hiệu bị treo',
                'message' => 'Có ' . $staleDispatchesCount . ' dispatch mail đang queued hoặc processing quá ' . self::STALE_DISPATCH_MINUTES . ' phút.',
                'metric' => $staleDispatchesCount,
            ]);
        }

        if (
            $dispatchTotal24h >= self::FAIL_RATE_MIN_DISPATCHES
            && $failureRate24h >= self::FAIL_RATE_WARNING_PERCENT
        ) {
            $alerts->push([
                'severity' => $failureRate24h >= self::FAIL_RATE_CRITICAL_PERCENT ? 'critical' : 'warning',
                'title' => 'Tỷ lệ fail 24 giờ vượt ngưỡng',
                'message' => '24 giờ gần nhất có ' . $dispatchFailed24h . '/' . $dispatchTotal24h . ' dispatch thất bại, tương đương ' . number_format($failureRate24h, 1) . '%.',
                'metric' => $failureRate24h,
            ]);
        }

        $status = $alerts->contains(fn (array $alert) => $alert['severity'] === 'critical')
            ? 'critical'
            : ($alerts->isNotEmpty() ? 'warning' : 'healthy');

        return [
            'status' => $status,
            'checked_at' => $checkedAt->toIso8601String(),
            'checked_at_label' => $checkedAt->format('d/m/Y H:i:s'),
            'filters' => [
                'queue' => $queue,
                'mail_type' => $mailType,
                'dispatch_source' => $dispatchSource,
            ],
            'metrics' => [
                'pending_delayed_jobs' => $pendingDelayedCount,
                'recent_failed_jobs' => $recentFailedJobsCount,
                'stale_dispatches' => $staleDispatchesCount,
                'dispatch_total_24h' => $dispatchTotal24h,
                'dispatch_sent_24h' => $dispatchSent24h,
                'dispatch_failed_24h' => $dispatchFailed24h,
                'dispatch_queued_24h' => $dispatchQueued24h,
                'dispatch_processing_24h' => $dispatchProcessing24h,
                'failure_rate_24h' => $failureRate24h,
            ],
            'alerts' => $alerts->values()->all(),
        ];
    }

    public function storeSnapshot(array $filters = []): array
    {
        $snapshot = $this->snapshot($filters);

        Cache::put(self::CACHE_KEY, $snapshot, now()->addDay());

        return $snapshot;
    }

    public function lastSnapshot(): ?array
    {
        $snapshot = Cache::get(self::CACHE_KEY);

        return is_array($snapshot) ? $snapshot : null;
    }

    protected function countPendingDelayedJobs(string $queue): int
    {
        $query = DB::table('jobs')
            ->where('payload', 'like', '%' . addcslashes(SendFeeNoticeEmailJob::class, '\\') . '%')
            ->where('available_at', '<=', now()->subMinutes(self::STALE_JOB_MINUTES)->timestamp);

        if ($queue !== '') {
            $query->where('queue', $queue);
        }

        return $query->count();
    }

    protected function countRecentFailedJobs(string $queue): int
    {
        $query = DB::table('failed_jobs')
            ->where('payload', 'like', '%' . addcslashes(SendFeeNoticeEmailJob::class, '\\') . '%')
            ->where('failed_at', '>=', now()->subMinutes(self::RECENT_FAILURE_WINDOW_MINUTES));

        if ($queue !== '') {
            $query->where('queue', $queue);
        }

        return $query->count();
    }

    protected function recentDispatchesQuery(string $mailType, string $dispatchSource): Builder
    {
        $query = FeeNoticeDispatch::query()
            ->whereNotNull('queued_at');

        if ($mailType !== '') {
            $this->applyMailTypeFilterToDispatchQuery($query, $mailType);
        }

        if ($dispatchSource !== '') {
            $query->where('trigger_source', $dispatchSource);
        }

        return $query;
    }

    protected function applyMailTypeFilterToDispatchQuery(Builder $query, string $mailType): void
    {
        $templateKey = match ($mailType) {
            'due' => 'fee_notice_email_due',
            'overdue' => 'fee_notice_email_overdue',
            default => 'fee_notice_email_manual',
        };

        $query->where('template_key', $templateKey);
    }

    protected function resolveDispatchQueue(FeeNoticeDispatch $dispatch): string
    {
        $metadata = $this->decodeMetadata($dispatch->metadata);

        return (string) ($metadata['queue'] ?? $this->defaultMailQueue());
    }

    protected function decodeMetadata(mixed $metadata): array
    {
        if (is_array($metadata)) {
            return $metadata;
        }

        if (is_string($metadata) && $metadata !== '') {
            $decoded = json_decode($metadata, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    protected function defaultMailQueue(): string
    {
        return (string) config('queue.connections.' . config('queue.default') . '.queue', 'default');
    }
}
