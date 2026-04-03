@extends('admin.tuition.layout')

@section('title', 'Lịch sử nhắc nợ - Quản lý học phí')
@section('page-title', 'Lịch sử nhắc nợ')

@php
    $statusBadgeClasses = [
        \App\Models\FeeNoticeDispatch::STATUS_QUEUED => 'bg-secondary-subtle text-secondary-emphasis',
        \App\Models\FeeNoticeDispatch::STATUS_PROCESSING => 'bg-primary-subtle text-primary-emphasis',
        \App\Models\FeeNoticeDispatch::STATUS_SENT => 'bg-success-subtle text-success-emphasis',
        \App\Models\FeeNoticeDispatch::STATUS_FAILED => 'bg-danger-subtle text-danger-emphasis',
        \App\Models\FeeNoticeDispatch::STATUS_SKIPPED => 'bg-warning-subtle text-warning-emphasis',
    ];

    $canRetryDispatches = auth()->user()?->canSendFeeNotices() ?? false;
    $bulkRetryAllowedStatuses = [
        \App\Models\FeeNoticeDispatch::STATUS_FAILED,
        \App\Models\FeeNoticeDispatch::STATUS_SKIPPED,
        \App\Models\FeeNoticeDispatch::STATUS_SENT,
    ];
@endphp

@section('content')
<div class="fee-notice-dispatches-page">
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Tổng lượt gửi</div>
                    <div class="fs-4 fw-bold">{{ number_format($overview['total']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Đã xếp hàng</div>
                    <div class="fs-4 fw-bold">{{ number_format($overview['queued']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Đang gửi</div>
                    <div class="fs-4 fw-bold">{{ number_format($overview['processing']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Đã gửi</div>
                    <div class="fs-4 fw-bold text-success">{{ number_format($overview['sent']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Bỏ qua</div>
                    <div class="fs-4 fw-bold text-warning">{{ number_format($overview['skipped']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Thất bại</div>
                    <div class="fs-4 fw-bold text-danger">{{ number_format($overview['failed']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">Bộ lọc lịch sử gửi</h5>
                    <p class="text-muted mb-0">Tra cứu theo học sinh, email, trạng thái, nguồn gửi hoặc khoảng thời gian xếp hàng.</p>
                </div>
                <a href="{{ route('admin.tuition.settings.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-sliders me-1"></i>Mở cấu hình mẫu mail
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Tìm kiếm</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        value="{{ $search }}"
                        placeholder="Mã HS, tên, email, tiêu đề, lỗi"
                    >
                </div>
                <div class="col-md-2">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach($statusOptions as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}" @selected($status === $statusValue)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Nguồn gửi</label>
                    <select name="source" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach($sourceOptions as $sourceValue)
                            <option value="{{ $sourceValue }}" @selected($source === $sourceValue)>{{ $sourceValue }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Từ ngày</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Đến ngày</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i>Lọc dữ liệu
                    </button>
                    <a href="{{ route('admin.tuition.fee-notice-dispatches.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-rotate-left me-1"></i>Đặt lại
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">Danh sách lượt gửi</h5>
                    <p class="text-muted mb-0">Mỗi dòng đại diện cho một email nhắc nợ đã được đưa vào queue và cập nhật trạng thái xử lý.</p>
                </div>
                @if($canRetryDispatches)
                    <form id="bulkRetryForm" method="POST" action="{{ route('admin.tuition.fee-notice-dispatches.retry-bulk') }}" class="d-flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="status" value="{{ $status }}">
                        <input type="hidden" name="source" value="{{ $source }}">
                        <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                        <input type="hidden" name="date_to" value="{{ $dateTo }}">
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-rotate-right me-1"></i>Gửi lại các mục đã chọn
                        </button>
                    </form>
                @endif
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fee-notice-dispatches-table">
                <thead>
                    <tr>
                        @if($canRetryDispatches)
                            <th>Chọn</th>
                        @endif
                        <th>Thời gian</th>
                        <th>Học sinh</th>
                        <th>Email nhận</th>
                        <th>Trạng thái</th>
                        <th>Nguồn</th>
                        <th>Công nợ</th>
                        <th>Nội dung</th>
                        <th>Người khởi tạo</th>
                        <th class="text-end">Tác vụ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dispatches as $dispatch)
                        <tr>
                            @if($canRetryDispatches)
                                <td>
                                    @if($dispatch->student && in_array($dispatch->status, $bulkRetryAllowedStatuses, true))
                                        <input
                                            type="checkbox"
                                            name="dispatch_ids[]"
                                            value="{{ $dispatch->id }}"
                                            form="bulkRetryForm"
                                            class="form-check-input"
                                        >
                                    @else
                                        <span class="text-muted small">---</span>
                                    @endif
                                </td>
                            @endif
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ optional($dispatch->queued_at)->format('d/m/Y H:i') ?: '---' }}</div>
                                <div class="text-muted small">{{ \Illuminate\Support\Str::limit($dispatch->dispatch_key, 16, '...') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $dispatch->student?->fullname ?: 'Học sinh đã bị xóa' }}</div>
                                <div class="text-muted small">
                                    {{ $dispatch->student?->student_code ?: data_get($dispatch->metadata, 'student_code', '---') }}
                                    @if(filled($dispatch->student?->class_name))
                                        · {{ $dispatch->student?->class_name }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>{{ $dispatch->email }}</div>
                                @if(filled(data_get($dispatch->metadata, 'base_url')))
                                    <div class="text-muted small">{{ data_get($dispatch->metadata, 'base_url') }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $statusBadgeClasses[$dispatch->status] ?? 'bg-secondary-subtle text-secondary-emphasis' }}">
                                    {{ $statusOptions[$dispatch->status] ?? ucfirst((string) $dispatch->status) }}
                                </span>
                                @if($dispatch->sent_at)
                                    <div class="text-muted small mt-1">Gửi lúc {{ $dispatch->sent_at->format('d/m/Y H:i') }}</div>
                                @elseif($dispatch->failed_at)
                                    <div class="text-muted small mt-1">Lỗi lúc {{ $dispatch->failed_at->format('d/m/Y H:i') }}</div>
                                @elseif($dispatch->processing_started_at)
                                    <div class="text-muted small mt-1">Bắt đầu {{ $dispatch->processing_started_at->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $dispatch->trigger_source ?: 'manual' }}</div>
                                @if(filled($dispatch->reminder_scope))
                                    <div class="text-muted small">Scope: {{ $dispatch->reminder_scope }}</div>
                                @endif
                                @if(filled($dispatch->template_key))
                                    <div class="text-muted small">Mẫu: {{ $templateLabels[$dispatch->template_key] ?? $dispatch->template_key }}</div>
                                @endif
                                @if(filled($dispatch->batch_key))
                                    <div class="text-muted small">Batch: {{ \Illuminate\Support\Str::limit($dispatch->batch_key, 14, '...') }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ number_format((float) $dispatch->remaining_amount, 0, ',', '.') }}đ</div>
                                @if(data_get($dispatch->metadata, 'refresh_qr'))
                                    <div class="text-muted small">Có làm mới QR</div>
                                @endif
                                @if(filled(data_get($dispatch->metadata, 'retry_of_dispatch_key')))
                                    <div class="text-muted small">Gửi lại từ: {{ \Illuminate\Support\Str::limit((string) data_get($dispatch->metadata, 'retry_of_dispatch_key'), 14, '...') }}</div>
                                @endif
                            </td>
                            <td>
                                @if(filled($dispatch->subject_snapshot))
                                    <div class="fw-semibold">{{ $dispatch->subject_snapshot }}</div>
                                @endif

                                @if(filled($dispatch->message_preview))
                                    <div class="text-muted small mt-1">{{ \Illuminate\Support\Str::limit($dispatch->message_preview, 110) }}</div>
                                @endif

                                @if(filled($dispatch->error_message))
                                    <div class="text-danger small mt-1">{{ $dispatch->error_message }}</div>
                                @endif
                            </td>
                            <td>
                                @if($dispatch->initiatedBy)
                                    <div class="fw-semibold">{{ $dispatch->initiatedBy->name }}</div>
                                    <div class="text-muted small">{{ $dispatch->initiatedBy->email }}</div>
                                @else
                                    <div class="text-muted small">Tự động / hệ thống</div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($canRetryDispatches && $dispatch->student && !in_array($dispatch->status, [\App\Models\FeeNoticeDispatch::STATUS_QUEUED, \App\Models\FeeNoticeDispatch::STATUS_PROCESSING], true))
                                    <form
                                        method="POST"
                                        action="{{ route('admin.tuition.fee-notice-dispatches.retry', $dispatch) }}"
                                        class="d-inline"
                                    >
                                        @csrf
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <input type="hidden" name="status" value="{{ $status }}">
                                        <input type="hidden" name="source" value="{{ $source }}">
                                        <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                                        <input type="hidden" name="date_to" value="{{ $dateTo }}">
                                        <button type="submit" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-paper-plane me-1"></i>Gửi lại
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small">---</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canRetryDispatches ? 10 : 9 }}" class="text-center py-5 text-muted">
                                Chưa có lượt gửi nào phù hợp với bộ lọc hiện tại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($dispatches->hasPages())
            <div class="card-footer bg-transparent">
                {{ $dispatches->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .fee-notice-dispatches-page .card {
        border-radius: 24px;
    }

    .fee-notice-dispatches-table thead th {
        white-space: nowrap;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .fee-notice-dispatches-table td {
        vertical-align: top;
    }
</style>
@endpush
