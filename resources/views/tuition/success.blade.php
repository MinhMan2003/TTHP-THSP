@extends('layouts.app')

@section('title', 'Xác nhận thanh toán - Trường Thực Hành Sư Phạm')

@php
    $student = optional($payment->studentFee)->student;
    $feeCollection = optional($payment->studentFee)->feeCollection;
    $schoolYear = optional($feeCollection)->schoolYear;
    $feeType = optional($feeCollection)->feeType;
    $payments = $payments ?? collect([$payment]);
    $receipts = $receipts ?? $payments->pluck('receipt')->filter()->unique('id')->values();
    $paymentGroupCount = $paymentGroupCount ?? 1;
    $publicReceiptLinks = $publicReceiptLinks ?? collect();
    $isPublicPaymentReturn = $isPublicPaymentReturn ?? false;
    $groupAmount = (float) $payments->sum('amount');
    $groupRemainingAmount = (float) $payments->sum(fn ($item) => (float) ($item->studentFee?->remaining_amount ?? 0));
    $groupCreatedAt = optional($payments->sortBy('created_at')->first())->created_at ?? $payment->created_at;
    $groupFeeTypes = $payments
        ->map(fn ($item) => $item->studentFee?->feeCollection?->portal_display_name)
        ->filter()
        ->unique()
        ->values();
    $students = $payments
        ->map(fn ($item) => $item->studentFee?->student)
        ->filter()
        ->unique('id')
        ->values();
    $studentNames = $students->pluck('fullname')->filter()->values();
    $studentCodes = $students->pluck('student_code')->filter()->values();
    $classNames = $students->pluck('class_name')->filter()->unique()->values();
    $schoolYears = $payments
        ->map(fn ($item) => $item->studentFee?->feeCollection?->schoolYear?->name)
        ->filter()
        ->unique()
        ->values();
    $studentDisplayName = $studentNames->count() > 1
        ? 'Nhiều học sinh: ' . $studentNames->implode(', ')
        : ($studentNames->first() ?? (optional($student)->fullname ?? 'N/A'));
    $studentDisplayCode = $studentCodes->isNotEmpty()
        ? $studentCodes->implode(', ')
        : (optional($student)->student_code ?? '---');
    $studentDisplayClass = $classNames->isNotEmpty()
        ? $classNames->implode(', ')
        : (optional($student)->class_name ?? '---');
    $studentDisplaySchoolYear = $schoolYears->isNotEmpty()
        ? $schoolYears->implode(', ')
        : (optional($schoolYear)->name ?? '---');
    $receiptLinks = $receipts->map(function ($receiptItem, $index) use ($publicReceiptLinks) {
        $publicLink = $publicReceiptLinks->firstWhere('id', $receiptItem->id);

        return [
            'label' => 'Biên lai ' . ($index + 1),
            'view_url' => $publicLink['view_url'] ?? route('tuition.receipt', $receiptItem->id),
            'pdf_url' => $publicLink['pdf_url'] ?? route('tuition.receipt', ['id' => $receiptItem->id, 'download' => 'pdf']),
        ];
    })->values();
    $primaryReceiptLink = null;
    $historyUrl = $isPublicPaymentReturn
        ? \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'tuition.history.public',
            now()->addMinutes(30),
            array_filter([
                'id' => $payment->id,
                'transaction' => $payment->transaction_id,
            ])
        )
        : route('tuition.history', array_filter([
            'transaction' => $payment->transaction_id,
        ]));

    if ($payment->status === 'completed') {
        if ($isPublicPaymentReturn && filled($payment->transaction_id) && $paymentGroupCount > 1) {
            $primaryReceiptLink = [
                'view_url' => \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'tuition.receipt.transaction.public',
                    now()->addMinutes(30),
                    ['transactionId' => $payment->transaction_id]
                ),
                'pdf_url' => \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'tuition.receipt.transaction.public',
                    now()->addMinutes(30),
                    ['transactionId' => $payment->transaction_id, 'download' => 'pdf']
                ),
            ];
        } elseif (!$isPublicPaymentReturn && filled($payment->transaction_id) && $paymentGroupCount > 1) {
            $primaryReceiptLink = [
                'view_url' => route('tuition.receipt.transaction', $payment->transaction_id),
                'pdf_url' => route('tuition.receipt.transaction', ['transactionId' => $payment->transaction_id, 'download' => 'pdf']),
            ];
        } elseif ($receiptLinks->isNotEmpty()) {
            $primaryReceiptLink = $receiptLinks->first();
        }
    }
@endphp

@section('content')
<section class="payment-result page-wrap section-stack py-3 py-lg-4">
    <section class="result-hero">
        <div class="result-top text-center">
            @if($payment->status === 'completed')
                <div class="result-icon is-success"><i class="fas fa-check"></i></div>
                <h1 class="result-title text-success">Thanh toán học phí thành công</h1>
                <p class="result-subtitle">
                    Giao dịch học phí đã được xác nhận.
                    @if($paymentGroupCount > 1)
                        Hệ thống đã ghi nhận {{ $paymentGroupCount }} khoản thu trong cùng một lần thanh toán.
                    @else
                        Bạn có thể xem biên lai hoặc mở lại lịch sử giao dịch ngay.
                    @endif
                </p>
            @elseif($payment->status === 'pending')
                <div class="result-icon is-pending"><i class="fas fa-clock"></i></div>
                <h1 class="result-title text-warning">Đang chờ xác nhận học phí</h1>
                <p class="result-subtitle">
                    @if($payment->payment_method === 'cash')
                        Vui lòng đến trường để hoàn tất thanh toán học phí bằng tiền mặt.
                    @else
                        Hệ thống đang chờ PayOS hoặc ngân hàng xác nhận giao dịch học phí.
                    @endif
                </p>
            @else
                <div class="result-icon is-failed"><i class="fas fa-times"></i></div>
                <h1 class="result-title text-danger">Thanh toán học phí chưa thành công</h1>
                <p class="result-subtitle">Vui lòng kiểm tra lại giao dịch học phí hoặc thử lại với phương thức khác.</p>
            @endif
        </div>
    </section>

    <section class="mobile-stat-grid result-overview-grid">
        <article class="mobile-stat-card result-overview-card">
            <span class="result-overview-card__label">Đã thanh toán</span>
            <strong class="text-success">{{ number_format($groupAmount, 0, ',', '.') }}đ</strong>
        </article>
        <article class="mobile-stat-card result-overview-card">
            <span class="result-overview-card__label">Còn lại</span>
            <strong class="{{ $groupRemainingAmount > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($groupRemainingAmount, 0, ',', '.') }}đ</strong>
        </article>
        <article class="mobile-stat-card result-overview-card">
            <span class="result-overview-card__label">Biên lai</span>
            <strong>{{ $receiptLinks->count() }}</strong>
        </article>
    </section>

    <div class="result-layout">
        <section class="result-card">
            <div class="result-card__header">
                <h2>Thông tin thanh toán</h2>
                <span class="result-badge result-badge--{{ $payment->status === 'completed' ? 'success' : ($payment->status === 'pending' ? 'pending' : 'failed') }}">
                    {{ $payment->status === 'completed' ? 'Đã xác nhận' : ($payment->status === 'pending' ? 'Chờ xác nhận' : 'Thất bại') }}
                </span>
            </div>

            <div class="result-grid">
                <div class="info-block info-block--compact highlight">
                    <span class="info-label">Số tiền thanh toán</span>
                    <strong class="info-value text-success">{{ number_format($groupAmount, 0, ',', '.') }}đ</strong>
                </div>
                <div class="info-block info-block--compact">
                    <span class="info-label">Số tiền còn lại</span>
                    <strong class="info-value {{ $groupRemainingAmount > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($groupRemainingAmount, 0, ',', '.') }}đ</strong>
                </div>
                <div class="info-block info-block--wide">
                    <span class="info-label">Mã giao dịch</span>
                    <strong class="info-value text-break">{{ $payment->transaction_id }}</strong>
                </div>
                <div class="info-block">
                    <span class="info-label">Ngày tạo</span>
                    <strong class="info-value">{{ \Carbon\Carbon::parse($groupCreatedAt)->format('d/m/Y H:i') }}</strong>
                </div>
                <div class="info-block">
                    <span class="info-label">Học sinh</span>
                    <strong class="info-value">{{ $studentDisplayName }}</strong>
                </div>
                <div class="info-block">
                    <span class="info-label">Người đóng</span>
                    <strong class="info-value">{{ $payment->payer_name }}</strong>
                </div>
                <div class="info-block">
                    <span class="info-label">Mã học sinh</span>
                    <strong class="info-value">{{ $studentDisplayCode }}</strong>
                </div>
                <div class="info-block">
                    <span class="info-label">Lớp</span>
                    <strong class="info-value">{{ $studentDisplayClass }}</strong>
                </div>
                <div class="info-block">
                    <span class="info-label">Năm học</span>
                    <strong class="info-value">{{ $studentDisplaySchoolYear }}</strong>
                </div>
                <div class="info-block info-block--wide">
                    <span class="info-label">Khoản thu</span>
                    <strong class="info-value">{{ $groupFeeTypes->count() > 1 ? $groupFeeTypes->join(', ') : ($groupFeeTypes->first() ?? optional($feeType)->name ?? '---') }}</strong>
                </div>
            </div>
        </section>

        <aside class="result-side-card">
            <div class="result-side-card__head">
                <h2>Thao tác nhanh</h2>
            </div>

            <div class="result-actions">
                @if($primaryReceiptLink)
                    <a href="{{ $primaryReceiptLink['view_url'] }}" class="btn btn-primary-custom result-action-btn">
                        <i class="fas fa-receipt"></i>
                        <span class="result-action-btn__full">Xem biên lai</span>
                        <span class="result-action-btn__short">Biên lai</span>
                    </a>
                    <a href="{{ $primaryReceiptLink['pdf_url'] }}" class="btn btn-dark result-action-btn">
                        <i class="fas fa-file-pdf"></i>
                        <span class="result-action-btn__full">Tải PDF</span>
                        <span class="result-action-btn__short">PDF</span>
                    </a>
                @endif
                @if($payment->status === 'completed')
                    <a href="{{ $historyUrl }}" class="btn btn-outline-custom result-action-btn">
                        <i class="fas fa-clock-rotate-left"></i>
                        <span class="result-action-btn__full">Xem lịch sử giao dịch</span>
                        <span class="result-action-btn__short">Lịch sử</span>
                    </a>
                @endif
                <a href="{{ route('home') }}" class="btn btn-outline-custom result-action-btn">
                    <i class="fas fa-home"></i>
                    <span class="result-action-btn__full">Về trang chủ</span>
                    <span class="result-action-btn__short">Trang chủ</span>
                </a>
            </div>

            @if($receiptLinks->count() > 1)
                <div class="result-receipt-list">
                    @foreach($receiptLinks as $receiptLink)
                        <a href="{{ $receiptLink['view_url'] }}" class="result-receipt-list__item">
                            <strong>{{ $receiptLink['label'] }}</strong>
                            <span>{{ $payment->transaction_id }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/tuition-success.css') }}?v=1">
@endpush
