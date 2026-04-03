@extends('admin.layout')

@section('title', 'Quản lý thanh toán')
@section('page-title', 'Quản lý thanh toán')
@section('page-description', 'Theo dõi lịch sử thanh toán rõ ràng hơn, gọn hơn và dễ đọc trên mobile.')

@push('styles')
<style>
    .payments-page {
        display: grid;
        gap: 1rem;
    }

    .payments-filter-card,
    .payments-table-card {
        overflow: hidden;
    }

    .payments-filter-body {
        padding: 1.25rem;
    }

    .payments-filter-label {
        margin-bottom: 0.5rem;
        font-size: 0.8rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--content-muted);
    }

    .payments-filter-input {
        min-height: 2.9rem;
    }

    .payments-table-header {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(246, 250, 253, 0.98) 100%);
    }

    .payments-table-note,
    .payments-meta {
        color: var(--content-muted);
    }

    .payments-table {
        --bs-table-bg: transparent;
    }

    .payments-table code {
        white-space: nowrap;
    }

    .payments-table thead th {
        white-space: nowrap;
    }

    .payments-status-hint {
        margin-top: 0.3rem;
        font-size: 0.82rem;
        color: var(--content-muted);
        line-height: 1.45;
    }

    html[data-theme='dark'] .payments-filter-card,
    html[data-theme='dark'] .payments-table-card {
        background: linear-gradient(180deg, rgba(16, 31, 46, 0.98) 0%, rgba(10, 23, 35, 0.98) 100%);
        border-color: rgba(123, 164, 198, 0.18);
        box-shadow: 0 22px 34px rgba(2, 8, 16, 0.24);
    }

    html[data-theme='dark'] .payments-table-header {
        background: linear-gradient(180deg, rgba(19, 37, 55, 0.98) 0%, rgba(14, 28, 43, 0.98) 100%);
        border-bottom-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .payments-filter-label,
    html[data-theme='dark'] .payments-table-note,
    html[data-theme='dark'] .payments-meta,
    html[data-theme='dark'] .payments-status-hint {
        color: #98aec3;
    }

    @media (max-width: 767.98px) {
        .payments-filter-body {
            padding: 1rem;
        }

        .payments-table-header {
            padding: 1rem;
            align-items: flex-start !important;
        }

        .payments-page .payments-pagination {
            display: flex;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
<div class="payments-page">
    <div class="card payments-filter-card admin-section-card">
        <div class="card-body payments-filter-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-lg-5">
                    <label class="form-label payments-filter-label">Tìm kiếm</label>
                    <input type="text"
                           name="search"
                           class="form-control payments-filter-input"
                           placeholder="Mã giao dịch, học sinh, biên lai..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="form-label payments-filter-label">Trạng thái</label>
                    <select name="status" class="form-select payments-filter-input">
                        <option value="">Tất cả</option>
                        <option value="pending" @selected(request('status') === 'pending')>Chưa hoàn tất</option>
                        <option value="processing" @selected(request('status') === 'processing')>Đang xác nhận</option>
                        <option value="completed" @selected(request('status') === 'completed')>Hoàn thành</option>
                        <option value="refunded" @selected(request('status') === 'refunded')>Đã hoàn tiền</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Đã hủy / hết hạn</option>
                        <option value="failed" @selected(request('status') === 'failed')>Thất bại</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label payments-filter-label">Phương thức</label>
                    <select name="method" class="form-select payments-filter-input">
                        <option value="">Tất cả</option>
                        <option value="cash" @selected(request('method') === 'cash')>Tiền mặt</option>
                        <option value="payos" @selected(request('method') === 'payos')>PayOS</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 d-grid">
                    <button type="submit" class="btn btn-primary payments-filter-input">
                        <i class="fas fa-search me-2"></i>Lọc
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card payments-table-card admin-section-card">
        <div class="card-header payments-table-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <span class="admin-section-kicker">Lịch sử thu</span>
                <h2 class="admin-section-title"><i class="fas fa-history me-2"></i>Danh sách thanh toán</h2>
                <p class="payments-table-note mb-0">Hiển thị giao dịch thực tế theo từng khoản thu, tối ưu để xem nhanh trạng thái và chuyển sang chi tiết.</p>
            </div>
            <span class="badge text-bg-light border">{{ number_format($rawPaymentCount ?? 0) }} giao dịch</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover payments-table admin-mobile-table">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã giao dịch</th>
                            <th>Học sinh</th>
                            <th>Loại phí</th>
                            <th>Số tiền</th>
                            <th>Phương thức</th>
                            <th>Thời gian</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $index => $payment)
                        @php($statusMeta = $payment->displayStatusMeta())
                        <tr>
                            <td data-label="STT">{{ $payments->firstItem() + $index }}</td>
                            <td data-label="Mã giao dịch"><code>{{ $payment->transaction_id }}</code></td>
                            <td data-label="Học sinh">{{ $payment->studentFee?->student?->fullname ?? 'N/A' }}</td>
                            <td data-label="Loại phí">{{ $payment->studentFee?->feeCollection?->feeType?->name ?? 'N/A' }}</td>
                            <td data-label="Số tiền" class="text-success fw-bold">{{ number_format($payment->amount, 0, ',', '.') }}đ</td>
                            <td data-label="Phương thức">
                                @if($payment->payment_method === 'payos')
                                    <span class="badge bg-info">PayOS</span>
                                @elseif($payment->payment_method === 'cash')
                                    <span class="badge bg-success">Tiền mặt</span>
                                @else
                                    <span class="badge bg-secondary">{{ $payment->payment_method }}</span>
                                @endif
                            </td>
                            <td data-label="Thời gian">
                                <div>{{ $payment->paid_at?->format('d/m/Y H:i') ?? 'Chưa ghi nhận' }}</div>
                                <div class="small payments-meta">Tạo: {{ $payment->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                            </td>
                            <td data-label="Trạng thái">
                                <span class="badge {{ $payment->displayStatusBadgeClass() }}">{{ $statusMeta['label'] }}</span>
                                @if(filled($statusMeta['hint']))
                                    <div class="payments-status-hint">{{ $statusMeta['hint'] }}</div>
                                @endif
                            </td>
                            <td data-label="Thao tác">
                                <div class="admin-mobile-table-actions">
                                    <a href="{{ route('admin.tuition.payments.show', $payment->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i>Xem
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Chưa có thanh toán nào</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($payments->hasPages())
        <div class="payments-pagination">
            {{ $payments->links() }}
        </div>
    @endif
</div>
@endsection
