@extends('admin.tuition.layout')

@section('title', 'Học sinh')
@section('page-title', 'Danh sách học sinh')
@section('page-description', 'Quản lý toàn bộ danh sách học sinh và tình trạng học phí theo từng hồ sơ.')

@section('topbar-actions')
<div class="d-flex gap-2 flex-wrap students-toolbar-actions">
    <button type="button" class="btn btn-primary btn-sm" data-students-modal-trigger data-students-modal-id="createStudentModal">
        <i class="fas fa-user-plus me-2"></i>Thêm học sinh
    </button>
    <button type="button" class="btn btn-outline-primary btn-sm" data-students-modal-trigger data-students-modal-id="importStudentsModal">
        <i class="fas fa-file-import me-2"></i>Import học sinh
    </button>
    <a href="{{ route('admin.tuition.students.export', request()->query()) }}" class="btn btn-success btn-sm students-export-link" data-busy-text="Đang xuất Excel">
        <span class="students-btn-spinner spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        <span class="students-btn-label"><i class="fas fa-file-excel me-2"></i>Xuất Excel</span>
    </a>
</div>
@endsection

@section('content')
@php
    $shouldOpenCreateModal = $errors->any() && (old('student_code') || old('fullname'));
@endphp

<div class="students-page">

@if(session('import_result'))
    @php
        $importResult = session('import_result');
    @endphp
    <div id="studentsImportResult" class="alert {{ data_get($importResult, 'type') === 'warning' ? 'alert-warning' : 'alert-success' }} students-alert students-import-result">
        <div class="students-import-result__head">
            <div>
                <div class="fw-semibold">{{ data_get($importResult, 'title', 'Đã xử lý import học sinh') }}</div>
                <div class="small mt-1">{{ data_get($importResult, 'message') }}</div>
            </div>
            @if(data_get($importResult, 'file_name'))
                <span class="students-import-result__file">{{ data_get($importResult, 'file_name') }}</span>
            @endif
        </div>
        <div class="students-import-result__stats">
            <span>Thêm mới: <strong>{{ number_format((int) data_get($importResult, 'created_count', 0)) }}</strong></span>
            <span>Cập nhật: <strong>{{ number_format((int) data_get($importResult, 'updated_count', 0)) }}</strong></span>
            <span>Không đổi: <strong>{{ number_format((int) data_get($importResult, 'skipped_count', 0)) }}</strong></span>
            <span>Lỗi: <strong>{{ number_format((int) data_get($importResult, 'error_count', 0)) }}</strong></span>
        </div>
        @if(!empty(data_get($importResult, 'created_codes')) || !empty(data_get($importResult, 'updated_codes')) || !empty(data_get($importResult, 'skipped_codes')))
            <div class="students-import-result__lists">
                @if(!empty(data_get($importResult, 'created_codes')))
                    <div class="students-import-result__list-card">
                        <div class="students-import-result__list-title">Mã đã thêm mới</div>
                        <div class="students-import-result__codes">
                            @foreach((array) data_get($importResult, 'created_codes', []) as $code)
                                <span class="students-import-result__code">{{ $code }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if(!empty(data_get($importResult, 'updated_codes')))
                    <div class="students-import-result__list-card">
                        <div class="students-import-result__list-title">Mã đã cập nhật</div>
                        <div class="students-import-result__codes">
                            @foreach((array) data_get($importResult, 'updated_codes', []) as $code)
                                <span class="students-import-result__code">{{ $code }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if(!empty(data_get($importResult, 'skipped_codes')))
                    <div class="students-import-result__list-card">
                        <div class="students-import-result__list-title">Mã không đổi</div>
                        <div class="students-import-result__codes">
                            @foreach((array) data_get($importResult, 'skipped_codes', []) as $code)
                                <span class="students-import-result__code">{{ $code }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger students-alert">
        <div class="fw-semibold mb-2">Có lỗi dữ liệu</div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if(session('import_errors'))
    <div class="alert alert-warning students-alert">
        <div class="fw-semibold mb-2">Một số dòng import chưa hợp lệ</div>
        <ul class="mb-0 ps-3">
            @foreach(session('import_errors') as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3 students-overview-grid mb-4">
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="students-overview-card">
            <div class="students-overview-card__label">Tổng học sinh</div>
            <div class="students-overview-card__value">{{ number_format($pageStats['total_students']) }}</div>
            <div class="students-overview-card__meta">{{ number_format($pageStats['no_fee_students']) }} hồ sơ chưa phát sinh khoản thu</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="students-overview-card students-overview-card--accent">
            <div class="students-overview-card__label">Tổng phải thu</div>
            <div class="students-overview-card__value">{{ number_format($pageStats['total_amount'], 0, ',', '.') }}đ</div>
            <div class="students-overview-card__meta">{{ number_format($pageStats['studying_students']) }} hồ sơ đang học trong bộ lọc hiện tại</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="students-overview-card students-overview-card--warning">
            <div class="students-overview-card__label">Còn nợ học phí</div>
            <div class="students-overview-card__value">{{ number_format($pageStats['debt_students']) }}</div>
            <div class="students-overview-card__meta">Cần theo dõi và nhắc đóng</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="students-overview-card students-overview-card--success">
            <div class="students-overview-card__label">Đã đủ học phí</div>
            <div class="students-overview-card__value">{{ number_format($pageStats['settled_students']) }}</div>
            <div class="students-overview-card__meta">Đã hoàn tất toàn bộ khoản thu</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="students-overview-card students-overview-card--accent">
            <div class="students-overview-card__label">Tổng đã thu</div>
            <div class="students-overview-card__value">{{ number_format($pageStats['paid_amount'], 0, ',', '.') }}đ</div>
            <div class="students-overview-card__meta">Đã ghi nhận từ toàn bộ học sinh</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="students-overview-card students-overview-card--danger">
            <div class="students-overview-card__label">Tổng còn nợ</div>
            <div class="students-overview-card__value">{{ number_format($pageStats['remaining_amount'], 0, ',', '.') }}đ</div>
            <div class="students-overview-card__meta">Chưa thu theo bộ lọc hiện tại</div>
        </div>
    </div>
</div>
<div class="card shadow-sm mb-4 students-filter-card">
    <div class="card-body students-filter-body">
        <form method="GET" class="row g-3 align-items-end" id="studentsFilterForm">
            <div class="col-xl-3 col-lg-4">
                <label class="form-label students-label">Tìm kiếm</label>
                <input type="text" name="search" class="form-control students-input" value="{{ $search }}" placeholder="Mã HS, họ tên, email, phụ huynh...">
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <label class="form-label students-label">Cấp học</label>
                <select name="school_level" class="form-select students-input">
                    <option value="">Tất cả</option>
                    @foreach($schoolLevels as $value => $label)
                        <option value="{{ $value }}" @selected($schoolLevel === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-1 col-lg-4 col-md-6">
                <label class="form-label students-label">Khối</label>
                <select name="grade" class="form-select students-input">
                    <option value="">Tất cả</option>
                    @foreach($grades as $item)
                        <option value="{{ $item }}" @selected((string) $grade === (string) $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <label class="form-label students-label">Lớp</label>
                <select name="class" class="form-select students-input">
                    <option value="">Tất cả</option>
                    @foreach($classes as $item)
                        <option value="{{ $item }}" @selected((string) $class === (string) $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <label class="form-label students-label">Đào tạo</label>
                <select name="enrollment_status" class="form-select students-input">
                    <option value="">Tất cả</option>
                    @foreach($enrollmentOptions as $value => $label)
                        <option value="{{ $value }}" @selected($enrollmentStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-1 col-lg-4 col-md-6">
                <label class="form-label students-label">Hoạt động</label>
                <select name="status" class="form-select students-input">
                    <option value="">Tất cả</option>
                    <option value="1" @selected((string) $status === '1')>Có</option>
                    <option value="0" @selected((string) $status === '0')>Không</option>
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <label class="form-label students-label">Học phí</label>
                <select name="tuition_status" class="form-select students-input">
                    <option value="">Tất cả</option>
                    <option value="debt" @selected($tuitionStatus === 'debt')>Còn nợ</option>
                    <option value="settled" @selected($tuitionStatus === 'settled')>Đã đủ học phí</option>
                    <option value="no_fees" @selected($tuitionStatus === 'no_fees')>Chưa phát sinh</option>
                </select>
            </div>
            <div class="col-xl-1 col-lg-4 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill students-submit-btn" data-busy-text="Đang lọc">
                    <span class="students-btn-spinner spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                    <span class="students-btn-label"><i class="fas fa-search me-2"></i>Lọc</span>
                </button>
                <a href="{{ route('admin.tuition.students.index') }}" class="btn btn-light students-reset-btn">Xóa</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm students-table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 students-table">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã HS</th>
                        <th>Học sinh</th>
                        <th>Lớp học</th>
                        <th>Trạng thái</th>
                        <th>Tiến độ học phí</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        @php
                            $summary = $student->summary ?? [
                                'fee_items' => 0,
                                'paid_items' => 0,
                                'partial_items' => 0,
                                'unpaid_items' => 0,
                                'total_amount' => 0,
                                'paid_amount' => 0,
                                'remaining_amount' => 0,
                                'progress_percent' => 0,
                                'progress_state' => 'none',
                                'tuition_state' => 'no_fees',
                            ];
                            $tuitionStateLabel = match ($summary['tuition_state'] ?? 'no_fees') {
                                'settled' => 'Đã đủ học phí',
                                'debt' => 'Còn công nợ',
                                default => 'Chưa phát sinh khoản thu',
                            };
                        @endphp
                        <tr class="student-main-row">
                            <td>{{ $students->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $student->student_code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $student->fullname }}</div>
                                @if($student->cohort)
                                    <div class="small text-muted">Niên khóa {{ $student->cohort }}</div>
                                @endif
                                <div class="small mt-1">
                                    @if(filled($student->parent_email))
                                        <span class="text-muted">PH: {{ $student->parent_email }}</span>
                                    @else
                                        <span class="student-parent-email-missing">Chưa có email phụ huynh</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>{{ $student->school_level_label }}</div>
                                <div class="small text-muted">Khối {{ $student->grade ?: '-' }} · {{ $student->class_name ?: '-' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $student->status ? 'bg-success' : 'bg-secondary' }}">{{ $student->status_label }}</span>
                                <div class="small text-muted mt-1">{{ $student->enrollment_status_label }}</div>
                            </td>
                            <td class="progress-cell">
                                @if($summary['fee_items'] > 0)
                                    <div class="student-progress">
                                        <div class="student-progress__header">
                                            <span class="student-progress__badge student-progress__badge--{{ $summary['progress_state'] }}">
                                                {{ $summary['progress_percent'] }}%
                                            </span>
                                            <span class="student-progress__amount">
                                                {{ number_format($summary['paid_amount'], 0, ',', '.') }}đ / {{ number_format($summary['total_amount'], 0, ',', '.') }}đ
                                            </span>
                                        </div>
                                        <div class="student-progress__track" aria-hidden="true">
                                            <div class="student-progress__bar student-progress__bar--{{ $summary['progress_state'] }}" style="width: {{ min(max($summary['progress_percent'], 0), 100) }}%;"></div>
                                        </div>
                                        <div class="student-progress__footer">
                                            <span>{{ number_format($summary['fee_items']) }} khoản thu</span>
                                            <span>Còn {{ number_format($summary['remaining_amount'], 0, ',', '.') }}đ</span>
                                        </div>
                                        <div class="student-progress__state student-progress__state--{{ $summary['tuition_state'] }}">
                                            {{ $tuitionStateLabel }}
                                        </div>
                                    </div>
                                @else
                                    <div class="student-progress student-progress--empty">
                                        <span class="student-progress__badge student-progress__badge--none">0%</span>
                                        <div class="small text-muted">Chưa phát sinh khoản thu</div>
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="student-actions">
                                    <a href="{{ route('admin.tuition.students.show', $student->id) }}" class="btn btn-outline-primary btn-sm">
                                        Chi tiết
                                    </a>
                                    <a href="{{ route('admin.tuition.student-fees.index', ['search' => $student->student_code]) }}" class="btn btn-outline-success btn-sm">
                                        Học phí
                                    </a>
                                    <a href="{{ route('admin.tuition.transactions.index', ['search' => $student->student_code]) }}" class="btn btn-outline-secondary btn-sm">
                                        Giao dịch
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5 students-empty-state">Không có học sinh nào khớp bộ lọc hiện tại.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($students->hasPages())
        <div class="card-footer d-flex justify-content-center students-table-footer">
            {{ $students->links() }}
        </div>
    @endif
</div>

@if($shouldOpenCreateModal)
    @include('admin.tuition.students.partials.create-modal')
@endif

@if(false)
<div class="modal fade" id="createStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.tuition.students.store') }}" id="createStudentForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Thêm học sinh</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Mã học sinh</label>
                            <input type="text" name="student_code" class="form-control" value="{{ old('student_code') }}" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Họ và tên</label>
                            <input type="text" name="fullname" class="form-control" value="{{ old('fullname') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ngày sinh</label>
                            <input type="text" name="birthdate" class="form-control" value="{{ old('birthdate') }}" placeholder="ddmmyyyy">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Giới tính</label>
                            <select name="gender" class="form-select">
                                <option value="">Chọn</option>
                                <option value="Nam" @selected(old('gender') === 'Nam')>Nam</option>
                                <option value="Nữ" @selected(old('gender') === 'Nữ')>Nữ</option>
                                <option value="Khác" @selected(old('gender') === 'Khác')>Khác</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Trạng thái đào tạo</label>
                            <select name="enrollment_status" class="form-select">
                                @foreach($enrollmentOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('enrollment_status', 'studying') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cấp học</label>
                            <select name="school_level" id="createSchoolLevelField" class="form-select">
                                <option value="">Chọn cấp học</option>
                                @foreach($schoolLevels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('school_level') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Khối</label>
                            <select name="grade" id="createGradeField" class="form-select" data-selected="{{ old('grade') }}">
                                <option value="{{ old('grade') }}">{{ old('grade') ?: 'Chọn khối' }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Lớp</label>
                            <input type="text" name="class_name" class="form-control" value="{{ old('class_name') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Niên khóa</label>
                            <input type="text" name="cohort" class="form-control" value="{{ old('cohort') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email học sinh</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SĐT học sinh</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phụ huynh</label>
                            <input type="text" name="parent_name" class="form-control" value="{{ old('parent_name') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SĐT phụ huynh</label>
                            <input type="text" name="parent_phone" class="form-control" value="{{ old('parent_phone') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email phụ huynh</label>
                            <input type="email" name="parent_email" class="form-control" value="{{ old('parent_email') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Mật khẩu cổng HS</label>
                            <input type="text" name="portal_password" class="form-control" value="{{ old('portal_password') }}" placeholder="Bỏ trống để dùng ngày sinh">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Địa chỉ</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Chính sách học phí</label>
                            <select name="tuition_policy" class="form-select">
                                <option value="standard" @selected(old('tuition_policy', 'standard') === 'standard')>Tiêu chuẩn</option>
                                <option value="discount" @selected(old('tuition_policy') === 'discount')>Miễn giảm</option>
                                <option value="scholarship" @selected(old('tuition_policy') === 'scholarship')>Học bổng</option>
                                <option value="exempt" @selected(old('tuition_policy') === 'exempt')>Miễn 100%</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Đối tượng miễn giảm</label>
                            <input type="text" name="tuition_exemption_category" class="form-control" value="{{ old('tuition_exemption_category') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Giảm %</label>
                            <input type="number" name="tuition_discount_percent" class="form-control" min="0" max="100" step="0.01" value="{{ old('tuition_discount_percent') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Giảm tiền</label>
                            <input type="number" name="tuition_discount_amount" class="form-control" min="0" step="1000" value="{{ old('tuition_discount_amount') }}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Ghi chú chính sách</label>
                            <textarea name="tuition_policy_note" rows="2" class="form-control">{{ old('tuition_policy_note') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary" data-busy-text="Đang lưu học sinh">
                        <span class="students-btn-spinner spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        <span class="students-btn-label">Lưu học sinh</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(false)
<div class="modal fade" id="importStudentsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.tuition.students.import') }}" enctype="multipart/form-data" id="importStudentsForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import học sinh từ Excel hoặc CSV</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-primary students-alert mb-3">
                        <div class="fw-semibold mb-2">Cách import đúng để không thiếu dữ liệu</div>
                        <ol class="mb-0 ps-3 small">
                            <li>Mỗi thông tin phải nằm ở <strong>một cột riêng</strong> trong Excel. Không được để cả chuỗi <code>student_code,fullname,...</code> dồn hết vào cột A.</li>
                            <li>Giữ nguyên dòng tiêu đề và tên cột. Không đổi tên cột, không xóa tiêu đề, không thêm cột lạ.</li>
                            <li><strong>Mã học sinh phải đúng mẫu của trường</strong>: <code>MN24A004</code>, <code>TH25B005</code>, <code>CS24A004</code>, <code>PT23A007</code>.</li>
                            <li>Cột bắt buộc là <code>student_code</code>, <code>fullname</code>, <code>school_level</code>, <code>grade</code>, <code>class_name</code>.</li>
                            <li>Nên điền đủ <code>dob/birthdate</code>, <code>academic_year/cohort</code>, <code>student_email/email</code>, <code>parent_name</code>, <code>parent_phone/parent_contact</code>, <code>parent_email</code>, <code>address</code>, <code>enrollment_status</code>, <code>tuition_policy</code>, <code>tuition_discount</code>, <code>portal_password</code>.</li>
                            <li>Hệ thống chấp nhận cả các tên cột tương đương như <code>dob</code>, <code>class</code>, <code>academic_year</code>, <code>student_email</code>, <code>parent_contact</code>.</li>
                            <li>Import xong sẽ lưu trực tiếp vào bảng <code>students</code> trong SQL. Mã học sinh mới sẽ thêm mới, mã đã có sẽ cập nhật lại hồ sơ.</li>
                        </ol>
                    </div>

                    <div class="students-import-hints">
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Giá trị cần nhập đúng</div>
                            <div class="small text-muted">
                                <code>school_level</code>: <code>mam_non</code>, <code>tieu_hoc</code>, <code>thcs</code>, <code>thpt</code><br>
                                <code>enrollment_status</code>: <code>studying</code>, <code>on_leave</code>, <code>graduated</code>, <code>dropped_out</code><br>
                                <code>tuition_policy</code>: <code>standard</code>, <code>discount</code>, <code>scholarship</code>, <code>exempt</code><br>
                                <code>dob/birthdate</code>: <code>YYYY-MM-DD</code>, <code>dd/mm/YYYY</code>, <code>dd-mm-YYYY</code> hoặc <code>ddmmyyyy</code><br>
                                <code>student_code</code>: phải theo mẫu <code>MN24A004</code>, <code>TH25B005</code>, <code>CS24A004</code>, <code>PT23A007</code>
                            </div>
                        </div>
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Cột nên có để hồ sơ đầy đủ</div>
                            <div class="small text-muted">
                                <code>student_code</code>, <code>fullname</code>, <code>dob</code>, <code>gender</code>, <code>school_level</code>, <code>grade</code>, <code>class_name</code>, <code>academic_year</code>, <code>student_email</code>, <code>phone</code>, <code>parent_name</code>, <code>parent_phone</code>, <code>parent_email</code>, <code>address</code>, <code>enrollment_status</code>, <code>tuition_policy</code>, <code>tuition_discount</code>, <code>portal_password</code>
                            </div>
                        </div>
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Ví dụ đúng để copy sang Excel</div>
                            <div class="students-import-example">
                                <div class="students-import-example__label">Hàng tiêu đề</div>
                                <code>student_code,fullname,dob,gender,school_level,grade,class_name,academic_year,student_email,phone,parent_name,parent_phone,parent_email,address,enrollment_status,tuition_policy,tuition_discount,portal_password</code>
                                <div class="students-import-example__label">Hàng dữ liệu mẫu</div>
                                <code>MN24A004,Bùi Minh Bảo,2020-01-11,male,mam_non,Chồi,Chồi A,2024-2025,bminhbao@example.com,0911000020,Bùi Văn Bảo,0831000020,phuhuynh@example.com,Ấp Vĩnh Hòa xã Hòa Thuận huyện Châu Thành tỉnh Trà Vinh,studying,standard,0,11012020</code>
                            </div>
                        </div>
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Lưu ý khi làm bằng Excel</div>
                            <div class="small text-muted">
                                Nếu mở file mà bạn thấy cả dòng <code>student_code,fullname,...</code> nằm trong <strong>một ô hoặc cột A</strong>, thì file đang sai định dạng. Hãy tách lại thành nhiều cột riêng trước khi import. Mỗi cột trong Excel phải tương ứng đúng một trường dữ liệu.
                            </div>
                        </div>
                    </div>

                    <label class="form-label">Chọn file CSV UTF-8 hoặc Excel (.xlsx), tối đa {{ $importMaxSizeLabel ?? '5 MB' }}</label>
                    <input type="file" name="import_file" class="form-control" accept=".csv,.txt,.xlsx" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary" data-busy-text="Đang import vào SQL">
                        <span class="students-btn-spinner spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        <span class="students-btn-label">Import vào SQL</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-tuition-students-index.css') }}?v=2">
{{--
<style>
    .students-page {
        display: grid;
        gap: 1.25rem;
    }

    .students-overview-grid {
        margin-bottom: 0;
    }

    .students-import-result {
        display: grid;
        gap: 0.9rem;
        scroll-margin-top: 5.5rem;
        transition: box-shadow 0.28s ease, transform 0.28s ease;
    }

    .students-import-result--flash {
        animation: studentsImportPulse 1.15s ease;
    }

    .students-import-result__head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
    }

    .students-import-result__file {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.35rem 0.7rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.56);
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .students-import-result__stats {
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem 1.2rem;
        font-size: 0.92rem;
    }

    .students-import-result__stats strong {
        font-weight: 800;
    }

    .students-import-result__lists {
        display: grid;
        gap: 0.85rem;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    }

    .students-import-result__list-card {
        display: grid;
        gap: 0.65rem;
        padding: 0.9rem 1rem;
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.46);
        border: 1px solid rgba(148, 163, 184, 0.18);
    }

    .students-import-result__list-title {
        font-size: 0.82rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--content-text);
    }

    .students-import-result__codes {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        max-height: 10rem;
        overflow-y: auto;
        padding-right: 0.15rem;
    }

    .students-import-result__code {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.36rem 0.68rem;
        border-radius: 999px;
        background: rgba(37, 99, 235, 0.12);
        color: #1d4ed8;
        font-size: 0.8rem;
        font-weight: 800;
        line-height: 1;
        white-space: nowrap;
    }

    .students-overview-card {
        height: 100%;
        padding: 1rem 1rem 0.95rem;
        border-radius: 22px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        background: linear-gradient(180deg, rgba(255,255,255,0.94) 0%, rgba(244,248,252,0.98) 100%);
        box-shadow: 0 18px 30px rgba(15, 23, 42, 0.06);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }

    .students-overview-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 22px 34px rgba(15, 23, 42, 0.09);
        border-color: rgba(59, 130, 246, 0.24);
    }

    .students-overview-card__label {
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--content-muted);
        margin-bottom: 0.45rem;
    }

    .students-overview-card__value {
        font-size: 1.35rem;
        line-height: 1.1;
        font-weight: 900;
        color: var(--content-text);
        margin-bottom: 0.35rem;
    }

    .students-overview-card__meta {
        color: var(--content-muted);
        font-size: 0.8rem;
    }

    .students-overview-card--warning .students-overview-card__value { color: #c2410c; }
    .students-overview-card--success .students-overview-card__value { color: #15803d; }
    .students-overview-card--accent .students-overview-card__value { color: #1d4ed8; }
    .students-overview-card--danger .students-overview-card__value { color: #b91c1c; }

    .students-filter-card,
    .students-table-card {
        overflow: hidden;
    }

    .students-filter-card {
        position: sticky;
        top: 0.85rem;
        z-index: 12;
        backdrop-filter: blur(12px);
        transition: box-shadow 0.24s ease, transform 0.24s ease;
    }

    .students-filter-card:hover {
        box-shadow: 0 22px 36px rgba(15, 23, 42, 0.08);
    }

    .students-filter-body {
        padding: 1.35rem;
    }

    .students-label {
        margin-bottom: 0.55rem;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--content-muted);
    }

    .students-input,
    .students-submit-btn,
    .students-reset-btn {
        min-height: 2.95rem;
    }

    .students-page .btn {
        transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
    }

    .students-page .btn:hover {
        transform: translateY(-1px);
    }

    .students-page .btn[data-busy-active='true'] {
        pointer-events: none;
        opacity: 0.92;
        box-shadow: none !important;
        transform: none !important;
    }

    .students-btn-spinner {
        display: none;
        vertical-align: middle;
    }

    .students-page .btn[data-busy-active='true'] .students-btn-spinner {
        display: inline-flex;
    }

    .student-parent-email-missing {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.18rem 0.6rem;
        border-radius: 999px;
        background: rgba(245, 158, 11, 0.14);
        color: #b45309;
        font-size: 0.76rem;
        font-weight: 700;
    }

    .students-import-hints {
        display: grid;
        gap: 0.9rem;
        margin-bottom: 1rem;
    }

    .students-import-hints__item {
        border: 1px solid rgba(148, 163, 184, 0.18);
        border-radius: 18px;
        background: rgba(248, 250, 252, 0.92);
        padding: 0.95rem 1rem;
    }

    .students-import-hints__title {
        margin-bottom: 0.45rem;
        font-size: 0.84rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--content-text);
    }

    .students-import-example {
        display: grid;
        gap: 0.55rem;
        margin-top: 0.15rem;
    }

    .students-import-example__label {
        font-size: 0.78rem;
        font-weight: 800;
        color: var(--content-muted);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .students-import-example code,
    .students-import-hints code {
        white-space: normal;
        word-break: break-word;
    }

    .students-import-example code {
        display: block;
        padding: 0.7rem 0.8rem;
        border-radius: 14px;
        background: rgba(15, 23, 42, 0.05);
        color: #1e40af;
        font-size: 0.82rem;
        line-height: 1.55;
    }

    .students-table td {
        min-width: 120px;
    }

    .students-table th {
        white-space: nowrap;
    }

    .students-table tbody tr {
        transition: background-color 0.18s ease, transform 0.18s ease;
    }

    .students-table tbody tr:hover {
        transform: translateY(-1px);
    }

    .students-table .student-main-row > td {
        padding-top: 1rem;
        padding-bottom: 1rem;
        vertical-align: top;
    }

    .students-table .progress-cell {
        min-width: 280px;
    }

    .students-table .text-end {
        white-space: nowrap;
    }

    .student-progress {
        display: grid;
        gap: 0.45rem;
        min-width: 240px;
    }

    .student-progress--empty {
        min-width: auto;
        gap: 0.35rem;
    }

    .student-progress__header,
    .student-progress__footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .student-progress__header {
        flex-wrap: wrap;
    }

    .student-progress__footer {
        color: var(--content-muted);
        font-size: 0.78rem;
    }

    .student-progress__state {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: fit-content;
        padding: 0.28rem 0.72rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 800;
    }

    .student-progress__state--settled {
        background: rgba(22, 163, 74, 0.12);
        color: #15803d;
    }

    .student-progress__state--debt {
        background: rgba(249, 115, 22, 0.12);
        color: #c2410c;
    }

    .student-progress__state--no_fees {
        background: rgba(148, 163, 184, 0.14);
        color: #475569;
    }

    .student-actions {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .student-actions .btn {
        min-width: 88px;
    }

    .student-progress__amount {
        color: var(--content-text);
        font-size: 0.82rem;
        font-weight: 700;
    }

    .student-progress__badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 58px;
        padding: 0.3rem 0.65rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.02em;
    }

    .student-progress__badge--complete {
        background: rgba(34, 197, 94, 0.12);
        color: #15803d;
    }

    .student-progress__badge--partial {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }

    .student-progress__badge--unpaid {
        background: rgba(239, 68, 68, 0.12);
        color: #dc2626;
    }

    .student-progress__badge--none {
        background: rgba(100, 116, 139, 0.12);
        color: #475569;
    }

    .student-progress__track {
        position: relative;
        height: 10px;
        overflow: hidden;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.22);
    }

    .student-progress__bar {
        height: 100%;
        border-radius: inherit;
    }

    .student-progress__bar--complete {
        background: linear-gradient(90deg, #16a34a 0%, #22c55e 100%);
    }

    .student-progress__bar--partial {
        background: linear-gradient(90deg, #2563eb 0%, #3b82f6 100%);
    }

    .student-progress__bar--unpaid {
        background: linear-gradient(90deg, #f97316 0%, #ef4444 100%);
    }

    .student-progress__bar--none {
        background: linear-gradient(90deg, #94a3b8 0%, #cbd5e1 100%);
    }

    html[data-theme='dark'] .students-filter-card,
    html[data-theme='dark'] .students-table-card,
    html[data-theme='dark'] .students-overview-card {
        background:
            linear-gradient(180deg, rgba(16, 31, 46, 0.98) 0%, rgba(10, 23, 35, 0.98) 100%);
        border-color: rgba(123, 164, 198, 0.18);
        box-shadow: 0 22px 34px rgba(2, 8, 16, 0.24);
    }

    html[data-theme='dark'] .students-filter-card {
        background:
            radial-gradient(circle at top left, rgba(106, 176, 234, 0.08), transparent 26%),
            linear-gradient(180deg, rgba(15, 30, 45, 0.98) 0%, rgba(9, 21, 32, 0.98) 100%);
    }

    html[data-theme='dark'] .students-label,
    html[data-theme='dark'] .students-page .text-muted,
    html[data-theme='dark'] .student-progress__footer,
    html[data-theme='dark'] .students-empty-state {
        color: #98aec3 !important;
    }

    html[data-theme='dark'] .students-input,
    html[data-theme='dark'] .students-page .modal-content .form-control,
    html[data-theme='dark'] .students-page .modal-content .form-select {
        background: rgba(21, 40, 60, 0.95);
        border-color: rgba(123, 164, 198, 0.16);
        color: #edf6ff;
    }

    html[data-theme='dark'] .students-input::placeholder,
    html[data-theme='dark'] .students-page .form-control::placeholder {
        color: #7f97ad;
    }

    html[data-theme='dark'] .students-input:focus,
    html[data-theme='dark'] .students-page .modal-content .form-control:focus,
    html[data-theme='dark'] .students-page .modal-content .form-select:focus {
        background: rgba(25, 46, 68, 0.98);
        border-color: rgba(121, 186, 242, 0.52);
        box-shadow: 0 0 0 0.22rem rgba(62, 141, 214, 0.16);
        color: #f4f9ff;
    }

    html[data-theme='dark'] .students-reset-btn {
        border-color: rgba(123, 164, 198, 0.2);
        background: rgba(13, 27, 40, 0.72);
        color: #d9e8f6;
    }

    html[data-theme='dark'] .students-reset-btn:hover {
        border-color: rgba(150, 196, 235, 0.36);
        background: rgba(20, 39, 58, 0.96);
        color: #f4f9ff;
    }

    html[data-theme='dark'] .students-table {
        background:
            linear-gradient(180deg, rgba(12, 24, 38, 0.96) 0%, rgba(11, 22, 34, 0.98) 100%);
        color: #e9f3fb;
    }

    html[data-theme='dark'] .students-table thead th {
        background: rgba(234, 242, 249, 0.04);
        color: #8da7be;
        border-bottom-color: rgba(123, 164, 198, 0.14);
    }

    html[data-theme='dark'] .students-table tbody td {
        border-color: rgba(123, 164, 198, 0.1);
        color: #edf6ff;
    }

    html[data-theme='dark'] .students-table tbody tr:hover {
        background: rgba(255, 255, 255, 0.02);
    }

    html[data-theme='dark'] .students-table-footer {
        background: rgba(15, 30, 45, 0.92);
        border-top-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .students-page .badge.bg-success {
        background: rgba(34, 197, 94, 0.18) !important;
        color: #9ae6b4;
    }

    html[data-theme='dark'] .students-page .badge.bg-secondary {
        background: rgba(100, 116, 139, 0.2) !important;
        color: #d0d9e3;
    }

    html[data-theme='dark'] .student-progress {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid rgba(123, 164, 198, 0.12);
        border-radius: 18px;
        padding: 0.85rem 0.95rem;
    }

    html[data-theme='dark'] .student-progress__amount {
        color: #f4f8fc;
    }

    html[data-theme='dark'] .students-page .btn-outline-primary {
        border-color: rgba(121, 186, 242, 0.4);
        color: #b8deff;
    }

    html[data-theme='dark'] .students-page .btn-outline-primary:hover {
        background: rgba(38, 102, 160, 0.2);
        border-color: rgba(121, 186, 242, 0.54);
        color: #f4f9ff;
    }

    html[data-theme='dark'] .students-page .btn-outline-success {
        border-color: rgba(74, 222, 128, 0.32);
        color: #bbf7d0;
    }

    html[data-theme='dark'] .students-page .btn-outline-success:hover {
        background: rgba(21, 128, 61, 0.22);
        border-color: rgba(74, 222, 128, 0.48);
        color: #f0fdf4;
    }

    html[data-theme='dark'] .students-page .btn-outline-secondary {
        border-color: rgba(148, 163, 184, 0.3);
        color: #dbeafe;
    }

    html[data-theme='dark'] .students-page .btn-outline-secondary:hover {
        background: rgba(71, 85, 105, 0.22);
        border-color: rgba(148, 163, 184, 0.46);
        color: #f8fafc;
    }

    html[data-theme='dark'] .student-parent-email-missing {
        background: rgba(245, 158, 11, 0.18);
        color: #fcd34d;
    }

    html[data-theme='dark'] .students-import-hints__item {
        background: rgba(13, 27, 40, 0.72);
        border-color: rgba(123, 164, 198, 0.16);
    }

    html[data-theme='dark'] .students-import-hints__title {
        color: #edf6ff;
    }

    html[data-theme='dark'] .students-import-example code {
        background: rgba(8, 18, 28, 0.8);
        color: #bfdbfe;
    }

    .students-page .modal-content {
        border: 1px solid rgba(161, 191, 214, 0.24);
        box-shadow: 0 24px 38px rgba(15, 23, 42, 0.16);
    }

    .students-page .modal-body {
        overflow-x: hidden;
    }

    .students-page .modal-header,
    .students-page .modal-footer {
        border-color: rgba(161, 191, 214, 0.2);
    }

    html[data-theme='dark'] .students-page .modal-content {
        background:
            linear-gradient(180deg, rgba(16, 31, 46, 0.98) 0%, rgba(10, 23, 35, 0.98) 100%);
        color: #edf6ff;
        border-color: rgba(123, 164, 198, 0.18);
        box-shadow: 0 26px 46px rgba(2, 8, 16, 0.32);
    }

    html[data-theme='dark'] .students-page .modal-header,
    html[data-theme='dark'] .students-page .modal-footer {
        border-color: rgba(123, 164, 198, 0.12);
    }

    html[data-theme='dark'] .students-page .btn-light,
    html[data-theme='dark'] .students-page .alert-light {
        background: rgba(13, 27, 40, 0.8);
        color: #d9e8f6;
        border-color: rgba(123, 164, 198, 0.18);
    }

    html[data-theme='dark'] .students-alert {
        border-color: rgba(123, 164, 198, 0.16);
        box-shadow: 0 18px 30px rgba(2, 8, 16, 0.16);
    }

    html[data-theme='dark'] .students-import-result__file {
        background: rgba(10, 21, 33, 0.52);
    }

    html[data-theme='dark'] .students-import-result__list-card {
        background: rgba(10, 21, 33, 0.42);
        border-color: rgba(123, 164, 198, 0.16);
    }

    html[data-theme='dark'] .students-import-result__list-title {
        color: #edf6ff;
    }

    html[data-theme='dark'] .students-import-result__code {
        background: rgba(59, 130, 246, 0.18);
        color: #bfdbfe;
    }

    html[data-theme='dark'] .student-progress__badge--complete {
        background: rgba(34, 197, 94, 0.16);
        color: #86efac;
    }

    html[data-theme='dark'] .student-progress__badge--partial {
        background: rgba(59, 130, 246, 0.18);
        color: #bfdbfe;
    }

    html[data-theme='dark'] .student-progress__badge--unpaid {
        background: rgba(239, 68, 68, 0.16);
        color: #fca5a5;
    }

    html[data-theme='dark'] .student-progress__badge--none {
        background: rgba(148, 163, 184, 0.16);
        color: #cbd5e1;
    }

    html[data-theme='dark'] .student-progress__state--settled {
        background: rgba(34, 197, 94, 0.16);
        color: #86efac;
    }

    html[data-theme='dark'] .student-progress__state--debt {
        background: rgba(249, 115, 22, 0.18);
        color: #fdba74;
    }

    html[data-theme='dark'] .student-progress__state--no_fees {
        background: rgba(148, 163, 184, 0.16);
        color: #cbd5e1;
    }

    html[data-theme='dark'] .student-progress__track {
        background: rgba(148, 163, 184, 0.16);
    }

    @media (max-width: 767.98px) {
        .students-filter-card {
            position: static;
        }

        .students-import-result__head {
            flex-direction: column;
        }

        .student-actions {
            justify-content: flex-start;
        }

        .student-progress,
        .students-table .progress-cell {
            min-width: 220px;
        }
    }

    @keyframes studentsImportPulse {
        0% {
            transform: translateY(0);
            box-shadow: 0 0 0 rgba(59, 130, 246, 0);
        }
        35% {
            transform: translateY(-2px);
            box-shadow: 0 20px 36px rgba(59, 130, 246, 0.18);
        }
        100% {
            transform: translateY(0);
            box-shadow: 0 0 0 rgba(59, 130, 246, 0);
        }
    }
</style>
--}}
@endpush

@push('scripts')
<script>
    window.studentsPageConfig = {
        gradeOptionsBySchoolLevel: @json(\App\Models\Student::gradeOptionsBySchoolLevel()),
        gradePlaceholder: @json('Chọn khối'),
        importResultId: 'studentsImportResult',
        modalPartialUrls: {
            createStudentModal: @json(route('admin.tuition.students.modal.create')),
            importStudentsModal: @json(route('admin.tuition.students.modal.import')),
        },
        createModalId: 'createStudentModal',
        shouldOpenCreateModal: @json($shouldOpenCreateModal),
        requestedModalId: @json(session('open_students_modal')),
    };
</script>
<script src="{{ asset('js/admin-tuition-students-index.js') }}?v=4" defer></script>
{{--
<script>
document.addEventListener('DOMContentLoaded', function () {
    const gradeOptionsBySchoolLevel = @json(\App\Models\Student::gradeOptionsBySchoolLevel());
    const schoolLevelField = document.getElementById('createSchoolLevelField');
    const gradeField = document.getElementById('createGradeField');
    const busyButtons = new WeakSet();

    function activateBusyState(button) {
        if (!button || busyButtons.has(button)) {
            return;
        }

        const label = button.querySelector('.students-btn-label') || button;
        const busyText = button.dataset.busyText?.trim();
        button.dataset.originalText = label.textContent.trim();

        if (busyText) {
            label.textContent = busyText;
        }

        button.setAttribute('data-busy-active', 'true');
        busyButtons.add(button);
    }

    function bindBusyForm(formId) {
        const form = document.getElementById(formId);
        if (!form) {
            return;
        }

        form.addEventListener('submit', function () {
            const submitButton = form.querySelector('button[type="submit"]');
            activateBusyState(submitButton);
        });
    }

    function renderGradeOptions() {
        if (!schoolLevelField || !gradeField) {
            return;
        }

        const options = gradeOptionsBySchoolLevel[schoolLevelField.value] || [];
        const selected = gradeField.dataset.selected || gradeField.value;

        gradeField.innerHTML = '';

        if (!options.length) {
            gradeField.innerHTML = '<option value="">Chọn khối</option>';
            return;
        }

        options.forEach(function (grade) {
            const option = document.createElement('option');
            option.value = grade;
            option.textContent = grade;
            if (grade === selected) {
                option.selected = true;
            }
            gradeField.appendChild(option);
        });
    }

    schoolLevelField?.addEventListener('change', function () {
        gradeField.dataset.selected = '';
        renderGradeOptions();
    });

    renderGradeOptions();
    bindBusyForm('studentsFilterForm');
    bindBusyForm('createStudentForm');
    bindBusyForm('importStudentsForm');

    document.querySelectorAll('.students-export-link').forEach(function (link) {
        link.addEventListener('click', function () {
            activateBusyState(link);
        });
    });

    const importResult = document.getElementById('studentsImportResult');
    if (importResult) {
        requestAnimationFrame(function () {
            importResult.classList.add('students-import-result--flash');
            importResult.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    @if($errors->any())
        const createModal = document.getElementById('createStudentModal');
        if (createModal && ({{ old('student_code') ? 'true' : 'false' }} || {{ old('fullname') ? 'true' : 'false' }})) {
            bootstrap.Modal.getOrCreateInstance(createModal).show();
        }
    @endif

    @if(session('open_students_modal'))
        const requestedModal = document.getElementById(@json(session('open_students_modal')));
        if (requestedModal) {
            bootstrap.Modal.getOrCreateInstance(requestedModal).show();
        }
    @endif

});
</script>
--}}
@endpush
