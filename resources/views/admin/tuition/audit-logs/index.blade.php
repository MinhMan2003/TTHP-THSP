@extends('admin.tuition.layout')

@section('title', 'Nhật ký thao tác')
@section('page-title', 'Nhật ký thao tác')
@section('page-description', 'Theo dõi các thao tác nhạy cảm của admin và kế toán trên dữ liệu học phí.')

@section('content')
@php
    $formatNumber = static fn ($value) => number_format((float) $value, 0, ',', '.');

    $metadataLabels = [
        'file_name' => 'Tên file',
        'processed_rows' => 'Số dòng xử lý',
        'created_count' => 'Thêm mới',
        'updated_count' => 'Cập nhật',
        'skipped_count' => 'Bỏ qua',
        'error_count' => 'Lỗi',
        'student_code' => 'Mã học sinh',
        'student_fee_id' => 'ID khoản thu',
        'transaction_id' => 'Mã giao dịch',
        'receipt_number' => 'Số biên lai',
        'payment_method' => 'Phương thức',
        'amount' => 'Số tiền',
        'amount_delta' => 'Chênh lệch',
        'old_status' => 'Trạng thái cũ',
        'new_status' => 'Trạng thái mới',
        'reason' => 'Lý do',
        'status' => 'Trạng thái',
        'had_receipt' => 'Có biên lai',
        'was_completed' => 'Đã hoàn tất',
        'student_id' => 'ID học sinh',
        'student_count' => 'Số học sinh',
        'fee_count' => 'Số khoản thu',
        'paid_count' => 'Số khoản đã thu',
        'receipt_count' => 'Số biên lai',
        'generated_count' => 'Số khoản phát sinh',
        'sent_count' => 'Số phiếu gửi',
        'successful_count' => 'Thành công',
        'failed_count' => 'Thất bại',
        'old_amount' => 'Số tiền cũ',
        'new_amount' => 'Số tiền mới',
        'old_due_date' => 'Hạn cũ',
        'new_due_date' => 'Hạn mới',
        'old_name' => 'Tên cũ',
        'new_name' => 'Tên mới',
        'old_discount_amount' => 'Giảm cũ',
        'new_discount_amount' => 'Giảm mới',
        'old_discount_percent' => 'Tỷ lệ giảm cũ',
        'new_discount_percent' => 'Tỷ lệ giảm mới',
        'closure_date' => 'Ngày chốt ca',
        'cash_total' => 'Tiền mặt',
        'payos_total' => 'PayOS',
        'refund_total' => 'Hoàn tiền',
        'net_total' => 'Thực thu',
        'notes' => 'Ghi chú',
        'label' => 'Nhãn',
        'type' => 'Loại',
        'id' => 'ID',
    ];

    $actionBadgeClass = static function (string $action): string {
        return match (true) {
            \Illuminate\Support\Str::contains($action, ['deleted', 'refunded']) => 'text-bg-danger-subtle text-danger',
            \Illuminate\Support\Str::contains($action, ['imported', 'created', 'generated', 'recorded', 'closed']) => 'text-bg-success-subtle text-success',
            \Illuminate\Support\Str::contains($action, ['updated', 'adjusted', 'status_updated', 'sent']) => 'text-bg-warning-subtle text-warning-emphasis',
            default => 'text-bg-secondary-subtle text-secondary-emphasis',
        };
    };

    $keyLabel = static function (string $key) use ($metadataLabels): string {
        $normalized = \Illuminate\Support\Str::afterLast($key, '.');

        return $metadataLabels[$key]
            ?? $metadataLabels[$normalized]
            ?? \Illuminate\Support\Str::of($normalized)->replace(['_', '.'], ' ')->title()->value();
    };

    $formatMetadataValue = static function (string $key, mixed $value) use ($formatNumber): string {
        if ($value === null || $value === '') {
            return 'Không có';
        }

        if (is_bool($value)) {
            return $value ? 'Có' : 'Không';
        }

        if (is_numeric($value)) {
            $lowerKey = \Illuminate\Support\Str::lower($key);

            if (\Illuminate\Support\Str::contains($lowerKey, ['amount', 'total', 'paid', 'remaining', 'refund', 'delta'])) {
                return $formatNumber($value) . 'đ';
            }

            if (\Illuminate\Support\Str::contains($lowerKey, ['percent', 'rate'])) {
                return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') . '%';
            }

            return $formatNumber($value);
        }

        if (is_array($value)) {
            if ($value === []) {
                return 'Không có';
            }

            if (array_is_list($value)) {
                return collect($value)
                    ->map(fn ($item) => is_scalar($item) || $item === null ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                    ->filter(fn ($item) => filled($item))
                    ->take(6)
                    ->implode(', ');
            }

            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return 'Không có';
            }

            return $trimmed;
        }

        return (string) $value;
    };

    $flattenMetadata = function (array $metadata, string $prefix = '') use (&$flattenMetadata, $keyLabel, $formatMetadataValue): array {
        $rows = [];

        foreach ($metadata as $key => $value) {
            $fullKey = $prefix !== '' ? $prefix . '.' . $key : (string) $key;

            if (is_array($value) && !array_is_list($value) && $value !== []) {
                foreach ($flattenMetadata($value, $fullKey) as $nestedRow) {
                    $rows[] = $nestedRow;
                }

                continue;
            }

            $rows[] = [
                'key' => $fullKey,
                'label' => $keyLabel($fullKey),
                'value' => $formatMetadataValue($fullKey, $value),
            ];
        }

        return $rows;
    };

    $buildHighlights = static function (array $metadata) use ($keyLabel, $formatMetadataValue): array {
        $priorityKeys = [
            'file_name',
            'processed_rows',
            'created_count',
            'updated_count',
            'skipped_count',
            'error_count',
            'student_code',
            'transaction_id',
            'receipt_number',
            'payment_method',
            'amount',
            'old_status',
            'new_status',
            'reason',
        ];

        $highlights = [];

        foreach ($priorityKeys as $key) {
            if (!array_key_exists($key, $metadata) || $metadata[$key] === null || $metadata[$key] === '') {
                continue;
            }

            $highlights[] = [
                'label' => $keyLabel($key),
                'value' => $formatMetadataValue($key, $metadata[$key]),
            ];

            if (count($highlights) === 4) {
                break;
            }
        }

        if ($highlights !== []) {
            return $highlights;
        }

        foreach ($metadata as $key => $value) {
            if (is_array($value) && !array_is_list($value)) {
                continue;
            }

            $formatted = $formatMetadataValue((string) $key, $value);

            if ($formatted === 'Không có') {
                continue;
            }

            $highlights[] = [
                'label' => $keyLabel((string) $key),
                'value' => \Illuminate\Support\Str::limit($formatted, 40),
            ];

            if (count($highlights) === 4) {
                break;
            }
        }

        return $highlights;
    };

    $browserLabel = static function (?string $userAgent): string {
        $userAgent = trim((string) $userAgent);

        if ($userAgent === '') {
            return 'Không ghi nhận';
        }

        return match (true) {
            \Illuminate\Support\Str::contains($userAgent, 'Edg/') => 'Microsoft Edge',
            \Illuminate\Support\Str::contains($userAgent, 'Chrome/') => 'Google Chrome',
            \Illuminate\Support\Str::contains($userAgent, 'Firefox/') => 'Mozilla Firefox',
            \Illuminate\Support\Str::contains($userAgent, 'Safari/') && !\Illuminate\Support\Str::contains($userAgent, 'Chrome/') => 'Safari',
            default => 'Trình duyệt khác',
        };
    };

    $platformLabel = static function (?string $userAgent): string {
        $userAgent = trim((string) $userAgent);

        if ($userAgent === '') {
            return 'Không rõ';
        }

        return match (true) {
            \Illuminate\Support\Str::contains($userAgent, 'Windows') => 'Windows',
            \Illuminate\Support\Str::contains($userAgent, ['Macintosh', 'Mac OS']) => 'macOS',
            \Illuminate\Support\Str::contains($userAgent, 'Android') => 'Android',
            \Illuminate\Support\Str::contains($userAgent, ['iPhone', 'iPad']) => 'iOS',
            \Illuminate\Support\Str::contains($userAgent, 'Linux') => 'Linux',
            default => 'Thiết bị khác',
        };
    };
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-tuition-audit-logs-index.css') }}?v=1">
@endpush
{{--
<style>
    .audit-log-table {
        table-layout: auto;
        min-width: 1180px;
    }

    .audit-log-table th {
        font-size: 0.78rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .audit-log-table td {
        vertical-align: top;
        padding-top: 1.15rem;
        padding-bottom: 1.15rem;
    }

    .audit-log-table td,
    .audit-log-table th {
        word-break: break-word;
        overflow-wrap: anywhere;
    }

    .audit-log-cell-muted {
        color: #6c7d95;
    }

    .audit-log-stt-column {
        width: 86px;
        min-width: 86px;
        text-align: center;
    }

    .audit-log-index-badge {
        display: grid;
        justify-items: center;
        gap: 0.18rem;
        padding: 0.58rem 0.45rem;
        border: 1px solid #d9e7fb;
        border-radius: 0.95rem;
        background: linear-gradient(180deg, #ffffff 0%, #f4f8ff 100%);
    }

    .audit-log-index-number {
        font-size: 1.15rem;
        line-height: 1;
        font-weight: 800;
        color: #1e4f86;
    }

    .audit-log-index-meta {
        font-size: 0.7rem;
        line-height: 1.15;
        color: #6c7d95;
        text-align: center;
        word-break: break-word;
    }

    .audit-log-time {
        display: grid;
        gap: 0.18rem;
        line-height: 1.15;
    }

    .audit-log-time-date {
        font-size: 1.08rem;
        font-weight: 800;
        color: #1f3f67;
    }

    .audit-log-time-clock {
        font-size: 1rem;
        font-weight: 700;
        color: #365b8a;
    }

    .audit-log-primary {
        display: block;
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.35;
        color: #1d3558;
    }

    .audit-log-secondary {
        display: block;
        margin-top: 0.22rem;
        font-size: 0.88rem;
        line-height: 1.45;
        color: #6c7d95;
    }

    .audit-log-pill-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.42rem;
        margin-top: 0.7rem;
    }

    .audit-log-code {
        display: inline-flex;
        max-width: 100%;
        padding: 0.18rem 0.5rem;
        border-radius: 999px;
        background: #f3f7ff;
        color: #5272a3;
        font-size: 0.75rem;
        line-height: 1.2;
    }

    .audit-log-summary-list {
        display: grid;
        gap: 0.45rem;
    }

    .audit-log-summary-item {
        display: grid;
        gap: 0.16rem;
        padding: 0.45rem 0.6rem;
        border-left: 3px solid #d8e6fb;
        border-radius: 0.72rem;
        background: #f8fbff;
    }

    .audit-log-summary-label {
        display: block;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #6d84a7;
    }

    .audit-log-summary-value {
        display: block;
        font-size: 0.92rem;
        font-weight: 700;
        color: #244f82;
        word-break: break-word;
    }

    .audit-log-description {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .audit-log-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: 0.55rem;
        font-size: 0.9rem;
        font-weight: 700;
        color: #1d65ff;
        text-decoration: none;
        background: none;
        border: none;
        padding: 0;
    }

    .audit-log-detail-panel {
        margin: 0 1.25rem 1.25rem;
        padding: 1rem;
        border: 1px solid #dbe7fb;
        border-radius: 1.1rem;
        background: linear-gradient(180deg, #fbfdff 0%, #f5f9ff 100%);
    }

    .audit-log-detail-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.9rem;
    }

    .audit-log-detail-card {
        height: 100%;
        padding: 0.9rem 1rem;
        border: 1px solid #d7e5fb;
        border-radius: 1rem;
        background: #fff;
    }

    .audit-log-detail-card h6 {
        margin-bottom: 0.75rem;
        font-size: 0.8rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #6d84a7;
    }

    .audit-log-meta-list {
        display: grid;
        gap: 0.55rem;
    }

    .audit-log-meta-item {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding-bottom: 0.55rem;
        border-bottom: 1px dashed #e3ecfb;
    }

    .audit-log-meta-item:last-child {
        padding-bottom: 0;
        border-bottom: none;
    }

    .audit-log-meta-label {
        flex: 0 0 42%;
        font-size: 0.83rem;
        font-weight: 700;
        color: #6d84a7;
    }

    .audit-log-meta-value {
        flex: 1 1 auto;
        min-width: 0;
        text-align: right;
        color: #203c61;
        word-break: break-word;
    }

    .audit-log-context-list {
        display: grid;
        gap: 0.7rem;
    }

    .audit-log-context-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        max-width: 100%;
        padding: 0.38rem 0.7rem;
        border-radius: 999px;
        background: #eef5ff;
        color: #446790;
        font-size: 0.78rem;
        font-weight: 600;
    }

    .audit-log-agent {
        margin-top: 0.8rem;
        padding: 0.8rem 0.9rem;
        border-radius: 0.9rem;
        background: #f8fbff;
        border: 1px solid #dce8fb;
        color: #587290;
        font-size: 0.82rem;
        word-break: break-word;
    }

    .audit-log-empty {
        min-width: 140px;
        padding: 0.85rem;
        border: 1px dashed #d6e3f8;
        border-radius: 0.95rem;
        text-align: center;
        color: #7a8aa2;
        background: #fbfdff;
    }

    .audit-log-header-note {
        max-width: 520px;
    }

    .audit-log-overview-card .card-body {
        padding: 1rem 1.05rem;
    }

    .audit-log-overview-card .display-6 {
        font-size: 2rem;
        line-height: 1;
    }

    .audit-log-filter-card .card-body {
        padding: 1rem 1.1rem;
    }

    .audit-log-filter-form .form-label {
        margin-bottom: 0.38rem;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #6d84a7;
    }

    .audit-log-filter-form .form-control,
    .audit-log-filter-form .form-select,
    .audit-log-filter-form .btn {
        min-height: 42px;
    }

    .audit-log-list-header {
        padding: 0.95rem 1.1rem;
    }

    @media (max-width: 1399.98px) {
        .audit-log-detail-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 991.98px) {
        .audit-log-table {
            min-width: 1200px;
        }
    }

    @media (max-width: 767.98px) {
        .audit-log-overview-row {
            --bs-gutter-x: 0.75rem;
            --bs-gutter-y: 0.75rem;
        }

        .audit-log-overview-card .card-body {
            padding: 0.78rem 0.82rem;
        }

        .audit-log-overview-card .display-6 {
            font-size: 1.42rem;
        }

        .audit-log-overview-card .small.text-muted.text-uppercase {
            font-size: 0.67rem;
            margin-bottom: 0.24rem !important;
        }

        .audit-log-overview-card .text-muted.small:last-child {
            font-size: 0.74rem;
            line-height: 1.35;
        }

        .audit-log-filter-card .card-body {
            padding: 0.82rem;
        }

        .audit-log-filter-form {
            --bs-gutter-x: 0.6rem;
            --bs-gutter-y: 0.65rem;
        }

        .audit-log-filter-form .form-label {
            margin-bottom: 0.28rem;
            font-size: 0.68rem;
        }

        .audit-log-filter-form .form-control,
        .audit-log-filter-form .form-select,
        .audit-log-filter-form .btn {
            min-height: 38px;
            font-size: 0.88rem;
        }

        .audit-log-list-header {
            padding: 0.8rem 0.9rem;
        }

        .audit-log-list-header h6 {
            font-size: 1rem;
        }

        .audit-log-header-note {
            font-size: 0.78rem;
            line-height: 1.35;
        }

        .audit-log-table {
            min-width: 0;
            table-layout: auto;
        }

        .audit-log-table thead {
            display: none;
        }

        .audit-log-table,
        .audit-log-table tbody,
        .audit-log-table tr,
        .audit-log-table td {
            display: block;
            width: 100%;
        }

        .audit-log-row {
            display: grid;
            grid-template-columns: 78px minmax(0, 1fr);
            grid-template-areas:
                "index time"
                "actor action"
                "subject subject"
                "description description"
                "data data"
                "context context";
            gap: 0.55rem;
            margin: 0.65rem;
            padding: 0.65rem;
            border: 1px solid #dbe7fb;
            border-radius: 1.05rem;
            background: #fff;
            box-shadow: 0 12px 28px rgba(36, 79, 130, 0.08);
        }

        .audit-log-row > td {
            min-width: 0;
            padding: 0.56rem 0.6rem;
            border: 1px solid #e2ebfb;
            border-radius: 0.82rem;
            background: #f9fbff;
        }

        .audit-log-row > td::before {
            content: attr(data-label);
            display: block;
            margin-bottom: 0.28rem;
            font-size: 0.67rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #6d84a7;
        }

        .audit-log-row > td:nth-child(1) { grid-area: index; }
        .audit-log-row > td:nth-child(2) { grid-area: time; }
        .audit-log-row > td:nth-child(3) { grid-area: actor; }
        .audit-log-row > td:nth-child(4) { grid-area: action; }
        .audit-log-row > td:nth-child(5) { grid-area: subject; }
        .audit-log-row > td:nth-child(6) { grid-area: description; }
        .audit-log-row > td:nth-child(7) { grid-area: data; }
        .audit-log-row > td:nth-child(8) { grid-area: context; }

        .audit-log-row > td[data-label="Mô tả"],
        .audit-log-row > td[data-label="Dữ liệu"],
        .audit-log-row > td[data-label="Ngữ cảnh"] {
            grid-column: 1 / -1;
        }

        .audit-log-row > td[data-label="STT"] {
            text-align: center;
        }

        .audit-log-row > td[data-label="STT"]::before {
            text-align: center;
        }

        .audit-log-row > td[data-label="Thời gian"] .audit-log-cell-muted {
            display: none;
        }

        .audit-log-row > td[data-label="STT"],
        .audit-log-row > td[data-label="Thời gian"] {
            min-height: 78px;
        }

        .audit-log-row > td[data-label="Người thao tác"],
        .audit-log-row > td[data-label="Hành động"] {
            min-height: 96px;
        }

        .audit-log-row > td:nth-child(6),
        .audit-log-row > td:nth-child(7),
        .audit-log-row > td:nth-child(8) {
            grid-column: 1 / -1;
        }

        .audit-log-row > td:nth-child(1) {
            text-align: center;
            padding: 0.5rem 0.35rem;
        }

        .audit-log-row > td:nth-child(1)::before {
            text-align: center;
            margin-bottom: 0.18rem;
        }

        .audit-log-row > td:nth-child(2) .audit-log-cell-muted {
            display: none;
        }

        .audit-log-row > td:nth-child(1),
        .audit-log-row > td:nth-child(2) {
            min-height: 72px;
        }

        .audit-log-row > td:nth-child(3),
        .audit-log-row > td:nth-child(4) {
            min-height: 86px;
        }

        .audit-log-detail-row {
            margin-top: -0.35rem;
        }

        .audit-log-detail-row > td {
            padding: 0;
            border: none;
        }

        .audit-log-time {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 0.2rem 0.45rem;
        }

        .audit-log-time-date {
            font-size: 0.92rem;
        }

        .audit-log-time-clock {
            font-size: 0.8rem;
        }

        .audit-log-primary {
            font-size: 0.92rem;
            line-height: 1.28;
        }

        .audit-log-secondary {
            margin-top: 0.12rem;
            font-size: 0.79rem;
            line-height: 1.35;
        }

        .audit-log-summary-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(82px, 1fr));
            gap: 0.36rem;
        }

        .audit-log-summary-item {
            min-width: 0;
            padding: 0.38rem 0.46rem;
        }

        .audit-log-context-list {
            display: flex;
            gap: 0.36rem;
            flex-wrap: wrap;
        }

        .audit-log-context-chip {
            justify-content: center;
            flex: 0 1 auto;
            white-space: nowrap;
            font-size: 0.72rem;
            padding: 0.3rem 0.48rem;
            text-align: center;
        }

        .audit-log-pill-row {
            gap: 0.3rem;
            margin-top: 0.45rem;
        }

        .audit-log-row > td[data-label="Người thao tác"] .audit-log-primary,
        .audit-log-row > td[data-label="Đối tượng"] .audit-log-primary,
        .audit-log-row > td[data-label="Hành động"] .audit-log-primary {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .audit-log-row > td[data-label="Người thao tác"] .audit-log-secondary,
        .audit-log-row > td[data-label="Đối tượng"] .audit-log-secondary {
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .audit-log-row > td:nth-child(3) .audit-log-primary,
        .audit-log-row > td:nth-child(4) .audit-log-primary,
        .audit-log-row > td:nth-child(5) .audit-log-primary {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .audit-log-row > td:nth-child(3) .audit-log-secondary,
        .audit-log-row > td:nth-child(5) .audit-log-secondary {
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .audit-log-link {
            margin-top: 0.42rem;
            font-size: 0.82rem;
        }

        .audit-log-index-badge {
            min-height: 0;
            padding: 0.35rem 0.3rem;
        }

        .audit-log-index-number {
            font-size: 0.96rem;
        }

        .audit-log-index-meta {
            font-size: 0.63rem;
        }

        .audit-log-meta-item {
            display: grid;
            gap: 0.2rem;
        }

        .audit-log-meta-label,
        .audit-log-meta-value {
            flex: none;
            text-align: left;
        }

        .audit-log-detail-panel {
            margin: 0 0.85rem 0.85rem;
            padding: 0.85rem;
        }

        .audit-log-detail-grid {
            grid-template-columns: 1fr;
        }

        .audit-log-description {
            -webkit-line-clamp: 2;
        }
    }

    @media (max-width: 339.98px) {
        .audit-log-row {
            grid-template-columns: 1fr;
            grid-template-areas:
                "index"
                "time"
                "actor"
                "action"
                "subject"
                "description"
                "data"
                "context";
            gap: 0.65rem;
            margin: 0.6rem;
            padding: 0.6rem;
        }

        .audit-log-row > td[data-label="Mô tả"],
        .audit-log-row > td[data-label="Dữ liệu"],
        .audit-log-row > td[data-label="Ngữ cảnh"] {
            grid-column: auto;
        }

        .audit-log-summary-item {
            min-width: 104px;
        }

        .audit-log-index-badge {
            padding: 0.45rem 0.35rem;
        }

        .audit-log-header-note {
            font-size: 0.74rem;
        }
    }
</style>
--}}

<div class="row g-3 mb-4 audit-log-overview-row">
    <div class="col-6 col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 audit-log-overview-card">
            <div class="card-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2">Tổng bản ghi</div>
                <div class="display-6 fw-bold mb-1">{{ $formatNumber($overview['total_logs'] ?? 0) }}</div>
                <div class="text-muted small">Toàn bộ nhật ký khớp với bộ lọc hiện tại.</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 audit-log-overview-card">
            <div class="card-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2">Hôm nay</div>
                <div class="display-6 fw-bold mb-1">{{ $formatNumber($overview['today_logs'] ?? 0) }}</div>
                <div class="text-muted small">Số thao tác phát sinh trong ngày.</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 audit-log-overview-card">
            <div class="card-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2">Người thao tác</div>
                <div class="display-6 fw-bold mb-1">{{ $formatNumber($overview['actors_count'] ?? 0) }}</div>
                <div class="text-muted small">Số tài khoản nội bộ có ghi nhận thay đổi.</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 audit-log-overview-card">
            <div class="card-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2">Tác vụ nhạy cảm</div>
                <div class="display-6 fw-bold mb-1">{{ $formatNumber($overview['critical_actions'] ?? 0) }}</div>
                <div class="text-muted small">Xóa dữ liệu hoặc thay đổi trạng thái giao dịch.</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4 audit-log-filter-card">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end audit-log-filter-form">
            <div class="col-12 col-xl-3 col-lg-4">
                <label class="form-label">Tìm kiếm</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    value="{{ $search }}"
                    placeholder="Mô tả, đối tượng, người thao tác..."
                >
            </div>
            <div class="col-6 col-xl-2 col-lg-4 col-md-6">
                <label class="form-label">Hành động</label>
                <select name="action" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($actionOptions as $value => $label)
                        <option value="{{ $value }}" @selected($action === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-xl-2 col-lg-4 col-md-6">
                <label class="form-label">Người thao tác</label>
                <select name="user_id" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($staffUsers as $staffUser)
                        <option value="{{ $staffUser->id }}" @selected((string) $userId === (string) $staffUser->id)>
                            {{ $staffUser->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-xl-2 col-lg-4 col-md-6">
                <label class="form-label">Đối tượng</label>
                <select name="subject_type" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($subjectTypeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($subjectType === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-xl-1 col-lg-4 col-md-6">
                <label class="form-label">Từ ngày</label>
                <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
            </div>
            <div class="col-6 col-xl-1 col-lg-4 col-md-6">
                <label class="form-label">Đến ngày</label>
                <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
            </div>
            <div class="col-6 col-xl-1 col-lg-4 col-md-6 d-grid">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-1"></i>Lọc
                </button>
            </div>
            <div class="col-6 col-xl-1 col-lg-4 col-md-6 d-grid">
                <a href="{{ route('admin.tuition.audit-logs.index') }}" class="btn btn-outline-secondary">
                    Đặt lại
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 audit-log-list-header">
        <div>
            <h6 class="mb-1">Nhật ký gần đây ({{ $auditLogs->total() }})</h6>
            <div class="small text-muted audit-log-header-note">Mỗi dòng hiển thị tóm tắt nhanh; bấm để mở toàn bộ dữ liệu chi tiết.</div>
        </div>
        <span class="small text-muted">Các bản ghi mới nhất hiển thị trước.</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 audit-log-table">
                <thead>
                    <tr>
                        <th class="audit-log-stt-column">STT</th>
                        <th>Thời gian</th>
                        <th>Người thao tác</th>
                        <th>Hành động</th>
                        <th>Đối tượng</th>
                        <th>Mô tả</th>
                        <th>Dữ liệu</th>
                        <th>Ngữ cảnh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $auditLog)
                        @php
                            $rowNumber = ($auditLogs->firstItem() ?? 1) + $loop->index;
                            $metadata = is_array($auditLog->metadata) ? $auditLog->metadata : [];
                            $highlightItems = $buildHighlights($metadata);
                            $detailItems = $flattenMetadata($metadata);
                            $collapseId = 'audit-log-details-' . $auditLog->id;
                            $browser = $browserLabel($auditLog->user_agent);
                            $platform = $platformLabel($auditLog->user_agent);
                        @endphp
                        <tr class="audit-log-row">
                            <td data-label="STT" class="audit-log-stt-column">
                                <div class="audit-log-index-badge">
                                    <span class="audit-log-index-number">{{ $rowNumber }}</span>
                                    <span class="audit-log-index-meta">#{{ $auditLog->id }}</span>
                                </div>
                            </td>
                            <td data-label="Thời gian">
                                <div class="audit-log-time">
                                    <span class="audit-log-time-date">{{ $auditLog->created_at?->format('d/m/Y') ?: '-' }}</span>
                                    <span class="audit-log-time-clock">{{ $auditLog->created_at?->format('H:i:s') ?: '-' }}</span>
                                </div>
                                <div class="small audit-log-cell-muted">Mã nhật ký #{{ $auditLog->id }}</div>
                            </td>
                            <td data-label="Người thao tác">
                                @if($auditLog->user)
                                    <span class="audit-log-primary">{{ $auditLog->user->name }}</span>
                                    <span class="audit-log-secondary">{{ $auditLog->user->email }}</span>
                                    <div class="audit-log-pill-row">
                                        <span class="badge text-bg-light border">{{ $auditLog->user->role }}</span>
                                    </div>
                                @else
                                    <span class="audit-log-primary">Không xác định</span>
                                    <span class="audit-log-secondary">Tài khoản đã bị xóa hoặc không còn liên kết.</span>
                                @endif
                            </td>
                            <td data-label="Hành động">
                                <span class="audit-log-primary">{{ $auditLog->action_label }}</span>
                                <span class="badge rounded-pill {{ $actionBadgeClass($auditLog->action) }}">{{ $auditLog->action }}</span>
                            </td>
                            <td data-label="Đối tượng">
                                <span class="audit-log-primary">{{ $auditLog->subject_label ?: 'Không gắn đối tượng' }}</span>
                                <span class="audit-log-secondary">
                                    {{ $auditLog->subject_type_label ?: 'Tổng hợp hệ thống' }}
                                    @if($auditLog->subject_id)
                                        · ID {{ $auditLog->subject_id }}
                                    @endif
                                </span>
                            </td>
                            <td data-label="Mô tả">
                                <div class="audit-log-description">{{ $auditLog->description ?: 'Không có mô tả bổ sung.' }}</div>
                                @if($detailItems !== [])
                                    <button
                                        class="audit-log-link"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#{{ $collapseId }}"
                                        aria-expanded="false"
                                        aria-controls="{{ $collapseId }}"
                                    >
                                        <i class="fas fa-chevron-right me-1"></i>Xem toàn bộ chi tiết
                                    </button>
                                @endif
                            </td>
                            <td data-label="Dữ liệu">
                                @if($highlightItems !== [])
                                    <div class="audit-log-summary-list">
                                        @foreach($highlightItems as $highlight)
                                            <div class="audit-log-summary-item">
                                                <span class="audit-log-summary-label">{{ $highlight['label'] }}</span>
                                                <span class="audit-log-summary-value">{{ $highlight['value'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="audit-log-empty">Không có dữ liệu bổ sung.</div>
                                @endif
                            </td>
                            <td data-label="Ngữ cảnh">
                                <div class="audit-log-context-list">
                                    <span class="audit-log-context-chip">
                                        <i class="fas fa-globe-asia"></i>{{ $auditLog->ip_address ?: 'Không rõ IP' }}
                                    </span>
                                    <span class="audit-log-context-chip">
                                        <i class="fas fa-desktop"></i>{{ $browser }}
                                    </span>
                                    <span class="audit-log-context-chip">
                                        <i class="fas fa-microchip"></i>{{ $platform }}
                                    </span>
                                </div>
                            </td>
                        </tr>
                        @if($detailItems !== [])
                            <tr class="audit-log-detail-row border-top-0">
                                <td colspan="8" class="p-0 border-top-0">
                                    <div class="collapse" id="{{ $collapseId }}">
                                        <div class="audit-log-detail-panel">
                                            <div class="audit-log-detail-grid">
                                                <div class="audit-log-detail-card">
                                                    <h6>Tóm tắt bản ghi</h6>
                                                    <div class="audit-log-meta-list">
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Hành động</span>
                                                            <span class="audit-log-meta-value">{{ $auditLog->action_label }}</span>
                                                        </div>
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Đối tượng</span>
                                                            <span class="audit-log-meta-value">{{ $auditLog->subject_label ?: 'Không gắn đối tượng' }}</span>
                                                        </div>
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Người thao tác</span>
                                                            <span class="audit-log-meta-value">{{ $auditLog->user?->name ?: 'Không xác định' }}</span>
                                                        </div>
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Thời gian</span>
                                                            <span class="audit-log-meta-value">{{ $auditLog->created_at?->format('d/m/Y H:i:s') ?: '-' }}</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="audit-log-detail-card">
                                                    <h6>Dữ liệu thay đổi</h6>
                                                    <div class="audit-log-meta-list">
                                                        @foreach($detailItems as $detail)
                                                            <div class="audit-log-meta-item">
                                                                <span class="audit-log-meta-label">{{ $detail['label'] }}</span>
                                                                <span class="audit-log-meta-value">{{ $detail['value'] }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div class="audit-log-detail-card">
                                                    <h6>Ngữ cảnh truy cập</h6>
                                                    <div class="audit-log-meta-list">
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Địa chỉ IP</span>
                                                            <span class="audit-log-meta-value">{{ $auditLog->ip_address ?: 'Không ghi nhận' }}</span>
                                                        </div>
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Trình duyệt</span>
                                                            <span class="audit-log-meta-value">{{ $browser }}</span>
                                                        </div>
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Nền tảng</span>
                                                            <span class="audit-log-meta-value">{{ $platform }}</span>
                                                        </div>
                                                        <div class="audit-log-meta-item">
                                                            <span class="audit-log-meta-label">Vai trò</span>
                                                            <span class="audit-log-meta-value">{{ $auditLog->user?->role ?: 'Không rõ' }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="audit-log-agent">
                                                        <div class="fw-semibold mb-1">User Agent</div>
                                                        <div>{{ $auditLog->user_agent ?: 'Không ghi nhận user agent.' }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                Chưa có bản ghi nhật ký nào khớp bộ lọc hiện tại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($auditLogs->hasPages())
        <div class="card-footer">
            {{ $auditLogs->links() }}
        </div>
    @endif
</div>
@endsection
