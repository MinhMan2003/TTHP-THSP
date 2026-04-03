@extends('admin.tuition.layout')

@section('title', 'Chi tiết giao dịch')
@section('page-title', 'Chi tiết giao dịch')
@section('page-description', 'Xem đầy đủ thông tin thanh toán, học sinh, khoản thu và biên lai liên quan.')

@section('topbar-actions')
<a href="{{ route('admin.tuition.transactions.index') }}" class="btn btn-outline-primary btn-sm">
    <i class="fas fa-arrow-left me-2"></i>Quay lại danh sách
</a>
@endsection

@section('content')
@php
    $currentUser = auth()->user();
    $canUpdateTransactions = $currentUser?->canUpdateTransactions() ?? false;
    $canDeleteTransactions = $currentUser?->canDeleteTransactions() ?? false;
    $statusMeta = $transaction->displayStatusMeta();
@endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Thông tin giao dịch</h6>
                <span class="status-badge status-{{ $statusMeta['custom_class'] }}">{{ $statusMeta['label'] }}</span>
            </div>
            <div class="card-body">
                @if(filled($statusMeta['hint']))
                    <div class="alert alert-light border mb-4">
                        <i class="fas fa-circle-info me-2 text-primary"></i>{{ $statusMeta['hint'] }}
                    </div>
                @endif
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Mã giao dịch</span>
                        <strong class="transaction-code">{{ $transaction->transaction_id }}</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Số tiền</span>
                        <strong class="text-success fs-5">{{ number_format($transaction->amount, 0, ',', '.') }}đ</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Phương thức</span>
                        @if($transaction->payment_method === 'payos')
                            <span class="method-badge method-payos">QR PayOS</span>
                        @elseif($transaction->payment_method === 'cash')
                            <span class="method-badge method-cash">Tiền mặt</span>
                        @else
                            <span class="method-badge method-default">{{ $transaction->payment_method }}</span>
                        @endif
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ngày tạo</span>
                        <strong>{{ $transaction->created_at?->format('d/m/Y H:i') }}</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ngày ghi nhận</span>
                        <strong>{{ $transaction->paid_at?->format('d/m/Y H:i') ?? 'Chưa ghi nhận' }}</strong>
                    </div>
                    @if($transaction->refunded_at)
                        <div class="info-item">
                            <span class="info-label">Ngày hoàn tiền</span>
                            <strong>{{ $transaction->refunded_at->format('d/m/Y H:i') }}</strong>
                        </div>
                    @endif
                    <div class="info-item">
                        <span class="info-label">Người tạo</span>
                        <strong>{{ $transaction->user?->name ?? 'N/A' }}</strong>
                    </div>
                </div>

                @if($transaction->refund_reason)
                    <div class="alert alert-dark mt-4 mb-0">
                        <strong>Lý do hoàn tiền:</strong> {{ $transaction->refund_reason }}
                    </div>
                @endif
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">Thông tin học sinh và khoản thu</h6>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Học sinh</span>
                        <strong>{{ $transaction->studentFee?->student?->fullname ?? 'N/A' }}</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Mã học sinh</span>
                        <strong>{{ $transaction->studentFee?->student?->student_code ?? 'N/A' }}</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Lớp</span>
                        <strong>{{ $transaction->studentFee?->student?->class_name ?? 'N/A' }}</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Khoản thu</span>
                        <strong>{{ $transaction->studentFee?->feeCollection?->feeType?->name ?? 'N/A' }}</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Năm học</span>
                        <strong>{{ $transaction->studentFee?->feeCollection?->schoolYear?->name ?? 'N/A' }}</strong>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Còn lại sau giao dịch</span>
                        <strong class="{{ ($transaction->studentFee?->remaining_amount ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($transaction->studentFee?->remaining_amount ?? 0, 0, ',', '.') }}đ
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">Thao tác nhanh</h6>
            </div>
            <div class="card-body d-grid gap-2">
                @if($canUpdateTransactions && !in_array($transaction->status, ['completed', 'refunded'], true))
                    <button type="button" class="btn btn-primary" onclick="openUpdateStatusModal({{ $transaction->id }})">
                        <i class="fas fa-check me-2"></i>Cập nhật trạng thái
                    </button>
                @endif

                <a href="{{ route('admin.tuition.payments.show', $transaction->id) }}" class="btn btn-outline-dark">
                    <i class="fas fa-wallet me-2"></i>Mở hồ sơ thanh toán
                </a>

                @if($transaction->receipt)
                    <a href="{{ route('admin.tuition.receipts.show', $transaction->receipt->id) }}" class="btn btn-outline-primary">
                        <i class="fas fa-receipt me-2"></i>Xem biên lai
                    </a>
                @endif

                @if($canDeleteTransactions && !in_array($transaction->status, ['completed', 'refunded'], true))
                    <form action="{{ route('admin.tuition.transactions.destroy', $transaction->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa giao dịch này?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="fas fa-trash me-2"></i>Xóa giao dịch
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Biên lai</h6>
            </div>
            <div class="card-body">
                @if($transaction->receipt)
                    <div class="receipt-box">
                        <span class="info-label">Số biên lai</span>
                        <strong>{{ $transaction->receipt->receipt_number }}</strong>
                        <span class="info-label mt-3">Ngày thanh toán</span>
                        <strong>{{ $transaction->receipt->payment_date?->format('d/m/Y') ?? 'N/A' }}</strong>
                        @if($transaction->receipt->voided_at)
                            <span class="info-label mt-3">Hiệu lực</span>
                            <strong class="text-danger">Đã void lúc {{ $transaction->receipt->voided_at->format('d/m/Y H:i') }}</strong>
                        @endif
                    </div>
                @else
                    <div class="empty-state py-4">
                        <i class="fas fa-receipt"></i>
                        <p class="mb-0">Giao dịch này chưa có biên lai.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if($canUpdateTransactions)
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="updateStatusForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Cập nhật trạng thái thanh toán</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Trạng thái mới</label>
                            <select name="status" class="form-select" required>
                                <option value="completed">Hoàn thành</option>
                                <option value="pending">Chưa hoàn tất</option>
                                <option value="failed">Thất bại</option>
                                <option value="cancelled">Đã hủy</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@push('styles')
<style>
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .info-item,
    .receipt-box {
        padding: 1rem;
        border-radius: 16px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }

    .info-label {
        display: block;
        margin-bottom: 0.4rem;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .transaction-code {
        display: inline-flex;
        align-items: center;
        padding: 0.4rem 0.7rem;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 800;
    }

    .method-badge,
    .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.42rem 0.72rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        line-height: 1;
    }

    .method-payos {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .method-cash {
        background: #dcfce7;
        color: #166534;
    }

    .method-default,
    .status-default,
    .status-cancelled {
        background: #e2e8f0;
        color: #334155;
    }

    .status-completed {
        background: #dcfce7;
        color: #166534;
    }

    .status-cancelled {
        background: #e2e8f0;
        color: #334155;
    }

    .status-pending {
        background: #ffedd5;
        color: #9a3412;
    }

    .status-failed {
        background: #fee2e2;
        color: #991b1b;
    }

    @media (max-width: 767.98px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@push('scripts')
<script>
function openUpdateStatusModal(paymentId) {
    const form = document.getElementById('updateStatusForm');
    form.action = `/admin/tuition-module/transactions/${paymentId}/update-status`;
    const modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
    modal.show();
}
</script>
@endpush
