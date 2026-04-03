@extends('admin.tuition.layout')

@section('title', 'Dashboard học phí')
@section('page-title', 'Dashboard học phí')
@section('page-description', 'Tổng quan công nợ, tiến độ thu và giao dịch cần xử lý.')

@section('content')
@php
    $expected = (float) ($stats['total_expected'] ?? 0);
    $collected = (float) ($stats['total_collected'] ?? 0);
    $remaining = max($expected - $collected, 0);
    $progress = $expected > 0 ? round(($collected / $expected) * 100, 1) : 0;
    $pendingCount = (int) ($pendingCount ?? ($stats['pending_count'] ?? 0));
    $fullUnpaidStudents = (int) ($stats['full_unpaid_student_count'] ?? 0);
    $partialDebtStudents = (int) ($stats['partial_student_count'] ?? 0);
    $feeCollectionsCount = (int) ($stats['total_fee_collections'] ?? 0);
    $formatFullMoney = fn (float $amount) => number_format($amount, 0, ',', '.') . 'đ';
    $formatCompactMoney = function (float $amount) use ($formatFullMoney) {
        $absolute = abs($amount);

        if ($absolute >= 1000000000) {
            $decimals = $absolute >= 10000000000 ? 1 : 2;

            return number_format($amount / 1000000000, $decimals, ',', '.') . ' tỷ';
        }

        if ($absolute >= 1000000) {
            $decimals = $absolute >= 100000000 ? 0 : ($absolute >= 10000000 ? 1 : 2);

            return number_format($amount / 1000000, $decimals, ',', '.') . ' triệu';
        }

        return $formatFullMoney($amount);
    };
@endphp

<div class="tuition-dashboard">
    <div class="row g-3 dashboard-stats">
        <div class="col-sm-6 col-xl-3">
            <article class="dashboard-stat-card is-primary">
                <div class="dashboard-stat-copy">
                    <span class="dashboard-stat-label">Tổng học sinh</span>
                    <strong class="dashboard-stat-value">{{ number_format($stats['total_students'] ?? 0) }}</strong>
                </div>
                <span class="dashboard-stat-icon">
                    <i class="fas fa-user-graduate"></i>
                </span>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="dashboard-stat-card is-warning">
                <div class="dashboard-stat-copy">
                    <span class="dashboard-stat-label">Tổng phải thu</span>
                    <strong class="dashboard-stat-value dashboard-stat-value--money" title="{{ $formatFullMoney($expected) }}">{{ $formatCompactMoney($expected) }}</strong>
                    <span class="dashboard-stat-meta">{{ $formatFullMoney($expected) }}</span>
                </div>
                <span class="dashboard-stat-icon">
                    <i class="fas fa-wallet"></i>
                </span>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="dashboard-stat-card is-success">
                <div class="dashboard-stat-copy">
                    <span class="dashboard-stat-label">Đã thu</span>
                    <strong class="dashboard-stat-value dashboard-stat-value--money" title="{{ $formatFullMoney($collected) }}">{{ $formatCompactMoney($collected) }}</strong>
                    <span class="dashboard-stat-meta">{{ $formatFullMoney($collected) }}</span>
                </div>
                <span class="dashboard-stat-icon">
                    <i class="fas fa-circle-check"></i>
                </span>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="dashboard-stat-card is-danger">
                <div class="dashboard-stat-copy">
                    <span class="dashboard-stat-label">Chờ xác nhận</span>
                    <strong class="dashboard-stat-value">{{ number_format($pendingCount) }}</strong>
                </div>
                <span class="dashboard-stat-icon">
                    <i class="fas fa-hourglass-half"></i>
                </span>
            </article>
        </div>
    </div>

    <section class="card dashboard-overview-card">
        <div class="card-body dashboard-overview-grid">
            <div class="dashboard-overview-main">
                <div class="dashboard-section-kicker">Tổng quan</div>
                <div class="dashboard-overview-head">
                    <div>
                        <h2 class="dashboard-section-title">Tiến độ thu</h2>
                        <p class="dashboard-section-note">
                            @if($expected > 0)
                                {{ $progress }}% kế hoạch đã hoàn thành.
                            @else
                                Chưa có dữ liệu phải thu.
                            @endif
                        </p>
                    </div>
                    <span class="dashboard-progress-pill">{{ $progress }}%</span>
                </div>

                <div class="dashboard-balance-grid">
                    <div class="dashboard-balance-card">
                        <span class="dashboard-balance-label">Đã thu</span>
                        <strong class="dashboard-balance-value" title="{{ $formatFullMoney($collected) }}">{{ $formatCompactMoney($collected) }}</strong>
                        <span class="dashboard-balance-meta">{{ $formatFullMoney($collected) }}</span>
                    </div>
                    <div class="dashboard-balance-card is-muted">
                        <span class="dashboard-balance-label">Còn phải thu</span>
                        <strong class="dashboard-balance-value" title="{{ $formatFullMoney($remaining) }}">{{ $formatCompactMoney($remaining) }}</strong>
                        <span class="dashboard-balance-meta">{{ $formatFullMoney($remaining) }}</span>
                    </div>
                </div>

                <div class="dashboard-progress-track">
                    <div class="dashboard-progress-bar" style="width: {{ min(max($progress, 0), 100) }}%;"></div>
                </div>

                <div class="row g-3 dashboard-mini-metrics">
                    <div class="col-md-4">
                        <div class="dashboard-mini-card">
                            <span class="dashboard-mini-label">Đợt thu</span>
                            <strong class="dashboard-mini-value">{{ number_format($feeCollectionsCount) }}</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="dashboard-mini-card">
                            <span class="dashboard-mini-label">Nợ toàn bộ</span>
                            <strong class="dashboard-mini-value">{{ number_format($fullUnpaidStudents) }}</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="dashboard-mini-card">
                            <span class="dashboard-mini-label">Thu dở</span>
                            <strong class="dashboard-mini-value">{{ number_format($partialDebtStudents) }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="dashboard-overview-side">
                <div class="dashboard-section-kicker">Cần xử lý</div>
                <div class="dashboard-side-head">
                    <div>
                        <h2 class="dashboard-section-title">Việc ưu tiên</h2>
                        <p class="dashboard-section-note">Ba mục nên kiểm tra trước.</p>
                    </div>
                </div>

                <div class="dashboard-task-list">
                    <div class="dashboard-task-item is-warning">
                        <span class="dashboard-task-icon">
                            <i class="fas fa-clock"></i>
                        </span>
                        <div>
                            <strong>{{ number_format($pendingCount) }} giao dịch chờ</strong>
                            <p class="dashboard-task-summary">Đối soát và cập nhật trạng thái.</p>
                        </div>
                    </div>
                    <div class="dashboard-task-item is-danger">
                        <span class="dashboard-task-icon">
                            <i class="fas fa-triangle-exclamation"></i>
                        </span>
                        <div>
                            <strong>{{ number_format($stats['unpaid_count'] ?? 0) }} học sinh còn nợ</strong>
                            <p class="dashboard-task-summary">{{ number_format($fullUnpaidStudents) }} nợ toàn bộ, {{ number_format($partialDebtStudents) }} thu dở.</p>
                        </div>
                    </div>
                    <div class="dashboard-task-item is-success">
                        <span class="dashboard-task-icon">
                            <i class="fas fa-school"></i>
                        </span>
                        <div>
                            <strong>{{ $currentYear?->name ?? 'Chưa chọn năm học' }}</strong>
                            <p class="dashboard-task-summary">Dữ liệu đang tổng hợp theo năm học này.</p>
                        </div>
                    </div>
                </div>

                <div class="dashboard-task-actions">
                    <a href="{{ route('admin.tuition.transactions.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-receipt me-2"></i>Giao dịch
                    </a>
                    <a href="{{ route('admin.tuition.students.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-users me-2"></i>Học sinh
                    </a>
                </div>
            </aside>
        </div>
    </section>

    <section class="card dashboard-section-card">
        <div class="card-header dashboard-section-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="dashboard-section-title mb-1">Hồ sơ cần nhắc</h2>
                <p class="dashboard-section-note mb-0">Ưu tiên công nợ cao và quá hạn.</p>
            </div>
            <a href="{{ route('admin.tuition.students.index') }}" class="btn btn-sm btn-outline-primary">Xem học sinh</a>
        </div>
        <div class="card-body p-0">
            @if(($reminderStudents ?? collect())->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle dashboard-data-table">
                        <thead>
                            <tr>
                                <th>Học sinh</th>
                                <th>Lớp</th>
                                <th>Còn nợ</th>
                                <th>Tình trạng</th>
                                <th class="text-end">Xem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reminderStudents as $student)
                                @php
                                    $studentStatusText = $student['overdue_items'] > 0
                                        ? number_format($student['overdue_items']) . ' quá hạn'
                                        : ($student['partial_items'] > 0
                                            ? number_format($student['partial_items']) . ' thu dở'
                                            : 'Cần nhắc sớm');
                                @endphp
                                <tr>
                                    <td data-label="Học sinh">
                                        <div class="dashboard-cell-stack">
                                            <div class="dashboard-cell-title">{{ $student['fullname'] }}</div>
                                            <div class="dashboard-cell-subtitle">
                                                <span>{{ $student['student_code'] }}</span>
                                                @if($student['is_fully_unpaid'])
                                                    <span class="badge dashboard-reminder-badge is-full">Nợ toàn bộ</span>
                                                @else
                                                    <span class="badge dashboard-reminder-badge is-partial">Thu dở</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Lớp">
                                        <div class="dashboard-cell-stack">
                                            <div class="dashboard-cell-title">{{ $student['class_name'] ?: '---' }}</div>
                                        </div>
                                    </td>
                                    <td data-label="Còn nợ" class="fw-semibold text-danger">
                                        {{ number_format($student['remaining_amount'], 0, ',', '.') }}đ
                                    </td>
                                    <td data-label="Tình trạng">
                                        <div class="dashboard-cell-stack">
                                            <div class="dashboard-cell-title">{{ number_format($student['unpaid_items']) }} chưa đóng</div>
                                            <div class="dashboard-cell-subtitle">{{ $studentStatusText }}</div>
                                        </div>
                                    </td>
                                    <td data-label="Xem" class="text-end">
                                        <a href="{{ route('admin.tuition.students.show', $student['id']) }}" class="btn btn-sm btn-outline-primary dashboard-table-action">
                                            Xem hồ sơ
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="dashboard-empty-state">
                    <i class="fas fa-circle-check"></i>
                    <p class="mb-0">Không có hồ sơ công nợ cần nhắc trong năm học hiện tại.</p>
                </div>
            @endif
        </div>
    </section>

    <section class="card dashboard-section-card">
        <div class="card-header dashboard-section-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="dashboard-section-title mb-1">Giao dịch gần đây</h2>
                <p class="dashboard-section-note mb-0">10 giao dịch mới nhất.</p>
            </div>
            <a href="{{ route('admin.tuition.transactions.index') }}" class="btn btn-sm btn-outline-primary">Xem giao dịch</a>
        </div>
        <div class="card-body p-0">
            @if($recentPayments->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle dashboard-data-table">
                        <thead>
                            <tr>
                                <th>Học sinh</th>
                                <th>Khoản thu</th>
                                <th>Số tiền</th>
                                <th>Trạng thái</th>
                                <th>Ngày tạo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentPayments as $payment)
                                @php($statusMeta = $payment->displayStatusMeta())
                                <tr>
                                    <td data-label="Học sinh">
                                        <div class="dashboard-cell-stack">
                                            <div class="dashboard-cell-title">{{ $payment->student_fullname ?? 'N/A' }}</div>
                                            <div class="dashboard-cell-subtitle">
                                                <code>{{ $payment->transaction_id ?? 'N/A' }}</code>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Khoản thu">
                                        <div class="dashboard-cell-stack">
                                            <div class="dashboard-cell-title">{{ $payment->fee_type_name ?? 'N/A' }}</div>
                                            <div class="dashboard-cell-subtitle">
                                                @if($payment->payment_method === 'payos')
                                                    <span>QR PayOS</span>
                                                @elseif($payment->payment_method === 'cash')
                                                    <span>Tiền mặt</span>
                                                @else
                                                    <span>{{ $payment->payment_method }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Số tiền" class="fw-semibold text-success">
                                        {{ number_format($payment->amount, 0, ',', '.') }}đ
                                    </td>
                                    <td data-label="Trạng thái">
                                        <span class="badge {{ $payment->displayStatusBadgeClass() }}">{{ $statusMeta['label'] }}</span>
                                    </td>
                                    <td data-label="Ngày tạo">
                                        {{ $payment->created_at?->format('d/m/Y H:i') ?: '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="dashboard-empty-state">
                    <i class="fas fa-receipt"></i>
                    <p class="mb-0">Chưa có giao dịch nào.</p>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-tuition-dashboard-index.css') }}?v=1">
@endpush
