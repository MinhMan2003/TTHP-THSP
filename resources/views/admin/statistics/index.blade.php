@extends('admin.layout')

@section('title', 'Thống kê tổng quan')
@section('page-title', 'Thống kê tổng quan')
@section('page-description', 'Theo dõi học phí theo năm học với công nợ, quá hạn, lớp nợ cao và xu hướng thu thực tế.')

@push('styles')
<style>
    .stats-kpi,
    .stats-panel {
        border: 1px solid rgba(148, 163, 184, 0.18);
        border-radius: 1rem;
        box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
    }

    .stats-kpi {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.96));
    }

    .stats-panel {
        overflow: hidden;
    }

    .stats-panel .card-header {
        background: linear-gradient(135deg, rgba(248, 250, 252, 0.96), rgba(241, 245, 249, 0.92));
        border-bottom: 1px solid rgba(148, 163, 184, 0.18);
        font-weight: 700;
    }

    .stats-kpi .eyebrow {
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #64748b;
        font-weight: 700;
    }

    .stats-kpi .metric {
        font-size: 2rem;
        line-height: 1.1;
        font-weight: 800;
        color: #0f172a;
    }

    .stats-kpi .hint {
        color: #64748b;
        font-size: 0.9rem;
    }

    .stats-mini-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .stats-mini-item {
        border-radius: 0.9rem;
        padding: 0.85rem 1rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }

    .stats-mini-item strong {
        display: block;
        font-size: 1.1rem;
        color: #0f172a;
    }

    .stats-mini-item span {
        color: #64748b;
        font-size: 0.85rem;
    }

    .chart-wrap {
        position: relative;
        min-height: 300px;
    }

    .rank-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2rem;
        height: 2rem;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
    }

    .table-tight td,
    .table-tight th {
        vertical-align: middle;
        white-space: nowrap;
    }

    @media (max-width: 767.98px) {
        .stats-mini-grid {
            grid-template-columns: 1fr;
        }

        .chart-wrap {
            min-height: 240px;
        }
    }

    .statistics-page {
        --stats-surface: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(247, 250, 252, 0.99) 100%);
        --stats-surface-soft: linear-gradient(180deg, rgba(248, 251, 254, 0.98) 0%, rgba(241, 246, 251, 0.98) 100%);
        --stats-border: rgba(47, 128, 195, 0.14);
        --stats-border-strong: rgba(47, 128, 195, 0.22);
        --stats-shadow: 0 22px 42px rgba(57, 102, 143, 0.09);
        --stats-text: var(--content-text);
        --stats-muted: var(--content-muted);
        --stats-chip-bg: rgba(47, 128, 195, 0.1);
        --stats-chip-text: #1d4ed8;
        --stats-success-bg: rgba(34, 197, 94, 0.14);
        --stats-success: #166534;
        --stats-warning-bg: rgba(245, 158, 11, 0.16);
        --stats-warning: #b45309;
        --stats-danger-bg: rgba(239, 68, 68, 0.14);
        --stats-danger: #be123c;
        --stats-track: #dbe5f0;
    }

    .statistics-page .stats-filter-card,
    .statistics-page .stats-kpi,
    .statistics-page .stats-panel,
    .statistics-page .stats-empty-alert {
        background: var(--stats-surface);
        border: 1px solid var(--stats-border);
        box-shadow: var(--stats-shadow);
    }

    .statistics-page .stats-filter-card,
    .statistics-page .stats-panel,
    .statistics-page .stats-empty-alert {
        border-radius: 28px;
        overflow: hidden;
    }

    .statistics-page .stats-kpi {
        border-radius: 22px;
    }

    .statistics-page .stats-filter-card .card-body,
    .statistics-page .stats-panel .card-body {
        color: var(--stats-text);
    }

    .statistics-page .stats-panel .card-header {
        background: var(--stats-surface-soft);
        border-bottom-color: var(--stats-border);
        color: var(--stats-text);
    }

    .statistics-page .stats-kpi .eyebrow,
    .statistics-page .stats-kpi .hint,
    .statistics-page .stats-mini-item span,
    .statistics-page .text-muted,
    .statistics-page .small.text-muted,
    .statistics-page .form-label {
        color: var(--stats-muted) !important;
    }

    .statistics-page .stats-kpi .metric,
    .statistics-page .stats-mini-item strong,
    .statistics-page .table,
    .statistics-page .stats-empty-alert,
    .statistics-page .alert {
        color: var(--stats-text);
    }

    .statistics-page .text-success {
        color: var(--stats-success) !important;
    }

    .statistics-page .text-warning {
        color: var(--stats-warning) !important;
    }

    .statistics-page .text-danger {
        color: var(--stats-danger) !important;
    }

    .statistics-page .text-primary {
        color: var(--primary-strong) !important;
    }

    .statistics-page .form-control,
    .statistics-page .form-select {
        background: var(--stats-surface-soft);
        border-color: var(--stats-border);
        color: var(--stats-text);
        box-shadow: none;
    }

    .statistics-page .form-control:focus,
    .statistics-page .form-select:focus {
        background: var(--stats-surface-soft);
        border-color: var(--stats-border-strong);
        box-shadow: 0 0 0 0.24rem rgba(47, 128, 195, 0.12);
        color: var(--stats-text);
    }

    .statistics-page .stats-mini-item {
        background: var(--stats-surface-soft);
        border-color: var(--stats-border);
    }

    .statistics-page .rank-pill {
        background: var(--stats-chip-bg);
        color: var(--stats-chip-text);
    }

    .statistics-page .table {
        --bs-table-bg: transparent;
        --bs-table-color: var(--stats-text);
        --bs-table-border-color: var(--stats-border);
    }

    .statistics-page .table thead th {
        background: rgba(47, 128, 195, 0.04);
        color: var(--stats-muted);
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .statistics-page .table-hover > tbody > tr:hover > * {
        background: rgba(47, 128, 195, 0.05);
        color: var(--stats-text);
    }

    .statistics-page .progress {
        background: var(--stats-track);
    }

    .statistics-page .progress-bar.bg-success {
        background: linear-gradient(90deg, #10b981 0%, #2563eb 100%);
    }

    .statistics-page .alert-warning.stats-empty-alert {
        background: var(--stats-surface);
        border-color: var(--stats-warning-bg);
        color: var(--stats-text);
    }

    html[data-theme='dark'] .statistics-page {
        --stats-surface: linear-gradient(180deg, rgba(18, 33, 49, 0.98) 0%, rgba(11, 24, 36, 0.98) 100%);
        --stats-surface-soft: linear-gradient(180deg, rgba(16, 29, 42, 0.96) 0%, rgba(11, 22, 34, 0.96) 100%);
        --stats-border: rgba(123, 164, 198, 0.16);
        --stats-border-strong: rgba(123, 164, 198, 0.24);
        --stats-shadow: 0 24px 46px rgba(1, 7, 13, 0.28);
        --stats-text: #edf6ff;
        --stats-muted: #b5c8da;
        --stats-chip-bg: rgba(106, 176, 234, 0.16);
        --stats-chip-text: #d8ecff;
        --stats-success-bg: rgba(78, 192, 139, 0.16);
        --stats-success: #7ee2b8;
        --stats-warning-bg: rgba(255, 193, 94, 0.16);
        --stats-warning: #ffd18d;
        --stats-danger-bg: rgba(239, 128, 141, 0.16);
        --stats-danger: #ffb4bc;
        --stats-track: rgba(123, 164, 198, 0.18);
    }

    html[data-theme='dark'] .statistics-page .stats-panel .card-header {
        background: linear-gradient(135deg, rgba(20, 38, 56, 0.98), rgba(12, 26, 40, 0.96));
    }

    html[data-theme='dark'] .statistics-page .stats-kpi,
    html[data-theme='dark'] .statistics-page .stats-panel,
    html[data-theme='dark'] .statistics-page .stats-empty-alert {
        box-shadow: none;
    }

    html[data-theme='dark'] .statistics-page .table thead th {
        background: rgba(106, 176, 234, 0.08);
    }
</style>
@endpush

@section('content')
<div class="statistics-page">
<div class="card mb-4 stats-filter-card">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.statistics.index') }}" class="row g-3 align-items-end">
            <div class="col-lg-4 col-md-6">
                <label class="form-label fw-semibold">N&#259;m h&#7885;c</label>
                <select name="school_year" class="form-select" onchange="this.form.submit()">
                    @foreach($schoolYears as $year)
                        <option value="{{ $year->id }}" {{ $currentYear && $currentYear->id === $year->id ? 'selected' : '' }}>
                            {{ $year->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>
</div>

@if($currentYear)
    <div class="card stats-panel mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>T&#7893;ng h&#7907;p t&#236;nh h&#236;nh thu</span>
            <small class="text-muted">G&#7897;p d&#7919; li&#7879;u t&#7915; m&#224;n b&#225;o c&#225;o c&#361; v&#224;o th&#7889;ng k&#234;.</small>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-xl-3 col-md-6">
                    <div class="stats-mini-item h-100">
                        <strong>{{ number_format($stats['total_fee_items']) }}</strong>
                        <span>T&#7893;ng s&#7889; kho&#7843;n thu &#273;&#227; ph&#225;t sinh trong n&#259;m {{ $currentYear->name }}</span>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stats-mini-item h-100">
                        <strong>{{ number_format($stats['total_expected'], 0, ',', '.') }}&#273;</strong>
                        <span>T&#7893;ng ph&#7843;i thu t&#7893;ng h&#7907;p theo c&#225;c &#273;&#7907;t thu</span>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stats-mini-item h-100">
                        <strong>{{ number_format($stats['total_collected'], 0, ',', '.') }}&#273;</strong>
                        <span>S&#7889; ti&#7873;n &#273;&#227; thu th&#7921;c t&#7871; trong n&#259;m h&#7885;c</span>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stats-mini-item h-100">
                        <strong>{{ number_format($stats['total_outstanding'], 0, ',', '.') }}&#273;</strong>
                        <span>C&#244;ng n&#7907; c&#242;n l&#7841;i tr&#234;n {{ number_format($stats['students_with_debt']) }} h&#7885;c sinh</span>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted mb-2">
                    <span>{{ number_format($byGrade->count()) }} kh&#7889;i h&#7885;c &#273;ang theo d&#245;i</span>
                    <span>{{ number_format($byFeeType->count()) }} kho&#7843;n thu &#273;ang c&#243; d&#7919; li&#7879;u</span>
                    <span>Ti&#7871;n &#273;&#7897; thu {{ number_format($stats['progress_percent'], 1) }}%</span>
                </div>
                <div class="progress" style="height: 12px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $stats['progress_percent'] }}%">
                        {{ number_format($stats['progress_percent'], 1) }}%
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">H&#7885;c sinh c&#243; kho&#7843;n thu</div>
                    <div class="metric text-primary">{{ number_format($stats['assigned_students']) }}</div>
                    <div class="hint mt-2">T&#7893;ng h&#7885;c sinh &#273;&#432;&#7907;c g&#225;n kho&#7843;n thu trong n&#259;m {{ $currentYear->name }}.</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">T&#7893;ng ph&#7843;i thu</div>
                    <div class="metric">{{ number_format($stats['total_expected'], 0, ',', '.') }}&#273;</div>
                    <div class="hint mt-2">{{ number_format($stats['total_fee_items']) }} kho&#7843;n thu &#273;&#227; ph&#225;t sinh.</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">&#272;&#227; thu</div>
                    <div class="metric text-success">{{ number_format($stats['total_collected'], 0, ',', '.') }}&#273;</div>
                    <div class="hint mt-2">B&#236;nh qu&#226;n {{ number_format($stats['average_collected_per_student'], 0, ',', '.') }}&#273; m&#7895;i h&#7885;c sinh.</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">C&#242;n ph&#7843;i thu</div>
                    <div class="metric text-danger">{{ number_format($stats['total_outstanding'], 0, ',', '.') }}&#273;</div>
                    <div class="hint mt-2">B&#236;nh qu&#226;n {{ number_format($stats['average_outstanding_per_debt_student'], 0, ',', '.') }}&#273; tr&#234;n m&#7895;i h&#7885;c sinh c&#242;n n&#7907;.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">Ti&#7871;n &#273;&#7897; thu</div>
                    <div class="metric text-success">{{ number_format($stats['progress_percent'], 1) }}%</div>
                    <div class="progress mt-3" style="height: 10px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $stats['progress_percent'] }}%"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">H&#7885;c sinh c&#242;n n&#7907;</div>
                    <div class="metric text-warning">{{ number_format($stats['students_with_debt']) }}</div>
                    <div class="hint mt-2">{{ number_format($stats['students_fully_unpaid']) }} ch&#432;a &#273;&#243;ng kho&#7843;n n&#224;o, {{ number_format($stats['students_with_partial_debt']) }} &#273;ang &#273;&#243;ng d&#7903;.</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">Kho&#7843;n thu qu&#225; h&#7841;n</div>
                    <div class="metric text-danger">{{ number_format($stats['overdue_fee_items']) }}</div>
                    <div class="hint mt-2">{{ number_format($stats['overdue_amount'], 0, ',', '.') }}&#273; t&#7915; {{ number_format($stats['overdue_students']) }} h&#7885;c sinh.</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-kpi h-100">
                <div class="card-body">
                    <div class="eyebrow mb-2">BHYT ch&#432;a ho&#224;n t&#7845;t</div>
                    <div class="metric text-danger">{{ number_format($stats['bhyt_unpaid_students']) }}</div>
                    <div class="hint mt-2">{{ number_format($stats['bhyt_unpaid_amount'], 0, ',', '.') }}&#273; c&#242;n treo &#7903; nh&#243;m BHYT.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-5">
            <div class="card stats-panel h-100">
                <div class="card-header">&#7842;nh ch&#7909;p nhanh t&#236;nh tr&#7841;ng n&#259;m h&#7885;c</div>
                <div class="card-body">
                    <div class="stats-mini-grid">
                        <div class="stats-mini-item">
                            <strong>{{ number_format($stats['total_students']) }}</strong>
                            <span>H&#7885;c sinh &#273;ang ho&#7841;t &#273;&#7897;ng to&#224;n tr&#432;&#7901;ng</span>
                        </div>
                        <div class="stats-mini-item">
                            <strong>{{ number_format($stats['students_clear']) }}</strong>
                            <span>H&#7885;c sinh &#273;&#227; ho&#224;n t&#7845;t m&#7885;i kho&#7843;n thu</span>
                        </div>
                        <div class="stats-mini-item">
                            <strong>{{ number_format($stats['paid_fee_items']) }}</strong>
                            <span>Kho&#7843;n thu &#273;&#227; thanh to&#225;n xong</span>
                        </div>
                        <div class="stats-mini-item">
                            <strong>{{ number_format($stats['partial_fee_items']) }}/{{ number_format($stats['unpaid_fee_items']) }}</strong>
                            <span>&#272;&#243;ng d&#7903; / ch&#432;a &#273;&#243;ng</span>
                        </div>
                        <div class="stats-mini-item">
                            <strong>{{ number_format($stats['average_expected_per_student'], 0, ',', '.') }}&#273;</strong>
                            <span>B&#236;nh qu&#226;n ph&#7843;i thu tr&#234;n m&#7895;i h&#7885;c sinh</span>
                        </div>
                        <div class="stats-mini-item">
                            <strong>{{ number_format($stats['overdue_students']) }}</strong>
                            <span>H&#7885;c sinh &#273;ang c&#243; kho&#7843;n qu&#225; h&#7841;n</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="card stats-panel h-100">
                <div class="card-header">C&#417; c&#7845;u tr&#7841;ng th&#225;i kho&#7843;n thu</div>
                <div class="card-body">
                    <div class="row g-4 align-items-center">
                        <div class="col-lg-6">
                            <div class="chart-wrap"><canvas id="feeStatusChart"></canvas></div>
                        </div>
                        <div class="col-lg-6">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tr&#7841;ng th&#225;i</th>
                                            <th>S&#7889; kho&#7843;n</th>
                                            <th>Gi&#225; tr&#7883;</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($feeStatusStats as $item)
                                            <tr>
                                                <td class="fw-semibold">{{ $item['label'] }}</td>
                                                <td>{{ number_format($item['count']) }}</td>
                                                <td>{{ number_format($item['amount'], 0, ',', '.') }}&#273;</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card stats-panel h-100">
                <div class="card-header">Thu theo kh&#7889;i</div>
                <div class="card-body"><div class="chart-wrap"><canvas id="gradeCollectionChart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card stats-panel h-100">
                <div class="card-header">Kho&#7843;n thu c&#242;n t&#7891;n theo lo&#7841;i ph&#237;</div>
                <div class="card-body"><div class="chart-wrap"><canvas id="feeTypeCollectionChart"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card stats-panel h-100">
                <div class="card-header">Xu h&#432;&#7899;ng thu th&#7921;c t&#7871; theo th&#225;ng</div>
                <div class="card-body"><div class="chart-wrap"><canvas id="collectionTrendChart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card stats-panel h-100">
                <div class="card-header">Ph&#432;&#417;ng th&#7913;c thanh to&#225;n</div>
                <div class="card-body"><div class="chart-wrap"><canvas id="paymentMethodChart"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card stats-panel h-100">
                <div class="card-header">L&#7899;p c&#243; c&#244;ng n&#7907; cao nh&#7845;t</div>
                <div class="card-body"><div class="chart-wrap"><canvas id="classDebtChart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card stats-panel h-100">
                <div class="card-header">BHYT theo th&#225;ng</div>
                <div class="card-body"><div class="chart-wrap"><canvas id="bhytMonthlyChart"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card stats-panel h-100">
                <div class="card-header">S&#7889; h&#7885;c sinh ch&#432;a ho&#224;n t&#7845;t theo th&#225;ng &#273;&#7871;n h&#7841;n</div>
                <div class="card-body"><div class="chart-wrap"><canvas id="monthlyDebtChart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card stats-panel h-100">
                <div class="card-header">Top 10 h&#7885;c sinh c&#242;n n&#7907; nhi&#7873;u nh&#7845;t</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-tight">
                            <thead>
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>H&#7885;c sinh</th>
                                    <th>C&#242;n n&#7907;</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topDebtors as $index => $student)
                                    <tr>
                                        <td class="ps-3"><span class="rank-pill">{{ $index + 1 }}</span></td>
                                        <td>
                                            <div class="fw-semibold">{{ $student['fullname'] }}</div>
                                            <div class="small text-muted">{{ $student['student_code'] }} &middot; {{ $student['class_name'] }}</div>
                                            <div class="small text-muted">{{ number_format($student['overdue_items']) }} qu&#225; h&#7841;n &middot; {{ number_format($student['partial_items']) }} &#273;&#243;ng d&#7903;</div>
                                        </td>
                                        <td class="fw-semibold text-danger">{{ number_format($student['remaining_amount'], 0, ',', '.') }}&#273;</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Kh&#244;ng c&#243; h&#7885;c sinh n&#224;o c&#242;n c&#244;ng n&#7907;.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card stats-panel h-100">
                <div class="card-header">Theo kh&#7889;i</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-tight">
                            <thead>
                                <tr>
                                    <th class="ps-3">Kh&#7889;i</th>
                                    <th>H&#7885;c sinh</th>
                                    <th>S&#7889; kho&#7843;n</th>
                                    <th>C&#242;n n&#7907;</th>
                                    <th>Ph&#7843;i thu</th>
                                    <th>&#272;&#227; thu</th>
                                    <th>T&#7927; l&#7879;</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($byGrade as $item)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $item['label'] }}</td>
                                        <td>{{ number_format($item['student_count']) }}</td>
                                        <td>{{ number_format($item['count']) }}</td>
                                        <td>{{ number_format($item['debt_students']) }}</td>
                                        <td>{{ number_format($item['expected'], 0, ',', '.') }}&#273;</td>
                                        <td>{{ number_format($item['collected'], 0, ',', '.') }}&#273;</td>
                                        <td>
                                            <div class="small fw-semibold">{{ $item['percent'] }}%</div>
                                            <div class="text-muted small">{{ number_format($item['outstanding'], 0, ',', '.') }}&#273; c&#242;n l&#7841;i</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card stats-panel h-100">
                <div class="card-header">Theo l&#7899;p</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-tight">
                            <thead>
                                <tr>
                                    <th class="ps-3">L&#7899;p</th>
                                    <th>H&#7885;c sinh</th>
                                    <th>C&#242;n n&#7907;</th>
                                    <th>Qu&#225; h&#7841;n</th>
                                    <th>C&#244;ng n&#7907;</th>
                                    <th>T&#7927; l&#7879;</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($byClass->take(10) as $class)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $class['label'] }}</td>
                                        <td>{{ number_format($class['student_count']) }}</td>
                                        <td>{{ number_format($class['debt_students']) }}</td>
                                        <td>{{ number_format($class['overdue_items']) }}</td>
                                        <td class="fw-semibold text-danger">{{ number_format($class['outstanding'], 0, ',', '.') }}&#273;</td>
                                        <td>{{ $class['percent'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Ch&#432;a c&#243; d&#7919; li&#7879;u l&#7899;p trong n&#259;m h&#7885;c n&#224;y.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card stats-panel h-100">
                <div class="card-header">Theo kho&#7843;n thu</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-tight">
                            <thead>
                                <tr>
                                    <th class="ps-3">Kho&#7843;n thu</th>
                                    <th>H&#7885;c sinh</th>
                                    <th>S&#7889; kho&#7843;n</th>
                                    <th>C&#242;n n&#7907;</th>
                                    <th>Ph&#7843;i thu</th>
                                    <th>&#272;&#227; thu</th>
                                    <th>T&#7891;n</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($byFeeType as $item)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $item['label'] }}</td>
                                        <td>{{ number_format($item['student_count']) }}</td>
                                        <td>{{ number_format($item['count']) }}</td>
                                        <td>{{ number_format($item['debt_students']) }}</td>
                                        <td>{{ number_format($item['expected'], 0, ',', '.') }}&#273;</td>
                                        <td>{{ number_format($item['collected'], 0, ',', '.') }}&#273;</td>
                                        <td class="fw-semibold text-danger">{{ number_format($item['outstanding'], 0, ',', '.') }}&#273;</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Ch&#432;a c&#243; d&#7919; li&#7879;u kho&#7843;n thu trong n&#259;m h&#7885;c n&#224;y.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card stats-panel h-100">
                <div class="card-header">Top h&#7885;c sinh c&#242;n n&#7907; chi ti&#7871;t</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-tight">
                            <thead>
                                <tr>
                                    <th class="ps-3">H&#7885;c sinh</th>
                                    <th>Kho&#7843;n n&#7907;</th>
                                    <th>Qu&#225; h&#7841;n</th>
                                    <th>Ti&#7871;n &#273;&#7897;</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topDebtors as $student)
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-semibold">{{ $student['fullname'] }}</div>
                                            <div class="small text-muted">{{ $student['student_code'] }} &middot; {{ $student['class_name'] }}</div>
                                        </td>
                                        <td class="fw-semibold text-danger">{{ number_format($student['remaining_amount'], 0, ',', '.') }}&#273;</td>
                                        <td>{{ number_format($student['overdue_items']) }}</td>
                                        <td>{{ $student['progress_percent'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Kh&#244;ng c&#243; h&#7885;c sinh n&#224;o c&#242;n n&#7907;.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card stats-panel h-100">
                <div class="card-header">Theo th&#225;ng &#273;&#7871;n h&#7841;n</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-tight">
                            <thead>
                                <tr>
                                    <th class="ps-3">Th&#225;ng</th>
                                    <th>S&#7889; kho&#7843;n</th>
                                    <th>H&#7885;c sinh ch&#432;a &#273;&#243;ng</th>
                                    <th>Qu&#225; h&#7841;n</th>
                                    <th>Ph&#7843;i thu</th>
                                    <th>&#272;&#227; thu</th>
                                    <th>C&#242;n l&#7841;i</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($monthlyStats as $item)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $item['label'] }}</td>
                                        <td>{{ number_format($item['fee_count']) }}</td>
                                        <td>{{ number_format($item['unpaid_students']) }}</td>
                                        <td>{{ number_format($item['overdue_items']) }}</td>
                                        <td>{{ number_format($item['expected'], 0, ',', '.') }}&#273;</td>
                                        <td>{{ number_format($item['collected'], 0, ',', '.') }}&#273;</td>
                                        <td class="fw-semibold text-danger">{{ number_format($item['outstanding'], 0, ',', '.') }}&#273;</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card stats-panel h-100">
                <div class="card-header">BHYT theo th&#225;ng</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-tight">
                            <thead>
                                <tr>
                                    <th class="ps-3">Th&#225;ng</th>
                                    <th>S&#7889; kho&#7843;n</th>
                                    <th>H&#7885;c sinh ch&#432;a &#273;&#243;ng</th>
                                    <th>C&#242;n l&#7841;i</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bhytMonthlyStats as $item)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $item['label'] }}</td>
                                        <td>{{ number_format($item['fee_count']) }}</td>
                                        <td>{{ number_format($item['unpaid_students']) }}</td>
                                        <td class="fw-semibold text-danger">{{ number_format($item['outstanding'], 0, ',', '.') }}&#273;</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-warning mb-0 stats-empty-alert">
        Ch&#432;a c&#243; n&#259;m h&#7885;c n&#224;o &#273;&#7875; th&#7889;ng k&#234;.
    </div>
@endif
</div>
@endsection

@if($currentYear)
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    const formatCurrency = (value) => new Intl.NumberFormat('vi-VN').format(value || 0) + '\u0111';
    const moneyTicks = { callback: (value) => formatCurrency(value) };
    const palette = ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#84cc16', '#f97316'];
    const chartInstances = [];

    const getChartTheme = () => {
        const root = document.documentElement;
        const isDark = root.dataset.theme === 'dark';
        const styles = getComputedStyle(root);

        return {
            text: styles.getPropertyValue('--content-text').trim() || (isDark ? '#edf6ff' : '#1f4360'),
            muted: styles.getPropertyValue('--content-muted').trim() || (isDark ? '#b5c8da' : '#70859a'),
            grid: isDark ? 'rgba(123, 164, 198, 0.16)' : 'rgba(148, 163, 184, 0.18)',
            tooltipBg: isDark ? 'rgba(11, 24, 36, 0.96)' : '#ffffff',
            tooltipBorder: isDark ? 'rgba(123, 164, 198, 0.24)' : 'rgba(148, 163, 184, 0.22)',
        };
    };

    const applyChartDefaults = (theme) => {
        Chart.defaults.color = theme.muted;
        Chart.defaults.borderColor = theme.grid;
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.plugins.legend.labels.color = theme.text;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.padding = 18;
        Chart.defaults.plugins.tooltip.backgroundColor = theme.tooltipBg;
        Chart.defaults.plugins.tooltip.titleColor = theme.text;
        Chart.defaults.plugins.tooltip.bodyColor = theme.text;
        Chart.defaults.plugins.tooltip.borderColor = theme.tooltipBorder;
        Chart.defaults.plugins.tooltip.borderWidth = 1;
        Chart.defaults.plugins.tooltip.padding = 12;
    };

    const axisTheme = (theme, options = {}) => ({
        ...options,
        ticks: {
            color: theme.muted,
            ...(options.ticks || {}),
        },
        grid: {
            color: theme.grid,
            ...(options.grid || {}),
        },
    });

    const destroyCharts = () => {
        while (chartInstances.length) {
            chartInstances.pop().destroy();
        }
    };

    const mountChart = (elementId, config) => {
        const element = document.getElementById(elementId);
        if (!element) {
            return;
        }

        chartInstances.push(new Chart(element, config));
    };

    const gradeLabels = @json($byGrade->pluck('label')->values());
    const gradeExpected = @json($byGrade->pluck('expected')->map(fn($value) => (float) $value)->values());
    const gradeCollected = @json($byGrade->pluck('collected')->map(fn($value) => (float) $value)->values());
    const feeTypeLabels = @json($byFeeType->take(8)->pluck('label')->values());
    const feeTypeOutstanding = @json($byFeeType->take(8)->pluck('outstanding')->map(fn($value) => (float) $value)->values());
    const classLabels = @json($byClass->take(8)->pluck('label')->values());
    const classOutstanding = @json($byClass->take(8)->pluck('outstanding')->map(fn($value) => (float) $value)->values());
    const monthlyLabels = @json($monthlyStats->pluck('label')->values());
    const monthlyUnpaidStudents = @json($monthlyStats->pluck('unpaid_students')->map(fn($value) => (int) $value)->values());
    const monthlyOutstanding = @json($monthlyStats->pluck('outstanding')->map(fn($value) => (float) $value)->values());
    const bhytLabels = @json($bhytMonthlyStats->pluck('label')->values());
    const bhytUnpaidStudents = @json($bhytMonthlyStats->pluck('unpaid_students')->map(fn($value) => (int) $value)->values());
    const bhytOutstanding = @json($bhytMonthlyStats->pluck('outstanding')->map(fn($value) => (float) $value)->values());
    const collectionLabels = @json($collectionTrend->pluck('label')->values());
    const collectionAmount = @json($collectionTrend->pluck('amount')->map(fn($value) => (float) $value)->values());
    const collectionCash = @json($collectionTrend->pluck('cash_amount')->map(fn($value) => (float) $value)->values());
    const collectionPayos = @json($collectionTrend->pluck('payos_amount')->map(fn($value) => (float) $value)->values());
    const paymentMethodLabels = @json($paymentMethodStats->pluck('label')->values());
    const paymentMethodAmount = @json($paymentMethodStats->pluck('amount')->map(fn($value) => (float) $value)->values());
    const feeStatusLabels = @json($feeStatusStats->pluck('label')->values());
    const feeStatusCount = @json($feeStatusStats->pluck('count')->map(fn($value) => (int) $value)->values());

    const renderCharts = () => {
        destroyCharts();

        const theme = getChartTheme();
        applyChartDefaults(theme);

        mountChart('feeStatusChart', {
            type: 'doughnut',
            data: {
                labels: feeStatusLabels,
                datasets: [{ data: feeStatusCount, backgroundColor: ['#16a34a', '#f59e0b', '#ef4444'], borderWidth: 0 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        mountChart('gradeCollectionChart', {
            type: 'bar',
            data: {
                labels: gradeLabels,
                datasets: [
                    { label: 'Ph\u1ea3i thu', data: gradeExpected, backgroundColor: '#bfdbfe', borderColor: '#2563eb', borderWidth: 1, borderRadius: 10 },
                    { label: '\u0110\u00e3 thu', data: gradeCollected, backgroundColor: '#86efac', borderColor: '#16a34a', borderWidth: 1, borderRadius: 10 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${formatCurrency(context.parsed.y)}` } }
                },
                scales: {
                    x: axisTheme(theme, { grid: { display: false } }),
                    y: axisTheme(theme, { beginAtZero: true, ticks: moneyTicks })
                }
            }
        });

        mountChart('feeTypeCollectionChart', {
            type: 'doughnut',
            data: { labels: feeTypeLabels, datasets: [{ data: feeTypeOutstanding, backgroundColor: palette, borderWidth: 0 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.label}: ${formatCurrency(context.parsed)}` } }
                }
            }
        });

        mountChart('collectionTrendChart', {
            type: 'bar',
            data: {
                labels: collectionLabels,
                datasets: [
                    { type: 'line', label: 'T\u1ed5ng th\u1ef1c thu', data: collectionAmount, borderColor: '#2563eb', backgroundColor: 'rgba(37, 99, 235, 0.16)', fill: true, tension: 0.35 },
                    { label: 'Ti\u1ec1n m\u1eb7t', data: collectionCash, backgroundColor: '#f59e0b', borderRadius: 8 },
                    { label: 'PayOS', data: collectionPayos, backgroundColor: '#10b981', borderRadius: 8 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${formatCurrency(context.parsed.y)}` } }
                },
                scales: {
                    x: axisTheme(theme, { grid: { display: false } }),
                    y: axisTheme(theme, { beginAtZero: true, ticks: moneyTicks })
                }
            }
        });

        mountChart('paymentMethodChart', {
            type: 'pie',
            data: { labels: paymentMethodLabels, datasets: [{ data: paymentMethodAmount, backgroundColor: ['#f59e0b', '#10b981'], borderWidth: 0 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.label}: ${formatCurrency(context.parsed)}` } }
                }
            }
        });

        mountChart('classDebtChart', {
            type: 'bar',
            data: { labels: classLabels, datasets: [{ label: 'C\u00f4ng n\u1ee3 c\u00f2n l\u1ea1i', data: classOutstanding, backgroundColor: '#ef4444', borderRadius: 8 }] },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (context) => formatCurrency(context.parsed.x) } }
                },
                scales: {
                    x: axisTheme(theme, { beginAtZero: true, ticks: moneyTicks }),
                    y: axisTheme(theme, { grid: { display: false } })
                }
            }
        });

        mountChart('monthlyDebtChart', {
            type: 'bar',
            data: {
                labels: monthlyLabels,
                datasets: [
                    { type: 'line', label: 'H\u1ecdc sinh ch\u01b0a ho\u00e0n t\u1ea5t', data: monthlyUnpaidStudents, borderColor: '#dc2626', backgroundColor: '#fecaca', yAxisID: 'y', tension: 0.35 },
                    { type: 'bar', label: 'C\u00f2n l\u1ea1i', data: monthlyOutstanding, backgroundColor: '#fde68a', borderColor: '#d97706', borderWidth: 1, yAxisID: 'y1', borderRadius: 8 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.yAxisID === 'y1'
                                ? `${context.dataset.label}: ${formatCurrency(context.parsed.y)}`
                                : `${context.dataset.label}: ${context.parsed.y}`
                        }
                    }
                },
                scales: {
                    x: axisTheme(theme, { grid: { display: false } }),
                    y: axisTheme(theme, { beginAtZero: true, position: 'left', ticks: { precision: 0 } }),
                    y1: axisTheme(theme, { beginAtZero: true, position: 'right', ticks: moneyTicks, grid: { drawOnChartArea: false } })
                }
            }
        });

        mountChart('bhytMonthlyChart', {
            type: 'line',
            data: {
                labels: bhytLabels,
                datasets: [
                    { label: 'H\u1ecdc sinh ch\u01b0a \u0111\u00f3ng BHYT', data: bhytUnpaidStudents, borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.18)', fill: false, tension: 0.35, yAxisID: 'y' },
                    { label: 'C\u00f2n l\u1ea1i', data: bhytOutstanding, borderColor: '#ef4444', backgroundColor: 'rgba(239, 68, 68, 0.12)', fill: true, tension: 0.35, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.yAxisID === 'y1'
                                ? `${context.dataset.label}: ${formatCurrency(context.parsed.y)}`
                                : `${context.dataset.label}: ${context.parsed.y}`
                        }
                    }
                },
                scales: {
                    x: axisTheme(theme, { grid: { display: false } }),
                    y: axisTheme(theme, { beginAtZero: true, ticks: { precision: 0 } }),
                    y1: axisTheme(theme, { beginAtZero: true, position: 'right', ticks: moneyTicks, grid: { drawOnChartArea: false } })
                }
            }
        });
    };

    renderCharts();

    const themeObserver = new MutationObserver((mutations) => {
        if (mutations.some((mutation) => mutation.attributeName === 'data-theme')) {
            renderCharts();
        }
    });

    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme'],
    });

    window.addEventListener('beforeunload', () => themeObserver.disconnect(), { once: true });
</script>
@endpush
@endif
