@extends('layouts.app')

@section('title', __('tuition_history.meta_title'))

@section('content')
@php
    $copy = trans('tuition_history');
    $columns = $copy['columns'];
    $methodLabels = $copy['methods'];
    $statusLabels = $copy['statuses'];
    $formatCompactCurrency = static function ($value) {
        $amount = (float) $value;
        $absolute = abs($amount);
        $locale = app()->getLocale();
        $billionSuffix = $locale === 'en' ? 'B' : ' tỷ';
        $millionSuffix = $locale === 'en' ? 'M' : ' tr';

        if ($absolute >= 1000000000) {
            return number_format($amount / 1000000000, 2, ',', '.') . $billionSuffix;
        }

        if ($absolute >= 1000000) {
            return number_format($amount / 1000000, 1, ',', '.') . $millionSuffix;
        }

        return number_format($amount, 0, ',', '.') . 'đ';
    };
    $completedCount = $payments->filter(fn ($payment) => $payment->status === 'completed')->count();
    $pendingCount = $payments->filter(fn ($payment) => in_array($payment->status, ['pending', 'processing'], true))->count();
    $receiptCount = $payments->filter(fn ($payment) => (int) $payment->receipt_count > 0)->count();
    $recordedAmount = (float) $payments->sum('amount');
@endphp
<div class="history-page page-wrap section-stack py-3">
    <section class="surface-card history-overview">
        <div class="history-overview__main">
            <div class="history-header__copy">
            <span class="history-overview__eyebrow"><i class="fas fa-history"></i>{{ $copy['title'] }}</span>
            <h2 class="history-header__title">{{ $copy['title'] }}</h2>
            </div>

        @if($payments->count() > 0)
            <div class="history-header__chips">
                <span class="history-chip history-chip--success">{{ $statusLabels['completed'] }} · {{ $completedCount }}</span>
                <span class="history-chip history-chip--warning">{{ $statusLabels['pending'] }} · {{ $pendingCount }}</span>
                <span class="history-chip history-chip--info">{{ $columns['receipt'] }} · {{ $receiptCount }}</span>
            </div>
        @endif
        </div>
    </section>

    @include('tuition.partials.parent-student-switcher', [
        'portalParentStudents' => $portalParentStudents ?? collect(),
        'portalParentActiveStudent' => $portalParentActiveStudent ?? null,
    ])

    @if(auth()->user()?->isParent() && ($portalParentStudents ?? collect())->isNotEmpty())
        <div class="alert alert-info border-0 shadow-sm mb-0">
            <i class="fas fa-circle-info me-2"></i>{{ __('portal.parent_switcher.history_note') }}
        </div>
    @endif

    @if($payments->count() > 0)
        <section class="mobile-stat-grid history-stats">
            <article class="mobile-stat-card history-stat-card history-stat-card--primary">
                <span>{{ $columns['amount'] }}</span>
                <strong>{{ number_format($recordedAmount, 0, ',', '.') }}đ</strong>
            </article>
            <article class="mobile-stat-card history-stat-card">
                <span>{{ $statusLabels['completed'] }}</span>
                <strong>{{ $completedCount }}</strong>
            </article>
            <article class="mobile-stat-card history-stat-card">
                <span>{{ $statusLabels['pending'] }}</span>
                <strong>{{ $pendingCount }}</strong>
            </article>
            <article class="mobile-stat-card history-stat-card">
                <span>{{ $columns['receipt'] }}</span>
                <strong>{{ $receiptCount }}</strong>
            </article>
        </section>

        <section class="surface-card history-table-shell">
            <div class="table-responsive table-responsive--fit history-table-wrap">
                <table class="table table-hover history-table mb-0">
                    <colgroup>
                        <col class="history-col history-col--index">
                        <col class="history-col history-col--time">
                        <col class="history-col history-col--payer">
                        <col class="history-col history-col--items">
                        <col class="history-col history-col--amount">
                        <col class="history-col history-col--method">
                        <col class="history-col history-col--status">
                        <col class="history-col history-col--receipt">
                    </colgroup>
                    <thead class="table-light">
                        <tr>
                            <th>{{ $columns['index'] }}</th>
                            <th>{{ $columns['time'] }}</th>
                            <th>{{ $columns['payer'] }}</th>
                            <th>{{ $columns['items'] }}</th>
                            <th>{{ $columns['amount'] }}</th>
                            <th>{{ $columns['method'] }}</th>
                            <th>{{ $columns['status'] }}</th>
                            <th>{{ $columns['receipt'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $index => $payment)
                            <tr>
                                <td class="history-index-cell" data-label="{{ $columns['index'] }}">{{ $payments->firstItem() + $index }}</td>
                                <td class="history-time-cell" data-label="{{ $columns['time'] }}">
                                    <strong>{{ optional($payment->displayed_at)->format('d/m/Y H:i') ?? '-' }}</strong>
                                    <small class="text-muted">
                                        @if($payment->status === 'completed')
                                            {{ $copy['time_paid'] }}
                                        @elseif($payment->status === 'refunded')
                                            {{ $copy['time_refunded'] ?? __('tuition_history.time_refunded') }}
                                        @else
                                            {{ $copy['time_created'] }}
                                        @endif
                                    </small>
                                </td>
                                <td class="history-payer-cell" data-label="{{ $columns['payer'] }}">
                                    <strong>{{ $payment->payer_name }}</strong>
                                    <small class="text-muted">{{ $payment->payer_role }} · {{ $payment->student_name }} ({{ $payment->student_code }})</small>
                                </td>
                                <td class="history-item-cell" data-label="{{ $columns['items'] }}">
                                    <strong>{{ $payment->fee_types->implode(', ') }}</strong>
                                    @if($payment->items_count > 1)
                                        <small class="text-muted">{{ str_replace(':count', (string) $payment->items_count, $copy['multi_item_note']) }}</small>
                                    @endif
                                </td>
                                <td class="history-amount-cell text-primary fw-bold" data-label="{{ $columns['amount'] }}">{{ number_format($payment->amount, 0, ',', '.') }}đ</td>
                                <td class="history-method-cell" data-label="{{ $columns['method'] }}">
                                    @if($payment->payment_method === 'cash')
                                        <span class="history-badge history-badge--success"><i class="fas fa-money-bill-alt me-1"></i>{{ $methodLabels['cash'] }}</span>
                                    @elseif($payment->payment_method === 'bank_transfer')
                                        <span class="history-badge history-badge--info"><i class="fas fa-university me-1"></i>{{ $methodLabels['bank_transfer'] }}</span>
                                    @elseif($payment->payment_method === 'vnpay')
                                        <span class="history-badge history-badge--danger"><i class="fab fa-cc-visa me-1"></i>{{ $methodLabels['vnpay'] }}</span>
                                    @elseif($payment->payment_method === 'payos')
                                        <span class="history-badge history-badge--sky"><i class="fas fa-qrcode me-1"></i>{{ $methodLabels['payos'] }}</span>
                                    @else
                                        <span class="history-badge history-badge--muted">{{ strtoupper((string) $payment->payment_method) }}</span>
                                    @endif
                                </td>
                                <td class="history-status-cell" data-label="{{ $columns['status'] }}">
                                    @if($payment->status === 'completed')
                                        <span class="history-badge history-badge--success"><i class="fas fa-check me-1"></i>{{ $statusLabels['completed'] }}</span>
                                    @elseif($payment->status === 'refunded')
                                        <span class="history-badge history-badge--muted"><i class="fas fa-rotate-left me-1"></i>{{ $statusLabels['refunded'] ?? __('tuition_history.statuses.refunded') }}</span>
                                    @elseif(in_array($payment->status, ['pending', 'processing'], true))
                                        <span class="history-badge history-badge--warning"><i class="fas fa-clock me-1"></i>{{ $statusLabels[$payment->status] }}</span>
                                    @elseif($payment->status === 'cancelled')
                                        <span class="history-badge history-badge--muted"><i class="fas fa-ban me-1"></i>{{ $statusLabels['cancelled'] }}</span>
                                    @else
                                        <span class="history-badge history-badge--danger"><i class="fas fa-times me-1"></i>{{ $statusLabels['failed'] }}</span>
                                    @endif
                                </td>
                                <td class="history-receipt-cell" data-label="{{ $columns['receipt'] }}">
                                    @if($payment->receipt_count > 0)
                                        <div class="mobile-action-stack history-receipt-actions">
                                            <a href="{{ $payment->receipt_view_url ?? ($payment->status === 'refunded' && $payment->receipt ? route('tuition.receipt', $payment->receipt->id) : route('tuition.receipt.transaction', $payment->transaction_id)) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-print"></i> {{ $copy['print'] }}</a>
                                            <a href="{{ $payment->receipt_pdf_url ?? (($payment->status === 'refunded' && $payment->receipt ? route('tuition.receipt', ['id' => $payment->receipt->id, 'download' => 'pdf']) : route('tuition.receipt.transaction', ['transactionId' => $payment->transaction_id, 'download' => 'pdf']))) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf"></i> {{ $copy['pdf'] }}</a>
                                        </div>
                                    @else
                                        <span class="history-receipt-empty">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-2">{{ $payments->links() }}</div>
    @else
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
            <h4>{{ $copy['empty']['title'] }}</h4>
            <p class="text-muted mb-0">{{ $copy['empty']['description'] }}</p>
            <a href="{{ route('tuition.payment') }}" class="btn btn-primary-custom mt-3"><i class="fas fa-credit-card me-2"></i>{{ $copy['empty']['action'] }}</a>
        </div>
    @endif
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/tuition-history.css') }}?v=1">
@endpush
