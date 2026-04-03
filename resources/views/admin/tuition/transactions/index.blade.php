@extends('admin.tuition.layout')

@section('title', 'Giao dịch học phí')
@section('page-title', 'Giao dịch học phí')
@section('page-description', 'Danh sách giao dịch thực tế từ bảng payments, không gộp theo học sinh hay theo giao dịch tổng hợp.')

@section('topbar-actions')
<a
    href="{{ route('admin.tuition.transactions.index', array_merge(request()->except('sync_payos'), ['sync_payos' => 1])) }}"
    class="btn btn-outline-primary btn-sm"
    title="Chủ động làm mới trạng thái PayOS cho giao dịch đang hiển thị"
>
    <i class="fas fa-arrows-rotate me-2"></i>Làm mới PayOS
</a>
@endsection

@push('styles')
<style>
    .transactions-page {
        display: grid;
        gap: 1.25rem;
    }

    .transactions-filter-card,
    .transactions-table-card {
        overflow: hidden;
    }

    .transactions-filter-body {
        padding: 1.35rem;
    }

    .transactions-label {
        margin-bottom: 0.55rem;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--content-muted);
    }

    .transactions-input,
    .transactions-filter-submit {
        min-height: 2.95rem;
    }

    .transactions-table-header {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(246, 250, 253, 0.98) 100%);
    }

    .transactions-toolbar {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 0.55rem;
    }

    .transactions-table-note,
    .transactions-meta {
        color: var(--content-muted);
    }

    .transactions-table {
        --bs-table-bg: transparent;
    }

    .transactions-table thead th {
        white-space: nowrap;
    }

    .transactions-table tbody tr {
        transition: background-color 0.18s ease, transform 0.18s ease;
    }

    .transactions-table tbody tr:hover {
        transform: translateY(-1px);
    }

    .transactions-table .badge {
        white-space: nowrap;
    }

    .transactions-actions {
        gap: 0.45rem !important;
    }

    html[data-theme='dark'] .transactions-filter-card,
    html[data-theme='dark'] .transactions-table-card {
        background: linear-gradient(180deg, rgba(16, 31, 46, 0.98) 0%, rgba(10, 23, 35, 0.98) 100%);
        border-color: rgba(123, 164, 198, 0.18);
        box-shadow: 0 22px 34px rgba(2, 8, 16, 0.24);
    }

    html[data-theme='dark'] .transactions-table-header {
        background: linear-gradient(180deg, rgba(19, 37, 55, 0.98) 0%, rgba(14, 28, 43, 0.98) 100%);
        border-bottom-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .transactions-label,
    html[data-theme='dark'] .transactions-table-note,
    html[data-theme='dark'] .transactions-meta {
        color: #98aec3;
    }

    html[data-theme='dark'] .transactions-input,
    html[data-theme='dark'] #updateStatusModal .form-control,
    html[data-theme='dark'] #updateStatusModal .form-select {
        background: rgba(21, 40, 60, 0.95);
        border-color: rgba(123, 164, 198, 0.16);
        color: #edf6ff;
    }

    html[data-theme='dark'] .transactions-input::placeholder {
        color: #7f97ad;
    }

    html[data-theme='dark'] .transactions-input:focus,
    html[data-theme='dark'] #updateStatusModal .form-control:focus,
    html[data-theme='dark'] #updateStatusModal .form-select:focus {
        border-color: rgba(106, 176, 234, 0.4);
        box-shadow: 0 0 0 0.2rem rgba(106, 176, 234, 0.14);
    }

    @media (max-width: 767.98px) {
        .transactions-filter-body {
            padding: 0.95rem;
        }

        .transactions-label {
            margin-bottom: 0.4rem;
            font-size: 0.72rem;
        }

        .transactions-input,
        .transactions-filter-submit {
            min-height: 2.7rem;
        }

        .transactions-table-header {
            padding: 0.9rem;
            align-items: center !important;
        }

        .transactions-table-header h6 {
            font-size: 1rem;
        }

        .transactions-toolbar {
            width: auto;
            margin-left: auto;
        }

        .transactions-toolbar .btn {
            width: auto;
            min-width: 0;
            padding-inline: 0.9rem;
        }

        .transactions-table-card .card-body {
            padding: 0.7rem;
        }

        .transactions-table-card .table-responsive {
            overflow: visible;
        }

        .transactions-table {
            display: block;
            min-width: 0 !important;
        }

        .transactions-table thead {
            display: none;
        }

        .transactions-table tbody {
            display: block;
        }

        .transactions-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem;
            margin-bottom: 0.85rem;
            padding: 0.78rem;
            border: 1px solid rgba(47, 128, 195, 0.12);
            border-radius: 18px;
            background: rgba(248, 251, 255, 0.94);
            box-shadow: 0 14px 26px rgba(57, 102, 143, 0.08);
        }

        .transactions-table tbody td {
            display: block;
            min-width: 0;
            padding: 0.62rem 0.68rem;
            border: 1px solid rgba(47, 128, 195, 0.12);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.96);
            text-align: left;
        }

        .transactions-table tbody td::before {
            content: attr(data-label);
            display: block;
            margin-bottom: 0.22rem;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--content-muted);
        }

        .transactions-table tbody td:nth-child(2),
        .transactions-table tbody td:nth-child(3),
        .transactions-table tbody td:nth-child(4),
        .transactions-table tbody td:nth-child(8),
        .transactions-table tbody td:nth-child(9),
        .transactions-table tbody td:nth-child(10) {
            grid-column: 1 / -1;
        }

        .transactions-table tbody td .fw-semibold {
            line-height: 1.32;
        }

        .transactions-meta {
            font-size: 0.73rem;
            line-height: 1.35;
        }

        .transactions-actions {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(2.55rem, 1fr));
            width: 100%;
        }

        .transactions-actions .btn,
        .transactions-actions form {
            width: 100%;
        }

        .transactions-actions form .btn {
            width: 100%;
        }

        .transactions-actions .btn {
            min-height: 2.45rem;
            padding: 0.55rem;
        }

        html[data-theme='dark'] .transactions-table tbody tr {
            background: rgba(17, 34, 50, 0.94);
            border-color: rgba(123, 164, 198, 0.12);
            box-shadow: 0 16px 28px rgba(2, 8, 16, 0.22);
        }

        html[data-theme='dark'] .transactions-table tbody td {
            background: rgba(21, 40, 60, 0.92);
            border-color: rgba(123, 164, 198, 0.12);
        }
    }

    @media (max-width: 520px) {
        .transactions-table-header {
            gap: 0.7rem !important;
        }

        .transactions-table tbody tr {
            gap: 0.5rem;
            padding: 0.72rem;
        }

        .transactions-table tbody td {
            padding: 0.58rem 0.62rem;
        }
    }
</style>
@endpush

@section('content')
@php
    $currentUser = auth()->user();
    $canRefundPayments = $currentUser?->canRefundPayments() ?? false;
    $canUpdateTransactions = $currentUser?->canUpdateTransactions() ?? false;
    $canDeleteTransactions = $currentUser?->canDeleteTransactions() ?? false;
@endphp

<div class="transactions-page">
    <div class="card transactions-filter-card">
        <div class="card-body transactions-filter-body">
            <form method="GET" class="row g-3 align-items-end" id="transactionsFilterForm">
                <div class="col-12 col-lg-6">
                    <label class="form-label transactions-label">Tìm kiếm</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control transactions-input"
                        value="{{ $search }}"
                        list="transactionsSearchSuggestions"
                        data-suggestions-url="{{ route('admin.tuition.transactions.suggestions') }}"
                        placeholder="Mã giao dịch, mã HS, tên HS, lớp, số biên lai"
                    >
                    <datalist id="transactionsSearchSuggestions">
                        @if($search !== '')
                            <option value="{{ $search }}"></option>
                        @endif
                    </datalist>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label transactions-label">Trạng thái</label>
                    <select name="status" class="form-select transactions-input">
                        <option value="">Tất cả</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Chưa hoàn tất</option>
                        <option value="processing" {{ $status === 'processing' ? 'selected' : '' }}>Đang xác nhận</option>
                        <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Hoàn thành</option>
                        <option value="refunded" {{ $status === 'refunded' ? 'selected' : '' }}>Đã hoàn tiền</option>
                        <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Thất bại</option>
                        <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Đã hủy / hết hạn</option>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label transactions-label">Phương thức</label>
                    <select name="payment_method" class="form-select transactions-input">
                        <option value="">Tất cả</option>
                        <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>Tiền mặt</option>
                        <option value="payos" {{ $paymentMethod === 'payos' ? 'selected' : '' }}>PayOS</option>
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-primary transactions-filter-submit">
                        <i class="fas fa-search me-1"></i>Lọc
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card transactions-table-card">
        <div class="card-header transactions-table-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-0">Danh sách giao dịch thực tế</h6>
                <div class="small transactions-table-note">Trang này hiển thị {{ $transactions->count() }} giao dịch gần nhất theo bộ lọc hiện tại.</div>
            </div>
                <div class="small transactions-table-note">PayOS không tự đồng bộ khi mở trang để giữ tốc độ tải. Dùng nút "Làm mới PayOS" khi cần.</div>
            <div class="transactions-toolbar">
                <a href="{{ route('admin.tuition.transactions.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-rotate-left me-1"></i>Đặt lại
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle transactions-table">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Giao dịch</th>
                            <th>Học sinh</th>
                            <th>Khoản thu</th>
                            <th>Số tiền</th>
                            <th>Phương thức</th>
                            <th>Trạng thái</th>
                            <th>Biên lai</th>
                            <th>Thời gian</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $index => $transaction)
                            @php
                                $student = $transaction->studentFee?->student;
                                $feeCollection = $transaction->studentFee?->feeCollection;
                                $feeType = $feeCollection?->feeType;
                                $schoolYear = $feeCollection?->schoolYear;
                                $activityAt = $transaction->paid_at ?? $transaction->created_at;
                                $statusMeta = $transaction->displayStatusMeta();
                            @endphp
                            <tr>
                                <td data-label="STT">{{ $transactions->firstItem() + $index }}</td>
                                <td data-label="Giao dịch">
                                    <div class="fw-semibold">{{ $transaction->transaction_id ?: ('PAY-' . $transaction->id) }}</div>
                                    <div class="small transactions-meta">Order: {{ $transaction->order_code ?: '-' }}</div>
                                </td>
                                <td data-label="Học sinh">
                                    <div class="fw-semibold">{{ $student?->fullname ?: 'N/A' }}</div>
                                    <div class="small transactions-meta">
                                        {{ $student?->student_code ?: '-' }}
                                        @if($student?->class_name)
                                            · {{ $student->class_name }}
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Khoản thu">
                                    <div class="fw-semibold">{{ $feeType?->name ?: 'N/A' }}</div>
                                    <div class="small transactions-meta">{{ $schoolYear?->name ?: '-' }}</div>
                                </td>
                                <td data-label="Số tiền" class="fw-semibold text-success">
                                    {{ number_format((float) $transaction->amount, 0, ',', '.') }}đ
                                </td>
                                <td data-label="Phương thức">
                                    @if($transaction->payment_method === 'payos')
                                        <span class="badge text-bg-primary">PayOS</span>
                                    @elseif($transaction->payment_method === 'cash')
                                        <span class="badge text-bg-secondary">Tiền mặt</span>
                                    @else
                                        <span class="badge text-bg-dark">{{ $transaction->payment_method }}</span>
                                    @endif
                                </td>
                                <td data-label="Trạng thái">
                                    <span class="badge {{ $transaction->displayStatusBadgeClass() }}">{{ $statusMeta['label'] }}</span>
                                    @if(filled($statusMeta['hint']))
                                        <div class="small transactions-meta mt-1">{{ $statusMeta['hint'] }}</div>
                                    @endif
                                </td>
                                <td data-label="Biên lai">
                                    @if($transaction->receipt)
                                        <a href="{{ route('admin.tuition.receipts.show', $transaction->receipt->id) }}" class="text-decoration-none">
                                            {{ $transaction->receipt->receipt_number }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td data-label="Thời gian">
                                    <div>{{ $activityAt?->format('d/m/Y H:i') ?: '-' }}</div>
                                    <div class="small transactions-meta">Tạo: {{ $transaction->created_at?->format('d/m/Y H:i') ?: '-' }}</div>
                                </td>
                                <td data-label="Thao tác" class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end transactions-actions">
                                        <a href="{{ route('admin.tuition.transactions.show', $transaction->id) }}" class="btn btn-sm btn-outline-primary" title="Xem chi tiết">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if($canRefundPayments && $transaction->status === 'completed')
                                            <a href="{{ route('admin.tuition.payments.show', $transaction->id) }}" class="btn btn-sm btn-outline-dark" title="Hoàn tiền">
                                                <i class="fas fa-rotate-left"></i>
                                            </a>
                                        @endif
                                        @if($canUpdateTransactions)
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-success js-open-transaction-status-modal"
                                                data-bs-toggle="modal"
                                                data-bs-target="#updateStatusModal"
                                                data-payment-id="{{ $transaction->id }}"
                                                data-current-status="{{ $transaction->status }}"
                                                title="Cập nhật trạng thái"
                                                @disabled(in_array($transaction->status, ['completed', 'refunded'], true))
                                            >
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        @endif
                                        @if($canDeleteTransactions && !in_array($transaction->status, ['completed', 'refunded'], true))
                                            <form action="{{ route('admin.tuition.transactions.destroy', $transaction->id) }}" method="POST" onsubmit="return confirm('Xóa giao dịch này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Xóa">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">Chưa có giao dịch nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($transactions->hasPages())
            <div class="card-footer">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>

<div class="modal fade" id="updateStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="updateStatusForm" data-action-template="{{ route('admin.tuition.transactions.update-status', ['id' => '__PAYMENT_ID__']) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Cập nhật trạng thái giao dịch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Trạng thái mới</label>
                    <select name="status" id="updateStatusSelect" class="form-select" required>
                        <option value="pending">Chưa hoàn tất</option>
                        <option value="completed">Hoàn thành</option>
                        <option value="failed">Thất bại</option>
                        <option value="cancelled">Đã hủy</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary">Lưu</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-tuition-transactions-index.js') }}?v=1" defer></script>
@endpush
