@extends('admin.layout')

@section('title', __('tuition_fee_collections.page_title'))
@section('page-title', __('tuition_fee_collections.page_title'))
@section('page-description', __('tuition_fee_collections.page_description'))

@section('content')
@php
    $t = fn (string $key, array $replace = []) => __("tuition_fee_collections.{$key}", $replace);
    $defaultYearId = old('school_year_id', request('school_year', $schoolYears->firstWhere('is_active', true)?->id));
    $creationMode = old('fee_type_ids') || old('custom_fee_items') ? 'bulk' : 'single';
    $shouldOpenCreateModal = in_array(old('_fee_collection_form'), ['create_single', 'create_bulk'], true);
    $shouldOpenEditModal = old('_fee_collection_form') === 'edit' && filled(old('fee_collection_id'));
    $js = trans('tuition_fee_collections.js');
    $gradePrefix = '';
    $singleScopeMode = old('student_id') ? 'student' : (old('grade') ? 'grade' : 'all');
    $termFieldLabel = app()->getLocale() === 'en' ? 'Collection period' : 'Kỳ thu';
    $monthLabelTemplate = app()->getLocale() === 'en' ? 'Month :number' : 'Tháng :number';
    $orderedTermOptions = collect([
        ['value' => '', 'label' => $t('form.semester_all')],
        ['value' => '1', 'label' => $t('form.semester_1')],
        ['value' => '2', 'label' => $t('form.semester_2')],
        ...collect(range(1, 12))->map(fn (int $monthOption) => [
            'value' => 'month_' . $monthOption,
            'label' => str_replace(':number', (string) $monthOption, $monthLabelTemplate),
        ])->all(),
    ])->values();
    $formatCompactOverviewMoney = function (float $amount) {
        $absolute = abs($amount);

        if ($absolute >= 1000000000) {
            return number_format($amount / 1000000000, 2, ',', '.') . ' tỷ';
        }

        if ($absolute >= 1000000) {
            return number_format($amount / 1000000, 1, ',', '.') . ' triệu';
        }

        return number_format($amount, 0, ',', '.') . 'đ';
    };
    $selectedStudentLabel = $selectedStudentOption
        ? trim(((string) ($selectedStudentOption->student_code ?? '') !== '' ? $selectedStudentOption->student_code . ' - ' : '') . $selectedStudentOption->fullname)
        : '';
    $selectedStudentMeta = $selectedStudentOption
        ? collect([
            filled($selectedStudentOption->class_name) ? $selectedStudentOption->class_name : null,
            filled($selectedStudentOption->grade) ? $selectedStudentOption->grade : null,
        ])->filter()->implode(' · ')
        : '';
    $reopenEditCollection = $shouldOpenEditModal
        ? $feeCollections->getCollection()->firstWhere('id', (int) old('fee_collection_id'))
        : null;
    $reopenEditStudentLabel = $selectedStudentLabel !== ''
        ? $selectedStudentLabel
        : ($reopenEditCollection?->student
            ? trim(((string) ($reopenEditCollection->student->student_code ?? '') !== '' ? $reopenEditCollection->student->student_code . ' - ' : '') . $reopenEditCollection->student->fullname)
            : '');
    $reopenEditStudentMeta = $selectedStudentMeta !== ''
        ? $selectedStudentMeta
        : ($reopenEditCollection?->student
            ? collect([
                filled($reopenEditCollection->student->class_name) ? $reopenEditCollection->student->class_name : null,
                filled($reopenEditCollection->student->grade) ? $reopenEditCollection->student->grade : null,
            ])->filter()->implode(' · ')
            : '');
    $reopenEditScopeMode = old('student_id')
        ? 'student'
        : (old('grade')
            ? 'grade'
            : ($reopenEditCollection?->student_id
                ? 'student'
                : ($reopenEditCollection?->grade ? 'grade' : 'all')));
    $reopenEditState = $reopenEditCollection ? [
        'id' => $reopenEditCollection->id,
        'action' => route('admin.tuition.fee-collections.update', $reopenEditCollection->id),
        'hasGenerated' => ((int) ($reopenEditCollection->student_fees_count ?? 0)) > 0,
        'schoolYearId' => (string) old('school_year_id', $reopenEditCollection->school_year_id),
        'name' => (string) old('name', $reopenEditCollection->name),
        'feeTypeSearch' => (string) old('fee_type_search', $reopenEditCollection->feeType?->name),
        'feeTypeId' => (string) old('fee_type_id', $reopenEditCollection->fee_type_id),
        'customFeeTypeName' => (string) old('custom_fee_type_name', ''),
        'scopeMode' => $reopenEditScopeMode,
        'grade' => (string) old('grade', $reopenEditCollection->grade),
        'studentId' => (string) old('student_id', $reopenEditCollection->student_id),
        'studentLabel' => $reopenEditStudentLabel,
        'studentMeta' => $reopenEditStudentMeta,
        'semester' => (string) old('semester', $reopenEditCollection->semester),
        'dueDate' => (string) old('due_date', optional($reopenEditCollection->due_date)->format('Y-m-d')),
        'amount' => (string) old('amount', (int) $reopenEditCollection->effective_amount),
        'isActive' => old('is_active', $reopenEditCollection->is_active ? '1' : '0') ? 1 : 0,
    ] : null;
@endphp

<div class="fee-collections-page">
<div class="card fee-collections-card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3 fee-collections-header">
        <div>
            <h5 class="mb-1"><i class="fas fa-file-invoice-dollar me-2"></i>{{ $t('header.list_title') }}</h5>
            <small class="text-muted">{{ $t('header.list_note') }}</small>
        </div>
        <button class="btn btn-primary fee-collections-create-btn" type="button" data-bs-toggle="modal" data-bs-target="#createFeeCollectionModal" aria-controls="createFeeCollectionModal">
            <i class="fas fa-plus me-1"></i> {{ $t('actions.create') }}
        </button>
    </div>

    <div class="card-body">
        <div class="fee-overview mb-4">
            <div class="fee-overview-item">
                <span>{{ $t('overview.total') }}</span>
                <strong class="fee-overview-value">{{ number_format($overview['total_collections']) }}</strong>
            </div>
            <div class="fee-overview-item">
                <span>{{ $t('overview.active') }}</span>
                <strong class="fee-overview-value">{{ number_format($overview['active_collections']) }}</strong>
            </div>
            <div class="fee-overview-item">
                <span>{{ $t('overview.overdue') }}</span>
                <strong class="fee-overview-value text-danger">{{ number_format($overview['overdue_collections']) }}</strong>
            </div>
            <div class="fee-overview-item">
                <span>{{ $t('overview.incomplete') }}</span>
                <strong class="fee-overview-value text-warning">{{ number_format($overview['need_generation']) }}</strong>
            </div>
            <div class="fee-overview-item">
                <span>{{ $t('overview.assigned') }}</span>
                <strong class="fee-overview-value" title="{{ number_format($overview['assigned_total'], 0, ',', '.') }}đ">
                    <span class="d-sm-none">{{ $formatCompactOverviewMoney((float) $overview['assigned_total']) }}</span>
                    <span class="d-none d-sm-inline">{{ number_format($overview['assigned_total'], 0, ',', '.') }}đ</span>
                </strong>
            </div>
            <div class="fee-overview-item">
                <span>{{ $t('overview.collected') }}</span>
                <strong class="fee-overview-value text-success" title="{{ number_format($overview['collected_total'], 0, ',', '.') }}đ">
                    <span class="d-sm-none">{{ $formatCompactOverviewMoney((float) $overview['collected_total']) }}</span>
                    <span class="d-none d-sm-inline">{{ number_format($overview['collected_total'], 0, ',', '.') }}đ</span>
                </strong>
            </div>
        </div>

        <div class="modal fade create-fee-collection-modal fee-collections-page" id="createFeeCollectionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-1">{{ $t('actions.create') }}</h5>
                            <small class="text-muted">{{ $t('rules.note') }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="collection-builder-panel border rounded-4 p-4 bg-light-subtle">
                <div class="logic-note mb-4">
                    <strong>{{ $t('rules.title') }}</strong>
                    <span>{{ $t('rules.note') }}</span>
                </div>
                <div class="creation-mode-switch mb-4" role="tablist" aria-label="{{ $t('modes.aria_label') }}">
                    <button class="creation-mode-tab {{ $creationMode === 'single' ? 'active' : '' }}" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#singleFeeCollectionPane" aria-selected="{{ $creationMode === 'single' ? 'true' : 'false' }}">
                        <strong>{{ $t('modes.single_title') }}</strong>
                        <span>{{ $t('modes.single_note') }}</span>
                    </button>
                    <button class="creation-mode-tab {{ $creationMode === 'bulk' ? 'active' : '' }}" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#bulkFeeCollectionPane" aria-selected="{{ $creationMode === 'bulk' ? 'true' : 'false' }}">
                        <strong>{{ $t('modes.bulk_title') }}</strong>
                        <span>{{ $t('modes.bulk_note') }}</span>
                    </button>
                </div>

                <div class="tab-content">
                    <div class="tab-pane fade {{ $creationMode === 'single' ? 'show active' : '' }}" id="singleFeeCollectionPane">
                        <form action="{{ route('admin.tuition.fee-collections.store') }}" method="POST" class="row g-3 js-fee-collection-form" id="createFeeCollectionForm">
                            @csrf
                            <input type="hidden" name="_fee_collection_form" value="create_single">
                        @if(old('_fee_collection_form') === 'create_single' && ($errors->any() || session('error')))
                            <div class="col-12">
                                <div class="alert alert-danger mb-0" role="alert">
                                    <strong>{{ app()->getLocale() === 'en' ? 'Unable to create collection.' : 'Chưa thể tạo đợt thu.' }}</strong>
                                    @if(session('error'))
                                        <div class="mt-1">{{ session('error') }}</div>
                                    @endif
                                    @if($errors->any())
                                        <ul class="mb-0 mt-2 ps-3">
                                            @foreach($errors->all() as $errorMessage)
                                                <li>{{ $errorMessage }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        @endif
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">{{ $t('form.school_year') }} <span class="text-danger">*</span></label>
                            <select name="school_year_id" class="form-select school-year-select" required>
                                <option value="">{{ $t('form.select_school_year') }}</option>
                                @foreach($schoolYears as $year)
                                    <option value="{{ $year->id }}" data-start-year="{{ $year->start_year }}" data-end-year="{{ $year->end_year }}" {{ (string) $defaultYearId === (string) $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">{{ $t('form.name') }}</label>
                            <input
                                type="text"
                                name="name"
                                class="form-control collection-name-input"
                                value="{{ old('name') }}"
                                placeholder="{{ $t('form.name_placeholder') }}"
                            >
                            <small class="text-muted d-block mt-1 collection-name-preview">{{ $t('form.name_hint') }}</small>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">{{ $t('form.fee_type_existing') }}</label>
                            <input
                                type="text"
                                name="fee_type_search"
                                class="form-control fee-type-search"
                                list="feeTypeOptionsShared"
                                placeholder="{{ $t('form.fee_type_existing_placeholder') }}"
                                value="{{ old('fee_type_search', optional($feeTypes->firstWhere('id', (int) old('fee_type_id')))->name) }}"
                            >
                            <input type="hidden" name="fee_type_id" class="fee-type-id" value="{{ old('fee_type_id') }}">
                            <small class="text-muted d-block mt-1">{{ $t('form.fee_type_existing_hint') }}</small>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">{{ $t('form.custom_fee_type_name') }}</label>
                            <input
                                type="text"
                                name="custom_fee_type_name"
                                class="form-control custom-fee-type-name"
                                value="{{ old('custom_fee_type_name') }}"
                                placeholder="{{ $t('form.custom_fee_type_name_placeholder') }}"
                            >
                            <small class="text-muted d-block mt-1">{{ $t('form.custom_fee_type_hint') }}</small>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">{{ $t('form.amount') }}</label>
                            <input type="number" min="0" step="1000" name="amount" class="form-control amount-input" value="{{ old('amount') }}" placeholder="{{ $t('form.amount_placeholder') }}">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">{{ $t('form.scope') }}</label>
                            <select class="form-select scope-mode-select">
                                <option value="all" {{ $singleScopeMode === 'all' ? 'selected' : '' }}>{{ $t('form.scope_all') }}</option>
                                <option value="grade" {{ $singleScopeMode === 'grade' ? 'selected' : '' }}>{{ $t('form.scope_grade') }}</option>
                                <option value="student" {{ $singleScopeMode === 'student' ? 'selected' : '' }}>{{ $t('form.scope_student') }}</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6 scope-grade-wrap {{ $singleScopeMode === 'grade' ? '' : 'd-none' }}">
                            <label class="form-label">{{ $t('form.grade') }}</label>
                            <select name="grade" class="form-select scope-grade-select">
                                <option value="">{{ $t('form.scope_all') }}</option>
                                @foreach($gradeOptions as $gradeOption)
                                    <option value="{{ $gradeOption }}" {{ old('grade') === (string) $gradeOption ? 'selected' : '' }}>{{ $gradeOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6 scope-student-wrap {{ $singleScopeMode === 'student' ? '' : 'd-none' }}">
                            <label class="form-label">{{ $t('form.student') }}</label>
                            <input
                                type="text"
                                class="form-control student-target-search"
                                list="studentTargetOptionsCreate"
                                autocomplete="off"
                                data-selected-id="{{ old('student_id') }}"
                                data-selected-label="{{ $selectedStudentLabel }}"
                                placeholder="{{ $t('form.student_placeholder') }}"
                                value="{{ $selectedStudentLabel }}"
                            >
                            <input type="hidden" name="student_id" class="student-target-id" value="{{ old('student_id') }}">
                            <datalist id="studentTargetOptionsCreate">
                                @if($selectedStudentLabel !== '')
                                    <option value="{{ $selectedStudentLabel }}" data-id="{{ old('student_id') }}" label="{{ $selectedStudentMeta }}"></option>
                                @endif
                            </datalist>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">{{ $termFieldLabel }}</label>
                            <select name="semester" class="form-select semester-select">
                                @foreach($orderedTermOptions as $termOption)
                                    <option value="{{ $termOption['value'] }}" {{ old('semester') === $termOption['value'] ? 'selected' : '' }}>
                                        {{ $termOption['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">{{ $t('form.due_date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" class="form-control due-date-input" value="{{ old('due_date') }}" required>
                            <small class="text-muted due-range-hint d-block mt-1">{{ $t('form.due_hint_single') }}</small>
                        </div>
                        <div class="col-lg-3 col-md-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" id="create_is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                                <label class="form-check-label" for="create_is_active">{{ $t('form.active_now') }}</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="scope-hint">{{ $t('form.scope_hint') }}</div>
                        </div>
                        <div class="col-12 fee-collection-form-actions">
                            <div class="fee-collection-form-actions-copy">
                                <strong>{{ $t('actions.create') }}</strong>
                                <span>{{ $t('rules.note') }}</span>
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fee-collection-form-submit">
                                <i class="fas fa-plus me-1"></i> {{ $t('actions.create') }}
                            </button>
                        </div>
                        </form>
                    </div>

                    <div class="tab-pane fade {{ $creationMode === 'bulk' ? 'show active' : '' }}" id="bulkFeeCollectionPane">
                        <form action="{{ route('admin.tuition.fee-collections.bulk-store') }}" method="POST" class="row g-3 js-fee-collection-form">
                            @csrf
                            <input type="hidden" name="_fee_collection_form" value="create_bulk">
                            @if(old('_fee_collection_form') === 'create_bulk' && ($errors->any() || session('error')))
                                <div class="col-12">
                                    <div class="alert alert-danger mb-0" role="alert">
                                        <strong>{{ app()->getLocale() === 'en' ? 'Unable to create collections.' : 'Chưa thể tạo các đợt thu.' }}</strong>
                                        @if(session('error'))
                                            <div class="mt-1">{{ session('error') }}</div>
                                        @endif
                                        @if($errors->any())
                                            <ul class="mb-0 mt-2 ps-3">
                                                @foreach($errors->all() as $errorMessage)
                                                    <li>{{ $errorMessage }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label">{{ $t('form.school_year') }} <span class="text-danger">*</span></label>
                                <select name="school_year_id" class="form-select school-year-select" required>
                                    <option value="">{{ $t('form.select_school_year') }}</option>
                                    @foreach($schoolYears as $year)
                                        <option value="{{ $year->id }}" data-start-year="{{ $year->start_year }}" data-end-year="{{ $year->end_year }}" {{ (string) $defaultYearId === (string) $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-6">
                                <label class="form-label">{{ $t('form.grade') }}</label>
                                <select name="grade" class="form-select">
                                    <option value="">{{ $t('form.scope_all') }}</option>
                                    @foreach($gradeOptions as $gradeOption)
                                        <option value="{{ $gradeOption }}" {{ old('grade') === (string) $gradeOption ? 'selected' : '' }}>{{ $gradeOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-6">
                                <label class="form-label">{{ $termFieldLabel }}</label>
                                <select name="semester" class="form-select semester-select">
                                    @foreach($orderedTermOptions as $termOption)
                                        <option value="{{ $termOption['value'] }}" {{ old('semester') === $termOption['value'] ? 'selected' : '' }}>
                                            {{ $termOption['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-6">
                                <label class="form-label">{{ $t('form.due_date') }} <span class="text-danger">*</span></label>
                                <input type="date" name="due_date" class="form-control due-date-input" value="{{ old('due_date') }}" required>
                                <small class="text-muted due-range-hint d-block mt-1">{{ $t('form.due_hint_bulk') }}</small>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label">{{ $t('form.bulk_amount') }}</label>
                                <input type="number" min="0" step="1000" name="amount" class="form-control" value="{{ old('amount') }}" placeholder="{{ $t('form.bulk_amount_placeholder') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ $t('form.bulk_fee_types') }}</label>
                                <div class="bulk-fee-grid">
                                    @foreach($feeTypes as $type)
                                        <label class="bulk-fee-option">
                                            <input type="checkbox" name="fee_type_ids[]" value="{{ $type->id }}" {{ in_array((string) $type->id, array_map('strval', (array) old('fee_type_ids', [])), true) ? 'checked' : '' }}>
                                            <span class="bulk-fee-copy">
                                                <strong>{{ $type->name }}</strong>
                                                <small>{{ number_format($type->amount ?? 0, 0, ',', '.') }}đ</small>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <small class="text-muted d-block mt-2">{{ $t('form.bulk_fee_types_hint') }}</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ $t('form.custom_fee_items') }}</label>
                                <textarea
                                    name="custom_fee_items"
                                    rows="4"
                                    class="form-control custom-fee-items-input"
                                    placeholder="{{ $t('form.custom_fee_items_placeholder') }}"
                                >{{ old('custom_fee_items') }}</textarea>
                                <small class="text-muted d-block mt-1">{{ $t('form.custom_fee_items_hint') }}</small>
                            </div>
                            <div class="col-lg-3 col-md-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="bulk_is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="bulk_is_active">{{ $t('form.active_now') }}</label>
                                </div>
                            </div>
                            <div class="col-12 fee-collection-form-actions fee-collection-form-actions--bulk">
                                <div class="fee-collection-form-actions-copy">
                                    <strong>{{ $t('actions.create_bulk') }}</strong>
                                    <span>{{ $t('rules.note') }}</span>
                                </div>
                                <button type="submit" class="btn btn-success px-4 fee-collection-form-submit">
                                    <i class="fas fa-layer-group me-1"></i> {{ $t('actions.create_bulk') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
                    </div>
                </div>
            </div>
        </div>

        <datalist id="feeTypeOptionsShared">
            @foreach($feeTypeOptions as $type)
                <option value="{{ $type->name }}" data-id="{{ $type->id }}" data-amount="{{ (int) $type->amount }}"></option>
            @endforeach
        </datalist>

        <form method="GET" class="mb-4 fee-filter-form" id="feeCollectionsFilterForm">
            <div class="row g-3 align-items-end">
                <div class="col-lg-5 col-md-6">
                    <label for="search" class="form-label fw-semibold">{{ $t('form.filter_search') }}</label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="form-control"
                        value="{{ $search ?? '' }}"
                        placeholder="{{ $t('form.filter_search_placeholder') }}"
                    >
                </div>
                <div class="col-lg-4 col-md-6">
                    <label for="school_year" class="form-label fw-semibold">{{ $t('form.filter_school_year') }}</label>
                    <select name="school_year" id="school_year" class="form-select">
                        <option value="">{{ $t('form.filter_all_school_years') }}</option>
                        @foreach($schoolYears as $year)
                            <option value="{{ $year->id }}" {{ request('school_year') == $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-12">
                    <div class="d-grid gap-2 d-md-flex">
                        <button type="submit" class="btn btn-outline-primary flex-fill">
                            <i class="fas fa-search me-1"></i> {{ $t('form.search_button') }}
                        </button>
                        @if(($search ?? '') !== '' || filled(request('school_year')))
                            <a href="{{ route('admin.tuition.fee-collections.index') }}" class="btn btn-outline-secondary flex-fill">
                                <i class="fas fa-rotate-left me-1"></i> {{ $t('form.reset_button') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle fee-table fee-table--responsive">
                <thead>
                    <tr>
                        <th>{{ $t('table.index') }}</th>
                        <th>{{ $t('table.school_year') }}</th>
                        <th>{{ $t('table.collection') }}</th>
                        <th>{{ $t('table.scope') }}</th>
                        <th>{{ $t('table.amount') }}</th>
                        <th>{{ $t('table.due_date') }}</th>
                        <th>{{ $t('table.generated') }}</th>
                        <th>{{ $t('table.progress') }}</th>
                        <th>{{ $t('table.status') }}</th>
                        <th class="text-end">{{ $t('table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feeCollections as $index => $collection)
                        @php
                            $hasGenerated = (int) ($collection->student_fees_count ?? 0) > 0;
                            $editScopeMode = $collection->student_id ? 'student' : ($collection->grade ? 'grade' : 'all');
                            $scopeLabel = $collection->student_id && $collection->student
                                ? $collection->student->fullname
                                : ($collection->grade ?: $t('form.scope_all'));
                        @endphp
                        <tr>
                            <td data-label="{{ $t('table.index') }}">{{ ($feeCollections->firstItem() ?? 1) + $loop->index }}</td>
                            <td data-label="{{ $t('table.school_year') }}">{{ $collection->schoolYear->name }}</td>
                            <td data-label="{{ $t('table.collection') }}">
                                <div class="fw-semibold">{{ $collection->display_name }}</div>
                                <small class="text-muted">{{ $collection->feeType->description ?: $t('rows.no_description') }}</small>
                            </td>
                            <td data-label="{{ $t('table.scope') }}">
                                <div>
                                    {{ $scopeLabel }}
                                </div>
                                <small class="text-muted">{{ $collection->semester_label }}</small>
                                @if($collection->student_id && $collection->student)
                                    <small class="d-block text-muted">{{ $collection->student->student_code }} · {{ $collection->student->class_name }}</small>
                                @endif
                            </td>
                            <td data-label="{{ $t('table.amount') }}">
                                <div class="fw-bold text-primary">{{ number_format($collection->effective_amount, 0, ',', '.') }}đ</div>
                                <small class="text-muted">{{ $collection->amount !== null ? $t('rows.separate_amount') : $t('rows.base_amount') }}</small>
                            </td>
                            <td data-label="{{ $t('table.due_date') }}">
                                <div>{{ optional($collection->due_date)->format('d/m/Y') }}</div>
                                <small class="text-muted">
                                    @if($collection->due_status === 'overdue')
                                        {{ $t('rows.overdue_days', ['days' => abs((int) $collection->days_until_due)]) }}
                                    @elseif($collection->due_status === 'upcoming')
                                        {{ $t('rows.remaining_days', ['days' => (int) $collection->days_until_due]) }}
                                    @else
                                        {{ $t('rows.scheduled') }}
                                    @endif
                                </small>
                            </td>
                            <td data-label="{{ $t('table.generated') }}">
                                <div class="fw-semibold">{{ $t('rows.students_total', ['generated' => number_format($collection->student_fees_count), 'target' => number_format($collection->target_students_count)]) }}</div>
                                <small class="text-muted">
                                    @if($collection->can_generate_more)
                                        {{ $t('rows.missing_students', ['count' => number_format($collection->missing_students_count)]) }}
                                    @else
                                        {{ $t('rows.generated_complete') }}
                                    @endif
                                </small>
                            </td>
                            <td data-label="{{ $t('table.progress') }}">
                                <div class="progress fee-progress mb-2">
                                    <div class="progress-bar" role="progressbar" style="width: {{ $collection->collection_rate }}%"></div>
                                </div>
                                <div class="small fw-semibold">
                                    {{ $collection->collection_rate }}%
                                    · {{ number_format($collection->collected_amount_total ?? 0, 0, ',', '.') }}đ
                                    / {{ number_format($collection->assigned_amount_total ?? 0, 0, ',', '.') }}đ
                                </div>
                            </td>
                            <td data-label="{{ $t('table.status') }}">
                                @if($collection->is_active)
                                    <span class="badge bg-success-subtle text-success">{{ $t('overview.active') }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">{{ $t('rows.paused') }}</span>
                                @endif
                                @if($collection->due_status === 'overdue')
                                    <div class="mt-1"><span class="badge bg-danger-subtle text-danger">{{ $t('overview.overdue') }}</span></div>
                                @elseif($collection->can_generate_more)
                                    <div class="mt-1"><span class="badge bg-warning-subtle text-warning">{{ $t('overview.incomplete') }}</span></div>
                                @endif
                            </td>
                            <td data-label="{{ $t('table.actions') }}">
                                <div class="d-flex justify-content-end gap-2 flex-wrap fee-table-actions">
                                    @if($collection->can_generate_more)
                                        <form action="{{ route('admin.tuition.fee-collections.generate') }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="fee_collection_id" value="{{ $collection->id }}">
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-users me-1"></i> {{ $t('actions.generate') }}
                                            </button>
                                        </form>
                                    @endif
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-warning text-dark js-open-fee-collection-edit"
                                        data-bs-toggle="modal"
                                        data-bs-target="#feeCollectionEditModal"
                                        data-id="{{ $collection->id }}"
                                        data-action="{{ route('admin.tuition.fee-collections.update', $collection->id) }}"
                                        data-has-generated="{{ $hasGenerated ? '1' : '0' }}"
                                        data-school-year-id="{{ $collection->school_year_id }}"
                                        data-name="{{ $collection->name }}"
                                        data-fee-type-search="{{ $collection->feeType?->name }}"
                                        data-fee-type-id="{{ $collection->fee_type_id }}"
                                        data-custom-fee-type-name=""
                                        data-scope-mode="{{ $editScopeMode }}"
                                        data-grade="{{ $collection->grade }}"
                                        data-student-id="{{ $collection->student_id }}"
                                        data-student-label="{{ $collection->student ? trim(((string) $collection->student->student_code !== '' ? $collection->student->student_code . ' - ' : '') . $collection->student->fullname) : '' }}"
                                        data-student-meta="{{ $collection->student ? collect([filled($collection->student->class_name) ? $collection->student->class_name : null, filled($collection->student->grade) ? $gradePrefix . $collection->student->grade : null])->filter()->implode(' · ') : '' }}"
                                        data-semester="{{ $collection->semester }}"
                                        data-due-date="{{ optional($collection->due_date)->format('Y-m-d') }}"
                                        data-amount="{{ (int) $collection->effective_amount }}"
                                        data-is-active="{{ $collection->is_active ? '1' : '0' }}"
                                    >
                                        <i class="fas fa-pen-to-square me-1"></i> {{ $t('actions.edit') }}
                                    </button>
                                    <form action="{{ route('admin.tuition.fee-collections.toggle-active', $collection->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $collection->is_active ? '0' : '1' }}">
                                        <button type="submit" class="btn btn-sm {{ $collection->is_active ? 'btn-danger' : 'btn-outline-success' }}">
                                            <i class="fas {{ $collection->is_active ? 'fa-ban' : 'fa-rotate-left' }} me-1"></i>
                                            {{ $collection->is_active ? $t('actions.pause') : $t('actions.activate') }}
                                        </button>
                                    </form>
                                    @if(auth()->user()?->isAdmin())
                                        @if($hasGenerated)
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                disabled
                                                title="{{ $t('rows.delete_disabled_title') }}"
                                            >
                                                <i class="fas fa-trash me-1"></i> {{ $t('actions.delete') }}
                                            </button>
                                            <small class="text-muted w-100 text-end fee-table-action-note">{{ $t('rows.delete_disabled_hint') }}</small>
                                        @else
                                            <form action="{{ route('admin.tuition.fee-collections.destroy', $collection->id) }}" method="POST" class="d-inline delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash me-1"></i> {{ $t('actions.delete') }}
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">{{ $t('empty.collections') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($feeCollections->hasPages())
            <div class="d-flex justify-content-center pt-4">
                {{ $feeCollections->links() }}
            </div>
        @endif
    </div>
</div>

<div class="modal fade fee-collections-page" id="feeCollectionEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.tuition.fee-collections.update', 0) }}" method="POST" class="js-fee-collection-form" id="feeCollectionEditForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="_fee_collection_form" value="edit">
                <input type="hidden" name="fee_collection_id" class="fee-collection-id-input" value="{{ old('fee_collection_id') }}">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $t('modal.title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info js-locked-note d-none">
                        {{ $t('modal.locked_note') }}
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ $t('form.school_year') }} <span class="text-danger">*</span></label>
                            <select name="school_year_id" class="form-select school-year-select" required>
                                @foreach($schoolYears as $year)
                                    <option value="{{ $year->id }}" data-start-year="{{ $year->start_year }}" data-end-year="{{ $year->end_year }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="school_year_id" class="locked-school-year-input" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ $t('form.name') }}</label>
                            <input
                                type="text"
                                name="name"
                                class="form-control collection-name-input"
                                value=""
                                placeholder="{{ $t('form.name_placeholder') }}"
                            >
                            <small class="text-muted d-block mt-1 collection-name-preview">{{ $t('form.name_hint') }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ $t('form.fee_type_existing') }}</label>
                            <input
                                type="text"
                                name="fee_type_search"
                                class="form-control fee-type-search"
                                list="feeTypeOptionsShared"
                                value=""
                                placeholder="{{ $t('form.fee_type_existing_placeholder') }}"
                            >
                            <input type="hidden" name="fee_type_id" class="fee-type-id" value="">
                            <small class="text-muted d-block mt-1">{{ $t('form.fee_type_existing_hint') }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ $t('form.custom_fee_type_name') }}</label>
                            <input
                                type="text"
                                name="custom_fee_type_name"
                                class="form-control custom-fee-type-name"
                                value=""
                                placeholder="{{ $t('form.custom_fee_type_name_placeholder') }}"
                            >
                            <small class="text-muted d-block mt-1">{{ $t('form.custom_fee_type_hint') }}</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('form.scope') }}</label>
                            <select class="form-select scope-mode-select">
                                <option value="all">{{ $t('form.scope_all') }}</option>
                                <option value="grade">{{ $t('form.scope_grade') }}</option>
                                <option value="student">{{ $t('form.scope_student') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 scope-grade-wrap d-none">
                            <label class="form-label">{{ $t('form.grade') }}</label>
                            <select name="grade" class="form-select scope-grade-select">
                                <option value="">{{ $t('form.scope_all') }}</option>
                                @foreach($gradeOptions as $gradeOption)
                                    <option value="{{ $gradeOption }}">{{ $gradeOption }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="grade" class="locked-grade-input" disabled>
                        </div>
                        <div class="col-md-4 scope-student-wrap d-none">
                            <label class="form-label">{{ $t('form.student') }}</label>
                            <input
                                type="text"
                                class="form-control student-target-search"
                                list="studentTargetOptionsEdit"
                                autocomplete="off"
                                data-selected-id=""
                                data-selected-label=""
                                value=""
                                placeholder="{{ $t('form.student_placeholder') }}"
                            >
                            <input type="hidden" name="student_id" class="student-target-id" value="">
                            <datalist id="studentTargetOptionsEdit"></datalist>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $termFieldLabel }}</label>
                            <select name="semester" class="form-select semester-select">
                                @foreach($orderedTermOptions as $termOption)
                                    <option value="{{ $termOption['value'] }}">{{ $termOption['label'] }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="semester" class="locked-semester-input" disabled>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ $t('form.due_date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" class="form-control due-date-input" value="" required>
                            <small class="text-muted due-range-hint d-block mt-1"></small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ $t('form.amount') }}</label>
                            <input type="number" min="0" step="1000" name="amount" class="form-control amount-input" value="">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input js-is-active-checkbox" id="feeCollectionEditIsActive" name="is_active" value="1">
                                <label class="form-check-label" for="feeCollectionEditIsActive">{{ $t('overview.active') }}</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ $t('actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ $t('actions.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
@endsection

@push('styles')
<style>
    .creation-mode-switch {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.9rem;
    }

    .creation-mode-tab {
        display: grid;
        gap: 0.3rem;
        padding: 1rem 1.05rem;
        border: 1px solid #dbe7f5;
        border-radius: 18px;
        background: #fff;
        color: #334155;
        text-align: left;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .creation-mode-tab strong {
        font-size: 0.98rem;
    }

    .creation-mode-tab span {
        color: #64748b;
        font-size: 0.88rem;
        line-height: 1.5;
    }

    .creation-mode-tab.is-active,
    .creation-mode-tab.active {
        border-color: #93c5fd;
        background: linear-gradient(180deg, #ffffff 0%, #f0f7ff 100%);
        box-shadow: 0 20px 38px -28px rgba(37, 99, 235, 0.45);
        transform: translateY(-1px);
    }

    .tab-pane {
        padding-top: 1.15rem;
    }

    .logic-note {
        display: grid;
        gap: 0.35rem;
        padding: 0.9rem 1rem;
        border: 1px solid #cfe0ff;
        border-radius: 16px;
        background: #eff6ff;
        color: #1e3a8a;
    }

    .logic-note strong {
        font-size: 0.95rem;
    }

    .logic-note span,
    .scope-hint {
        font-size: 0.9rem;
        line-height: 1.55;
    }

    .scope-hint {
        padding: 0.75rem 0.85rem;
        border-radius: 14px;
        background: rgba(15, 118, 110, 0.08);
        color: #0f766e;
        font-weight: 600;
    }

    .fee-overview {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.9rem;
    }

    .fee-overview-item {
        padding: 1rem;
        border-radius: 18px;
        border: 1px solid #dbe7f5;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }

    .fee-overview-item span {
        display: block;
        margin-bottom: 0.45rem;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        line-height: 1.35;
    }

    .fee-overview-value {
        display: block;
        font-size: 1.1rem;
        line-height: 1.3;
        letter-spacing: -0.02em;
    }

    .bulk-fee-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 0.75rem;
    }

    .bulk-fee-option {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.9rem 1rem;
        border: 1px solid #dbe2ea;
        border-radius: 14px;
        background: #fff;
        cursor: pointer;
    }

    .bulk-fee-copy {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
    }

    .fee-progress {
        height: 8px;
        background: #e2e8f0;
    }

    .fee-progress .progress-bar {
        background: linear-gradient(90deg, #0f766e 0%, #2563eb 100%);
    }

    .fee-collections-page .fee-table-actions {
        align-items: flex-start;
    }

    .fee-collections-page .fee-table-action-note {
        line-height: 1.45;
    }

    .fee-collections-page {
        --fee-surface: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(247, 250, 252, 0.99) 100%);
        --fee-surface-soft: linear-gradient(180deg, rgba(248, 251, 254, 0.98) 0%, rgba(241, 246, 251, 0.98) 100%);
        --fee-border: rgba(47, 128, 195, 0.14);
        --fee-border-strong: rgba(47, 128, 195, 0.22);
        --fee-shadow: 0 22px 42px rgba(57, 102, 143, 0.09);
        --fee-text: var(--content-text);
        --fee-muted: var(--content-muted);
        --fee-track: #dbe5f0;
        --fee-info-bg: rgba(47, 128, 195, 0.1);
        --fee-info-text: #1d4ed8;
        --fee-success-bg: rgba(34, 197, 94, 0.14);
        --fee-success: #166534;
        --fee-warning-bg: rgba(245, 158, 11, 0.16);
        --fee-warning: #b45309;
        --fee-danger-bg: rgba(239, 68, 68, 0.14);
        --fee-danger: #be123c;
        --fee-neutral-bg: rgba(100, 116, 139, 0.14);
        --fee-neutral: #334155;
    }

    .fee-collections-page .fee-collections-card,
    .fee-collections-page .collection-builder-panel,
    .fee-collections-page .fee-overview-item,
    .fee-collections-page .creation-mode-tab,
    .fee-collections-page .bulk-fee-option,
    .fee-collections-page .modal-content {
        border-color: var(--fee-border);
        box-shadow: var(--fee-shadow);
    }

    .fee-collections-page .fee-collections-card,
    .fee-collections-page .modal-content {
        background: var(--fee-surface);
        border: 1px solid var(--fee-border);
        border-radius: 28px;
        overflow: hidden;
    }

    .fee-collections-page .collection-builder-panel,
    .fee-collections-page .fee-overview-item,
    .fee-collections-page .creation-mode-tab,
    .fee-collections-page .bulk-fee-option {
        background: var(--fee-surface-soft);
    }

    .fee-collections-page .collection-builder-panel {
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.45), var(--fee-shadow);
    }

    .fee-collections-page .create-fee-collection-modal .modal-dialog {
        max-width: min(1180px, calc(100vw - 2rem));
    }

    .fee-collections-page .create-fee-collection-modal .modal-content {
        max-height: calc(100vh - 1.5rem);
    }

    .fee-collections-page .create-fee-collection-modal .modal-body {
        padding: 1.1rem;
        max-height: calc(100vh - 10rem);
        overflow-y: auto;
    }

    .fee-collections-page .create-fee-collection-modal .collection-builder-panel {
        margin: 0;
    }

    .fee-collections-page .fee-collection-form-actions {
        position: sticky;
        bottom: -1.1rem;
        z-index: 4;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-top: 0.4rem;
        padding: 1rem 0 0.15rem;
        background: linear-gradient(180deg, rgba(248, 251, 254, 0.18) 0%, rgba(248, 251, 254, 0.94) 22%, rgba(248, 251, 254, 0.99) 100%);
        border-top: 1px solid var(--fee-border);
        backdrop-filter: blur(8px);
    }

    .fee-collections-page .fee-collection-form-actions-copy {
        display: flex;
        flex-direction: column;
        gap: 0.18rem;
        min-width: 0;
    }

    .fee-collections-page .fee-collection-form-actions-copy strong {
        color: var(--fee-text);
        font-size: 0.98rem;
        font-weight: 800;
    }

    .fee-collections-page .fee-collection-form-actions-copy span {
        color: var(--fee-muted);
        font-size: 0.78rem;
        line-height: 1.45;
    }

    .fee-collections-page .fee-collection-form-submit {
        flex: 0 0 auto;
        min-width: 220px;
        white-space: nowrap;
    }

    .fee-collections-page .card-header,
    .fee-collections-page .modal-header,
    .fee-collections-page .modal-footer {
        background: transparent;
        border-color: var(--fee-border);
    }

    .fee-collections-page .card-header h5,
    .fee-collections-page .modal-title,
    .fee-collections-page .table,
    .fee-collections-page .bulk-fee-copy strong,
    .fee-collections-page .form-check-label,
    .fee-collections-page .creation-mode-tab,
    .fee-collections-page .alert {
        color: var(--fee-text);
    }

    .fee-collections-page .text-muted,
    .fee-collections-page .fee-overview-item span,
    .fee-collections-page .creation-mode-tab span,
    .fee-collections-page .collection-name-preview,
    .fee-collections-page .due-range-hint,
    .fee-collections-page .bulk-fee-copy small,
    .fee-collections-page .form-label {
        color: var(--fee-muted) !important;
    }

    .fee-collections-page .fee-overview-item strong {
        color: var(--fee-text);
    }

    .fee-collections-page .text-success {
        color: var(--fee-success) !important;
    }

    .fee-collections-page .text-warning {
        color: var(--fee-warning) !important;
    }

    .fee-collections-page .text-danger {
        color: var(--fee-danger) !important;
    }

    .fee-collections-page .form-control,
    .fee-collections-page .form-select,
    .fee-collections-page .btn-light {
        background: var(--fee-surface-soft);
        border-color: var(--fee-border);
        color: var(--fee-text);
        box-shadow: none;
    }

    .fee-collections-page .form-control::placeholder {
        color: var(--fee-muted);
    }

    .fee-collections-page .form-control:focus,
    .fee-collections-page .form-select:focus {
        background: var(--fee-surface-soft);
        border-color: var(--fee-border-strong);
        box-shadow: 0 0 0 0.24rem rgba(47, 128, 195, 0.12);
        color: var(--fee-text);
    }

    .fee-collections-page .form-control[readonly],
    .fee-collections-page .form-select:disabled {
        opacity: 1;
    }

    .fee-collections-page .form-check-input {
        border-color: var(--fee-border-strong);
    }

    .fee-collections-page .form-check-input:checked {
        background-color: var(--primary);
        border-color: var(--primary);
    }

    .fee-collections-page .creation-mode-tab.active,
    .fee-collections-page .creation-mode-tab.is-active {
        border-color: var(--fee-border-strong);
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(236, 245, 255, 0.99) 100%);
        box-shadow: 0 20px 38px -28px rgba(37, 99, 235, 0.32);
    }

    .fee-collections-page .logic-note {
        background: var(--fee-info-bg);
        border-color: rgba(47, 128, 195, 0.18);
        color: var(--fee-info-text);
    }

    .fee-collections-page .scope-hint {
        background: rgba(16, 185, 129, 0.12);
        color: #047857;
    }

    .fee-collections-page .bulk-fee-option input {
        margin-top: 0.22rem;
        accent-color: var(--primary);
    }

    .fee-collections-page .table {
        --bs-table-bg: transparent;
        --bs-table-color: var(--fee-text);
        --bs-table-border-color: var(--fee-border);
        margin-bottom: 0;
    }

    .fee-collections-page .table > :not(caption) > * > * {
        padding: 1rem 1.05rem;
    }

    .fee-collections-page .table thead th {
        background: rgba(47, 128, 195, 0.04);
        color: var(--fee-muted);
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .fee-collections-page .table-hover > tbody > tr:hover > * {
        background: rgba(47, 128, 195, 0.05);
        color: var(--fee-text);
    }

    .fee-collections-page .fee-table .fw-bold.text-primary {
        color: var(--primary-strong) !important;
    }

    .fee-collections-page .badge.bg-success-subtle.text-success {
        background: var(--fee-success-bg) !important;
        color: var(--fee-success) !important;
    }

    .fee-collections-page .badge.bg-secondary-subtle.text-secondary {
        background: var(--fee-neutral-bg) !important;
        color: var(--fee-neutral) !important;
    }

    .fee-collections-page .badge.bg-danger-subtle.text-danger {
        background: var(--fee-danger-bg) !important;
        color: var(--fee-danger) !important;
    }

    .fee-collections-page .badge.bg-warning-subtle.text-warning {
        background: var(--fee-warning-bg) !important;
        color: var(--fee-warning) !important;
    }

    .fee-collections-page .alert.alert-info {
        background: var(--fee-info-bg);
        border-color: rgba(47, 128, 195, 0.18);
        color: var(--fee-text);
    }

    .fee-collections-page .btn-warning.text-dark {
        background: var(--fee-warning-bg);
        border-color: transparent;
        color: var(--fee-warning) !important;
    }

    .fee-collections-page .btn-warning.text-dark:hover {
        filter: brightness(0.96);
    }

    .fee-collections-page .btn-light:hover {
        background: #f4f8fc;
        border-color: var(--fee-border-strong);
        color: var(--fee-text);
    }

    .fee-collections-page .fee-progress {
        background: var(--fee-track);
        border-radius: 999px;
        overflow: hidden;
    }

    html[data-theme='dark'] .fee-collections-page {
        --fee-surface: linear-gradient(180deg, rgba(18, 33, 49, 0.98) 0%, rgba(11, 24, 36, 0.98) 100%);
        --fee-surface-soft: linear-gradient(180deg, rgba(16, 29, 42, 0.96) 0%, rgba(11, 22, 34, 0.96) 100%);
        --fee-border: rgba(123, 164, 198, 0.16);
        --fee-border-strong: rgba(123, 164, 198, 0.24);
        --fee-shadow: 0 24px 46px rgba(1, 7, 13, 0.28);
        --fee-text: #edf6ff;
        --fee-muted: #b5c8da;
        --fee-track: rgba(123, 164, 198, 0.18);
        --fee-info-bg: rgba(106, 176, 234, 0.14);
        --fee-info-text: #d8ecff;
        --fee-success-bg: rgba(78, 192, 139, 0.16);
        --fee-success: #7ee2b8;
        --fee-warning-bg: rgba(255, 193, 94, 0.16);
        --fee-warning: #ffd18d;
        --fee-danger-bg: rgba(239, 128, 141, 0.16);
        --fee-danger: #ffb4bc;
        --fee-neutral-bg: rgba(71, 85, 105, 0.24);
        --fee-neutral: #d0deea;
    }

    html[data-theme='dark'] .fee-collections-page .collection-builder-panel,
    html[data-theme='dark'] .fee-collections-page .fee-overview-item,
    html[data-theme='dark'] .fee-collections-page .creation-mode-tab,
    html[data-theme='dark'] .fee-collections-page .bulk-fee-option,
    html[data-theme='dark'] .fee-collections-page .modal-content {
        box-shadow: none;
    }

    html[data-theme='dark'] .fee-collections-page .fee-collection-form-actions {
        background: linear-gradient(180deg, rgba(9, 19, 29, 0.18) 0%, rgba(9, 19, 29, 0.94) 22%, rgba(9, 19, 29, 0.99) 100%);
    }

    html[data-theme='dark'] .fee-collections-page .creation-mode-tab.active,
    html[data-theme='dark'] .fee-collections-page .creation-mode-tab.is-active {
        background: linear-gradient(180deg, rgba(20, 38, 56, 0.98) 0%, rgba(14, 31, 47, 0.98) 100%);
        box-shadow: inset 0 0 0 1px rgba(123, 164, 198, 0.18), 0 18px 30px rgba(1, 7, 13, 0.18);
    }

    html[data-theme='dark'] .fee-collections-page .scope-hint {
        background: rgba(78, 192, 139, 0.14);
        color: #7ee2b8;
    }

    html[data-theme='dark'] .fee-collections-page .table thead th {
        background: rgba(106, 176, 234, 0.08);
    }

    html[data-theme='dark'] .fee-collections-page .btn-light {
        background: rgba(18, 37, 55, 0.94);
        border-color: rgba(123, 164, 198, 0.18);
        color: var(--fee-text);
    }

    html[data-theme='dark'] .fee-collections-page .btn-light:hover {
        background: rgba(24, 45, 66, 0.98);
        border-color: rgba(123, 164, 198, 0.24);
    }

    html[data-theme='dark'] .fee-collections-page .btn-close {
        filter: invert(1) grayscale(1);
        opacity: 0.82;
    }

    @media (max-width: 1399.98px) {
        .fee-overview {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 991.98px) {
        .creation-mode-switch {
            grid-template-columns: 1fr;
        }

        .fee-overview {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.7rem;
        }

        .fee-collections-page .card-body {
            padding: 0.95rem;
        }

        .fee-collections-page .fee-collections-header {
            padding: 1rem;
        }

        .fee-collections-page .create-fee-collection-modal .modal-dialog {
            max-width: calc(100vw - 1rem);
            margin: 0.5rem auto;
        }

        .fee-collections-page .collection-builder-panel {
            padding: 1rem !important;
        }

        .fee-collections-page .fee-collection-form-actions {
            bottom: -0.95rem;
            flex-direction: column;
            align-items: stretch;
            padding-top: 0.85rem;
        }

        .fee-collections-page .fee-collection-form-submit {
            width: 100%;
            min-width: 0;
        }

        .fee-collections-page .table-responsive {
            overflow: visible;
        }

        .fee-collections-page .fee-table--responsive {
            display: block;
            min-width: 0 !important;
        }

        .fee-collections-page .fee-table--responsive thead {
            display: none;
        }

        .fee-collections-page .fee-table--responsive tbody {
            display: block;
        }

        .fee-collections-page .fee-table--responsive tbody tr {
            display: block;
            margin-bottom: 1rem;
            padding: 1rem;
            border: 1px solid var(--fee-border);
            border-radius: 22px;
            background: var(--fee-surface-soft);
            box-shadow: var(--fee-shadow);
        }

        .fee-collections-page .fee-table--responsive tbody td {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.9rem;
            padding: 0.45rem 0;
            border: 0;
            text-align: right;
        }

        .fee-collections-page .fee-table--responsive tbody td::before {
            content: attr(data-label);
            flex: 0 0 38%;
            text-align: left;
            color: var(--fee-muted);
            font-size: 0.73rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .fee-collections-page .fee-table--responsive tbody td:last-child {
            display: block;
            text-align: left;
            padding-top: 0.8rem;
        }

        .fee-collections-page .fee-table--responsive tbody td:last-child::before {
            display: block;
            margin-bottom: 0.55rem;
        }

        .fee-collections-page .fee-table--responsive tbody td[colspan] {
            display: block;
            text-align: center;
            padding: 0.2rem 0;
        }

        .fee-collections-page .fee-table--responsive tbody td[colspan]::before {
            display: none;
        }

        .fee-collections-page .fee-table-actions {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
            justify-content: stretch !important;
        }

        .fee-collections-page .fee-table-actions .btn,
        .fee-collections-page .fee-table-actions form,
        .fee-collections-page .fee-table-actions form .btn {
            width: 100%;
        }

        .fee-collections-page .fee-table-action-note {
            text-align: left !important;
        }

        html[data-theme='dark'] .fee-collections-page .fee-table--responsive tbody tr {
            box-shadow: 0 16px 28px rgba(2, 8, 16, 0.22);
        }
    }

    @media (max-width: 767.98px) {
        .creation-mode-switch {
            grid-template-columns: 1fr;
        }

        .fee-collections-page .card-header {
            padding: 0.9rem;
        }

        .fee-collections-page .create-fee-collection-modal .modal-body {
            padding: 0.85rem;
        }

        .fee-collections-page .fee-collection-form-actions-copy {
            gap: 0.12rem;
        }

        .fee-collections-page .card-header small {
            display: block;
            line-height: 1.5;
        }

        .fee-collections-page .fee-collections-header h5 {
            font-size: 1rem;
        }

        .fee-collections-page .fee-collections-header-note {
            font-size: 0.76rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .fee-overview {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
        }

        .fee-overview-item {
            padding: 0.8rem 0.85rem;
            border-radius: 16px;
        }

        .fee-overview-item span {
            margin-bottom: 0.3rem;
            font-size: 0.67rem;
            letter-spacing: 0.03em;
        }

        .fee-overview-value {
            font-size: 1rem;
            line-height: 1.2;
            word-break: break-word;
        }

        .fee-collections-page .fee-collections-create-btn,
        .fee-collections-page .fee-filter-form .btn,
        .fee-collections-page .modal-footer .btn {
            width: 100%;
        }

        .fee-collections-page .fee-collections-create-btn {
            min-height: 2.55rem;
            padding: 0.65rem 0.9rem;
        }

        .fee-collections-page .fee-filter-form {
            margin-bottom: 0.9rem !important;
        }

        .fee-collections-page .modal-footer {
            display: grid;
            gap: 0.75rem;
        }

        .fee-collections-page .fee-table--responsive tbody td {
            gap: 0.75rem;
        }

        .fee-collections-page .fee-table--responsive tbody td::before {
            flex-basis: 42%;
        }

        .fee-collections-page .fee-table-actions {
            grid-template-columns: 1fr !important;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    window.feeCollectionsPageConfig = {
        monthLabelTemplate: @json($monthLabelTemplate),
        messages: @json($js),
        shouldOpenCreateModal: @json($shouldOpenCreateModal),
        editModalState: @json($reopenEditState),
        studentSuggestionsUrl: @json(route('admin.tuition.fee-collections.student-suggestions')),
        createModalId: 'createFeeCollectionModal',
        editModalId: 'feeCollectionEditModal',
        filterDebounceMs: 350,
    };
</script>
<script src="{{ asset('js/admin-tuition-fee-collections-index.js') }}?v=1" defer></script>
@endpush
