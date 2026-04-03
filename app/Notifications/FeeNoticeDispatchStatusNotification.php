<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Schema;

class FeeNoticeDispatchStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected array $payload
    ) {
    }

    public function via(object $notifiable): array
    {
        if (!Schema::hasTable('notifications')) {
            return [];
        }

        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload;
    }
}
