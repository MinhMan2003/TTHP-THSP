<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Controller;
use App\Notifications\FeeNoticeDispatchStatusNotification;
use App\Notifications\MailQueueHealthAlertNotification;
use App\Notifications\NewBankTransferPaymentNotification;
use App\Support\SchemaCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;

class AdminNotificationsController extends Controller
{
    public function menu(Request $request): JsonResponse
    {
        abort_unless($this->canManageNotifications($request), 403);
        abort_unless(SchemaCache::hasTable('notifications'), 404);

        $user = $request->user();
        $supportedTypes = $this->supportedNotificationTypes();
        $redirectTo = trim((string) $request->query('redirect_to', route('admin.tuition.dashboard')));
        $recentNotifications = $this->cachedRecentNotifications($user, $supportedTypes);
        $unreadCount = $this->cachedUnreadCount($user, $supportedTypes);

        return response()->json([
            'unread_count' => $unreadCount,
            'html' => view('admin.partials.notification-menu-content', [
                'notifications' => $recentNotifications
                    ->map(fn (DatabaseNotification $notification) => $this->formatNotification($notification))
                    ->values(),
                'unreadCount' => $unreadCount,
                'redirectTo' => $redirectTo !== '' ? $redirectTo : route('admin.tuition.dashboard'),
            ])->render(),
        ]);
    }

    public function poll(Request $request): JsonResponse
    {
        abort_unless($this->canManageNotifications($request), 403);
        abort_unless(SchemaCache::hasTable('notifications'), 404);

        $user = $request->user();
        $supportedTypes = $this->supportedNotificationTypes();
        $notifications = $this->cachedUnreadNotifications($user, $supportedTypes);
        $unreadCount = $this->cachedUnreadCount($user, $supportedTypes);

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications
                ->map(fn (DatabaseNotification $notification) => $this->formatNotification($notification))
                ->values()
                ->all(),
        ]);
    }

    public function markAsRead(Request $request, string $notificationId)
    {
        abort_unless($this->canManageNotifications($request), 403);
        abort_unless(SchemaCache::hasTable('notifications'), 404);

        $notification = $request->user()
            ->notifications()
            ->whereIn('type', $this->supportedNotificationTypes())
            ->findOrFail($notificationId);

        if (!$notification->read_at) {
            $notification->markAsRead();
        }

        $this->forgetNotificationCache($request);

        return redirect()->to($this->resolveRedirectTarget($request, $notification));
    }

    public function markAllAsRead(Request $request)
    {
        abort_unless($this->canManageNotifications($request), 403);
        abort_unless(SchemaCache::hasTable('notifications'), 404);

        $request->user()
            ->unreadNotifications()
            ->whereIn('type', $this->supportedNotificationTypes())
            ->update(['read_at' => now()]);

        $this->forgetNotificationCache($request);

        return redirect()->to($this->resolveRedirectTarget($request));
    }

    protected function supportedNotificationTypes(): array
    {
        return [
            MailQueueHealthAlertNotification::class,
            FeeNoticeDispatchStatusNotification::class,
            NewBankTransferPaymentNotification::class,
        ];
    }

    protected function canManageNotifications(Request $request): bool
    {
        $user = $request->user();

        return (bool) ($user?->canViewFeeNoticeDispatches() || $user?->canSendFeeNotices());
    }

    protected function resolveRedirectTarget(Request $request, ?DatabaseNotification $notification = null): string
    {
        $target = (string) $request->input('redirect_to', (string) data_get($notification?->data, 'url', route('admin.tuition.dashboard')));

        return $target !== '' ? $target : route('admin.tuition.dashboard');
    }

    protected function forgetNotificationCache(Request $request): void
    {
        $user = $request->user();

        if (!$user) {
            return;
        }

        $prefix = 'admin_notifications:' . $user->getAuthIdentifier();
        Cache::forget($prefix . ':latest_recent');
        Cache::forget($prefix . ':latest_unread');
        Cache::forget($prefix . ':unread_count');
    }

    protected function cachedRecentNotifications($user, array $supportedTypes)
    {
        $prefix = 'admin_notifications:' . $user->getAuthIdentifier();

        return Cache::remember($prefix . ':latest_recent', now()->addSeconds(15), function () use ($user, $supportedTypes) {
            return $user->notifications()
                ->whereIn('type', $supportedTypes)
                ->latest()
                ->limit(5)
                ->get();
        });
    }

    protected function cachedUnreadNotifications($user, array $supportedTypes)
    {
        $prefix = 'admin_notifications:' . $user->getAuthIdentifier();

        return Cache::remember($prefix . ':latest_unread', now()->addSeconds(15), function () use ($user, $supportedTypes) {
            return $user->unreadNotifications()
                ->whereIn('type', $supportedTypes)
                ->latest()
                ->limit(10)
                ->get();
        });
    }

    protected function cachedUnreadCount($user, array $supportedTypes): int
    {
        $prefix = 'admin_notifications:' . $user->getAuthIdentifier();

        return (int) Cache::remember($prefix . ':unread_count', now()->addSeconds(15), function () use ($user, $supportedTypes) {
            return $user->unreadNotifications()
                ->whereIn('type', $supportedTypes)
                ->count();
        });
    }

    protected function formatNotification(DatabaseNotification $notification): array
    {
        $data = (array) $notification->data;

        return [
            'id' => (string) $notification->id,
            'type' => (string) $notification->type,
            'notification_type' => (string) ($data['notification_type'] ?? 'admin_notice'),
            'title' => (string) ($data['title'] ?? 'Thông báo quản trị'),
            'summary' => (string) ($data['summary'] ?? 'Bạn có một thông báo mới.'),
            'severity' => (string) ($data['severity'] ?? 'info'),
            'status' => (string) ($data['status'] ?? ''),
            'status_label' => (string) ($data['status_label'] ?? ''),
            'url' => (string) ($data['url'] ?? route('admin.tuition.dashboard')),
            'button_label' => (string) ($data['button_label'] ?? 'Xem chi tiết'),
            'dispatch_key' => (string) ($data['dispatch_key'] ?? ''),
            'transaction_id' => (string) ($data['transaction_id'] ?? ''),
            'payment_count' => (int) ($data['payment_count'] ?? 0),
            'student_count' => (int) ($data['student_count'] ?? 0),
            'amount_total_label' => (string) ($data['amount_total_label'] ?? ''),
            'created_at' => optional($notification->created_at)?->toIso8601String(),
            'created_at_human' => optional($notification->created_at)?->diffForHumans(),
            'read_at' => optional($notification->read_at)?->toIso8601String(),
        ];
    }
}
