@extends('admin.layout')

@section('title', 'Quản lý tài khoản nội bộ')
@section('page-title', 'Quản lý tài khoản nội bộ')
@section('page-description', 'Gọn, rõ và dễ thao tác trên desktop lẫn mobile cho admin và kế toán.')

@section('topbar-actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus me-2"></i>Thêm tài khoản
    </a>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-users-index.css') }}?v=1">
{{--
<style>
    .users-page {
        --users-surface: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(247, 250, 252, 0.99) 100%);
        --users-surface-soft: linear-gradient(180deg, rgba(248, 251, 254, 0.98) 0%, rgba(241, 246, 251, 0.98) 100%);
        --users-border: rgba(47, 128, 195, 0.14);
        --users-shadow: 0 22px 42px rgba(57, 102, 143, 0.09);
        --users-text: var(--content-text);
        --users-muted: var(--content-muted);
        --users-warning-bg: rgba(245, 158, 11, 0.16);
        --users-warning: #b45309;
        --users-danger-bg: rgba(239, 68, 68, 0.14);
        --users-danger: #be123c;
        --users-neutral-bg: rgba(100, 116, 139, 0.14);
        --users-neutral: #334155;
    }

    .users-page .users-card {
        background: var(--users-surface);
        border: 1px solid var(--users-border);
        border-radius: 28px;
        overflow: hidden;
        box-shadow: var(--users-shadow);
    }

    .users-page .users-card .card-header {
        background: transparent;
        border-color: var(--users-border);
        color: var(--users-text);
    }

    .users-page .users-card-header {
        gap: 1rem;
    }

    .users-page .users-card-subtitle {
        margin-top: 0.3rem;
        color: var(--users-muted);
        font-size: 0.92rem;
        line-height: 1.5;
    }

    .users-page .users-summary-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.45rem 0.85rem;
        border-radius: 999px;
        background: rgba(47, 128, 195, 0.1);
        color: var(--primary-strong);
        font-size: 0.82rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .users-page .users-card .card-body,
    .users-page .table {
        color: var(--users-text);
    }

    .users-page .text-muted,
    .users-page .small.text-muted {
        color: var(--users-muted) !important;
    }

    .users-page .table {
        --bs-table-bg: transparent;
        --bs-table-color: var(--users-text);
        --bs-table-border-color: var(--users-border);
        margin-bottom: 0;
    }

    .users-page .table > :not(caption) > * > * {
        padding: 1rem 1.05rem;
        vertical-align: middle;
    }

    .users-page .table thead th {
        background: rgba(47, 128, 195, 0.04);
        color: var(--users-muted);
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .users-page .table-hover > tbody > tr:hover > * {
        background: rgba(47, 128, 195, 0.05);
        color: var(--users-text);
    }

    .users-page .users-table code {
        white-space: nowrap;
    }

    .users-page .badge.bg-danger {
        background: var(--users-danger-bg) !important;
        color: var(--users-danger) !important;
    }

    .users-page .badge.bg-warning.text-dark {
        background: var(--users-warning-bg) !important;
        color: var(--users-warning) !important;
    }

    .users-page .badge.bg-secondary {
        background: var(--users-neutral-bg) !important;
        color: var(--users-neutral) !important;
    }

    .users-page .btn-warning {
        background: var(--users-warning-bg);
        border-color: transparent;
        color: var(--users-warning);
    }

    .users-page .btn-warning:hover {
        filter: brightness(0.97);
        color: var(--users-warning);
    }

    .users-page .btn-danger.delete-btn {
        background: var(--users-danger-bg);
        border-color: transparent;
        color: var(--users-danger);
    }

    .users-page .btn-danger.delete-btn:hover {
        filter: brightness(0.97);
        color: var(--users-danger);
    }

    .users-page .pagination {
        gap: 0.45rem;
        flex-wrap: wrap;
    }

    .users-page .pagination .page-item .page-link {
        min-width: 42px;
        border-radius: 12px;
        border: 1px solid var(--users-border);
        background: var(--users-surface-soft);
        color: var(--users-text);
        box-shadow: none;
    }

    .users-page .pagination .page-item.active .page-link {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-strong) 100%);
        border-color: transparent;
        color: #fff;
    }

    .users-page .pagination .page-item.disabled .page-link {
        background: rgba(226, 232, 240, 0.55);
        color: #94a3b8;
    }

    html[data-theme='dark'] .users-page {
        --users-surface: linear-gradient(180deg, rgba(18, 33, 49, 0.98) 0%, rgba(11, 24, 36, 0.98) 100%);
        --users-surface-soft: linear-gradient(180deg, rgba(16, 29, 42, 0.96) 0%, rgba(11, 22, 34, 0.96) 100%);
        --users-border: rgba(123, 164, 198, 0.16);
        --users-shadow: 0 24px 46px rgba(1, 7, 13, 0.28);
        --users-text: #edf6ff;
        --users-muted: #b5c8da;
        --users-warning-bg: rgba(255, 193, 94, 0.16);
        --users-warning: #ffd18d;
        --users-danger-bg: rgba(239, 128, 141, 0.16);
        --users-danger: #ffb4bc;
        --users-neutral-bg: rgba(71, 85, 105, 0.24);
        --users-neutral: #d0deea;
    }

    html[data-theme='dark'] .users-page .users-card {
        box-shadow: none;
    }

    html[data-theme='dark'] .users-page .table thead th {
        background: rgba(106, 176, 234, 0.08);
    }

    html[data-theme='dark'] .users-page .pagination .page-item .page-link {
        background: var(--users-surface-soft);
        border-color: var(--users-border);
        color: var(--users-text);
    }

    html[data-theme='dark'] .users-page .pagination .page-item.disabled .page-link {
        background: rgba(45, 62, 79, 0.55);
        color: #7f95a9;
    }

    @media (max-width: 767.98px) {
        .users-page .users-card .card-header {
            flex-direction: column;
            align-items: stretch !important;
        }

        .users-page .users-summary-badge {
            justify-content: flex-start;
        }

        .users-page .users-pagination {
            flex-direction: column;
            align-items: stretch !important;
            gap: 0.85rem;
        }
    }
</style>
--}}
@endpush

@push('requires-swal')
1
@endpush

@section('content')
    @if(session('swal_success'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Thành công!',
                text: '{{ session('swal_success') }}',
                timer: 3000,
                showConfirmButton: true,
                confirmButtonColor: '#0ea5e9'
            });
        });
    </script>
    @endif

    @if(session('swal_error'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi!',
                text: '{{ session('swal_error') }}',
                showConfirmButton: true,
                confirmButtonColor: '#0ea5e9'
            });
        });
    </script>
    @endif

    <div class="users-page admin-page-stack">
        <div class="card users-card admin-section-card">
            <div class="card-header users-card-header d-flex justify-content-between align-items-center">
                <div>
                    <span class="admin-section-kicker">Nội bộ</span>
                    <h2 class="admin-section-title"><i class="fas fa-users me-2"></i>Danh sách người dùng nội bộ</h2>
                    <p class="users-card-subtitle mb-0">Chỉ hiển thị các tài khoản quản trị và kế toán đang hoạt động trong hệ thống.</p>
                </div>
                <span class="users-summary-badge">{{ number_format($users->total()) }} tài khoản</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover users-table admin-mobile-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tên</th>
                                <th>Tài khoản</th>
                                <th>Email khôi phục</th>
                                <th>Vai trò</th>
                                <th>Ngày tạo</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                            <tr>
                                <td data-label="ID">{{ $user->id }}</td>
                                <td data-label="Tên">{{ $user->name }}</td>
                                <td data-label="Tài khoản"><code>{{ $user->email }}</code></td>
                                <td data-label="Email khôi phục">{{ $user->recovery_email ?: 'Chưa cập nhật' }}</td>
                                <td data-label="Vai trò">
                                    @if($user->role === 'admin')
                                        <span class="badge bg-danger">
                                            <i class="fas fa-user-shield"></i> Admin
                                        </span>
                                    @elseif($user->role === 'accountant')
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-calculator"></i> Kế toán
                                        </span>
                                    @elseif($user->role === 'cashier')
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-cash-register"></i> Thu ngân
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">{{ $user->role }}</span>
                                    @endif
                                </td>
                                <td data-label="Ngày tạo">{{ optional($user->created_at)->format('d/m/Y') }}</td>
                                <td data-label="Hành động">
                                    <div class="btn-group admin-mobile-table-actions" role="group">
                                        <a href="{{ route('admin.users.edit', $user) }}"
                                           class="btn btn-sm btn-warning"
                                           title="Chỉnh sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.users.destroy', $user) }}"
                                              method="POST"
                                              class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-danger delete-btn"
                                                    data-user-name="{{ $user->name }}"
                                                    data-user-account="{{ $user->email }}"
                                                    title="Xóa">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                    Chưa có tài khoản nội bộ nào.
                                    <a href="{{ route('admin.users.create') }}">Tạo tài khoản nội bộ mới</a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($users->hasPages())
                    <div class="users-pagination d-flex justify-content-between align-items-center mt-4">
                        <div class="text-muted">
                            Hiển thị {{ $users->firstItem() }} đến {{ $users->lastItem() }}
                            trong tổng số {{ $users->total() }} kết quả
                        </div>
                        <nav aria-label="Phân trang người dùng">
                            <ul class="pagination pagination-sm mb-0">
                                @if ($users->onFirstPage())
                                    <li class="page-item disabled"><span class="page-link">‹ Trước</span></li>
                                @else
                                    <li class="page-item"><a class="page-link" href="{{ $users->previousPageUrl() }}">‹ Trước</a></li>
                                @endif

                                @php
                                    $start = max($users->currentPage() - 2, 1);
                                    $end = min($start + 4, $users->lastPage());
                                    $start = max($end - 4, 1);
                                @endphp

                                @if($start > 1)
                                    <li class="page-item"><a class="page-link" href="{{ $users->url(1) }}">1</a></li>
                                    @if($start > 2)
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    @endif
                                @endif

                                @for ($i = $start; $i <= $end; $i++)
                                    @if ($i == $users->currentPage())
                                        <li class="page-item active"><span class="page-link">{{ $i }}</span></li>
                                    @else
                                        <li class="page-item"><a class="page-link" href="{{ $users->url($i) }}">{{ $i }}</a></li>
                                    @endif
                                @endfor

                                @if($end < $users->lastPage())
                                    @if($end < $users->lastPage() - 1)
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    @endif
                                    <li class="page-item"><a class="page-link" href="{{ $users->url($users->lastPage()) }}">{{ $users->lastPage() }}</a></li>
                                @endif

                                @if ($users->hasMorePages())
                                    <li class="page-item"><a class="page-link" href="{{ $users->nextPageUrl() }}">Tiếp ›</a></li>
                                @else
                                    <li class="page-item disabled"><span class="page-link">Tiếp ›</span></li>
                                @endif
                            </ul>
                        </nav>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="{{ asset('js/admin-users-index.js') }}?v=1" defer></script>
    {{--
    <script>
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const userName = this.getAttribute('data-user-name');
                const userAccount = this.getAttribute('data-user-account');
                const form = this.closest('.delete-form');

                Swal.fire({
                    title: 'Xác nhận xóa?',
                    html: `Bạn có chắc chắn muốn xóa người dùng<br><strong>"${userName}"</strong><br><small class="text-muted">${userAccount}</small>?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-trash me-2"></i>Xóa',
                    cancelButtonText: '<i class="fas fa-times me-2"></i>Hủy',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
    --}}
    @endpush
@endsection
