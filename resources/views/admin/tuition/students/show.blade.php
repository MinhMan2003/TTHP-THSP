@extends('admin.tuition.layout')

@section('title', __('tuition_student_detail.page_title'))
@section('page-title', __('tuition_student_detail.page_title'))
@section('page-description', __('tuition_student_detail.page_description'))

@section('topbar-actions')
<div class="d-flex gap-2 flex-wrap">
    <a href="{{ route('admin.tuition.students.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-arrow-left me-2"></i>{{ __('tuition_student_detail.actions.back_list') }}
    </a>
    <form method="POST" action="{{ route('admin.tuition.students.destroy', $student->id) }}" onsubmit="return confirm(@js(__('tuition_student_detail.actions.confirm_delete')))">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-trash me-2"></i>{{ __('tuition_student_detail.actions.delete_student') }}
        </button>
    </form>
</div>
@endsection

@push('styles')
<style>
    .student-detail-page {
        --student-border: rgba(47, 128, 195, 0.14);
        --student-shadow: 0 16px 30px rgba(57, 102, 143, 0.07);
        --student-surface-soft: #f8fbff;
        --student-track: #dbe7f4;
        --student-track-bar: linear-gradient(90deg, #2f80c3 0%, #60a5fa 100%);
    }
    .student-hero-card,
    .detail-card {
        border: 1px solid var(--student-border);
        box-shadow: var(--student-shadow);
        overflow: hidden;
    }
    .student-hero-card .card-body {
        background:
            radial-gradient(circle at top left, rgba(112, 190, 255, 0.18), transparent 42%),
            linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }
    .student-mark,
    .student-avatar {
        width: 86px;
        height: 86px;
        border-radius: 24px;
        flex-shrink: 0;
    }
    .student-mark {
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        color: #1d4ed8;
        font-size: 1.75rem;
        font-weight: 800;
    }
    .student-avatar {
        object-fit: cover;
        border: 3px solid rgba(255, 255, 255, 0.9);
        box-shadow: 0 12px 24px rgba(47, 128, 195, 0.18);
    }
    .hero-kicker,
    .section-kicker,
    .form-section-label,
    .summary-group-title {
        color: #2f80c3;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
    }
    .hero-title {
        margin: .35rem 0 .5rem;
        color: #123b63;
        font-size: clamp(1.8rem, 3vw, 2.3rem);
        font-weight: 800;
    }
    .hero-meta,
    .hero-note,
    .form-section-note,
    .table-subtext,
    .progress-meta,
    .summary-inline,
    .summary-row,
    .section-meta,
    .quick-info-item span,
    .metric-label,
    .summary-pill span,
    .detail-list dt,
    .panel-note {
        color: #5f7690;
    }
    .hero-note {
        max-width: 60ch;
    }
    .quick-info-grid,
    .metric-grid,
    .summary-pill-row,
    .detail-list {
        display: grid;
        gap: .9rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .quick-info-item,
    .metric-card,
    .summary-pill,
    .progress-panel,
    .detail-list > div {
        border: 1px solid var(--student-border);
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.92);
        padding: .95rem 1rem;
    }
    .progress-panel {
        border-radius: 22px;
    }
    .quick-info-item.is-wide,
    .detail-list > div.is-wide {
        grid-column: 1 / -1;
    }
    .quick-info-item strong,
    .summary-pill strong,
    .metric-value,
    .progress-title,
    .detail-list dd,
    .year-summary strong,
    .summary-row strong,
    .table-heading {
        color: #173f68;
    }
    .metric-value {
        display: block;
        font-size: 1.35rem;
        font-weight: 800;
        margin-bottom: .2rem;
    }
    .metric-card small {
        color: #71859a;
    }
    .progress-badge,
    .soft-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        font-size: .84rem;
        font-weight: 800;
        padding: .38rem .78rem;
        white-space: nowrap;
    }
    .soft-badge--primary,
    .progress-badge {
        color: #1d4ed8;
        background: rgba(59, 130, 246, 0.12);
    }
    .soft-badge--success {
        color: #0f8a4b;
        background: rgba(22, 163, 74, 0.14);
    }
    .soft-badge--warning {
        color: #b4690e;
        background: rgba(245, 158, 11, 0.16);
    }
    .soft-badge--danger {
        color: #c2410c;
        background: rgba(249, 115, 22, 0.15);
    }
    .soft-badge--secondary {
        color: #475569;
        background: rgba(148, 163, 184, 0.18);
    }
    .progress-track {
        width: 100%;
        height: 10px;
        border-radius: 999px;
        overflow: hidden;
        background: var(--student-track);
    }
    .progress-bar-clean {
        height: 100%;
        background: var(--student-track-bar);
    }
    .progress-meta,
    .summary-inline {
        display: flex;
        flex-wrap: wrap;
        gap: .75rem 1rem;
        font-size: .92rem;
    }
    .sticky-stack {
        position: sticky;
        top: 1rem;
    }
    .detail-list > div {
        border-radius: 16px;
        background: var(--student-surface-soft);
        padding: .85rem .95rem;
    }
    .detail-list dt {
        font-size: .76rem;
        font-weight: 800;
        letter-spacing: .05em;
        margin-bottom: .3rem;
        text-transform: uppercase;
    }
    .detail-list dd {
        margin: 0;
        font-weight: 600;
        word-break: break-word;
    }
    .summary-group + .summary-group {
        border-top: 1px solid rgba(47, 128, 195, 0.11);
        padding-top: 1rem;
    }
    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        padding: .55rem 0;
    }
    .table-stack {
        display: grid;
        gap: .25rem;
    }
    .table-heading {
        font-weight: 700;
    }
    .detail-table {
        margin-bottom: 0;
    }
    .detail-table th {
        font-size: .8rem;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .detail-table td {
        vertical-align: middle;
    }
    .detail-card .card-header {
        background: rgba(248, 251, 255, 0.9);
        border-bottom: 1px solid var(--student-border);
    }
    .empty-panel {
        display: grid;
        gap: .6rem;
        place-items: center;
        padding: 2rem 1rem;
        color: #6b7f94;
        text-align: center;
    }
    .empty-panel i {
        font-size: 1.4rem;
        color: #2f80c3;
    }
    .form-section-note {
        margin-top: .35rem;
        font-size: .92rem;
    }
    html[data-theme='dark'] .student-detail-page {
        --student-border: rgba(123, 164, 198, 0.18);
        --student-shadow: 0 20px 36px rgba(1, 7, 13, 0.28);
        --student-surface-soft: rgba(14, 27, 40, 0.96);
        --student-track: rgba(55, 87, 113, 0.88);
        --student-track-bar: linear-gradient(90deg, #6ab0ea 0%, #9bcbf3 100%);
    }
    html[data-theme='dark'] .student-hero-card .card-body {
        background:
            radial-gradient(circle at top left, rgba(106, 176, 234, 0.16), transparent 38%),
            linear-gradient(180deg, rgba(18, 33, 49, 0.98) 0%, rgba(11, 24, 36, 0.98) 100%);
    }
    html[data-theme='dark'] .quick-info-item,
    html[data-theme='dark'] .metric-card,
    html[data-theme='dark'] .summary-pill,
    html[data-theme='dark'] .progress-panel,
    html[data-theme='dark'] .detail-list > div,
    html[data-theme='dark'] .detail-card,
    html[data-theme='dark'] .student-hero-card,
    html[data-theme='dark'] .detail-card .card-header {
        background: rgba(12, 24, 37, 0.92);
    }
    html[data-theme='dark'] .detail-card .card-header {
        border-bottom-color: rgba(123, 164, 198, 0.16);
    }
    html[data-theme='dark'] .hero-title,
    html[data-theme='dark'] .quick-info-item strong,
    html[data-theme='dark'] .summary-pill strong,
    html[data-theme='dark'] .metric-value,
    html[data-theme='dark'] .progress-title,
    html[data-theme='dark'] .detail-list dd,
    html[data-theme='dark'] .year-summary strong,
    html[data-theme='dark'] .summary-row strong,
    html[data-theme='dark'] .table-heading,
    html[data-theme='dark'] .detail-table tbody td,
    html[data-theme='dark'] .detail-table code,
    html[data-theme='dark'] .detail-card .card-header {
        color: var(--content-text);
    }
    html[data-theme='dark'] .hero-meta,
    html[data-theme='dark'] .hero-note,
    html[data-theme='dark'] .form-section-note,
    html[data-theme='dark'] .table-subtext,
    html[data-theme='dark'] .progress-meta,
    html[data-theme='dark'] .summary-inline,
    html[data-theme='dark'] .summary-row,
    html[data-theme='dark'] .section-meta,
    html[data-theme='dark'] .quick-info-item span,
    html[data-theme='dark'] .metric-label,
    html[data-theme='dark'] .summary-pill span,
    html[data-theme='dark'] .detail-list dt,
    html[data-theme='dark'] .metric-card small,
    html[data-theme='dark'] .panel-note,
    html[data-theme='dark'] .text-muted,
    html[data-theme='dark'] .small.text-muted {
        color: var(--content-muted) !important;
    }
    html[data-theme='dark'] .student-mark {
        background: linear-gradient(135deg, rgba(106, 176, 234, 0.22), rgba(50, 93, 128, 0.78));
        color: #d8ecff;
    }
    html[data-theme='dark'] .student-avatar {
        border-color: rgba(123, 164, 198, 0.26);
        box-shadow: 0 14px 28px rgba(1, 7, 13, 0.28);
    }
    html[data-theme='dark'] .progress-badge,
    html[data-theme='dark'] .soft-badge--primary {
        color: #d8ecff;
        background: rgba(106, 176, 234, 0.16);
    }
    html[data-theme='dark'] .soft-badge--success {
        color: #9ef0c8;
        background: rgba(24, 74, 51, 0.56);
    }
    html[data-theme='dark'] .soft-badge--warning {
        color: #ffd18d;
        background: rgba(121, 77, 22, 0.34);
    }
    html[data-theme='dark'] .soft-badge--danger {
        color: #ffb4bc;
        background: rgba(126, 40, 50, 0.34);
    }
    html[data-theme='dark'] .soft-badge--secondary {
        color: #d0deea;
        background: rgba(45, 62, 79, 0.48);
    }
    html[data-theme='dark'] .detail-table thead th {
        color: var(--content-muted);
    }
    html[data-theme='dark'] .detail-table tbody tr:hover td {
        background: rgba(18, 33, 49, 0.96);
    }
    html[data-theme='dark'] .student-detail-page .form-control,
    html[data-theme='dark'] .student-detail-page .form-select,
    html[data-theme='dark'] .student-detail-page textarea {
        background: rgba(10, 20, 30, 0.96);
        border-color: rgba(123, 164, 198, 0.18);
        color: var(--content-text);
    }
    html[data-theme='dark'] .student-detail-page .form-control::placeholder,
    html[data-theme='dark'] .student-detail-page textarea::placeholder {
        color: var(--content-muted);
    }
    html[data-theme='dark'] .text-success-emphasis {
        color: #7ee2b8 !important;
    }
    html[data-theme='dark'] .text-danger-emphasis {
        color: #ffb4bc !important;
    }
    @media (max-width: 1199.98px) {
        .sticky-stack {
            position: static;
        }
    }
    @media (max-width: 767.98px) {
        .quick-info-grid,
        .metric-grid,
        .summary-pill-row,
        .detail-list {
            grid-template-columns: 1fr;
        }
        .quick-info-item.is-wide,
        .detail-list > div.is-wide {
            grid-column: auto;
        }
        .summary-row {
            flex-direction: column;
            gap: .35rem;
        }
    }
</style>
@endpush

@section('content')
@php
    $t = fn (string $key, array $replace = []) => __("tuition_student_detail.{$key}", $replace);
    $schoolLevelSelected = old('school_level', $student->school_level ?: \App\Models\Student::inferSchoolLevelFromGrade($student->grade));
    $gradeSelected = old('grade', $student->grade);
    $enrollmentOptions = [
        'studying' => $t('enrollment_statuses.studying'),
        'on_leave' => $t('enrollment_statuses.on_leave'),
        'graduated' => $t('enrollment_statuses.graduated'),
        'dropped_out' => $t('enrollment_statuses.dropped_out'),
    ];
    $paymentMethodLabels = [
        'cash' => $t('payment_methods.cash'),
        'payos' => $t('payment_methods.payos'),
    ];
    $paymentStatusLabels = [
        'completed' => $t('payment_statuses.completed'),
        'refunded' => $t('payment_statuses.refunded'),
        'processing' => $t('payment_statuses.processing'),
        'pending' => $t('payment_statuses.pending'),
        'cancelled' => $t('payment_statuses.cancelled'),
        'failed' => $t('payment_statuses.failed'),
    ];
    $paymentStatusClasses = [
        'completed' => 'soft-badge--success',
        'refunded' => 'soft-badge--muted',
        'processing' => 'soft-badge--warning',
        'pending' => 'soft-badge--secondary',
        'cancelled' => 'soft-badge--danger',
        'failed' => 'soft-badge--danger',
    ];
    $feeStatusLabels = [
        'paid' => $t('fee_statuses.paid'),
        'partial' => $t('fee_statuses.partial'),
        'unpaid' => $t('fee_statuses.unpaid'),
    ];
    $feeStatusClasses = [
        'paid' => 'soft-badge--success',
        'partial' => 'soft-badge--warning',
        'unpaid' => 'soft-badge--danger',
    ];
    $genderLabels = [
        'Nam' => $t('genders.male'),
        'male' => $t('genders.male'),
        'Nữ' => $t('genders.female'),
        'female' => $t('genders.female'),
        'Khác' => $t('genders.other'),
        'other' => $t('genders.other'),
    ];
    $totalAmount = (float) ($profileSummary['total_amount'] ?? 0);
    $paidAmount = (float) ($profileSummary['paid_amount'] ?? 0);
    $remainingAmount = (float) ($profileSummary['remaining_amount'] ?? 0);
    $progressPercent = (int) ($profileSummary['progress_percent'] ?? 0);
    $latestPayment = $profileSummary['latest_payment'] ?? null;
    $notUpdated = $t('fallbacks.not_updated');
    $notLinked = $t('fallbacks.not_linked');
    $notSet = $t('fallbacks.not_set');
    $noData = $t('fallbacks.no_data');
    $emptyShort = $t('fallbacks.empty_short');
    $displayGender = filled($student->gender) ? ($genderLabels[$student->gender] ?? $student->gender) : $notUpdated;
    $linkedRoleKey = filled($linkedAccountSummary['role'] ?? null) ? $linkedAccountSummary['role'] : 'unlinked';
    $linkedRoleLabel = $t("roles.{$linkedRoleKey}");
    $studentStatusClass = $student->status ? 'soft-badge--success' : 'soft-badge--secondary';
    $enrollmentStatusClass = match ($student->enrollment_status) {
        'on_leave' => 'soft-badge--warning',
        'graduated' => 'soft-badge--primary',
        'dropped_out' => 'soft-badge--danger',
        default => 'soft-badge--success',
    };
    $policyStatusClass = match ($student->tuition_policy) {
        'discount' => 'soft-badge--warning',
        'scholarship' => 'soft-badge--success',
        'exempt' => 'soft-badge--danger',
        default => 'soft-badge--primary',
    };
    $gradeClassDisplay = trim(($student->grade ?: $emptyShort) . ' / ' . ($student->class_name ?: $emptyShort));
    $money = fn ($amount) => number_format((float) $amount, 0, ',', '.') . 'đ';
@endphp

<div class="student-detail-page">
    <div class="card shadow-sm student-hero-card mb-4">
        <div class="card-body">
            <div class="row g-4 align-items-start">
                <div class="col-xl-5">
                    <div class="d-flex gap-3 align-items-start flex-column flex-sm-row">
                        @if ($student->avatar_url)
                            <img src="{{ $student->avatar_url }}" alt="{{ $student->fullname }}" class="student-avatar" width="86" height="86" decoding="async">
                        @else
                            <div class="student-mark">{{ $student->avatar_initials }}</div>
                        @endif
                        <div class="hero-copy">
                            <div class="hero-kicker">{{ $t('hero.student_code', ['code' => $student->student_code]) }}</div>
                            <h2 class="hero-title">{{ $student->fullname }}</h2>
                            <p class="hero-meta">
                                {{ $t('hero.meta', ['school_level' => $student->school_level_label, 'grade' => $student->grade ?: $emptyShort, 'class' => $student->class_name ?: $emptyShort, 'cohort' => $student->cohort ?: $notUpdated]) }}
                            </p>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="soft-badge {{ $studentStatusClass }}">{{ $student->status_label }}</span>
                                <span class="soft-badge {{ $enrollmentStatusClass }}">{{ $student->enrollment_status_label }}</span>
                                <span class="soft-badge {{ $policyStatusClass }}">{{ $student->tuition_policy_label }}</span>
                            </div>
                            <p class="hero-note mb-0">{{ $student->tuition_policy_summary }}</p>
                        </div>
                    </div>
                    <div class="quick-info-grid mt-4">
                        <div class="quick-info-item">
                            <span>{{ $t('labels.student_email') }}</span>
                            <strong>{{ $student->user?->email ?: ($student->email ?: $notUpdated) }}</strong>
                        </div>
                        <div class="quick-info-item">
                            <span>{{ $t('labels.student_phone') }}</span>
                            <strong>{{ $student->phone ?: $notUpdated }}</strong>
                        </div>
                        <div class="quick-info-item">
                            <span>{{ $t('labels.parent_name') }}</span>
                            <strong>{{ $student->parent_name ?: $notUpdated }}</strong>
                        </div>
                        <div class="quick-info-item">
                            <span>{{ $t('labels.parent_contact') }}</span>
                            <strong>{{ $student->parent_phone ?: ($student->parent_email ?: $notUpdated) }}</strong>
                        </div>
                        <div class="quick-info-item is-wide">
                            <span>{{ $t('labels.address') }}</span>
                            <strong>{{ $student->address ?: $notUpdated }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-xl-7">
                    <div class="metric-grid mb-3">
                        <div class="metric-card">
                            <span class="metric-label">{{ $t('labels.fee_items') }}</span>
                            <strong class="metric-value">{{ number_format($profileSummary['total_fee_items'] ?? 0) }}</strong>
                            <small>{{ $t('metrics.paid_in_full', ['count' => number_format($profileSummary['paid_items'] ?? 0)]) }}</small>
                        </div>
                        <div class="metric-card">
                            <span class="metric-label">{{ $t('labels.total_due') }}</span>
                            <strong class="metric-value">{{ $money($totalAmount) }}</strong>
                            <small>{{ $t('metrics.partially_paid', ['count' => number_format($profileSummary['partial_items'] ?? 0)]) }}</small>
                        </div>
                        <div class="metric-card">
                            <span class="metric-label">{{ $t('labels.paid') }}</span>
                            <strong class="metric-value text-success-emphasis">{{ $money($paidAmount) }}</strong>
                            <small>{{ $t('metrics.completed_payments', ['count' => number_format($profileSummary['completed_payments'] ?? 0)]) }}</small>
                        </div>
                        <div class="metric-card">
                            <span class="metric-label">{{ $t('labels.remaining') }}</span>
                            <strong class="metric-value text-danger-emphasis">{{ $money($remainingAmount) }}</strong>
                            <small>{{ $t('metrics.overdue_items', ['count' => number_format($profileSummary['overdue_items'] ?? 0)]) }}</small>
                        </div>
                    </div>
                    <div class="progress-panel">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="section-kicker">{{ $t('labels.completion_progress') }}</div>
                                <div class="progress-title">{{ $t('progress.title', ['percent' => $progressPercent]) }}</div>
                            </div>
                            <span class="progress-badge">{{ $money($paidAmount) }} / {{ $money($totalAmount) }}</span>
                        </div>
                        <div class="progress-track mt-3">
                            <div class="progress-bar-clean" style="width: {{ min(max($progressPercent, 0), 100) }}%;"></div>
                        </div>
                        <div class="progress-meta mt-3">
                            <span>{{ $t('progress.remaining', ['amount' => $money($remainingAmount)]) }}</span>
                            <span>{{ $t('progress.unpaid_items', ['count' => number_format($profileSummary['unpaid_items'] ?? 0)]) }}</span>
                            <span>
                                {{ $latestPayment ? $t('progress.latest_payment', ['datetime' => ($latestPayment->paid_at ?? $latestPayment->created_at)?->format('d/m/Y H:i')]) : $t('progress.none') }}
                            </span>
                        </div>
                    </div>
                    <div class="summary-pill-row mt-3">
                        <div class="summary-pill">
                            <span>{{ $t('labels.pending_processing') }}</span>
                            <strong>{{ number_format($profileSummary['open_payments'] ?? 0) }}</strong>
                        </div>
                        <div class="summary-pill">
                            <span>{{ $t('labels.receipts_printed') }}</span>
                            <strong>{{ number_format($profileSummary['receipts_count'] ?? 0) }}</strong>
                        </div>
                        <div class="summary-pill">
                            <span>{{ $t('labels.cash_collected') }}</span>
                            <strong>{{ $money($profileSummary['cash_collected'] ?? 0) }}</strong>
                        </div>
                        <div class="summary-pill">
                            <span>{{ $t('labels.payos_collected') }}</span>
                            <strong>{{ $money($profileSummary['payos_collected'] ?? 0) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xxl-4">
            <div class="sticky-stack">
                <div class="card shadow-sm detail-card mb-4">
                    <div class="card-header fw-semibold">{{ $t('sections.profile') }}</div>
                    <div class="card-body">
                        <dl class="detail-list mb-0">
                            <div>
                                <dt>{{ $t('labels.birthdate') }}</dt>
                                <dd>{{ $student->birthdate?->format('d/m/Y') ?: $notUpdated }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.gender') }}</dt>
                                <dd>{{ $displayGender }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.school_level') }}</dt>
                                <dd>{{ $student->school_level_label }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.grade_class') }}</dt>
                                <dd>{{ $gradeClassDisplay }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.cohort') }}</dt>
                                <dd>{{ $student->cohort ?: $notUpdated }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.enrollment_status') }}</dt>
                                <dd>{{ $student->enrollment_status_label }}</dd>
                            </div>
                            <div class="is-wide">
                                <dt>{{ $t('labels.policy_note') }}</dt>
                                <dd>{{ $student->tuition_policy_note ?: $t('empty.policy_note') }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="card shadow-sm detail-card mb-4">
                    <div class="card-header fw-semibold">{{ $t('sections.account_details') }}</div>
                    <div class="card-body">
                        <dl class="detail-list mb-0">
                            <div>
                                <dt>{{ $t('labels.portal_login') }}</dt>
                                <dd>{{ $linkedAccountSummary['login_identifier'] ?? $student->student_code }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.current_password') }}</dt>
                                <dd>{{ $student->portal_password ?: $notUpdated }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.default_password') }}</dt>
                                <dd>{{ $linkedAccountSummary['default_password'] ?? $student->student_code }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.parent_account_id') }}</dt>
                                <dd>{{ $linkedAccountSummary['parent_account_id'] ? '#' . $linkedAccountSummary['parent_account_id'] : $notLinked }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.role') }}</dt>
                                <dd>{{ $linkedRoleLabel }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.parent_account_email') }}</dt>
                                <dd>{{ $linkedAccountSummary['email'] ?: $notLinked }}</dd>
                            </div>
                            <div>
                                <dt>{{ $t('labels.parent_account_created_at') }}</dt>
                                <dd>{{ $linkedAccountSummary['created_at'] ?: $notLinked }}</dd>
                            </div>
                            <div class="is-wide">
                                <dt>{{ $t('labels.last_sync') }}</dt>
                                <dd>{{ $linkedAccountSummary['updated_at'] ?: $noData }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="card shadow-sm detail-card mb-4">
                    <div class="card-header fw-semibold">{{ $t('sections.yearly_summary') }}</div>
                    <div class="card-body">
                        @forelse ($feeSummaryByYear as $yearSummary)
                            @php
                                $yearProgress = (float) $yearSummary['total_amount'] > 0
                                    ? (int) round(((float) $yearSummary['paid_amount'] / (float) $yearSummary['total_amount']) * 100)
                                    : 0;
                            @endphp
                            <div class="year-summary {{ !$loop->last ? 'mb-3 pb-3 border-bottom' : '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <strong>{{ $yearSummary['school_year'] }}</strong>
                                        <div class="text-muted small">{{ $t('summary.year_fee_items', ['count' => number_format($yearSummary['fee_items'])]) }}</div>
                                    </div>
                                    <span class="soft-badge soft-badge--primary">{{ $yearProgress }}%</span>
                                </div>
                                <div class="progress-track mt-2">
                                    <div class="progress-bar-clean" style="width: {{ min(max($yearProgress, 0), 100) }}%;"></div>
                                </div>
                                <div class="summary-inline mt-2">
                                    <span>{{ $t('summary.paid_collected', ['amount' => $money($yearSummary['paid_amount'])]) }}</span>
                                    <span>{{ $t('summary.remaining_collected', ['amount' => $money($yearSummary['remaining_amount'])]) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="empty-panel">
                                <i class="fas fa-layer-group"></i>
                                <p class="mb-0">{{ $t('empty.fees') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="card shadow-sm detail-card">
                    <div class="card-header fw-semibold">{{ $t('sections.payment_breakdown') }}</div>
                    <div class="card-body">
                        <div class="summary-group">
                            <div class="summary-group-title">{{ $t('sections.by_method') }}</div>
                            @forelse ($paymentSummaryByMethod as $methodSummary)
                                <div class="summary-row">
                                    <div>
                                        <span>{{ $methodSummary['label'] }}</span>
                                        <div class="table-subtext">{{ $t('metrics.completed_payments', ['count' => number_format($methodSummary['completed_count'])]) }}</div>
                                    </div>
                                    <strong>{{ $t('summary.transactions_with_amount', ['count' => number_format($methodSummary['count']), 'amount' => $money($methodSummary['amount'])]) }}</strong>
                                </div>
                            @empty
                                <p class="text-muted mb-0">{{ $t('empty.payment_breakdown') }}</p>
                            @endforelse
                        </div>
                        <div class="summary-group mt-4">
                            <div class="summary-group-title">{{ $t('sections.by_status') }}</div>
                            @forelse ($paymentSummaryByStatus as $statusSummary)
                                <div class="summary-row">
                                    <span>{{ $statusSummary['label'] }}</span>
                                    <strong>{{ $t('summary.transactions', ['count' => number_format($statusSummary['count'])]) }}</strong>
                                </div>
                            @empty
                                <p class="text-muted mb-0">{{ $t('empty.payment_breakdown') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-8">
            <div class="card shadow-sm detail-card mb-4">
                <div class="card-header fw-semibold">{{ $t('sections.update_profile') }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.tuition.students.update', $student->id) }}" class="row g-3">
                        @csrf
                        @method('PUT')

                        <div class="col-12">
                            <div class="form-section-label">{{ $t('labels.basic_info') }}</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.student_code') }}</label>
                            <input type="text" name="student_code" class="form-control" value="{{ old('student_code', $student->student_code) }}" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">{{ $t('labels.full_name') }}</label>
                            <input type="text" name="fullname" class="form-control" value="{{ old('fullname', $student->fullname) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.birthdate') }}</label>
                            <input type="text" name="birthdate" class="form-control" value="{{ old('birthdate', optional($student->birthdate)->format('dmY')) }}" placeholder="ddmmyyyy">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.gender') }}</label>
                            <select name="gender" class="form-select">
                                <option value="">{{ $t('genders.choose') }}</option>
                                <option value="Nam" @selected(old('gender', $student->gender) === 'Nam')>{{ $t('genders.male') }}</option>
                                <option value="Nữ" @selected(old('gender', $student->gender) === 'Nữ')>{{ $t('genders.female') }}</option>
                                <option value="Khác" @selected(old('gender', $student->gender) === 'Khác')>{{ $t('genders.other') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.enrollment_status') }}</label>
                            <select name="enrollment_status" class="form-select">
                                @foreach ($enrollmentOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('enrollment_status', $student->enrollment_status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.school_level') }}</label>
                            <select name="school_level" id="schoolLevelField" class="form-select">
                                <option value="">{{ $t('genders.choose') }}</option>
                                @foreach ($schoolLevelOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($schoolLevelSelected === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.grade_class') }}</label>
                            <select name="grade" id="gradeField" class="form-select" data-selected="{{ $gradeSelected }}">
                                <option value="{{ $gradeSelected }}">{{ $gradeSelected ?: $emptyShort }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.class_name') }}</label>
                            <input type="text" name="class_name" class="form-control" value="{{ old('class_name', $student->class_name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.cohort') }}</label>
                            <input type="text" name="cohort" class="form-control" value="{{ old('cohort', $student->cohort) }}">
                        </div>

                        <div class="col-12 pt-2">
                            <div class="form-section-label">{{ $t('labels.contact_info') }}</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.student_email') }}</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $student->email) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.student_phone') }}</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $student->phone) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.parent_name') }}</label>
                            <input type="text" name="parent_name" class="form-control" value="{{ old('parent_name', $student->parent_name) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.parent_contact') }}</label>
                            <input type="text" name="parent_phone" class="form-control" value="{{ old('parent_phone', $student->parent_phone) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.parent_account_email') }}</label>
                            <input type="email" name="parent_email" class="form-control" value="{{ old('parent_email', $student->parent_email) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('labels.portal_password') }}</label>
                            <input type="text" name="portal_password" class="form-control" value="{{ old('portal_password', $student->portal_password) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ $t('labels.address') }}</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address', $student->address) }}</textarea>
                        </div>

                        <div class="col-12 pt-2">
                            <div class="form-section-label">{{ $t('labels.tuition_policy') }}</div>
                            <div class="form-section-note">{{ $t('form.auto_status_note') }}</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ $t('labels.tuition_policy') }}</label>
                            <select name="tuition_policy" class="form-select">
                                <option value="standard" @selected(old('tuition_policy', $student->tuition_policy) === 'standard')>{{ $t('policies.labels.standard') }}</option>
                                <option value="discount" @selected(old('tuition_policy', $student->tuition_policy) === 'discount')>{{ $t('policies.labels.discount') }}</option>
                                <option value="scholarship" @selected(old('tuition_policy', $student->tuition_policy) === 'scholarship')>{{ $t('policies.labels.scholarship') }}</option>
                                <option value="exempt" @selected(old('tuition_policy', $student->tuition_policy) === 'exempt')>{{ $t('policies.labels.exempt') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ $t('labels.tuition_exemption_category') }}</label>
                            <input type="text" name="tuition_exemption_category" class="form-control" value="{{ old('tuition_exemption_category', $student->tuition_exemption_category) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ $t('labels.tuition_discount_percent') }}</label>
                            <input type="number" name="tuition_discount_percent" class="form-control" min="0" max="100" step="0.01" value="{{ old('tuition_discount_percent', $student->tuition_discount_percent) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ $t('labels.tuition_discount_amount') }}</label>
                            <input type="number" name="tuition_discount_amount" class="form-control" min="0" step="1000" value="{{ old('tuition_discount_amount', $student->tuition_discount_amount) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ $t('labels.policy_note') }}</label>
                            <textarea name="tuition_policy_note" rows="3" class="form-control">{{ old('tuition_policy_note', $student->tuition_policy_note) }}</textarea>
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>{{ $t('actions.save_changes') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm detail-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold">{{ $t('sections.active_fees') }}</div>
                        <div class="panel-note">{{ $t('summary.year_fee_items', ['count' => number_format($fees->count())]) }}</div>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if ($fees->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table detail-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ $t('labels.charge_item') }}</th>
                                        <th>{{ $t('labels.collection_name') }}</th>
                                        <th>{{ $t('labels.due_date') }}</th>
                                        <th class="text-end">{{ $t('labels.amount') }}</th>
                                        <th class="text-end">{{ $t('labels.paid_amount') }}</th>
                                        <th class="text-end">{{ $t('labels.remaining_amount') }}</th>
                                        <th>{{ $t('labels.fee_status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($fees as $fee)
                                        @php
                                            $collection = $fee->feeCollection;
                                            $feeStatus = $fee->status ?: 'unpaid';
                                            $feeStatusLabel = $feeStatusLabels[$feeStatus] ?? strtoupper($feeStatus);
                                            $feeStatusClass = $feeStatusClasses[$feeStatus] ?? 'soft-badge--secondary';
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="table-stack">
                                                    <span class="table-heading">{{ trim((string) ($collection?->feeType?->name ?? '')) ?: $t('fallbacks.no_fee_name') }}</span>
                                                    <span class="table-subtext">{{ trim((string) ($collection?->schoolYear?->name ?? '')) ?: $t('fallbacks.no_school_year') }}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="table-stack">
                                                    <span>{{ trim((string) ($collection?->name ?? '')) ?: $t('fallbacks.no_fee_name') }}</span>
                                                    <span class="table-subtext">
                                                        {{ $t('labels.semester') }}:
                                                        {{ trim((string) ($collection?->semester_label ?? '')) ?: $notSet }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td>{{ $collection?->due_date?->format('d/m/Y') ?: $notSet }}</td>
                                            <td class="text-end">{{ $money($fee->amount) }}</td>
                                            <td class="text-end text-success-emphasis">{{ $money($fee->paid_amount) }}</td>
                                            <td class="text-end text-danger-emphasis">{{ $money($fee->remaining_amount) }}</td>
                                            <td><span class="soft-badge {{ $feeStatusClass }}">{{ $feeStatusLabel }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-panel">
                            <i class="fas fa-file-invoice-dollar"></i>
                            <p class="mb-0">{{ $t('empty.active_fees') }}</p>
                        </div>
                    @endif
                </div>
            </div>            <div class="card shadow-sm detail-card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold">{{ $t('sections.payment_history') }}</div>
                        <div class="panel-note">{{ $t('summary.transactions', ['count' => number_format($payments->count())]) }}</div>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if ($payments->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table detail-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ $t('labels.payment_time') }}</th>
                                        <th>{{ $t('labels.transaction_code') }}</th>
                                        <th>{{ $t('labels.charge_item') }}</th>
                                        <th>{{ $t('labels.payment_method') }}</th>
                                        <th>{{ $t('labels.payment_status') }}</th>
                                        <th class="text-end">{{ $t('labels.amount') }}</th>
                                        <th>{{ $t('labels.recorded_by') }}</th>
                                        <th>{{ $t('labels.receipt_number') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($payments as $payment)
                                        @php
                                            $paymentStatus = $payment->status ?: 'pending';
                                            $paymentStatusLabel = $paymentStatusLabels[$paymentStatus] ?? strtoupper($paymentStatus);
                                            $paymentStatusClass = $paymentStatusClasses[$paymentStatus] ?? 'soft-badge--secondary';
                                            $paymentMethod = $payment->payment_method ?: 'unknown';
                                            $paymentMethodLabel = $paymentMethodLabels[$paymentMethod] ?? strtoupper($paymentMethod);
                                        @endphp
                                        <tr>
                                            <td>{{ ($payment->paid_at ?? $payment->created_at)?->format('d/m/Y H:i') ?: $noData }}</td>
                                            <td>
                                                <div class="table-stack">
                                                    <span class="table-heading">{{ $payment->transaction_id ?: $t('fallbacks.no_transaction_code') }}</span>
                                                    <span class="table-subtext">{{ $payment->order_code ?: $t('fallbacks.empty_short') }}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="table-stack">
                                                    <span>{{ trim((string) ($payment->studentFee?->feeCollection?->feeType?->name ?? '')) ?: $t('fallbacks.no_fee_name') }}</span>
                                                    <span class="table-subtext">{{ trim((string) ($payment->studentFee?->feeCollection?->name ?? '')) ?: $t('fallbacks.no_fee_name') }}</span>
                                                </div>
                                            </td>
                                            <td>{{ $paymentMethodLabel }}</td>
                                            <td><span class="soft-badge {{ $paymentStatusClass }}">{{ $paymentStatusLabel }}</span></td>
                                            <td class="text-end">{{ $money($payment->amount) }}</td>
                                            <td>{{ $payment->user?->name ?: $t('fallbacks.system') }}</td>
                                            <td>{{ $payment->receipt?->receipt_number ?: $t('fallbacks.no_receipt') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-panel">
                            <i class="fas fa-receipt"></i>
                            <p class="mb-0">{{ $t('empty.payment_history') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const gradeOptionsBySchoolLevel = @json($gradeOptionsBySchoolLevel);
        const schoolLevelField = document.getElementById('schoolLevelField');
        const gradeField = document.getElementById('gradeField');

        if (!schoolLevelField || !gradeField) {
            return;
        }

        const chooseLabel = @json($t('genders.choose'));
        const fallbackLabel = @json($emptyShort);

        const renderGradeOptions = () => {
            const options = gradeOptionsBySchoolLevel[schoolLevelField.value] || [];
            const selected = gradeField.dataset.selected || gradeField.value || '';

            gradeField.innerHTML = '';

            const placeholderOption = document.createElement('option');
            placeholderOption.value = '';
            placeholderOption.textContent = options.length ? chooseLabel : fallbackLabel;
            gradeField.appendChild(placeholderOption);

            options.forEach((optionValue) => {
                const option = document.createElement('option');
                option.value = optionValue;
                option.textContent = optionValue;
                option.selected = optionValue === selected;
                gradeField.appendChild(option);
            });

            if (selected && !options.includes(selected)) {
                const customOption = document.createElement('option');
                customOption.value = selected;
                customOption.textContent = selected;
                customOption.selected = true;
                gradeField.appendChild(customOption);
            }
        };

        schoolLevelField.addEventListener('change', () => {
            gradeField.dataset.selected = '';
            renderGradeOptions();
        });

        renderGradeOptions();
    })();
</script>
@endpush
