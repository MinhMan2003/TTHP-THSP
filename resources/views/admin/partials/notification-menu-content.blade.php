<div class="p-3 border-bottom">
    <div class="d-flex justify-content-between align-items-start gap-3">
        <div>
            <div class="fw-semibold">Thông báo quản trị</div>
            <div class="small text-muted mt-1">Cập nhật kết quả gửi email và cảnh báo vận hành trong khu quản trị.</div>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('admin.tuition.notifications.mark-all-read') }}">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">Đọc hết</button>
            </form>
        @endif
    </div>
</div>

@forelse($notifications as $notification)
    @php
        $notificationSeverity = (string) ($notification['severity'] ?? 'info');
        $notificationStatusClass = match ($notificationSeverity) {
            'success' => 'text-bg-success',
            'error' => 'text-bg-danger',
            'warning' => 'text-bg-warning',
            default => 'text-bg-primary',
        };
        $notificationStatusLabel = (string) ($notification['status_label'] ?? 'Thông báo');
        $notificationUrl = (string) ($notification['url'] ?? route('admin.tuition.dashboard'));
        $notificationButtonLabel = (string) ($notification['button_label'] ?? 'Xem chi tiết');
        $isUnread = empty($notification['read_at']);
    @endphp
    <div class="p-3 border-bottom {{ $isUnread ? 'bg-light-subtle' : '' }}">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="min-w-0">
                <div class="fw-semibold">{{ $notification['title'] ?? 'Thông báo quản trị' }}</div>
                <div class="small text-muted mt-1">{{ $notification['summary'] ?? 'Bạn có một thông báo mới trong hệ thống.' }}</div>
                <div class="d-flex align-items-center gap-2 flex-wrap mt-2">
                    <span class="badge {{ $notificationStatusClass }}">{{ $notificationStatusLabel }}</span>
                    <span class="small text-muted">{{ $notification['created_at_human'] ?? '' }}</span>
                </div>
            </div>
            @if($isUnread)
                <span class="badge rounded-pill text-bg-danger">Mới</span>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.tuition.notifications.mark-read', $notification['id']) }}" class="mt-3">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ $notificationUrl }}">
            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill">{{ $notificationButtonLabel }}</button>
        </form>
    </div>
@empty
    <div class="p-3 text-muted small">Chưa có thông báo quản trị nào được ghi nhận.</div>
@endforelse

<div class="p-3 bg-light border-top">
    <a href="{{ route('admin.tuition.fee-notice-dispatches.index') }}" class="btn btn-sm btn-primary rounded-pill w-100">
        Mở lịch sử gửi mail
    </a>
</div>
