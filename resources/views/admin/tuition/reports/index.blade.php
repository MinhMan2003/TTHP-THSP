@extends('admin.tuition.layout')

@section('title', 'Báo cáo công nợ')
@section('page-title', 'Báo cáo công nợ')
@section('page-description', 'Theo dõi số phải thu, đã thu và còn nợ theo năm học, cấp học, khối và lớp.')

@section('content')
@php
    $formatCurrency = static fn ($value) => number_format((float) $value, 0, ',', '.') . 'đ';
    $formatNumber = static fn ($value) => number_format((float) $value, 0, ',', '.');
    $formatCompactCurrency = static function ($value) {
        $amount = (float) $value;
        $absolute = abs($amount);

        if ($absolute >= 1000000000) {
            return number_format($amount / 1000000000, 2, ',', '.') . ' tỷ';
        }

        if ($absolute >= 1000000) {
            return number_format($amount / 1000000, 1, ',', '.') . ' triệu';
        }

        return number_format($amount, 0, ',', '.') . 'đ';
    };
    $currentUser = auth()->user();
    $canSendFeeNotices = $currentUser?->canSendFeeNotices() ?? false;
    $reportFilterParams = array_filter([
        'school_year' => $selectedSchoolYearId,
        'semester' => $selectedSemester,
        'school_level' => $selectedSchoolLevel,
        'grade' => $selectedGrade,
        'class' => $selectedClass,
    ], fn ($value) => filled($value));
@endphp

<div class="reports-page">
<div class="row g-3 mb-4 reports-overview">
    <div class="col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 reports-overview-card">
            <div class="card-body reports-overview-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2 reports-overview-label">Học sinh có phát sinh</div>
                <div class="fw-bold mb-1 reports-overview-value">{{ $formatNumber($overview['students_count'] ?? 0) }}</div>
                <div class="text-muted small reports-overview-note">{{ $formatNumber($overview['fee_items'] ?? 0) }} khoản đang thống kê.</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 reports-overview-card">
            <div class="card-body reports-overview-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2 reports-overview-label">Tổng phải thu</div>
                <div class="fw-bold mb-1 reports-overview-value" title="{{ $formatCurrency($overview['expected_total'] ?? 0) }}">
                    <span class="d-sm-none">{{ $formatCompactCurrency($overview['expected_total'] ?? 0) }}</span>
                    <span class="d-none d-sm-inline">{{ $formatCurrency($overview['expected_total'] ?? 0) }}</span>
                </div>
                <div class="text-muted small reports-overview-note">Tổng công nợ theo bộ lọc.</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 reports-overview-card">
            <div class="card-body reports-overview-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2 reports-overview-label">Đã thu</div>
                <div class="fw-bold mb-1 text-success reports-overview-value" title="{{ $formatCurrency($overview['paid_total'] ?? 0) }}">
                    <span class="d-sm-none">{{ $formatCompactCurrency($overview['paid_total'] ?? 0) }}</span>
                    <span class="d-none d-sm-inline">{{ $formatCurrency($overview['paid_total'] ?? 0) }}</span>
                </div>
                <div class="text-muted small reports-overview-note">Tỷ lệ thu {{ $formatNumber($overview['collection_rate'] ?? 0) }}%.</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card shadow-sm h-100 reports-overview-card">
            <div class="card-body reports-overview-body">
                <div class="small text-muted text-uppercase fw-semibold mb-2 reports-overview-label">Còn nợ</div>
                <div class="fw-bold mb-1 text-danger reports-overview-value" title="{{ $formatCurrency($overview['remaining_total'] ?? 0) }}">
                    <span class="d-sm-none">{{ $formatCompactCurrency($overview['remaining_total'] ?? 0) }}</span>
                    <span class="d-none d-sm-inline">{{ $formatCurrency($overview['remaining_total'] ?? 0) }}</span>
                </div>
                <div class="text-muted small reports-overview-note">
                    {{ $formatNumber($overview['overdue_students'] ?? 0) }} HS quá hạn,
                    {{ $formatNumber($overview['overdue_items'] ?? 0) }} khoản.
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4 reports-filter-card">
    <div class="card-body reports-filter-body">
        <form method="GET" class="row g-3 align-items-end reports-filter-form">
            <div class="col-xl-2 col-lg-4 reports-filter-col reports-filter-col--year">
                <label class="form-label">Năm học</label>
                <select name="school_year" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($schoolYears as $schoolYear)
                        <option value="{{ $schoolYear->id }}" @selected((string) $selectedSchoolYearId === (string) $schoolYear->id)>
                            {{ $schoolYear->name }}
                            @if($schoolYear->is_active)
                                (đang dùng)
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 reports-filter-col">
                <label class="form-label">K&#7923; thu</label>
                <select name="semester" class="form-select">
                    @foreach($semesterOptions as $semesterOption)
                        <option value="{{ $semesterOption['value'] }}" @selected((string) $selectedSemester === (string) $semesterOption['value'])>{{ $semesterOption['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 reports-filter-col">
                <label class="form-label">Cấp học</label>
                <select name="school_level" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($schoolLevelLabels as $value => $label)
                        <option value="{{ $value }}" @selected($selectedSchoolLevel === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 reports-filter-col">
                <label class="form-label">Khối</label>
                <select name="grade" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($gradeOptions as $gradeOption)
                        <option value="{{ $gradeOption }}" @selected((string) $selectedGrade === (string) $gradeOption)>{{ $gradeOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 reports-filter-col">
                <label class="form-label">Lớp</label>
                <select name="class" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($classOptions as $classOption)
                        <option value="{{ $classOption }}" @selected((string) $selectedClass === (string) $classOption)>{{ $classOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-1 col-lg-4 col-md-6 d-grid reports-filter-col reports-filter-col--submit">
                <button type="submit" class="btn btn-primary reports-filter-btn">
                    <i class="fas fa-search me-1"></i>Lọc
                </button>
            </div>
            <div class="col-xl-1 col-lg-4 col-md-6 d-grid reports-filter-col reports-filter-col--reset">
                <a href="{{ route('admin.tuition.reports.index') }}" class="btn btn-outline-secondary reports-filter-btn">
                    Đặt lại
                </a>
            </div>
        </form>
    </div>
</div>

@if($canSendFeeNotices)
    <div class="card shadow-sm mb-4 reports-reminder-card">
        <div class="card-body reports-reminder-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3 reports-reminder-head">
                <div>
                    <h5 class="mb-1 reports-reminder-title">Nhắc nợ theo bộ lọc hiện tại</h5>
                    <div class="text-muted small reports-reminder-note">
                        {{ $formatNumber($reminderTargets->count()) }} học sinh còn nợ
                        · {{ $formatNumber($overdueReminderTargets->count()) }} học sinh quá hạn
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 reports-reminder-actions">
                    @if($reminderTargets->isNotEmpty())
                        <a
                            href="{{ route('admin.tuition.reports.export-fee-notices', array_merge($reportFilterParams, ['scope' => 'filtered_debtors'])) }}"
                            class="btn btn-outline-primary btn-sm reports-reminder-btn"
                        >
                            <i class="fas fa-file-pdf me-1"></i>Tải ZIP phiếu PDF
                        </a>
                        <form method="POST" action="{{ route('admin.tuition.student-fees.send-bulk-email') }}">
                            @csrf
                            <input type="hidden" name="selection_mode" value="report_filters">
                            <input type="hidden" name="source" value="reports">
                            <input type="hidden" name="reminder_scope" value="filtered_debtors">
                            <input type="hidden" name="school_year" value="{{ $selectedSchoolYearId }}">
                            <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                            <input type="hidden" name="school_level" value="{{ $selectedSchoolLevel }}">
                            <input type="hidden" name="grade" value="{{ $selectedGrade }}">
                            <input type="hidden" name="class" value="{{ $selectedClass }}">
                            <button type="submit" class="btn btn-danger btn-sm reports-reminder-btn">
                                <i class="fas fa-envelope me-1"></i>Gửi nhắc nợ theo bộ lọc
                            </button>
                        </form>
                    @endif
                    @if($overdueReminderTargets->isNotEmpty())
                        <a
                            href="{{ route('admin.tuition.reports.export-fee-notices', array_merge($reportFilterParams, ['scope' => 'filtered_overdue'])) }}"
                            class="btn btn-outline-secondary btn-sm reports-reminder-btn"
                        >
                            <i class="fas fa-file-archive me-1"></i>Tải ZIP quá hạn
                        </a>
                        <form method="POST" action="{{ route('admin.tuition.student-fees.send-bulk-email') }}">
                            @csrf
                            <input type="hidden" name="selection_mode" value="report_filters">
                            <input type="hidden" name="source" value="reports">
                            <input type="hidden" name="reminder_scope" value="filtered_overdue">
                            <input type="hidden" name="school_year" value="{{ $selectedSchoolYearId }}">
                            <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                            <input type="hidden" name="school_level" value="{{ $selectedSchoolLevel }}">
                            <input type="hidden" name="grade" value="{{ $selectedGrade }}">
                            <input type="hidden" name="class" value="{{ $selectedClass }}">
                            <button type="submit" class="btn btn-outline-danger btn-sm reports-reminder-btn">
                                <i class="fas fa-bell me-1"></i>Chỉ nhắc nợ quá hạn
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($reminderTargets->isNotEmpty())
                <div class="row g-3">
                    @foreach($reminderTargets->take(6) as $target)
                        <div class="col-xl-4 col-md-6">
                            <div class="border rounded-3 p-3 h-100 reports-reminder-target">
                                <div class="fw-semibold reports-reminder-student">{{ $target['student_name'] ?: 'Chưa có tên' }}</div>
                                <div class="small text-muted mb-2 reports-reminder-target-meta">
                                    {{ $target['student_code'] ?: '-' }}
                                    · {{ $target['grade'] ?: '-' }}
                                    · {{ $target['class_name'] ?: '-' }}
                                </div>
                                <div class="small mb-1 reports-reminder-target-line">Email: {{ $target['recipient_email'] ?: 'Chưa có email' }}</div>
                                <div class="small mb-1 reports-reminder-target-line">Còn nợ: <span class="text-danger fw-semibold">{{ $formatCurrency($target['remaining_total']) }}</span></div>
                                <div class="small text-muted reports-reminder-target-line">Quá hạn: {{ $formatNumber($target['overdue_items']) }} khoản</div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($reminderTargets->count() > 6)
                    <div class="small text-muted mt-3">Đang hiển thị 6 học sinh đầu tiên trong danh sách cần nhắc nợ theo bộ lọc hiện tại.</div>
                @endif
            @else
                <div class="text-muted small">Không còn học sinh nào cần nhắc nợ theo bộ lọc hiện tại.</div>
            @endif
        </div>
    </div>
@endif

<div class="row g-4 reports-sections">
    <div class="col-12">
        <div class="card shadow-sm reports-section-card">
            <div class="card-header reports-section-header">
                Công nợ theo cấp học
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle reports-table reports-table--mobile">
                        <thead>
                            <tr>
                                <th>Cấp học</th>
                                <th>Học sinh</th>
                                <th>Khoản thu</th>
                                <th>Tổng phải thu</th>
                                <th>Đã thu</th>
                                <th>Còn nợ</th>
                                <th>Quá hạn</th>
                                <th>Tỷ lệ thu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($schoolLevelBreakdown as $row)
                                <tr>
                                    <td data-label="Cấp học" class="fw-semibold">{{ $row['label'] }}</td>
                                    <td data-label="Học sinh">{{ $formatNumber($row['students_count']) }}</td>
                                    <td data-label="Khoản thu">{{ $formatNumber($row['fee_items']) }}</td>
                                    <td data-label="Tổng phải thu">{{ $formatCurrency($row['expected_total']) }}</td>
                                    <td data-label="Đã thu" class="text-success">{{ $formatCurrency($row['paid_total']) }}</td>
                                    <td data-label="Còn nợ" class="text-danger fw-semibold">{{ $formatCurrency($row['remaining_total']) }}</td>
                                    <td data-label="Quá hạn">{{ $formatNumber($row['overdue_students']) }} HS / {{ $formatNumber($row['overdue_items']) }} khoản</td>
                                    <td data-label="Tỷ lệ thu">{{ $formatNumber($row['collection_rate']) }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Chưa có dữ liệu công nợ.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card shadow-sm h-100 reports-section-card">
            <div class="card-header reports-section-header">
                Công nợ theo khối
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle reports-table reports-table--mobile">
                        <thead>
                            <tr>
                                <th>Khối</th>
                                <th>Cấp học</th>
                                <th>Còn nợ</th>
                                <th>Quá hạn</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($gradeBreakdown as $row)
                                <tr>
                                    <td data-label="Khối" class="fw-semibold">{{ $row['label'] }}</td>
                                    <td data-label="Cấp học">{{ $row['school_level_label'] }}</td>
                                    <td data-label="Còn nợ" class="text-danger fw-semibold">{{ $formatCurrency($row['remaining_total']) }}</td>
                                    <td data-label="Quá hạn">{{ $formatNumber($row['overdue_students']) }} HS</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Chưa có dữ liệu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card shadow-sm h-100 reports-section-card">
            <div class="card-header reports-section-header">
                Công nợ theo lớp
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle reports-table reports-table--mobile">
                        <thead>
                            <tr>
                                <th>Lớp</th>
                                <th>Khối</th>
                                <th>Cấp học</th>
                                <th>Còn nợ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($classBreakdown as $row)
                                <tr>
                                    <td data-label="Lớp" class="fw-semibold">{{ $row['label'] }}</td>
                                    <td data-label="Khối">{{ $row['grade'] ?: '-' }}</td>
                                    <td data-label="Cấp học">{{ $row['school_level_label'] }}</td>
                                    <td data-label="Còn nợ" class="text-danger fw-semibold">{{ $formatCurrency($row['remaining_total']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Chưa có dữ liệu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm reports-section-card">
            <div class="card-header reports-section-header">
                Học sinh còn nợ nhiều nhất
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle reports-table reports-table--mobile">
                        <thead>
                            <tr>
                                <th>Học sinh</th>
                                <th>Lớp</th>
                                <th>Cấp học</th>
                                <th>Khoản thu</th>
                                <th>Đã thu</th>
                                <th>Còn nợ</th>
                                <th>Quá hạn</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topDebtors as $row)
                                <tr>
                                    <td data-label="Học sinh">
                                        <div class="fw-semibold">{{ $row['student_name'] ?: 'Chưa có tên' }}</div>
                                        <div class="small text-muted">{{ $row['student_code'] ?: '-' }}</div>
                                    </td>
                                    <td data-label="Lớp">{{ $row['grade'] ?: '-' }} · {{ $row['class_name'] ?: '-' }}</td>
                                    <td data-label="Cấp học">{{ $row['school_level_label'] }}</td>
                                    <td data-label="Khoản thu">{{ $formatCurrency($row['expected_total']) }}</td>
                                    <td data-label="Đã thu" class="text-success">{{ $formatCurrency($row['paid_total']) }}</td>
                                    <td data-label="Còn nợ" class="text-danger fw-semibold">{{ $formatCurrency($row['remaining_total']) }}</td>
                                    <td data-label="Quá hạn">{{ $formatNumber($row['overdue_items']) }} khoản</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Không có học sinh nào còn nợ theo bộ lọc hiện tại.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('styles')
<style>
    .reports-page {
        display: grid;
        gap: 1.25rem;
    }

    .reports-overview {
        margin-bottom: 0 !important;
    }

    .reports-overview-card,
    .reports-filter-card,
    .reports-reminder-card,
    .reports-section-card {
        overflow: hidden;
    }

    .reports-overview-body {
        padding: 1.15rem 1.2rem;
    }

    .reports-overview-label {
        letter-spacing: 0.04em;
    }

    .reports-overview-value {
        color: var(--content-text);
        font-size: clamp(1.4rem, 1.3vw + 0.7rem, 2rem);
        line-height: 1.12;
        letter-spacing: -0.03em;
    }

    .reports-overview-note {
        line-height: 1.45;
    }

    .reports-filter-body,
    .reports-reminder-body {
        padding: 1.15rem 1.2rem;
    }

    .reports-filter-form {
        margin: 0;
    }

    .reports-filter-form .form-label {
        margin-bottom: 0.42rem;
        color: var(--content-muted);
        font-size: 0.8rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .reports-filter-form .form-select {
        min-height: 2.85rem;
        font-size: 0.95rem;
        line-height: 1.35;
        text-size-adjust: 100%;
        -webkit-text-size-adjust: 100%;
    }

    .reports-filter-form .form-select option {
        font-size: 0.95rem;
    }

    .reports-filter-btn {
        min-height: 2.85rem;
    }

    .reports-reminder-title {
        color: var(--content-text);
        font-size: 1.05rem;
    }

    .reports-reminder-note {
        line-height: 1.45;
    }

    .reports-reminder-target {
        background: rgba(248, 251, 255, 0.78);
        border-color: rgba(47, 128, 195, 0.12) !important;
    }

    .reports-reminder-target-meta,
    .reports-reminder-target-line {
        line-height: 1.45;
    }

    .reports-section-header {
        color: var(--content-text);
        font-weight: 700;
    }

    .reports-table thead th {
        white-space: nowrap;
    }

    html[data-theme='dark'] .reports-overview-card,
    html[data-theme='dark'] .reports-filter-card,
    html[data-theme='dark'] .reports-reminder-card,
    html[data-theme='dark'] .reports-section-card {
        background: linear-gradient(180deg, rgba(16, 31, 46, 0.98) 0%, rgba(10, 23, 35, 0.98) 100%);
        border-color: rgba(123, 164, 198, 0.18);
        box-shadow: 0 22px 34px rgba(2, 8, 16, 0.24);
    }

    html[data-theme='dark'] .reports-overview-label,
    html[data-theme='dark'] .reports-filter-form .form-label,
    html[data-theme='dark'] .reports-overview-note,
    html[data-theme='dark'] .reports-reminder-note,
    html[data-theme='dark'] .reports-reminder-target-meta,
    html[data-theme='dark'] .reports-reminder-target-line {
        color: #98aec3 !important;
    }

    html[data-theme='dark'] .reports-overview-value,
    html[data-theme='dark'] .reports-reminder-title,
    html[data-theme='dark'] .reports-section-header {
        color: #f4f8fc;
    }

    html[data-theme='dark'] .reports-filter-form .form-select {
        background: rgba(21, 40, 60, 0.95);
        border-color: rgba(123, 164, 198, 0.16);
        color: #edf6ff;
    }

    html[data-theme='dark'] .reports-filter-form .form-select:focus {
        border-color: rgba(106, 176, 234, 0.4);
        box-shadow: 0 0 0 0.2rem rgba(106, 176, 234, 0.14);
    }

    html[data-theme='dark'] .reports-reminder-target {
        background: rgba(17, 34, 50, 0.92);
        border-color: rgba(123, 164, 198, 0.12) !important;
    }

    @media (max-width: 767.98px) {
        .reports-page {
            gap: 1rem;
        }

        .reports-sections {
            --bs-gutter-x: 0.75rem;
            --bs-gutter-y: 0.75rem;
        }

        .reports-overview {
            --bs-gutter-x: 0.75rem;
            --bs-gutter-y: 0.75rem;
        }

        .reports-overview > [class*='col-'] {
            flex: 0 0 50%;
            width: 50%;
        }

        .reports-overview-body {
            padding: 0.9rem 0.95rem;
        }

        .reports-overview-label {
            margin-bottom: 0.28rem !important;
            font-size: 0.68rem;
            letter-spacing: 0.03em;
        }

        .reports-overview-value {
            font-size: 1.02rem;
            line-height: 1.2;
        }

        .reports-overview-note {
            font-size: 0.74rem;
            line-height: 1.35;
        }

        .reports-filter-body,
        .reports-reminder-body {
            padding: 0.95rem;
        }

        .reports-section-card .card-header {
            padding: 0.9rem 0.95rem;
        }

        .reports-section-card .card-body {
            padding: 0;
        }

        .reports-filter-form.row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
            align-items: end;
            margin: 0;
        }

        .reports-filter-form.row > .reports-filter-col {
            width: auto;
            padding: 0;
            margin: 0;
        }

        .reports-filter-col--year {
            grid-column: 1 / -1;
        }

        .reports-filter-form .form-label {
            margin-bottom: 0.34rem;
            font-size: 0.72rem;
        }

        .reports-filter-form .form-select,
        .reports-filter-btn {
            min-height: 2.7rem;
            font-size: 0.88rem;
        }

        .reports-filter-form .form-select option {
            font-size: 0.88rem;
        }

        .reports-reminder-head {
            margin-bottom: 0.85rem !important;
        }

        .reports-reminder-title {
            font-size: 1rem;
        }

        .reports-reminder-note {
            font-size: 0.8rem;
        }

        .reports-reminder-actions {
            display: grid !important;
            width: 100%;
        }

        .reports-reminder-actions form,
        .reports-reminder-btn {
            width: 100%;
        }

        .reports-reminder-target {
            padding: 0.85rem !important;
        }

        .reports-section-card .table-responsive {
            overflow: visible;
        }

        .reports-table--mobile {
            display: block;
            min-width: 0 !important;
        }

        .reports-table--mobile thead {
            display: none;
        }

        .reports-table--mobile tbody {
            display: block;
            padding: 0.75rem;
        }

        .reports-table--mobile tbody tr {
            display: block;
            margin-bottom: 0.85rem;
            padding: 0.9rem;
            border: 1px solid rgba(47, 128, 195, 0.12);
            border-radius: 18px;
            background: rgba(248, 251, 255, 0.94);
            box-shadow: 0 14px 26px rgba(57, 102, 143, 0.08);
        }

        .reports-table--mobile tbody td {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.8rem;
            padding: 0.42rem 0;
            border: 0;
            text-align: right;
        }

        .reports-table--mobile tbody td::before {
            content: attr(data-label);
            flex: 0 0 40%;
            text-align: left;
            color: var(--content-muted);
            font-size: 0.73rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .reports-table--mobile tbody td[colspan] {
            display: block;
            text-align: center;
            padding: 0.2rem 0;
        }

        .reports-table--mobile tbody td[colspan]::before {
            display: none;
        }

        html[data-theme='dark'] .reports-table--mobile tbody tr {
            background: rgba(17, 34, 50, 0.94);
            border-color: rgba(123, 164, 198, 0.12);
            box-shadow: 0 16px 28px rgba(2, 8, 16, 0.22);
        }
    }
</style>
@endpush
