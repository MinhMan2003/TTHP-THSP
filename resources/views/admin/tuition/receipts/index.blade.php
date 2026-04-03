@extends('admin.layout')

@section('title', 'Quản lý biên lai')
@section('page-title', 'Quản lý biên lai')

@section('content')
<div class="receipts-page">
<div class="card receipts-filter-card mb-4">
    <div class="card-body receipts-filter-body">
        <form method="GET" action="{{ route('admin.tuition.receipts.index') }}" class="row g-3 align-items-end">
            <div class="col-lg-10">
                <label class="form-label receipts-label">Tìm kiếm</label>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control receipts-input"
                    placeholder="Số biên lai, học sinh, lớp, năm học, loại phí, mã giao dịch"
                >
            </div>
            <div class="col-lg-2 d-grid">
                <button type="submit" class="btn btn-primary receipts-submit-btn">
                    <i class="fas fa-search me-1"></i>Tìm
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card receipts-table-card">
    <div class="card-header receipts-table-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-grid gap-1">
            <h5 class="mb-0 receipts-table-title">Danh sách biên lai gộp</h5>
            <div class="small receipts-meta">Tổng {{ number_format($rawReceiptCount) }} biên lai gốc, đã gộp theo học sinh và mã giao dịch để gửi/in một lần.</div>
        </div>
        <a href="{{ route('admin.tuition.receipts.index') }}" class="btn btn-outline-secondary btn-sm receipts-reset-btn">
            <i class="fas fa-rotate-left me-1"></i>Đặt lại
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 receipts-table">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Số biên lai</th>
                        <th>Học sinh</th>
                        <th>Khoản thu</th>
                        <th>Số tiền</th>
                        <th>Phương thức</th>
                        <th>Mã giao dịch</th>
                        <th>Ngày thu</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $index => $receipt)
                        @php
                            $receiptNumbers = collect($receipt['receipt_numbers'] ?? [])->filter()->values();
                            $feeTypeNames = collect($receipt['fee_type_names'] ?? [])->filter()->values();
                            $paymentDate = $receipt['payment_date'] ?? null;
                            $receiptCount = (int) ($receipt['receipt_count'] ?? 0);
                            $feeTypeCount = (int) ($receipt['fee_type_count'] ?? 0);
                            $isGrouped = (bool) ($receipt['is_grouped'] ?? false);
                        @endphp
                        <tr>
                            <td>{{ $receipts->firstItem() + $index }}</td>
                            <td>
                                <div class="fw-semibold">{{ $receipt['display_receipt_number'] }}</div>
                                <div class="small receipts-meta">
                                    @if($receiptCount > 1)
                                        {{ $receiptCount }} biên lai gốc
                                    @else
                                        1 biên lai gốc
                                    @endif
                                </div>
                                @if($receiptNumbers->isNotEmpty())
                                    <div class="small receipts-group-list">
                                        @foreach($receiptNumbers as $receiptNumber)
                                            <span class="receipts-group-list-item">{{ $receiptNumber }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                @if(($receipt['voided_count'] ?? 0) > 0)
                                    <div class="small text-danger mt-1">{{ $receipt['voided_count'] }} biên lai đã void</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $receipt['student_name'] ?: 'N/A' }}</div>
                                <div class="small receipts-meta">
                                    {{ $receipt['class_name'] ?: '-' }}
                                    @if(!empty($receipt['student_code']))
                                        · {{ $receipt['student_code'] }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold">
                                    @if($feeTypeCount > 1)
                                        {{ $feeTypeCount }} khoản thu
                                    @else
                                        {{ $feeTypeNames->first() ?: 'Chưa xác định' }}
                                    @endif
                                </div>
                                <div class="small receipts-meta">{{ $receipt['school_year_label'] ?: '-' }}</div>
                                @if($feeTypeNames->isNotEmpty())
                                    <div class="small receipts-group-list">
                                        @foreach($feeTypeNames as $feeTypeName)
                                            <span class="receipts-group-list-item">{{ $feeTypeName }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="fw-semibold receipts-amount">{{ number_format((float) ($receipt['amount'] ?? 0), 0, ',', '.') }}đ</td>
                            <td>
                                @if(($receipt['payment_method'] ?? '') === 'payos')
                                    <span class="badge receipts-method-badge receipts-method-badge--payos">PayOS</span>
                                @elseif(($receipt['payment_method'] ?? '') === 'cash')
                                    <span class="badge receipts-method-badge receipts-method-badge--cash">Tiền mặt</span>
                                @elseif(($receipt['payment_method'] ?? '') === 'mixed')
                                    <span class="badge receipts-method-badge receipts-method-badge--mixed">Nhiều nguồn</span>
                                @else
                                    <span class="badge receipts-method-badge receipts-method-badge--other">{{ $receipt['payment_method'] ?: '-' }}</span>
                                @endif
                            </td>
                            <td class="receipts-transaction">{{ $receipt['transaction_id'] ?: '-' }}</td>
                            <td>
                                <div>{{ $paymentDate?->format('d/m/Y') ?? '-' }}</div>
                                @if($isGrouped)
                                    <div class="small receipts-meta">Biên lai gộp</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2 receipts-actions">
                                    <a href="{{ $receipt['view_url'] }}" class="btn btn-sm btn-outline-primary receipts-action-btn" title="Xem chi tiết" @if($isGrouped) target="_blank" @endif>
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ $receipt['pdf_url'] }}" class="btn btn-sm btn-outline-dark receipts-action-btn receipts-action-btn--pdf" target="_blank" title="Xuất PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">Chưa có biên lai nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($receipts->hasPages())
        <div class="card-footer">
            {{ $receipts->links() }}
        </div>
    @endif
</div>
</div>
@endsection

@push('styles')
<style>
    .receipts-page {
        display: grid;
        gap: 1.25rem;
    }

    .receipts-filter-card,
    .receipts-table-card {
        overflow: hidden;
    }

    .receipts-filter-body {
        padding: 1.35rem;
    }

    .receipts-label {
        margin-bottom: 0.55rem;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--content-muted);
    }

    .receipts-input,
    .receipts-submit-btn {
        min-height: 2.95rem;
    }

    .receipts-table-header {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(246, 250, 253, 0.98) 100%);
    }

    .receipts-table-title {
        color: var(--content-text);
    }

    .receipts-meta {
        color: var(--content-muted);
    }

    .receipts-group-list {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-top: 0.45rem;
    }

    .receipts-group-list-item {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.48rem;
        border-radius: 999px;
        background: rgba(31, 67, 96, 0.08);
        color: var(--content-muted);
        line-height: 1.2;
    }

    .receipts-table thead th {
        white-space: nowrap;
    }

    .receipts-table tbody tr {
        transition: background-color 0.18s ease, transform 0.18s ease;
    }

    .receipts-table tbody tr:hover {
        transform: translateY(-1px);
    }

    .receipts-amount {
        color: var(--success);
    }

    .receipts-transaction {
        font-weight: 700;
        color: var(--content-text);
    }

    .receipts-method-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 5.75rem;
        padding: 0.45rem 0.78rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.01em;
    }

    .receipts-method-badge--payos {
        color: #1f5ea8;
        background: rgba(47, 128, 195, 0.14);
        border-color: rgba(47, 128, 195, 0.2);
    }

    .receipts-method-badge--cash {
        color: #4d6073;
        background: rgba(111, 135, 158, 0.16);
        border-color: rgba(111, 135, 158, 0.22);
    }

    .receipts-method-badge--mixed {
        color: #9b5c00;
        background: rgba(245, 166, 35, 0.16);
        border-color: rgba(245, 166, 35, 0.22);
    }

    .receipts-method-badge--other {
        color: #20384f;
        background: rgba(31, 67, 96, 0.12);
        border-color: rgba(31, 67, 96, 0.18);
    }

    .receipts-actions {
        gap: 0.45rem !important;
    }

    .receipts-action-btn {
        width: 2.35rem;
        height: 2.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border-radius: 14px;
    }

    html[data-theme='dark'] .receipts-filter-card,
    html[data-theme='dark'] .receipts-table-card {
        background:
            linear-gradient(180deg, rgba(16, 31, 46, 0.98) 0%, rgba(10, 23, 35, 0.98) 100%);
        border-color: rgba(123, 164, 198, 0.18);
        box-shadow: 0 22px 34px rgba(2, 8, 16, 0.24);
    }

    html[data-theme='dark'] .receipts-filter-card {
        background:
            radial-gradient(circle at top left, rgba(106, 176, 234, 0.08), transparent 26%),
            linear-gradient(180deg, rgba(15, 30, 45, 0.98) 0%, rgba(9, 21, 32, 0.98) 100%);
    }

    html[data-theme='dark'] .receipts-table-header {
        background:
            linear-gradient(180deg, rgba(19, 37, 55, 0.98) 0%, rgba(14, 28, 43, 0.98) 100%);
        border-bottom-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .receipts-table-title {
        color: #f4f8fc;
    }

    html[data-theme='dark'] .receipts-label,
    html[data-theme='dark'] .receipts-meta,
    html[data-theme='dark'] .receipts-group-list-item {
        color: #98aec3;
    }

    html[data-theme='dark'] .receipts-input {
        background: rgba(21, 40, 60, 0.95);
        border-color: rgba(123, 164, 198, 0.16);
        color: #edf6ff;
    }

    html[data-theme='dark'] .receipts-input::placeholder {
        color: #7f97ad;
    }

    html[data-theme='dark'] .receipts-input:focus {
        border-color: rgba(106, 176, 234, 0.4);
        box-shadow: 0 0 0 0.2rem rgba(106, 176, 234, 0.14);
    }

    html[data-theme='dark'] .receipts-reset-btn {
        background: rgba(14, 27, 40, 0.94);
        border-color: rgba(123, 164, 198, 0.2);
        color: #d9e8f5;
    }

    html[data-theme='dark'] .receipts-reset-btn:hover {
        background: rgba(22, 42, 63, 0.98);
        border-color: rgba(123, 164, 198, 0.28);
        color: #fff;
    }

    html[data-theme='dark'] .receipts-table {
        --bs-table-bg: transparent;
        --bs-table-hover-bg: rgba(106, 176, 234, 0.04);
        --bs-table-border-color: rgba(123, 164, 198, 0.1);
    }

    html[data-theme='dark'] .receipts-table thead th {
        background: rgba(150, 185, 214, 0.04);
        color: #aac1d5;
        border-bottom-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .receipts-table tbody td {
        border-color: rgba(123, 164, 198, 0.08);
    }

    html[data-theme='dark'] .receipts-amount {
        color: #8de0b4;
    }

    html[data-theme='dark'] .receipts-transaction {
        color: #f1f7fd;
    }

    html[data-theme='dark'] .receipts-group-list-item {
        background: rgba(61, 99, 128, 0.2);
    }

    html[data-theme='dark'] .receipts-method-badge--payos {
        color: #9ed2ff;
        background: rgba(47, 128, 195, 0.22);
        border-color: rgba(106, 176, 234, 0.28);
    }

    html[data-theme='dark'] .receipts-method-badge--cash {
        color: #d1dcea;
        background: rgba(91, 113, 134, 0.2);
        border-color: rgba(123, 164, 198, 0.22);
    }

    html[data-theme='dark'] .receipts-method-badge--mixed {
        color: #ffd89c;
        background: rgba(245, 166, 35, 0.2);
        border-color: rgba(245, 166, 35, 0.28);
    }

    html[data-theme='dark'] .receipts-method-badge--other {
        color: #d7e7f4;
        background: rgba(53, 83, 108, 0.26);
        border-color: rgba(123, 164, 198, 0.22);
    }

    html[data-theme='dark'] .receipts-action-btn {
        background: rgba(15, 31, 46, 0.92);
        border-width: 1px;
        box-shadow: none;
    }

    html[data-theme='dark'] .receipts-action-btn--pdf {
        color: #f7c2ca;
        border-color: rgba(241, 142, 132, 0.34);
    }

    html[data-theme='dark'] .receipts-action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 18px rgba(0, 0, 0, 0.18);
    }
</style>
@endpush
