<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class OperationsReadinessService
{
    public const CACHE_KEY = 'tuition:operations-readiness:last-snapshot';

    public function __construct(
        protected OperationsBackupService $operationsBackupService,
        protected MailQueueHealthService $mailQueueHealthService
    ) {
    }

    public function snapshot(): array
    {
        $checkedAt = now();
        $latestBackup = $this->operationsBackupService->latestBackup();
        $queueHealth = $this->mailQueueHealthService->lastSnapshot();
        $appUrl = (string) config('app.url');
        $mailDriver = (string) config('mail.default');
        $queueConnection = (string) config('queue.default');
        $payosConfigured = filled(config('payos.client_id'))
            && filled(config('payos.api_key'))
            && filled(config('payos.checksum_key'));

        $items = [
            $this->makeItem(
                'app_url',
                'Địa chỉ website công khai',
                str_starts_with($appUrl, 'https://') && !str_contains($appUrl, 'localhost') && !str_contains($appUrl, '127.0.0.1')
                    ? 'healthy'
                    : 'warning',
                $appUrl !== '' ? $appUrl : 'Chưa cấu hình APP_URL.'
            ),
            $this->makeItem(
                'mail_delivery',
                'Cấu hình gửi mail thật',
                in_array($mailDriver, ['log', 'array'], true) ? 'warning' : 'healthy',
                'Mailer hiện tại: ' . $mailDriver
            ),
            $this->makeItem(
                'queue_worker',
                'Hàng đợi nền',
                $queueConnection === 'sync' ? 'critical' : 'healthy',
                'Queue connection: ' . $queueConnection
            ),
            $this->makeItem(
                'payos',
                'Cấu hình PayOS',
                $payosConfigured ? 'healthy' : 'warning',
                $payosConfigured ? 'Đã có đủ client_id, api_key và checksum_key.' : 'Chưa đủ thông tin PayOS để thanh toán thật.'
            ),
            $this->backupItem($latestBackup),
            $this->queueHealthItem($queueHealth),
            $this->makeItem(
                'notifications_schema',
                'Schema notification nội bộ',
                Schema::hasTable('notifications') ? 'healthy' : 'warning',
                Schema::hasTable('notifications') ? 'Bảng notifications đã sẵn sàng.' : 'Thiếu bảng notifications cho cảnh báo in-app.'
            ),
        ];

        $summary = [
            'healthy' => collect($items)->where('status', 'healthy')->count(),
            'warning' => collect($items)->where('status', 'warning')->count(),
            'critical' => collect($items)->where('status', 'critical')->count(),
        ];

        return [
            'checked_at' => $checkedAt->toIso8601String(),
            'checked_at_label' => $checkedAt->format('d/m/Y H:i:s'),
            'status' => $summary['critical'] > 0 ? 'critical' : ($summary['warning'] > 0 ? 'warning' : 'healthy'),
            'summary' => $summary,
            'items' => $items,
            'latest_backup' => $latestBackup,
            'queue_health' => $queueHealth,
        ];
    }

    public function storeSnapshot(): array
    {
        $snapshot = $this->snapshot();

        Cache::put(self::CACHE_KEY, $snapshot, now()->addDay());

        return $snapshot;
    }

    public function lastSnapshot(): ?array
    {
        $snapshot = Cache::get(self::CACHE_KEY);

        return is_array($snapshot) ? $snapshot : null;
    }

    public function goLiveChecklist(?array $snapshot = null): array
    {
        $snapshot ??= $this->snapshot();
        $items = collect($snapshot['items'] ?? [])->keyBy('key');

        return [
            [
                'label' => 'Chốt APP_URL bằng domain thật và HTTPS',
                'status' => $items->get('app_url')['status'] ?? 'warning',
                'detail' => $items->get('app_url')['detail'] ?? '',
                'type' => 'auto',
            ],
            [
                'label' => 'Bật mailer thật thay cho log/array',
                'status' => $items->get('mail_delivery')['status'] ?? 'warning',
                'detail' => $items->get('mail_delivery')['detail'] ?? '',
                'type' => 'auto',
            ],
            [
                'label' => 'Đảm bảo queue worker chạy nền',
                'status' => $items->get('queue_worker')['status'] ?? 'critical',
                'detail' => $items->get('queue_worker')['detail'] ?? '',
                'type' => 'auto',
            ],
            [
                'label' => 'Kiểm tra PayOS production và callback domain thật',
                'status' => $items->get('payos')['status'] ?? 'warning',
                'detail' => 'Ngoài cấu hình đủ khóa, vẫn cần test callback/return trên môi trường thật.',
                'type' => 'mixed',
            ],
            [
                'label' => 'Có backup gần nhất và lưu giữ theo vòng đời',
                'status' => $items->get('backup_recent')['status'] ?? 'warning',
                'detail' => $items->get('backup_recent')['detail'] ?? '',
                'type' => 'auto',
            ],
            [
                'label' => 'Thử khôi phục từ bản backup gần nhất',
                'status' => 'manual',
                'detail' => 'Cần thao tác tay trên môi trường thử nghiệm trước khi go-live.',
                'type' => 'manual',
            ],
            [
                'label' => 'Kiểm thử thủ công end-to-end với dữ liệu thật',
                'status' => 'manual',
                'detail' => 'Xác nhận đăng nhập, tra cứu, thanh toán, biên lai, nhắc nợ và hoàn tiền.',
                'type' => 'manual',
            ],
        ];
    }

    protected function backupItem(?array $latestBackup): array
    {
        if (!$latestBackup) {
            return $this->makeItem(
                'backup_recent',
                'Backup dữ liệu gần nhất',
                'warning',
                'Chưa có file backup nào trong thư mục cấu hình.'
            );
        }

        $lastModified = Carbon::parse((string) ($latestBackup['last_modified_at'] ?? now()->toIso8601String()));
        $maxAgeHours = max((int) config('operations.readiness.backup_max_age_hours', 30), 1);
        $isFresh = $lastModified->greaterThanOrEqualTo(now()->subHours($maxAgeHours));

        return $this->makeItem(
            'backup_recent',
            'Backup dữ liệu gần nhất',
            $isFresh ? 'healthy' : 'warning',
            'Bản gần nhất: ' . ($latestBackup['filename'] ?? '---') . ' lúc ' . ($latestBackup['last_modified_label'] ?? '---')
        );
    }

    protected function queueHealthItem(?array $queueHealth): array
    {
        if (!$queueHealth) {
            return $this->makeItem(
                'queue_health_snapshot',
                'Snapshot queue health',
                'warning',
                'Chưa có snapshot queue health gần đây. Hãy kiểm tra scheduler.'
            );
        }

        $checkedAt = Carbon::parse((string) ($queueHealth['checked_at'] ?? now()->toIso8601String()));
        $maxAgeMinutes = max((int) config('operations.readiness.queue_health_max_age_minutes', 90), 1);
        $isFresh = $checkedAt->greaterThanOrEqualTo(now()->subMinutes($maxAgeMinutes));
        $status = (string) ($queueHealth['status'] ?? 'warning');

        if (!$isFresh && $status === 'healthy') {
            $status = 'warning';
        }

        return $this->makeItem(
            'queue_health_snapshot',
            'Snapshot queue health',
            $status,
            'Lần gần nhất: ' . ($queueHealth['checked_at_label'] ?? '---')
        );
    }

    protected function makeItem(string $key, string $label, string $status, string $detail): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'detail' => $detail,
        ];
    }
}
