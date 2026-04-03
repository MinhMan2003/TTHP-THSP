@extends('layouts.app')

@section('title', 'Xác nhận thanh toán học phí')

@section('content')
@php
    $student = $review['student'];
    $studentGroups = collect($review['student_groups'] ?? []);
    $summary = $review['payment_target_summary'] ?? (object) [
        'student_count' => $studentGroups->count(),
        'fee_count' => $studentGroups->sum('fee_count'),
        'total_due' => $studentGroups->sum('total_due'),
    ];
    $confirmButtonLabel = $review['payment_method'] === 'payos' ? 'Xác nhận và mở QR PayOS' : 'Xác nhận yêu cầu thanh toán';
    $selectedFeeCount = count($review['selected_fee_ids']);
    $isMultiStudent = ($review['student_count'] ?? $summary->student_count ?? 0) > 1;
@endphp

<div class="payment-confirm-page page-wrap py-4">
    <div class="container">
        <section class="confirm-hero">
            <div>
                <span class="confirm-eyebrow">Xác nhận giao dịch</span>
                <h1>Xác nhận thanh toán học phí</h1>
                <p>{{ $isMultiStudent ? 'Bạn đang thanh toán gộp cho nhiều hồ sơ liên kết. Kiểm tra lại từng con trước khi xác nhận.' : 'Kiểm tra lại thông tin giao dịch trước khi hệ thống ghi nhận và tạo phiên thanh toán.' }}</p>
            </div>
            <div class="confirm-expire">
                <span>Hết hạn xác nhận</span>
                <strong>{{ optional($review['expires_at'])->format('H:i d/m/Y') }}</strong>
            </div>
        </section>

        <div class="confirm-stats">
            <article><span>Hồ sơ</span><strong>{{ $summary->student_count ?? 1 }}</strong></article>
            <article><span>Khoản đã chọn</span><strong>{{ $selectedFeeCount }}</strong></article>
            <article><span>Phương thức</span><strong>{{ $review['payment_method_label'] }}</strong></article>
            <article><span>Số tiền</span><strong>{{ number_format($review['requested_amount'], 0, ',', '.') }}đ</strong></article>
        </div>

        <div class="confirm-layout">
            <section class="confirm-card">
                <div class="confirm-card__head">
                    <h2>Khoản học phí đã chọn</h2>
                    <span>{{ $selectedFeeCount }} khoản</span>
                </div>

                <div class="confirm-payer">
                    <div>
                        <strong>{{ $review['payer_name'] }}</strong>
                        <span>{{ $isMultiStudent ? 'Phụ huynh đang thanh toán cho ' . ($summary->student_count ?? 1) . ' hồ sơ' : $student->student_code . ' · ' . ($student->class_name ?: 'Chưa cập nhật lớp') }}</span>
                    </div>
                    <strong class="confirm-payer__amount">{{ number_format($review['requested_amount'], 0, ',', '.') }}đ</strong>
                </div>

                <div class="confirm-group-list">
                    @foreach($studentGroups as $group)
                        <article class="confirm-group">
                            <div class="confirm-group__head">
                                <div>
                                    <strong>{{ $group->student->fullname }}</strong>
                                    <span>{{ $group->student->student_code }} · {{ $group->student->class_name ?: 'Chưa cập nhật lớp' }} · Khối {{ $group->student->grade ?: 'N/A' }}</span>
                                </div>
                                <strong>{{ number_format($group->total_due, 0, ',', '.') }}đ</strong>
                            </div>
                            <div class="confirm-fee-list">
                                @foreach($group->fees as $fee)
                                    <div class="confirm-fee-item">
                                        <div>
                                            <strong>{{ $fee->feeCollection->portal_display_name ?? 'Khoản thu' }}</strong>
                                            <span>{{ $fee->feeCollection->semester_label ?? 'Cả năm' }} · {{ $fee->feeCollection->schoolYear->name ?? 'Chưa có năm học' }}</span>
                                        </div>
                                        <strong>{{ number_format($fee->display_remaining_amount ?? $fee->remaining_amount, 0, ',', '.') }}đ</strong>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <aside class="confirm-card confirm-card--side">
                <div class="confirm-card__head">
                    <h2>Tóm tắt giao dịch</h2>
                    <span>{{ $review['payment_method_label'] }}</span>
                </div>

                <div class="confirm-summary">
                    <div><span>Hồ sơ</span><strong>{{ $summary->student_count ?? 1 }}</strong></div>
                    <div><span>Tổng còn phải nộp</span><strong>{{ number_format($review['total_remaining'], 0, ',', '.') }}đ</strong></div>
                    <div class="is-highlight"><span>Số tiền sẽ ghi nhận</span><strong>{{ number_format($review['requested_amount'], 0, ',', '.') }}đ</strong></div>
                </div>

                @if($review['payment_method'] === 'payos')
                    <div class="alert alert-info border-0 mt-3 mb-0">Hệ thống sẽ tạo một phiên PayOS chung cho tất cả khoản đã chọn.</div>
                @elseif($review['is_partial_cash'])
                    <div class="alert alert-warning border-0 mt-3 mb-0">Bạn đang tạo yêu cầu tiền mặt một phần cho đúng 1 khoản học phí.</div>
                @else
                    <div class="alert alert-secondary border-0 mt-3 mb-0">Yêu cầu tiền mặt sẽ được lưu ở trạng thái chờ xử lý để kế toán đối soát sau.</div>
                @endif

                <div class="confirm-actions">
                    <a href="{{ route('tuition.payment', $review['back_params']) }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Quay lại chỉnh sửa</a>
                    <form action="{{ route('tuition.process') }}" method="POST">
                        @csrf
                        <input type="hidden" name="review_token" value="{{ $reviewToken }}">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-check me-2"></i>{{ $confirmButtonLabel }}</button>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/tuition-payment-confirm.css') }}?v=1">
@endpush
