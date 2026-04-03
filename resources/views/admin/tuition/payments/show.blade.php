@extends('admin.layout')

@section('title', 'Chi tiết thanh toán')
@section('page-title', 'Chi tiết thanh toán')
@section('page-description', 'Hiển thị giao dịch theo dạng thẻ rõ ràng hơn để xem nhanh trên cả desktop và mobile.')

@section('topbar-actions')
    <a href="{{ route('admin.tuition.payments.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-arrow-left me-2"></i>Quay lại danh sách
    </a>
@endsection

@push('styles')
<style>
    .payment-detail-page {
        display: grid;
        gap: 1rem;
    }

    .payment-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .payment-detail-card,
    .payment-refund-card {
        overflow: hidden;
    }

    .payment-detail-list {
        display: grid;
        gap: 0.85rem;
    }

    .payment-detail-row {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.9rem 1rem;
        border-radius: 18px;
        background: rgba(248, 251, 255, 0.88);
        border: 1px solid rgba(47, 128, 195, 0.08);
    }

    .payment-detail-label {
        color: var(--content-muted);
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .payment-detail-value {
        text-align: right;
        font-weight: 700;
        color: var(--content-text);
    }

    .payment-detail-value code {
        white-space: nowrap;
    }

    .payment-refund-form {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 220px;
        gap: 1rem;
        align-items: end;
    }

    html[data-theme='dark'] .payment-detail-row {
        background: rgba(17, 34, 50, 0.88);
        border-color: rgba(123, 164, 198, 0.12);
    }

    @media (max-width: 991.98px) {
        .payment-detail-grid,
        .payment-refund-form {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 575.98px) {
        .payment-detail-row {
            flex-direction: column;
            gap: 0.45rem;
        }

        .payment-detail-value {
            text-align: left;
        }
    }
</style>
@endpush

@section('content')
@php
    $canRefundPayments = auth()->user()?->canRefundPayments() ?? false;
    $statusMeta = $payment->displayStatusMeta();
@endphp

<div class="payment-detail-page">
    <div class="payment-detail-grid">
        <div class="card payment-detail-card admin-section-card">
            <div class="card-header">
                <span class="admin-section-kicker">Giao dịch</span>
                <h2 class="admin-section-title mb-0"><i class="fas fa-circle-info me-2"></i>Thông tin thanh toán</h2>
            </div>
            <div class="card-body">
                <div class="payment-detail-list">
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Mã giao dịch</div>
                        <div class="payment-detail-value"><code>{{ $payment->transaction_id }}</code></div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Số tiền</div>
                        <div class="payment-detail-value text-success">{{ number_format($payment->amount, 0, ',', '.') }}đ</div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Phương thức</div>
                        <div class="payment-detail-value">{{ $payment->payment_method }}</div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Trạng thái</div>
                        <div class="payment-detail-value">
                            <span class="badge {{ $payment->displayStatusBadgeClass() }}">{{ $statusMeta['label'] }}</span>
                            @if(filled($statusMeta['hint']))
                                <div class="small text-muted mt-2">{{ $statusMeta['hint'] }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Ngày tạo</div>
                        <div class="payment-detail-value">{{ $payment->created_at->format('d/m/Y H:i:s') }}</div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Ngày ghi nhận</div>
                        <div class="payment-detail-value">{{ $payment->paid_at?->format('d/m/Y H:i:s') ?? 'Chưa ghi nhận' }}</div>
                    </div>
                    @if($payment->refunded_at)
                        <div class="payment-detail-row">
                            <div class="payment-detail-label">Ngày hoàn tiền</div>
                            <div class="payment-detail-value">{{ $payment->refunded_at->format('d/m/Y H:i:s') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card payment-detail-card admin-section-card">
            <div class="card-header">
                <span class="admin-section-kicker">Học sinh</span>
                <h2 class="admin-section-title mb-0"><i class="fas fa-user-graduate me-2"></i>Thông tin hồ sơ</h2>
            </div>
            <div class="card-body">
                <div class="payment-detail-list">
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Học sinh</div>
                        <div class="payment-detail-value">{{ $payment->studentFee?->student?->fullname ?? 'N/A' }}</div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Mã học sinh</div>
                        <div class="payment-detail-value">{{ $payment->studentFee?->student?->student_code ?? 'N/A' }}</div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Lớp</div>
                        <div class="payment-detail-value">{{ $payment->studentFee?->student?->class_name ?? 'N/A' }}</div>
                    </div>
                    <div class="payment-detail-row">
                        <div class="payment-detail-label">Loại phí</div>
                        <div class="payment-detail-value">{{ $payment->studentFee?->feeCollection?->feeType?->name ?? 'N/A' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($canRefundPayments && $payment->status === 'completed')
        <div class="card payment-refund-card admin-section-card">
            <div class="card-header">
                <span class="admin-section-kicker">Tác vụ</span>
                <h2 class="admin-section-title mb-0"><i class="fas fa-rotate-left me-2"></i>Hoàn tiền</h2>
                <p class="admin-section-note">Chỉ dùng khi thu nhầm hoặc cần void biên lai đã phát hành.</p>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.tuition.payments.refund', $payment->id) }}"
                      method="POST"
                      class="payment-refund-form"
                      onsubmit="return confirm('Xác nhận hoàn tiền khoản thanh toán này?');">
                    @csrf
                    <div>
                        <label for="refund_reason" class="form-label">Lý do hoàn tiền</label>
                        <textarea id="refund_reason"
                                  name="reason"
                                  rows="3"
                                  class="form-control @error('reason') is-invalid @enderror"
                                  placeholder="Ví dụ: Thu trùng khoản học phí tháng 9">{{ old('reason') }}</textarea>
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="fas fa-rotate-left me-2"></i>Hoàn tiền và void biên lai
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($payment->status === 'refunded')
        <div class="alert alert-dark border mb-0">
            <div class="fw-semibold mb-1">Khoản thanh toán này đã được hoàn tiền.</div>
            <div class="small">
                @if($payment->refunded_at)
                    Hoàn lúc {{ $payment->refunded_at->format('d/m/Y H:i') }}.
                @endif
                @if($payment->refund_reason)
                    Lý do: {{ $payment->refund_reason }}
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
