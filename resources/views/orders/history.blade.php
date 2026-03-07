@extends('layouts.app')

@section('title', 'Lịch sử đơn hàng')

@section('content')
<div class="container py-5 px-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fas fa-history me-2"></i>Lịch sử đơn hàng</h2>
                    @if($orders->total() > 0)
                        <p class="text-muted mb-0">Tổng cộng {{ $orders->total() }} đơn hàng</p>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    @if($orders->total() > 10)
                        <form method="GET" action="{{ route('orders.history') }}" class="d-flex align-items-center">
                            <label class="form-label me-2 mb-0 small">Hiển thị:</label>
                            <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                                <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                                <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                            </select>
                        </form>
                    @endif
                    <!-- <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Quay lại hồ sơ
                    </a> -->
                </div>
            </div>

            <!-- Orders List -->
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    @if($orders->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="px-4 py-3" style="font-size: 0.9rem; font-weight: 600; color: #495057;">
                                            <i class="fas fa-hashtag me-2 text-muted"></i>Mã đơn hàng
                                        </th>
                                        <th class="px-4 py-3" style="font-size: 0.9rem; font-weight: 600; color: #495057;">
                                            <i class="fas fa-book me-2 text-muted"></i>Khóa học
                                        </th>
                                        <th class="px-4 py-3" style="font-size: 0.9rem; font-weight: 600; color: #495057;">
                                            <i class="fas fa-money-bill-wave me-2 text-muted"></i>Tổng tiền
                                        </th>
                                        <th class="px-4 py-3" style="font-size: 0.9rem; font-weight: 600; color: #495057;">
                                            <i class="fas fa-info-circle me-2 text-muted"></i>Trạng thái
                                        </th>
                                        <th class="px-4 py-3" style="font-size: 0.9rem; font-weight: 600; color: #495057;">
                                            <i class="fas fa-calendar-alt me-2 text-muted"></i>Ngày mua
                                        </th>
                                        <th class="px-4 py-3" style="font-size: 0.9rem; font-weight: 600; color: #495057;">
                                            <i class="fas fa-cog me-2 text-muted"></i>Thao tác
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($orders as $order)
                                    <tr class="order-row">
                                        <td class="px-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="order-id-badge">
                                                    <strong style="color: #2c3e50; font-size: 0.95rem;">#{{ $order->order_code ?? $order->id }}</strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            @foreach($order->orderItems as $item)
                                                <div class="course-item mb-2">
                                                    <div class="d-flex align-items-start">
                                                        <i class="fas fa-graduation-cap text-primary me-2 mt-1" style="font-size: 0.9rem;"></i>
                                                        <span style="font-size: 0.9rem; color: #495057; line-height: 1.5;">
                                                            {{ $item->course->title ?? 'Khóa học không tồn tại' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="price-container">
                                                <strong class="text-primary" style="font-size: 1rem; font-weight: 600;">
                                                    {{ format_price($order->total_amount) }}
                                                </strong>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            @if(is_paid_order($order->status))
                                                <span class="badge rounded-pill bg-success-custom px-3 py-2">
                                                    <i class="fas fa-check-circle me-1"></i>Thành công
                                                </span>
                                            @elseif($order->status == 'pending')
                                                <span class="badge rounded-pill bg-warning-custom px-3 py-2">
                                                    <i class="fas fa-clock me-1"></i>Chờ thanh toán
                                                </span>
                                            @else
                                                <span class="badge rounded-pill bg-danger-custom px-3 py-2">
                                                    <i class="fas fa-times-circle me-1"></i>Đã hủy
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="date-container">
                                                <div style="font-size: 0.9rem; color: #495057; font-weight: 500;">
                                                    {{ $order->created_at->format('d/m/Y') }}
                                                </div>
                                                <small class="text-muted" style="font-size: 0.8rem;">
                                                    <i class="far fa-clock me-1"></i>{{ $order->created_at->format('H:i') }}
                                                </small>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="d-flex gap-2 flex-wrap">
                                                <a href="{{ route('orders.receipt', $order->id) }}"
                                                   target="_blank"
                                                   class="btn btn-print-receipt"
                                                   title="Xem và in phiếu đặt hàng">
                                                    <i class="fas fa-print me-1"></i>In phiếu
                                                </a>
                                                <a href="{{ route('orders.receipt', $order->id) }}?export=pdf"
                                                   target="_blank"
                                                   class="btn btn-export-pdf"
                                                   title="Xuất file PDF">
                                                    <i class="fas fa-file-pdf me-1"></i>PDF
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if($orders->hasPages())
                            <div class="pagination-wrapper">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">
                                        Hiển thị {{ $orders->firstItem() }} - {{ $orders->lastItem() }}
                                        trong tổng số {{ $orders->total() }} đơn hàng
                                    </div>
                                    <nav aria-label="Phân trang đơn hàng">
                                        {{ $orders->links('pagination::bootstrap-4') }}
                                    </nav>
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">Chưa có đơn hàng nào</h4>
                            <p class="text-muted">Bạn chưa có đơn hàng nào. Hãy khám phá các khóa học của chúng tôi!</p>
                            <a href="{{ route('home') }}" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>Khám phá khóa học
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Card styling */
    .card {
        border-radius: 16px;
        overflow: hidden;
        transition: box-shadow 0.3s ease;
    }

    .card.shadow-sm {
        box-shadow: var(--shadow-sm) !important;
    }

    /* Table styling */
    .table {
        font-size: 0.9rem;
    }

    .table thead.table-light {
        background-color: var(--bg-light);
        border-bottom: 2px solid #e2e8f0;
    }

    .table thead th {
        border-bottom: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--text-muted);
    }

    .table tbody tr {
        border-bottom: 1px solid var(--bg-light);
        transition: all 0.2s ease;
    }

    .table tbody tr:last-child {
        border-bottom: none;
    }

    .table-hover tbody tr.order-row:hover {
        background: rgba(99, 102, 241, 0.04);
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }

    /* Order ID badge */
    .order-id-badge {
        padding: 4px 0;
    }

    /* Course item styling */
    .course-item {
        line-height: 1.6;
    }

    .course-item:last-child {
        margin-bottom: 0 !important;
    }

    /* Price container */
    .price-container {
        display: inline-block;
        padding: 4px 12px;
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
        border-radius: 8px;
    }

    .price-container strong {
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Custom badge colors */
    .badge.rounded-pill {
        font-size: 0.8rem;
        font-weight: 500;
        padding: 0.5rem 1rem;
        letter-spacing: 0.3px;
    }

    .bg-success-custom {
        background: linear-gradient(135deg, #10b981 0%, #06b6d4 100%) !important;
        color: white;
    }

    .bg-warning-custom {
        background: linear-gradient(135deg, #f59e0b 0%, #f43f5e 100%) !important;
        color: white;
    }

    .bg-danger-custom {
        background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%) !important;
        color: white;
    }

    /* Date container */
    .date-container {
        white-space: nowrap;
    }

    /* Pagination Styling */
    .pagination {
        margin-bottom: 0;
    }

    .page-link {
        color: var(--primary-color);
        border: 1px solid #e2e8f0;
        padding: 8px 14px;
        margin: 0 3px;
        border-radius: 10px;
        transition: all 0.25s ease;
        font-weight: 500;
    }

    .page-link:hover {
        background: var(--primary-color);
        border-color: var(--primary-color);
        color: white;
        text-decoration: none;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .page-item.active .page-link {
        background: var(--gradient-primary);
        border-color: transparent;
        color: white;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .page-item.disabled .page-link {
        color: var(--text-light);
        background-color: #fff;
        border-color: #e2e8f0;
    }

    .pagination-wrapper {
        background: var(--bg-light);
        padding: 20px;
        border-radius: 12px;
        margin-top: 20px;
    }

    /* Responsive table */
    @media (max-width: 768px) {
        .table {
            font-size: 0.85rem;
        }

        .table thead th,
        .table tbody td {
            padding: 0.5rem !important;
        }

        .badge.rounded-pill {
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
        }
    }

    /* Empty state styling */
    .text-center.py-5 {
        padding: 4rem 2rem !important;
    }

    .text-center.py-5 i.fa-3x {
        opacity: 0.3;
    }

    /* Export PDF button */
    .btn-export-pdf {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 6px 14px;
        font-size: 0.82rem;
        font-weight: 500;
        color: #10b981;
        background: rgba(16, 185, 129, 0.1);
        border: 1px solid rgba(16, 185, 129, 0.2);
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .btn-export-pdf:hover {
        background: linear-gradient(135deg, #10b981 0%, #06b6d4 100%);
        color: white;
        border-color: transparent;
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
    }

    /* Print receipt button */
    .btn-print-receipt {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 6px 14px;
        font-size: 0.82rem;
        font-weight: 500;
        color: var(--primary-color);
        background: rgba(99, 102, 241, 0.1);
        border: 1px solid rgba(99, 102, 241, 0.2);
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .btn-print-receipt:hover {
        background: var(--gradient-primary);
        color: white;
        border-color: transparent;
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
    }
</style>
@endpush

@push('scripts')
<script>
    // Removed payOrder function since action column is no longer needed
</script>
@endpush
