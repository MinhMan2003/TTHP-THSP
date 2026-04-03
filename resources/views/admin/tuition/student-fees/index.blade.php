@extends('admin.layout')

@section('title', 'Quản lý Học phí')
@section('page-title', 'Quản lý Học phí')

@section('topbar-actions')
<a
    href="{{ route('admin.tuition.student-fees.index', array_merge(request()->except('sync_payos'), ['sync_payos' => 1])) }}"
    class="btn btn-outline-primary btn-sm"
    title="Chủ động làm mới trạng thái PayOS cho các khoản thu đang hiển thị"
>
    <i class="fas fa-arrows-rotate me-2"></i>Làm mới PayOS
</a>
@endsection

@section('content')
@php
    $currentUser = auth()->user();
    $canRecordPayments = $currentUser?->canRecordPayments() ?? false;
    $canSendFeeNotices = $currentUser?->canSendFeeNotices() ?? false;
    $canUpdateStudentFees = $currentUser?->canUpdateStudentFees() ?? false;
    $canAdjustStudentFees = $currentUser?->canAdjustStudentFees() ?? false;
    $canTransferStudentFeeCredits = $currentUser?->canTransferStudentFeeCredits() ?? false;
@endphp
<div class="student-fees-page">
<div class="card student-fees-filter-card mb-4">
    <div class="card-body student-fees-filter-body">
        <form method="GET" class="row g-3 align-items-end student-fees-filter-form" id="studentFeesFilterForm">
            <div class="col-xl-3 col-lg-4 col-md-6 student-fees-filter-col student-fees-filter-col--search">
                <label class="form-label student-fees-label">Tìm kiếm</label>
                <input
                    type="text"
                    name="search"
                    class="form-control student-fees-input"
                    value="{{ $search }}"
                    placeholder="Tên học sinh, mã học sinh, khoản thu"
                >
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 student-fees-filter-col">
                <label class="form-label student-fees-label">Năm học</label>
                <select name="school_year" class="form-select student-fees-input">
                    <option value="">Tất cả</option>
                    @foreach($schoolYears as $year)
                        <option value="{{ $year->id }}" {{ (string) request('school_year') === (string) $year->id ? 'selected' : '' }}>
                            {{ $year->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 student-fees-filter-col">
                <label class="form-label student-fees-label">Khối</label>
                <select name="grade" class="form-select student-fees-input">
                    <option value="">Tất cả</option>
                    @foreach($gradeOptions as $gradeOption)
                        <option value="{{ $gradeOption }}" {{ (string) $grade === (string) $gradeOption ? 'selected' : '' }}>
                            {{ $gradeOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 student-fees-filter-col">
                <label class="form-label student-fees-label">Lớp</label>
                <select name="class" class="form-select student-fees-input">
                    <option value="">Tất cả</option>
                    @foreach($classOptions as $classOption)
                        <option value="{{ $classOption }}" {{ (string) $class === (string) $classOption ? 'selected' : '' }}>
                            {{ $classOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 student-fees-filter-col">
                <label class="form-label student-fees-label">Trạng thái</label>
                <select name="status" class="form-select student-fees-input">
                    <option value="">Tất cả</option>
                    <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Chưa đóng</option>
                    <option value="partial" {{ $status === 'partial' ? 'selected' : '' }}>Đóng một phần</option>
                    <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Đã hoàn tất</option>
                </select>
            </div>
            <div class="col-xl-1 col-lg-2 col-md-6 d-grid student-fees-filter-col student-fees-filter-col--submit">
                <button type="submit" class="btn btn-primary student-fees-submit-btn">
                    <i class="fas fa-search me-1"></i>Lọc
                </button>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 d-grid student-fees-filter-col student-fees-filter-col--reset">
                <a href="{{ route('admin.tuition.student-fees.index') }}" class="btn btn-outline-secondary student-fees-reset-btn">
                    <i class="fas fa-rotate-left me-1"></i>Đặt lại
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card student-fees-table-card student-fees-grouped-card">
    <div class="card-header student-fees-table-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0 student-fees-table-title">Danh sách học sinh có học phí</h5>
            <div class="small student-fees-table-note">Trang này hiển thị {{ $studentFeeGroups->count() }} học sinh và gộp các khoản thu theo từng học sinh để giảm tải render.</div>
        </div>
        <div class="small student-fees-table-note">Bấm vào từng học sinh để xem toàn bộ khoản thu bên trong.</div>
        <div class="small student-fees-table-note">PayOS không tự đồng bộ khi mở trang để giữ tốc độ tải. Dùng nút "Làm mới PayOS" khi cần.</div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 student-fees-table">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Học sinh</th>
                        <th>Số khoản thu</th>
                        <th>Năm học</th>
                        <th>Hạn gần nhất</th>
                        <th>Tổng phải thu</th>
                        <th>Đã đóng</th>
                        <th>Còn lại</th>
                        <th>Trạng thái tổng</th>
                        <th>Giao dịch gần nhất</th>
                        <th class="text-end">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentFeeGroups as $index => $studentFeeGroup)
                        @php
                            $student = $studentFeeGroup['student'];
                            $summary = $studentFeeGroup['summary'];
                            $latestPayment = $summary['latest_payment'] ?? null;
                            $noticeStudentFeeId = $summary['notice_student_fee_id'] ?? null;
                            $collapseId = 'studentFeeGroup' . $student->id;
                            $detailUrl = route('admin.tuition.student-fees.group-details', array_filter([
                                'student' => $student->id,
                                'search' => $search,
                                'school_year' => request('school_year'),
                                'grade' => $grade,
                                'class' => $class,
                                'status' => $status,
                            ], fn ($value) => $value !== null && $value !== ''));
                            $schoolYearNames = collect($summary['school_year_names'] ?? []);
                            $schoolYearPreview = $schoolYearNames->take(2)->implode(', ');
                            if ($schoolYearNames->count() > 2) {
                                $schoolYearPreview .= ' +' . ($schoolYearNames->count() - 2);
                            }
                        @endphp
                        <tr class="student-fees-group-row">
                            <td>{{ $studentFeeGroups->firstItem() + $index }}</td>
                            <td>
                                <div class="fw-semibold">{{ $student?->fullname ?: 'N/A' }}</div>
                                <div class="small student-fees-meta">
                                    {{ $student?->student_code ?: '-' }}
                                    @if($student?->class_name)
                                        · {{ $student->class_name }}
                                    @endif
                                    @if($student?->grade)
                                        · {{ $student->grade }}
                                    @endif
                                </div>
                                @if($student?->school_level)
                                    <div class="small student-fees-meta">{{ $student->school_level_label }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $summary['fee_count'] }} khoản</div>
                                <div class="small student-fees-meta">{{ $summary['outstanding_count'] }} khoản còn mở</div>
                            </td>
                            <td>{{ $schoolYearPreview !== '' ? $schoolYearPreview : '-' }}</td>
                            <td>{{ optional($summary['next_due_date'] ?? null)->format('d/m/Y') ?: '-' }}</td>
                            <td class="fw-semibold student-fees-amount">{{ number_format((float) ($summary['total_amount'] ?? 0), 0, ',', '.') }}đ</td>
                            <td class="text-success">{{ number_format((float) ($summary['paid_amount'] ?? 0), 0, ',', '.') }}đ</td>
                            <td class="{{ (float) ($summary['remaining_amount'] ?? 0) > 0 ? 'text-danger fw-semibold' : 'text-success fw-semibold' }}">
                                {{ number_format((float) ($summary['remaining_amount'] ?? 0), 0, ',', '.') }}đ
                            </td>
                            <td>
                                @if(($summary['status'] ?? 'unpaid') === 'paid')
                                    <span class="badge student-fees-status-badge student-fees-status-badge--paid">Đã hoàn tất</span>
                                @elseif(($summary['status'] ?? 'unpaid') === 'partial')
                                    <span class="badge student-fees-status-badge student-fees-status-badge--partial">Đóng một phần</span>
                                @else
                                    <span class="badge student-fees-status-badge student-fees-status-badge--unpaid">Chưa đóng</span>
                                @endif
                            </td>
                            <td>
                                @if($latestPayment)
                                    <div class="fw-semibold">{{ $latestPayment->transaction_id ?: ('PAY-' . $latestPayment->id) }}</div>
                                    <div class="small student-fees-meta">
                                        {{ $latestPayment->payment_method ?: '-' }}
                                        · {{ ($latestPayment->paid_at ?: $latestPayment->created_at)?->format('d/m/Y H:i') ?: '-' }}
                                    </div>
                                    @if($latestPayment->receipt)
                                        <div class="small">
                                            <a href="{{ route('admin.tuition.receipts.show', $latestPayment->receipt->id) }}" class="text-decoration-none student-fees-receipt-link">
                                                {{ $latestPayment->receipt->receipt_number }}
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <span class="student-fees-meta">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                                    @if($canSendFeeNotices && (float) ($summary['remaining_amount'] ?? 0) > 0 && $noticeStudentFeeId)
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-info student-fees-group-action-btn js-open-student-fees-group-email"
                                            data-bs-toggle="modal"
                                            data-bs-target="#studentFeesGroupEmailModal"
                                            data-student-name="{{ $student->fullname }}"
                                            data-student-code="{{ $student->student_code }}"
                                            data-recipient-email="{{ $student?->parent_email ?: ($student?->email ?: '') }}"
                                            data-outstanding-count="{{ (int) ($summary['outstanding_count'] ?? 0) }}"
                                            data-remaining-amount="{{ (float) ($summary['remaining_amount'] ?? 0) }}"
                                            data-action="{{ route('admin.tuition.student-fees.send-email', $noticeStudentFeeId) }}"
                                            title="Gửi một email tổng hợp tất cả khoản chưa thu"
                                        >
                                            <i class="fas fa-envelope me-1"></i>Nhắc nợ
                                        </button>
                                    @endif
                                    <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary student-fees-group-toggle"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#{{ $collapseId }}"
                                    aria-expanded="false"
                                    aria-controls="{{ $collapseId }}"
                                >
                                    <i class="fas fa-chevron-down me-1"></i>Xem khoản thu
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr class="student-fees-detail-row">
                            <td colspan="11" class="p-0 border-0">
                                <div class="collapse js-student-fees-detail-collapse" id="{{ $collapseId }}" data-details-url="{{ $detailUrl }}" data-loaded="0" data-loading="0">
                                    <div class="student-fees-group-panel js-student-fees-detail-panel">
                                        <div class="student-fees-group-loading text-center py-4 text-muted">
                                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status" aria-hidden="true"></div>
                                            <span>Chi tiết sẽ được tải khi mở học sinh này.</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">Chưa có học sinh nào khớp bộ lọc học phí.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($studentFeeGroups->hasPages())
        <div class="card-footer">
            {{ $studentFeeGroups->links() }}
        </div>
    @endif
</div>
@if($canSendFeeNotices)
    <div class="modal fade" id="studentFeesGroupEmailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" class="js-fee-notice-email-form" id="studentFeesGroupEmailForm">
                    @csrf
                    <input type="hidden" name="notice_scope" value="all_outstanding">
                    <div class="modal-header">
                        <h5 class="modal-title">Gửi phiếu tổng hợp học phí qua email</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Học sinh</label>
                            <input type="text" class="form-control js-student-fees-group-student" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email nhận</label>
                            <input type="email" name="email" class="form-control js-student-fees-group-email" required>
                        </div>
                        <div class="student-fees-adjustment-summary">
                            <div><strong>Khoản chưa thu:</strong> <span class="js-student-fees-group-outstanding-count">0</span> khoản</div>
                            <div><strong>Còn phải thu:</strong> <span class="js-student-fees-group-remaining-amount">0đ</span></div>
                            <div class="small student-fees-meta mt-2">Hệ thống sẽ gửi một email tổng hợp tất cả khoản học phí còn chưa thu của học sinh này cho phụ huynh.</div>
                        </div>
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" value="1" id="sharedRefreshStudentGroupQr" name="refresh_qr">
                            <label class="form-check-label" for="sharedRefreshStudentGroupQr">
                                Tạo mới mã QR trước khi gửi
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-success js-fee-notice-submit-btn">Gửi tất cả khoản chưa thu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="studentFeeEmailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" class="js-fee-notice-email-form" id="studentFeeEmailForm">
                    @csrf
                    <input type="hidden" name="notice_scope" value="single_fee">
                    <div class="modal-header">
                        <h5 class="modal-title">Gửi phiếu học phí qua email</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Học sinh</label>
                            <input type="text" class="form-control js-student-fee-email-student" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email nhận</label>
                            <input type="email" name="email" class="form-control js-student-fee-email-address" required>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="sharedRefreshQr" name="refresh_qr">
                            <label class="form-check-label" for="sharedRefreshQr">
                                Tạo mới mã QR trước khi gửi
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-success js-fee-notice-submit-btn">Gửi email</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@if($canRecordPayments)
    <div class="modal fade" id="studentFeePaymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('admin.tuition.payments.record') }}" method="POST" id="studentFeePaymentForm">
                    @csrf
                    <input type="hidden" name="student_fee_id" class="js-student-fee-payment-id">
                    <div class="modal-header">
                        <h5 class="modal-title">Ghi nhận thu tiền</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Học sinh</label>
                            <input type="text" class="form-control js-student-fee-payment-student" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Khoản thu</label>
                            <input type="text" class="form-control js-student-fee-payment-fee-type" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Còn lại</label>
                            <input type="text" class="form-control js-student-fee-payment-remaining-label" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Số tiền thu</label>
                            <input type="number" name="amount" class="form-control js-student-fee-payment-amount" min="1000" step="1000" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Phương thức</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="cash">Tiền mặt</option>
                                <option value="payos">PayOS</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary">Lưu thanh toán</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@if($canUpdateStudentFees)
    <div class="modal fade" id="studentFeeEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" id="studentFeeEditForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Chỉnh sửa record học phí</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Số tiền</label>
                            <input type="number" name="amount" class="form-control js-student-fee-edit-amount" min="0" step="1000">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Đã đóng</label>
                            <input type="text" class="form-control js-student-fee-edit-paid-amount" readonly>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Trạng thái</label>
                            <input type="text" class="form-control js-student-fee-edit-status" readonly>
                            <div class="form-text">Trạng thái được tính tự động theo số đã đóng và tổng phải thu.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@if($canAdjustStudentFees)
    <div class="modal fade" id="studentFeeAdjustmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" id="studentFeeAdjustmentForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Điều chỉnh học phí</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Học sinh</label>
                            <input type="text" class="form-control js-student-fee-adjustment-student" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Khoản thu</label>
                            <input type="text" class="form-control js-student-fee-adjustment-fee-type" readonly>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Loại điều chỉnh</label>
                                <select name="adjustment_type" class="form-select" required>
                                    <option value="discount">Giảm trừ</option>
                                    <option value="surcharge">Tăng thêm</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Số tiền điều chỉnh</label>
                                <input type="number" name="amount" class="form-control" min="1000" step="1000" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label">Lý do</label>
                            <textarea name="note" class="form-control" rows="3" required placeholder="Ví dụ: miễn giảm bổ sung theo quyết định mới"></textarea>
                        </div>
                        <div class="mt-3">
                            <label class="form-label">Tình trạng hiện tại</label>
                            <div class="student-fees-adjustment-summary">
                                <div><strong>Phải thu hiện tại:</strong> <span class="js-student-fee-adjustment-current-amount">0đ</span></div>
                                <div><strong>Đã thu:</strong> <span class="js-student-fee-adjustment-paid-amount">0đ</span></div>
                                <div><strong>Còn lại:</strong> <span class="js-student-fee-adjustment-remaining-amount">0đ</span></div>
                                <div class="small student-fees-meta mt-2 js-student-fee-adjustment-latest-note d-none"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-warning text-dark">Áp dụng điều chỉnh</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@if($canTransferStudentFeeCredits)
    <div class="modal fade" id="studentFeeCreditTransferModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" id="studentFeeCreditTransferForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Chuyển số dư đã thu</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Khoản nguồn</label>
                            <input type="text" class="form-control js-student-fee-transfer-source" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Số đã thu có thể chuyển</label>
                            <input type="text" class="form-control js-student-fee-transfer-credit-label" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Khoản đích</label>
                            <select name="destination_student_fee_id" class="form-select js-student-fee-transfer-destination" required>
                                <option value="">Chọn khoản nhận bù trừ</option>
                            </select>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Số tiền chuyển</label>
                                <input type="number" name="amount" class="form-control js-student-fee-transfer-amount" min="1000" step="1000" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Lý do</label>
                                <input type="text" name="note" class="form-control" maxlength="500" placeholder="Ví dụ: chuyển nhầm khoản thu tháng 9" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="student-fees-adjustment-summary">
                                <div><strong>Học sinh:</strong> <span class="js-student-fee-transfer-student">-</span></div>
                                <div><strong>Khoản nguồn còn lại:</strong> <span class="js-student-fee-transfer-remaining-label">0đ</span></div>
                                <div><strong>Phạm vi:</strong> chỉ chuyển số đã thu giữa các khoản thu của cùng học sinh.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-dark">Xác nhận chuyển</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-tuition-student-fees-index.css') }}?v=1">
{{--
<style>
    .student-fees-page {
        display: grid;
        gap: 1.25rem;
    }

    .student-fees-filter-card,
    .student-fees-table-card {
        overflow: hidden;
    }

    .student-fees-filter-body {
        padding: 1.35rem 1.35rem 1.1rem;
    }

    .student-fees-filter-form {
        margin: 0;
    }

    .student-fees-label {
        margin-bottom: 0.55rem;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--content-muted);
    }

    .student-fees-input {
        min-height: 2.95rem;
    }

    .student-fees-submit-btn,
    .student-fees-reset-btn {
        min-height: 2.95rem;
    }

    .student-fees-table-header {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(246, 250, 253, 0.98) 100%);
    }

    .student-fees-table-note,
    .student-fees-meta {
        color: var(--content-muted);
    }

    .student-fees-table-title {
        color: var(--content-text);
    }

    .student-fees-table thead th {
        white-space: nowrap;
    }

    .student-fees-table tbody tr {
        transition: background-color 0.18s ease, transform 0.18s ease;
    }

    .student-fees-table tbody tr:hover {
        transform: translateY(-1px);
    }

    .student-fees-group-row > td {
        background: rgba(248, 251, 255, 0.92);
        border-bottom-color: rgba(47, 128, 195, 0.12);
    }

    .student-fees-detail-row > td {
        background: transparent;
    }

    .student-fees-group-toggle {
        min-width: 8.75rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .student-fees-group-action-btn {
        min-width: 7.25rem;
        height: 2.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        padding: 0 0.9rem;
        border-radius: 999px;
        white-space: nowrap;
        font-weight: 700;
    }

    .student-fees-group-panel {
        padding: 1rem 1.25rem 1.25rem;
        background: rgba(247, 250, 253, 0.94);
        border-top: 1px solid rgba(47, 128, 195, 0.1);
    }

    .student-fees-group-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem 1.25rem;
        margin-bottom: 1rem;
        font-size: 0.92rem;
        color: var(--content-muted);
    }

    .student-fees-nested-table {
        --bs-table-bg: transparent;
    }

    .student-fees-nested-table thead th {
        white-space: nowrap;
        font-size: 0.82rem;
    }

    .student-fees-amount {
        color: var(--content-text);
    }

    .student-fees-status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 6rem;
        padding: 0.45rem 0.8rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.79rem;
        font-weight: 800;
        letter-spacing: 0.01em;
    }

    .student-fees-status-badge--paid {
        color: #176e49;
        background: rgba(47, 125, 83, 0.14);
        border-color: rgba(47, 125, 83, 0.2);
    }

    .student-fees-status-badge--partial {
        color: #b36a13;
        background: rgba(210, 134, 47, 0.16);
        border-color: rgba(210, 134, 47, 0.22);
    }

    .student-fees-status-badge--unpaid {
        color: #ba3e55;
        background: rgba(200, 93, 83, 0.14);
        border-color: rgba(200, 93, 83, 0.2);
    }

    .student-fees-receipt-link {
        font-weight: 700;
    }

    .student-fees-actions {
        gap: 0.45rem !important;
    }

    .student-fees-action-btn {
        width: 2.35rem;
        height: 2.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border-radius: 14px;
    }

    .student-fees-adjustment-summary {
        padding: 0.9rem 1rem;
        border-radius: 16px;
        border: 1px solid rgba(15, 23, 42, 0.08);
        background: rgba(248, 250, 252, 0.92);
    }

    .student-fees-page .modal-content {
        border: 1px solid var(--content-border);
        border-radius: 22px;
        overflow: hidden;
    }

    .student-fees-page .modal-header,
    .student-fees-page .modal-footer {
        background: rgba(247, 251, 254, 0.86);
        border-color: rgba(47, 128, 195, 0.1);
    }

    html[data-theme='dark'] .student-fees-filter-card,
    html[data-theme='dark'] .student-fees-table-card {
        background:
            linear-gradient(180deg, rgba(16, 31, 46, 0.98) 0%, rgba(10, 23, 35, 0.98) 100%);
        border-color: rgba(123, 164, 198, 0.18);
        box-shadow: 0 22px 34px rgba(2, 8, 16, 0.24);
    }

    html[data-theme='dark'] .student-fees-filter-card {
        background:
            radial-gradient(circle at top left, rgba(106, 176, 234, 0.08), transparent 26%),
            linear-gradient(180deg, rgba(15, 30, 45, 0.98) 0%, rgba(9, 21, 32, 0.98) 100%);
    }

    html[data-theme='dark'] .student-fees-table-header {
        background:
            linear-gradient(180deg, rgba(19, 37, 55, 0.98) 0%, rgba(14, 28, 43, 0.98) 100%);
        border-bottom-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .student-fees-label,
    html[data-theme='dark'] .student-fees-table-note,
    html[data-theme='dark'] .student-fees-meta {
        color: #98aec3;
    }

    html[data-theme='dark'] .student-fees-table-title {
        color: #f4f8fc;
    }

    html[data-theme='dark'] .student-fees-input,
    html[data-theme='dark'] .student-fees-page .modal-content .form-control,
    html[data-theme='dark'] .student-fees-page .modal-content .form-select {
        background: rgba(21, 40, 60, 0.95);
        border-color: rgba(123, 164, 198, 0.16);
        color: #edf6ff;
    }

    html[data-theme='dark'] .student-fees-adjustment-summary {
        background: rgba(18, 33, 49, 0.96);
        border-color: rgba(123, 164, 198, 0.14);
        color: #edf6ff;
    }

    html[data-theme='dark'] .student-fees-input::placeholder,
    html[data-theme='dark'] .student-fees-page .form-control::placeholder {
        color: #7f97ad;
    }

    html[data-theme='dark'] .student-fees-input:focus,
    html[data-theme='dark'] .student-fees-page .modal-content .form-control:focus,
    html[data-theme='dark'] .student-fees-page .modal-content .form-select:focus {
        border-color: rgba(106, 176, 234, 0.4);
        box-shadow: 0 0 0 0.2rem rgba(106, 176, 234, 0.14);
    }

    html[data-theme='dark'] .student-fees-reset-btn {
        background: rgba(14, 27, 40, 0.94);
        border-color: rgba(123, 164, 198, 0.2);
        color: #d9e8f5;
    }

    html[data-theme='dark'] .student-fees-reset-btn:hover {
        background: rgba(22, 42, 63, 0.98);
        border-color: rgba(123, 164, 198, 0.28);
        color: #fff;
    }

    html[data-theme='dark'] .student-fees-table {
        --bs-table-bg: transparent;
        --bs-table-hover-bg: rgba(106, 176, 234, 0.04);
        --bs-table-border-color: rgba(123, 164, 198, 0.1);
    }

    html[data-theme='dark'] .student-fees-group-row > td {
        background: rgba(17, 34, 50, 0.92);
        border-bottom-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .student-fees-group-panel {
        background: rgba(13, 27, 41, 0.96);
        border-top-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .student-fees-table thead th {
        background: rgba(150, 185, 214, 0.04);
        color: #aac1d5;
        border-bottom-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .student-fees-table tbody td {
        border-color: rgba(123, 164, 198, 0.08);
    }

    html[data-theme='dark'] .student-fees-amount {
        color: #f1f7fd;
    }

    html[data-theme='dark'] .student-fees-status-badge--paid {
        color: #8de0b4;
        background: rgba(47, 125, 83, 0.22);
        border-color: rgba(78, 192, 139, 0.28);
    }

    html[data-theme='dark'] .student-fees-status-badge--partial {
        color: #ffd27f;
        background: rgba(210, 134, 47, 0.2);
        border-color: rgba(235, 185, 104, 0.28);
    }

    html[data-theme='dark'] .student-fees-status-badge--unpaid {
        color: #ffb1b9;
        background: rgba(200, 93, 83, 0.2);
        border-color: rgba(241, 142, 132, 0.26);
    }

    html[data-theme='dark'] .student-fees-action-btn,
    html[data-theme='dark'] .student-fees-group-action-btn {
        background: rgba(15, 31, 46, 0.92);
        border-width: 1px;
        box-shadow: none;
    }

    html[data-theme='dark'] .student-fees-action-btn:hover,
    html[data-theme='dark'] .student-fees-group-action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 18px rgba(0, 0, 0, 0.18);
    }

    html[data-theme='dark'] .student-fees-page .modal-content {
        background: linear-gradient(180deg, rgba(18, 33, 49, 0.99) 0%, rgba(10, 22, 34, 0.99) 100%);
        border-color: rgba(123, 164, 198, 0.18);
        color: #edf6ff;
    }

    html[data-theme='dark'] .student-fees-page .modal-header,
    html[data-theme='dark'] .student-fees-page .modal-footer {
        background: rgba(15, 30, 45, 0.88);
        border-color: rgba(123, 164, 198, 0.12);
    }

      html[data-theme='dark'] .student-fees-page .btn-light {
          background: rgba(21, 40, 60, 0.96);
          border-color: rgba(123, 164, 198, 0.16);
          color: #edf6ff;
      }

      @media (max-width: 767.98px) {
          .student-fees-filter-body {
              padding: 0.95rem;
          }

          .student-fees-filter-form.row {
              display: grid;
              grid-template-columns: repeat(2, minmax(0, 1fr));
              gap: 0.75rem;
              align-items: end;
              margin: 0;
          }

          .student-fees-filter-form.row > .student-fees-filter-col {
              width: auto;
              padding: 0;
              margin: 0;
          }

          .student-fees-filter-col--search {
              grid-column: 1 / -1;
          }

          .student-fees-label {
              margin-bottom: 0.35rem;
              font-size: 0.72rem;
              letter-spacing: 0.03em;
          }

          .student-fees-input,
          .student-fees-submit-btn,
          .student-fees-reset-btn {
              min-height: 2.7rem;
          }

          .student-fees-input {
              padding-inline: 0.75rem;
              font-size: 0.94rem;
          }

          .student-fees-submit-btn,
          .student-fees-reset-btn {
              padding-inline: 0.85rem;
          }

          .student-fees-table-header {
              padding: 1rem;
              align-items: flex-start !important;
          }

          .student-fees-grouped-card > .card-body {
              padding: 0.75rem;
          }

          .student-fees-grouped-card > .card-body > .table-responsive {
              overflow: visible;
          }

          .student-fees-grouped-card .student-fees-table {
              display: block;
              min-width: 0 !important;
          }

          .student-fees-grouped-card .student-fees-table > thead {
              display: none;
          }

          .student-fees-grouped-card .student-fees-table > tbody {
              display: block;
          }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row {
              display: block;
              margin-bottom: 0.9rem;
              padding: 1rem;
              border: 1px solid rgba(47, 128, 195, 0.12);
              border-radius: 20px;
              background: rgba(248, 251, 255, 0.94);
              box-shadow: 0 14px 26px rgba(57, 102, 143, 0.08);
          }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td {
              display: flex;
              align-items: flex-start;
              justify-content: space-between;
              gap: 0.85rem;
              padding: 0.45rem 0;
              border: 0;
              text-align: right;
              background: transparent;
          }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td::before {
              flex: 0 0 42%;
              text-align: left;
              font-size: 0.73rem;
              font-weight: 800;
              letter-spacing: 0.04em;
              text-transform: uppercase;
              color: var(--content-muted);
          }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(1)::before { content: 'STT'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(2)::before { content: 'Học sinh'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(3)::before { content: 'Khoản thu'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(4)::before { content: 'Năm học'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(5)::before { content: 'Hạn gần nhất'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(6)::before { content: 'Tổng phải thu'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(7)::before { content: 'Đã đóng'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(8)::before { content: 'Còn lại'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(9)::before { content: 'Trạng thái'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(10)::before { content: 'Giao dịch gần nhất'; }
          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:nth-child(11)::before { content: 'Thao tác'; }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:last-child {
              display: block;
              text-align: left;
              padding-top: 0.85rem;
          }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row > td:last-child::before {
              display: block;
              margin-bottom: 0.55rem;
          }

          .student-fees-group-action-btn,
          .student-fees-group-toggle {
              width: 100%;
              min-width: 0;
          }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-detail-row {
              display: block;
          }

          .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-detail-row > td {
              display: block;
              padding: 0 0 0.85rem !important;
              border: 0;
          }

          .student-fees-group-panel {
              padding: 0.95rem;
              border-radius: 0 0 20px 20px;
          }

          .student-fees-group-summary {
              display: grid;
              gap: 0.45rem;
          }

          .student-fees-group-panel .table-responsive {
              overflow-x: auto;
          }

          .student-fees-nested-table {
              min-width: 760px;
          }

          html[data-theme='dark'] .student-fees-grouped-card .student-fees-table > tbody > tr.student-fees-group-row {
              background: rgba(17, 34, 50, 0.94);
              border-color: rgba(123, 164, 198, 0.12);
              box-shadow: 0 16px 28px rgba(2, 8, 16, 0.22);
          }
      }
 </style>
--}}
@endpush

@push('requires-swal')
1
@endpush

@push('scripts')
<script src="{{ asset('js/admin-tuition-student-fees-index.js') }}?v=5" defer></script>
{{--
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-fee-notice-email-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const submitButton = form.querySelector('.js-fee-notice-submit-btn');

                if (submitButton && submitButton.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }

                if (submitButton) {
                    submitButton.dataset.submitting = '1';
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>\u0110ang x\u1ebfp h\u00e0ng';
                }

                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'info',
                        title: '\u0110ang x\u1ebfp h\u00e0ng g\u1eedi email',
                        text: 'H\u1ec7 th\u1ed1ng \u0111ang chu\u1ea9n b\u1ecb phi\u1ebfu h\u1ecdc ph\u00ed g\u1eedi cho ph\u1ee5 huynh. Vui l\u00f2ng ch\u1edd trong gi\u00e2y l\u00e1t.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: function () {
                            window.Swal.showLoading();
                        },
                    });
                }
            });
        });
    });
</script>
--}}
@endpush
