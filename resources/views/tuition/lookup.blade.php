@extends('layouts.app')

@section('title', __('tuition_lookup.meta_title'))

@section('content')
@php
    $isStudentLogin = session()->has('portal_student_id') || (bool) auth()->user()?->student_id || (auth()->user()?->isParent() ?? false);
    $isParentPortalUser = auth()->user()?->isParent() ?? false;
    $today = \Carbon\Carbon::today();
    $formatCurrency = static fn ($value) => number_format((float) $value, 0, ',', '.') . __('tuition_lookup.currency');
    $formatCompactCurrency = static function ($value) {
        $amount = (float) $value;
        $absolute = abs($amount);
        $locale = app()->getLocale();
        $billionSuffix = $locale === 'en' ? 'B' : html_entity_decode(' t&#7927;');
        $millionSuffix = $locale === 'en' ? 'M' : ' tr';

        if ($absolute >= 1000000000) {
            return number_format($amount / 1000000000, 2, ',', '.') . $billionSuffix;
        }

        if ($absolute >= 1000000) {
            return number_format($amount / 1000000, 1, ',', '.') . $millionSuffix;
        }

        return number_format($amount, 0, ',', '.') . __('tuition_lookup.currency');
    };
    $payCurrentLabel = app()->getLocale() === 'en' ? 'Pay this record' : 'Thanh toán hồ sơ này';
    $shortPayCurrentLabel = app()->getLocale() === 'en' ? 'This record' : 'Hồ sơ này';
    $payAllChildrenLabel = app()->getLocale() === 'en' ? 'Pay all children' : 'Thanh toán tất cả các con';
    $shortPayAllChildrenLabel = app()->getLocale() === 'en' ? 'All children' : 'Tất cả các con';
    $shortExportLabel = 'Excel';
    $completedTermHistory = $completedTermHistory ?? collect();
    $portalParentPaymentGroups = $portalParentPaymentGroups ?? collect();
    $payAllChildrenMeta = $portalParentPaymentGroups
        ->map(fn ($group) => trim(($group->student->fullname ?? '') . ' - ' . ($group->student->student_code ?? '')))
        ->filter()
        ->implode(PHP_EOL);

    $enrollmentStatusLabel = $student
        ? match ($student->enrollment_status) {
            'on_leave' => __('tuition_lookup.enrollment_statuses.on_leave'),
            'graduated' => __('tuition_lookup.enrollment_statuses.graduated'),
            'dropped_out' => __('tuition_lookup.enrollment_statuses.dropped_out'),
            default => __('tuition_lookup.enrollment_statuses.studying'),
        }
        : null;

    $totalAmount = $student ? $studentFees->sum(fn ($fee) => (float) ($fee->display_amount ?? $fee->amount)) : 0;
    $totalPaid = $student ? $studentFees->sum(fn ($fee) => (float) ($fee->display_paid_amount ?? $fee->paid_amount)) : 0;
    $totalRemaining = $student ? $studentFees->sum(fn ($fee) => (float) ($fee->display_remaining_amount ?? $fee->remaining_amount)) : 0;

    $resolveTermSort = static function (?string $term): int {
        if (filled($term) && preg_match('/^month_(1[0-2]|[1-9])$/', $term, $matches)) {
            $month = (int) $matches[1];

            return $month >= 8 ? $month - 7 : $month + 5;
        }

        return match ((string) $term) {
            '1' => 20,
            '2' => 21,
            '' => 22,
            default => 99,
        };
    };

    $feeRows = $studentFees->map(function ($fee) use ($today, $resolveTermSort) {
        $standardAmount = (float) ($fee->feeCollection?->effective_amount ?? 0);
        $actualAmount = (float) ($fee->display_amount ?? $fee->amount);
        $paidAmount = (float) ($fee->display_paid_amount ?? $fee->paid_amount);
        $remainingAmount = (float) ($fee->display_remaining_amount ?? $fee->remaining_amount);
        $dueDate = $fee->feeCollection?->due_date ? \Carbon\Carbon::parse($fee->feeCollection->due_date) : null;
        $isExempt = $actualAmount <= 0 && $paidAmount <= 0;
        $isOverdue = $dueDate && !$isExempt && $remainingAmount > 0 && $dueDate->lt($today);
        $isDueSoon = $dueDate && !$isExempt && $remainingAmount > 0 && !$isOverdue && $today->diffInDays($dueDate, false) <= 10;

        $statusLabel = __('tuition_lookup.statuses.unpaid');
        $statusTone = 'danger';
        $statusNote = __('tuition_lookup.status_notes.unpaid');

        if ($isExempt) {
            $statusLabel = __('tuition_lookup.statuses.exempt');
            $statusTone = 'info';
            $statusNote = __('tuition_lookup.status_notes.exempt');
        } elseif ($fee->status === 'paid') {
            $statusLabel = __('tuition_lookup.statuses.paid');
            $statusTone = 'success';
            $statusNote = __('tuition_lookup.status_notes.paid');
        } elseif ($fee->status === 'partial') {
            $statusLabel = __('tuition_lookup.statuses.partial');
            $statusTone = 'warning';
            $statusNote = __('tuition_lookup.status_notes.partial');
        }

        $termKey = filled($fee->feeCollection?->semester)
            ? (string) $fee->feeCollection->semester
            : 'full_year';
        $termLabel = (string) ($fee->feeCollection?->semester_label ?? __('tuition_lookup.semesters.full_year'));

        $displayName = filled($fee->feeCollection?->name)
            ? trim((string) $fee->feeCollection->name)
            : (filled($fee->feeCollection?->feeType?->name)
                ? trim((string) $fee->feeCollection->feeType->name)
                : __('tuition_lookup.fallbacks.charge_item'));

        return [
            'model' => $fee,
            'standard_amount' => $standardAmount,
            'amount' => $actualAmount,
            'paid' => $paidAmount,
            'remaining' => $remainingAmount,
            'adjustment' => $standardAmount - $actualAmount,
            'due_date' => $dueDate,
            'is_exempt' => $isExempt,
            'is_overdue' => $isOverdue,
            'is_due_soon' => $isDueSoon,
            'school_year' => $fee->feeCollection?->schoolYear?->name ?? __('tuition_lookup.fallbacks.school_year'),
            'school_year_start' => (int) ($fee->feeCollection?->schoolYear?->start_year ?? 0),
            'semester' => $termLabel,
            'semester_number' => $resolveTermSort($fee->feeCollection?->semester),
            'term_key' => $termKey,
            'display_name' => $displayName,
            'status_label' => $statusLabel,
            'status_tone' => $statusTone,
            'status_note' => $statusNote,
        ];
    });

    $termRows = $feeRows
        ->groupBy(fn ($row) => $row['school_year'] . '|' . $row['term_key'])
        ->map(function ($rows) {
            $first = $rows->first();

            return [
                'school_year' => $first['school_year'],
                'school_year_start' => $first['school_year_start'],
                'semester' => $first['semester'],
                'semester_number' => $first['semester_number'],
                'charge_count' => $rows->count(),
                'base' => $rows->sum(fn ($row) => $row['standard_amount'] > 0 ? $row['standard_amount'] : $row['amount']),
                'discount' => $rows->sum(fn ($row) => $row['adjustment'] > 0 ? $row['adjustment'] : 0),
                'due' => $rows->sum('amount'),
                'paid' => $rows->sum('paid'),
                'remaining' => $rows->sum('remaining'),
            ];
        })
        ->sortBy([
            ['school_year_start', 'asc'],
            ['semester_number', 'asc'],
        ])
        ->values();

    $feeCount = $feeRows->count();
    $paidCount = $feeRows->where('model.status', 'paid')->count();
    $overdueCount = $feeRows->where('is_overdue', true)->count();
    $dueSoonCount = $feeRows->where('is_due_soon', true)->count();
    $unsettledCount = $feeRows->filter(fn ($row) => $row['remaining'] > 0 && !$row['is_exempt'])->count();
    $discountTotal = $feeRows->sum(fn ($row) => $row['adjustment'] > 0 ? $row['adjustment'] : 0);
    $baseTotal = $feeRows->sum(fn ($row) => $row['standard_amount'] > 0 ? $row['standard_amount'] : $row['amount']);
    $completionRate = $totalAmount > 0 ? round(min(100, ($totalPaid / max(1, $totalAmount)) * 100)) : 100;
    $historicalCompletedTerms = filled(request('school_year'))
        ? $completedTermHistory->where('school_year', '!=', request('school_year'))->values()
        : collect();
    $paymentParams = array_filter([
        'student_id' => !$isStudentLogin ? request('student_id') : null,
        'fullname' => !$isStudentLogin ? request('fullname') : null,
        'school_year' => request('school_year'),
    ], fn ($value) => filled($value));
    $currentPaymentParams = $paymentParams;
    $allChildrenPaymentParams = array_filter(array_merge($paymentParams, ['scope' => 'all-children']), fn ($value) => filled($value));
    $hasLookupRequest = request('student_id') || request('fullname') || request('school_year');

    $activeFilters = collect([
        $isStudentLogin ? __('tuition_lookup.filters.student_account') : __('tuition_lookup.filters.student_code_name'),
        request('school_year') ? __('tuition_lookup.filters.school_year', ['year' => request('school_year')]) : __('tuition_lookup.filters.school_year_all'),
        $student ? __('tuition_lookup.filters.record', ['code' => $student->student_code]) : null,
    ])->filter()->values();

    $heroTitle = $isStudentLogin ? __('tuition_lookup.hero.student_title') : __('tuition_lookup.hero.guest_title');
    $heroDescription = $isStudentLogin ? __('tuition_lookup.hero.student_description') : __('tuition_lookup.hero.guest_description');
    $heroSteps = $isStudentLogin
        ? [__('tuition_lookup.hero.steps.student_overview'), __('tuition_lookup.hero.steps.student_check'), __('tuition_lookup.hero.steps.student_pay')]
        : [__('tuition_lookup.hero.steps.guest_enter'), __('tuition_lookup.hero.steps.guest_verify'), __('tuition_lookup.hero.steps.guest_pay')];
    $nextActions = [
        $totalRemaining > 0 ? __('tuition_lookup.next.actions.remaining_first') : __('tuition_lookup.next.actions.nothing_due'),
        $overdueCount > 0 ? __('tuition_lookup.next.actions.overdue_now') : ($dueSoonCount > 0 ? __('tuition_lookup.next.actions.due_soon') : __('tuition_lookup.next.actions.no_deadline')),
        !$isStudentLogin ? __('tuition_lookup.next.actions.guest_change') : __('tuition_lookup.next.actions.student_navigation'),
    ];
@endphp

<div class="lookup-page page-wrap">
    @if(!empty($systemError))
        <section class="lookup-surface lookup-empty-state lookup-empty-state--system">
            <div class="lookup-empty-state__icon"><i class="fas fa-server"></i></div>
            <h3>{{ __('tuition_lookup.system_error.title') }}</h3>
            <p>{{ $systemError }}</p>
            <div class="lookup-button-row lookup-button-row--center" style="justify-content: center; margin-top: 1rem;">
                <a href="{{ route('tuition.lookup') }}" class="btn btn-primary-custom">
                    <i class="fas fa-rotate-right"></i>
                    {{ __('tuition_lookup.system_error.reload') }}
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline-custom">
                    <i class="fas fa-house"></i>
                    {{ __('tuition_lookup.system_error.home') }}
                </a>
            </div>
        </section>
    @else
    <section class="lookup-hero lookup-surface lookup-hero--single">
        <div class="lookup-hero__main">
            <div class="lookup-hero__lead">
                <span class="lookup-eyebrow">{{ __('tuition_lookup.hero.eyebrow') }}</span>
                <h1>{{ $heroTitle }}</h1>
                <p>{{ $heroDescription }}</p>
            </div>

            <div class="lookup-hero__flow">
                <div class="lookup-step-strip">
                    @foreach($heroSteps as $index => $step)
                        <div class="lookup-step-pill">
                            <span>{{ $index + 1 }}</span>
                            <strong>{{ $step }}</strong>
                        </div>
                    @endforeach
                </div>

                @if($activeFilters->isNotEmpty())
                    <div class="lookup-chip-row">
                        @foreach($activeFilters as $filter)
                            <span class="lookup-chip">{{ $filter }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if(!empty($lookupInputIncomplete))
        <section class="lookup-surface lookup-empty-state">
            <div class="lookup-empty-state__icon"><i class="fas fa-circle-info"></i></div>
            <h3>{{ __('tuition_lookup.input_incomplete.title') }}</h3>
            <p>{{ __('tuition_lookup.input_incomplete.description') }}</p>
        </section>
    @endif

    @include('tuition.partials.parent-student-switcher', [
        'portalParentStudents' => $portalParentStudents ?? collect(),
        'portalParentActiveStudent' => $portalParentActiveStudent ?? null,
    ])

    @if($student)
        <section class="lookup-info-grid">
            <article class="lookup-surface lookup-panel lookup-profile">
                <div class="lookup-head lookup-head--profile">
                    <div>
                        <h2>{{ __('tuition_lookup.profile.title') }}</h2>
                    </div>
                    <div class="lookup-chip-row lookup-chip-row--profile">
                        <span class="lookup-chip lookup-chip--solid">{{ $enrollmentStatusLabel }}</span>
                    </div>
                </div>

                <div class="lookup-inline-alert lookup-inline-alert--{{ $totalRemaining <= 0 ? 'success' : ($overdueCount > 0 ? 'danger' : 'warning') }}">
                    <i class="fas {{ $totalRemaining <= 0 ? 'fa-circle-check' : ($overdueCount > 0 ? 'fa-triangle-exclamation' : 'fa-clock') }}"></i>
                    <div class="lookup-inline-alert__content">
                        @if($totalRemaining <= 0)
                            <strong>{{ __('tuition_lookup.profile.alert.completed_title') }}</strong>
                            <span>{{ __('tuition_lookup.profile.alert.completed_text') }}</span>
                        @elseif($overdueCount > 0)
                            <strong>{{ __('tuition_lookup.profile.alert.overdue_title') }}</strong>
                            <span>{{ __('tuition_lookup.profile.alert.overdue_text', ['count' => $overdueCount]) }}</span>
                        @else
                            <strong>{{ __('tuition_lookup.profile.alert.pending_title') }}</strong>
                            <span>{{ __('tuition_lookup.profile.alert.pending_text', ['amount' => $formatCurrency($totalRemaining)]) }}</span>
                        @endif
                    </div>
                    <div class="lookup-inline-alert__badge">
                        @if($totalRemaining <= 0)
                            {{ __('tuition_lookup.profile.alert.badge_clear') }}
                        @else
                            <span class="d-sm-none">{{ $formatCompactCurrency($totalRemaining) }}</span>
                            <span class="d-none d-sm-inline">{{ $formatCurrency($totalRemaining) }}</span>
                        @endif
                    </div>
                </div>

                <div class="lookup-profile-strip lookup-profile-strip--compact">
                    <div class="lookup-profile-main">
                        <span class="lookup-profile-label">{{ __('tuition_lookup.profile.labels.record') }}</span>
                        <strong>{{ $student->fullname }}</strong>
                        <p class="lookup-profile-main__meta">
                            <span>{{ $student->student_code }}</span>
                            <span>{{ $student->class_name ?: __('tuition_lookup.fallbacks.class') }}</span>
                            <span>{{ $student->cohort ?: __('tuition_lookup.fallbacks.cohort') }}</span>
                        </p>
                        <p>{{ $student->student_code }} · {{ $student->class_name ?: __('tuition_lookup.fallbacks.class') }} · {{ $student->cohort ?: __('tuition_lookup.fallbacks.cohort') }}</p>
                    </div>
                    <div class="lookup-profile-stats">
                        <div>
                            <span>{{ __('tuition_lookup.profile.labels.remaining') }}</span>
                            <strong class="{{ $totalRemaining > 0 ? 'is-danger' : 'is-success' }}">
                                <span class="d-sm-none">{{ $formatCompactCurrency($totalRemaining) }}</span>
                                <span class="d-none d-sm-inline">{{ $formatCurrency($totalRemaining) }}</span>
                            </strong>
                        </div>
                        <div>
                            <span>{{ __('tuition_lookup.profile.labels.completed') }}</span>
                            <strong>
                                {{ __('tuition_lookup.profile.completed_count', ['paid' => $paidCount, 'total' => $feeCount]) }}
                                @if(app()->getLocale() !== 'en')
                                    <span class="visually-hidden">{{ $paidCount }}/{{ $feeCount }} items</span>
                                @endif
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="lookup-profile-list">
                    <div class="lookup-profile-list__item">
                        <span>{{ __('tuition_lookup.profile.labels.class_grade') }}</span>
                        <strong>{{ $student->class_name ?: __('tuition_lookup.fallbacks.not_updated') }} · {{ $student->grade ?: __('tuition_lookup.fallbacks.not_updated') }}</strong>
                    </div>
                    <div class="lookup-profile-list__item">
                        <span>{{ __('tuition_lookup.profile.labels.parent') }}</span>
                        <strong>{{ $student->parent_name ?: __('tuition_lookup.fallbacks.not_updated') }}</strong>
                    </div>
                    <div class="lookup-profile-list__item">
                        <span>{{ __('tuition_lookup.profile.labels.contact') }}</span>
                        <strong>{{ $student->parent_phone ?: ($student->phone ?: __('tuition_lookup.fallbacks.not_updated')) }}</strong>
                    </div>
                    <div class="lookup-profile-list__item">
                        <span>{{ __('tuition_lookup.profile.labels.discount') }}</span>
                        <strong>
                            <span class="d-sm-none">{{ $formatCompactCurrency($discountTotal) }}</span>
                            <span class="d-none d-sm-inline">{{ $formatCurrency($discountTotal) }}</span>
                        </strong>
                    </div>
                </div>
            </article>
        </section>

        @if($feeRows->count() > 0)
            <section class="lookup-surface lookup-panel lookup-ledger lookup-ledger--portal" id="studentFeeLedgerSection">
                <div class="lookup-portal-head">
                    <div class="lookup-portal-title">
                        <span class="lookup-portal-title__icon"><i class="fas fa-gear"></i></span>
                        <div>
                            <h2>{{ __('tuition_lookup.ledger.title') }}</h2>
                        </div>
                    </div>

                    <form action="{{ route('tuition.lookup') }}" method="GET" class="lookup-portal-toolbar" id="lookupLedgerToolbarForm">
                        @unless($isStudentLogin)
                            <input type="hidden" name="student_id" value="{{ request('student_id') }}">
                            <input type="hidden" name="fullname" value="{{ request('fullname') }}">
                        @endunless

                        <div class="lookup-portal-toolbar__group lookup-portal-toolbar__group--filters">
                            <select name="school_year" class="form-select lookup-toolbar-select" onchange="this.form.submit()">
                                <option value="">{{ __('tuition_lookup.ledger.school_year_all') }}</option>
                                @foreach($schoolYears as $year)
                                    <option value="{{ $year->name }}" {{ request('school_year') == $year->name ? 'selected' : '' }}>{{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lookup-portal-toolbar__group lookup-portal-toolbar__group--actions">
                            <button type="button" class="btn btn-outline-custom lookup-toolbar-btn" data-lookup-print>
                                <i class="fas fa-print"></i>
                                <span class="d-sm-none">{{ __('tuition_lookup.ledger.print') }}</span>
                                <span class="d-none d-sm-inline">{{ __('tuition_lookup.ledger.print') }}</span>
                            </button>
                            <a href="{{ route('tuition.lookup.export', $paymentParams) }}" class="btn btn-outline-custom lookup-toolbar-btn">
                                <i class="fas fa-file-export"></i>
                                <span class="d-sm-none">{{ $shortExportLabel }}</span>
                                <span class="d-none d-sm-inline">{{ __('tuition_lookup.ledger.export') }}</span>
                            </a>
                        </div>
                    </form>
                </div>

                <div class="lookup-portal-summary">
                    <div class="lookup-portal-summary__item">
                        <span>{{ __('tuition_lookup.ledger.columns.due') }}</span>
                        <strong>
                            <span class="d-sm-none">{{ $formatCompactCurrency($totalAmount) }}</span>
                            <span class="d-none d-sm-inline">{{ $formatCurrency($totalAmount) }}</span>
                        </strong>
                    </div>
                    <div class="lookup-portal-summary__item">
                        <span>{{ __('tuition_lookup.ledger.columns.paid') }}</span>
                        <strong class="is-success">
                            <span class="d-sm-none">{{ $formatCompactCurrency($totalPaid) }}</span>
                            <span class="d-none d-sm-inline">{{ $formatCurrency($totalPaid) }}</span>
                        </strong>
                    </div>
                    <div class="lookup-portal-summary__item">
                        <span>{{ __('tuition_lookup.ledger.columns.remaining') }}</span>
                        <strong class="{{ $totalRemaining > 0 ? 'is-danger' : 'is-success' }}">
                            <span class="d-sm-none">{{ $formatCompactCurrency($totalRemaining) }}</span>
                            <span class="d-none d-sm-inline">{{ $formatCurrency($totalRemaining) }}</span>
                        </strong>
                    </div>
                </div>

                <div class="lookup-ledger-wrap lookup-ledger-wrap--portal">
                    <table class="table lookup-ledger-table lookup-ledger-table--portal align-middle" id="studentFeeLedgerTable">
                        <thead>
                            <tr>
                                <th class="text-center">{{ __('tuition_lookup.ledger.columns.index') }}</th>
                                <th>{{ __('tuition_lookup.ledger.columns.term') }}</th>
                                <th class="text-end">{{ __('tuition_lookup.ledger.columns.base') }}</th>
                                <th class="text-end">{{ __('tuition_lookup.ledger.columns.discount') }}</th>
                                <th class="text-end">{{ __('tuition_lookup.ledger.columns.due') }}</th>
                                <th class="text-end">{{ __('tuition_lookup.ledger.columns.paid') }}</th>
                                <th class="text-end">{{ __('tuition_lookup.ledger.columns.remaining') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="lookup-ledger-section-row">
                                <td colspan="7">{{ __('tuition_lookup.ledger.section') }}</td>
                            </tr>
                            @foreach($termRows as $index => $row)
                                <tr>
                                    <td class="text-center lookup-index-cell" data-label="{{ __('tuition_lookup.ledger.columns.index') }}">{{ $index + 1 }}</td>
                                    <td class="lookup-semester-cell" data-label="{{ __('tuition_lookup.ledger.columns.term') }}">
                                        <strong>{{ $row['semester'] }} - {{ $row['school_year'] }}</strong>
                                        <span>{{ __('tuition_lookup.ledger.completed_terms.items', ['count' => $row['charge_count']]) }}</span>
                                        <div class="lookup-semester-cell__meta">
                                            <span class="lookup-status-pill lookup-status-pill--{{ $row['remaining'] > 0 ? 'warning' : 'success' }}">
                                                {{ $row['remaining'] > 0 ? __('tuition_lookup.statuses.partial') : __('tuition_lookup.statuses.paid') }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-end lookup-amount-cell is-base" data-label="{{ __('tuition_lookup.ledger.columns.base') }}">{{ number_format($row['base'], 0, ',', '.') }}</td>
                                    <td class="text-end lookup-amount-cell is-discount" data-label="{{ __('tuition_lookup.ledger.columns.discount') }}">{{ number_format($row['discount'], 0, ',', '.') }}</td>
                                    <td class="text-end lookup-amount-cell is-due" data-label="{{ __('tuition_lookup.ledger.columns.due') }}">{{ number_format($row['due'], 0, ',', '.') }}</td>
                                    <td class="text-end lookup-amount-cell is-paid" data-label="{{ __('tuition_lookup.ledger.columns.paid') }}">{{ number_format($row['paid'], 0, ',', '.') }}</td>
                                    <td class="text-end lookup-amount-cell is-remaining {{ $row['remaining'] > 0 ? 'text-danger fw-bold' : 'text-success fw-bold' }}" data-label="{{ __('tuition_lookup.ledger.columns.remaining') }}">{{ number_format($row['remaining'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="lookup-ledger-footer-row lookup-ledger-footer-row--grand">
                                <td colspan="2" class="lookup-ledger-total-label" data-label="{{ __('tuition_lookup.ledger.columns.summary') }}">{{ __('tuition_lookup.ledger.grand_total') }}</td>
                                <td class="text-end lookup-ledger-total-cell" data-label="{{ __('tuition_lookup.ledger.columns.base') }}">{{ number_format($baseTotal, 0, ',', '.') }}</td>
                                <td class="text-end lookup-ledger-total-cell" data-label="{{ __('tuition_lookup.ledger.columns.discount') }}">{{ number_format($discountTotal, 0, ',', '.') }}</td>
                                <td class="text-end lookup-ledger-total-cell" data-label="{{ __('tuition_lookup.ledger.columns.due') }}">{{ number_format($totalAmount, 0, ',', '.') }}</td>
                                <td class="text-end lookup-ledger-total-cell" data-label="{{ __('tuition_lookup.ledger.columns.paid') }}">{{ number_format($totalPaid, 0, ',', '.') }}</td>
                                <td class="text-end lookup-ledger-total-cell {{ $totalRemaining > 0 ? 'text-danger' : 'text-success' }}" data-label="{{ __('tuition_lookup.ledger.columns.remaining') }}">{{ number_format($totalRemaining, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="lookup-ledger-actions lookup-ledger-actions--portal">
                    <div class="lookup-chip-row lookup-chip-row--ledger">
                        <span class="lookup-chip lookup-chip--success">{{ __('tuition_lookup.ledger.chips.paid', ['count' => $paidCount]) }}</span>
                        <span class="lookup-chip lookup-chip--warning">{{ __('tuition_lookup.ledger.chips.remaining', ['count' => $unsettledCount]) }}</span>
                        <span class="lookup-chip {{ $overdueCount > 0 ? 'lookup-chip--danger' : 'lookup-chip--muted' }}">{{ __('tuition_lookup.ledger.chips.overdue', ['count' => $overdueCount]) }}</span>
                    </div>
                    @if($feeCount > 0 || (!empty($portalParentCanPayAll) && $isParentPortalUser))
                        <div class="lookup-ledger-action-buttons">
                            @if($feeCount > 0)
                                <a href="{{ route('tuition.payment', $currentPaymentParams) }}" class="btn btn-primary-custom lookup-ledger-pay-btn">
                                    <i class="fas fa-credit-card"></i>
                                    <span class="lookup-ledger-pay-btn__short d-sm-none">{{ $shortPayCurrentLabel }}</span>
                                    <span class="lookup-ledger-pay-btn__label d-sm-none">{{ $payCurrentLabel }}</span>
                                    <span class="lookup-ledger-pay-btn__label d-none d-sm-inline">{{ $payCurrentLabel }}</span>
                                </a>
                            @endif

                            @if($isParentPortalUser && !empty($portalParentCanPayAll))
                                <a href="{{ route('tuition.payment', $allChildrenPaymentParams) }}" class="btn btn-outline-custom lookup-ledger-pay-btn lookup-ledger-pay-btn--all">
                                    <i class="fas fa-layer-group"></i>
                                    <span class="lookup-ledger-pay-btn__copy">
                                        <span class="lookup-ledger-pay-btn__short d-sm-none">{{ $shortPayAllChildrenLabel }}</span>
                                        <span class="lookup-ledger-pay-btn__label d-sm-none">{{ $payAllChildrenLabel }}</span>
                                        <span class="lookup-ledger-pay-btn__label d-none d-sm-inline">{{ $payAllChildrenLabel }}</span>
                                        @if($payAllChildrenMeta !== '')
                                            <span class="lookup-ledger-pay-btn__meta d-none d-sm-inline">{{ $payAllChildrenMeta }}</span>
                                        @endif
                                    </span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                @if($historicalCompletedTerms->isNotEmpty())
                    <div class="lookup-completed-terms">
                        <div class="lookup-completed-terms__head">
                            <div>
                                <h3>{{ __('tuition_lookup.ledger.completed_terms.title') }}</h3>
                                <p>{{ __('tuition_lookup.ledger.completed_terms.description') }}</p>
                            </div>
                            <span class="lookup-chip lookup-chip--success">{{ __('tuition_lookup.ledger.completed_terms.count', ['count' => $historicalCompletedTerms->count()]) }}</span>
                        </div>

                        <div class="lookup-ledger-wrap lookup-ledger-wrap--portal lookup-ledger-wrap--history">
                            <table class="table lookup-ledger-table lookup-ledger-table--portal lookup-ledger-table--history align-middle">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('tuition_lookup.ledger.columns.index') }}</th>
                                        <th>{{ __('tuition_lookup.ledger.columns.term') }}</th>
                                        <th class="text-center">{{ __('tuition_lookup.ledger.completed_terms.columns.charges') }}</th>
                                        <th class="text-end">{{ __('tuition_lookup.ledger.columns.due') }}</th>
                                        <th class="text-end">{{ __('tuition_lookup.ledger.columns.paid') }}</th>
                                        <th class="text-end">{{ __('tuition_lookup.ledger.columns.remaining') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($historicalCompletedTerms as $index => $term)
                                        <tr>
                                            <td class="text-center lookup-index-cell" data-label="{{ __('tuition_lookup.ledger.columns.index') }}">{{ $index + 1 }}</td>
                                            <td class="lookup-semester-cell" data-label="{{ __('tuition_lookup.ledger.columns.term') }}">
                                                <strong>{{ $term['semester'] }} - {{ $term['school_year'] }}</strong>
                                                <span>{{ __('tuition_lookup.ledger.completed_terms.items', ['count' => $term['charge_count']]) }}</span>
                                            </td>
                                            <td class="text-center lookup-summary-count-cell" data-label="{{ __('tuition_lookup.ledger.completed_terms.columns.charges') }}">{{ $term['charge_count'] }}</td>
                                            <td class="text-end lookup-amount-cell is-due" data-label="{{ __('tuition_lookup.ledger.columns.due') }}">{{ number_format($term['due'], 0, ',', '.') }}</td>
                                            <td class="text-end lookup-amount-cell is-paid" data-label="{{ __('tuition_lookup.ledger.columns.paid') }}">{{ number_format($term['paid'], 0, ',', '.') }}</td>
                                            <td class="text-end lookup-amount-cell is-remaining text-success fw-bold" data-label="{{ __('tuition_lookup.ledger.columns.remaining') }}">{{ number_format($term['remaining'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>
        @endif

        <section class="lookup-surface lookup-panel lookup-next lookup-next--below">
            <div class="lookup-next__intro">
                <span class="lookup-eyebrow">{{ __('tuition_lookup.next.eyebrow') }}</span>
                <h2>{{ __('tuition_lookup.next.title') }}</h2>
                <p class="lookup-copy">{{ __('tuition_lookup.next.description') }}</p>
            </div>

            <div class="lookup-next__layout">
                <div class="lookup-next__list">
                    <div class="lookup-next__item">
                        <i class="fas fa-angle-right"></i>
                        <span>{{ $nextActions[0] }}</span>
                    </div>
                    <div class="lookup-next__item">
                        <i class="fas fa-angle-right"></i>
                        <span>{{ $nextActions[1] }}</span>
                    </div>
                    <div class="lookup-next__item">
                        <i class="fas fa-angle-right"></i>
                        <span>{{ $nextActions[2] }}</span>
                    </div>
                </div>

                <div class="lookup-next__side">
                    <div class="lookup-progress-card">
                        <span>{{ __('tuition_lookup.next.progress') }}</span>
                        <strong>{{ $completionRate }}%</strong>
                        <div class="lookup-progress"><span style="width: {{ $completionRate }}%"></span></div>
                    </div>

                    <div class="lookup-actions">
                        @if(!$isStudentLogin)
                            <a href="{{ route('tuition.lookup') }}" class="btn btn-outline-custom">
                                <i class="fas fa-folder-open"></i>
                                {{ __('tuition_lookup.next.lookup_other') }}
                            </a>
                        @endif
                        @if(auth()->check() || $isStudentLogin)
                            <a href="{{ route('tuition.history') }}" class="btn btn-outline-custom">
                                <i class="fas fa-clock-rotate-left"></i>
                                {{ __('tuition_lookup.next.history') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @elseif(!$student && $hasLookupRequest && empty($lookupInputIncomplete))
        <section class="lookup-surface lookup-empty-state">
            <div class="lookup-empty-state__icon"><i class="fas fa-triangle-exclamation"></i></div>
            <h3>{{ __('tuition_lookup.empty.title') }}</h3>
            <p>{{ __('tuition_lookup.empty.description') }}</p>
        </section>
    @endif
    @endif
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/tuition-lookup.css') }}?v=1">
@endpush
