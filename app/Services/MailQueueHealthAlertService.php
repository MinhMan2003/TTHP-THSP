<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MailQueueHealthAlertNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MailQueueHealthAlertService
{
    public const CACHE_KEY_LAST_FINGERPRINT = 'tuition:mail-queue-health:last-alert-fingerprint';

    public const CACHE_KEY_LAST_STATUS = 'tuition:mail-queue-health:last-alert-status';

    public function notifyIfNeeded(array $snapshot): array
    {
        $status = (string) ($snapshot['status'] ?? 'healthy');
        $alerts = collect($snapshot['alerts'] ?? [])
            ->filter(fn ($alert) => is_array($alert))
            ->values();

        if ($status === 'healthy' || $alerts->isEmpty()) {
            Cache::forget(self::CACHE_KEY_LAST_FINGERPRINT);
            Cache::forget(self::CACHE_KEY_LAST_STATUS);

            return [
                'notified' => false,
                'reason' => 'healthy',
                'recipient_count' => 0,
                'failed_recipient_count' => 0,
            ];
        }

        $fingerprint = $this->fingerprint($status, $alerts->all(), $snapshot['filters'] ?? []);
        $previousFingerprint = Cache::get(self::CACHE_KEY_LAST_FINGERPRINT);
        $previousStatus = Cache::get(self::CACHE_KEY_LAST_STATUS);

        if ($previousFingerprint === $fingerprint && $previousStatus === $status) {
            return [
                'notified' => false,
                'reason' => 'unchanged',
                'recipient_count' => 0,
                'failed_recipient_count' => 0,
            ];
        }

        $recipients = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_ACCOUNTANT])
            ->orderBy('id')
            ->get();

        $sentCount = 0;
        $failedCount = 0;

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(new MailQueueHealthAlertNotification($snapshot));
                $sentCount++;
            } catch (\Throwable $exception) {
                $failedCount++;

                Log::warning('Mail queue health alert delivery failed for recipient.', [
                    'user_id' => $recipient->id,
                    'email' => $recipient->email,
                    'status' => $status,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $delivered = $sentCount > 0;
        $hasDestinations = $recipients->isNotEmpty();

        if ($delivered || !$hasDestinations) {
            Cache::put(self::CACHE_KEY_LAST_FINGERPRINT, $fingerprint, now()->addDays(7));
            Cache::put(self::CACHE_KEY_LAST_STATUS, $status, now()->addDays(7));
        }

        return [
            'notified' => $delivered,
            'reason' => $delivered ? 'sent' : ($hasDestinations ? 'delivery_failed' : 'no_destinations'),
            'recipient_count' => $sentCount,
            'failed_recipient_count' => $failedCount,
            'fingerprint' => $fingerprint,
        ];
    }

    protected function fingerprint(string $status, array $alerts, array $filters): string
    {
        $normalizedAlerts = collect($alerts)
            ->map(fn (array $alert) => [
                'severity' => (string) ($alert['severity'] ?? 'warning'),
                'title' => (string) ($alert['title'] ?? 'Cảnh báo queue'),
            ])
            ->sortBy(fn (array $alert) => $alert['severity'] . '|' . $alert['title'])
            ->values()
            ->all();

        ksort($filters);

        return hash('sha256', json_encode([
            'status' => $status,
            'filters' => $filters,
            'alerts' => $normalizedAlerts,
        ], JSON_UNESCAPED_UNICODE));
    }
}
