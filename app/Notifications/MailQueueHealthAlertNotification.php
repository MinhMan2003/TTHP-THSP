<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Schema;

class MailQueueHealthAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected array $snapshot
    ) {
    }

    public function via(object $notifiable): array
    {
        $channels = [];

        if (Schema::hasTable('notifications')) {
            $channels[] = 'database';
        }

        $channels[] = 'mail';

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $severityLabel = $this->statusLabel();
        $historyUrl = route('admin.tuition.fee-notice-dispatches.index');

        $message = (new MailMessage)
            ->subject('Cảnh báo vận hành email: ' . $severityLabel)
            ->greeting('Xin chào ' . ($notifiable->name ?? 'bạn') . ',')
            ->line('Hệ thống vừa phát hiện bất thường ở luồng gửi email học phí.')
            ->line('Mức độ hiện tại: ' . $severityLabel . '.')
            ->line('Thời điểm kiểm tra: ' . ($this->snapshot['checked_at_label'] ?? now()->format('d/m/Y H:i:s')) . '.');

        foreach (array_slice($this->normalizedAlerts(), 0, 4) as $alert) {
            $message->line('- ' . ($alert['title'] ?? 'Cảnh báo email') . ': ' . ($alert['message'] ?? ''));
        }

        return $message
            ->action('Mở lịch sử nhắc nợ', $historyUrl)
            ->line('Hãy kiểm tra lịch sử gửi email và các lần nhắc nợ gần đây để xử lý sớm.');
    }

    public function toArray(object $notifiable): array
    {
        $alerts = $this->normalizedAlerts();
        $firstAlert = $alerts[0] ?? [];

        return [
            'status' => $this->snapshot['status'] ?? 'warning',
            'status_label' => $this->statusLabel(),
            'checked_at' => $this->snapshot['checked_at'] ?? null,
            'checked_at_label' => $this->snapshot['checked_at_label'] ?? null,
            'title' => (string) ($firstAlert['title'] ?? 'Cảnh báo vận hành email'),
            'summary' => (string) ($firstAlert['message'] ?? 'Hệ thống phát hiện bất thường ở luồng gửi email học phí.'),
            'alerts' => $alerts,
            'metrics' => $this->snapshot['metrics'] ?? [],
            'url' => route('admin.tuition.fee-notice-dispatches.index'),
        ];
    }

    protected function normalizedAlerts(): array
    {
        $alerts = $this->snapshot['alerts'] ?? [];

        return is_array($alerts) ? array_values($alerts) : [];
    }

    protected function statusLabel(): string
    {
        return match ($this->snapshot['status'] ?? 'warning') {
            'critical' => 'Nghiêm trọng',
            'healthy' => 'Ổn định',
            default => 'Cảnh báo',
        };
    }
}
