@extends('layouts.app')

@section('title', 'Quét QR PayOS')

@section('content')
@php
    $paymentFeeGroups = $paymentFeeGroups ?? collect();
    $paymentTargetSummary = $paymentTargetSummary ?? (object) [
        'student_count' => $paymentFeeGroups->count(),
        'fee_count' => (int) $paymentFeeGroups->sum('fee_count'),
        'total_due' => (float) $paymentFeeGroups->sum('total_due'),
    ];
    $isMultiStudent = ($paymentTargetSummary->student_count ?? 0) > 1;
@endphp

<div class="py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="text-center mb-4">
                    <h1 class="fw-bold payos-title"><i class="fas fa-qrcode me-2"></i>Quét QR PayOS</h1>
                    <p class="text-muted mb-0">{{ $autoCreateQr ? 'Hệ thống sẽ tạo mã QR thanh toán và theo dõi trạng thái giao dịch tự động.' : 'Phiên thanh toán PayOS đã được xác nhận và sẵn sàng để quét QR.' }}</p>
                </div>

                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4">
                                <div class="checkout-summary mb-4">
                                    <div>
                                        <div class="text-uppercase small fw-semibold text-muted mb-1">{{ $isMultiStudent ? 'Hồ sơ thanh toán' : 'Học sinh' }}</div>
                                        <h4 class="mb-1">{{ $isMultiStudent ? 'Thanh toán gộp cho ' . ($paymentTargetSummary->student_count ?? 1) . ' hồ sơ' : $student->fullname }}</h4>
                                        <div class="text-muted small">{{ $isMultiStudent ? ($paymentTargetSummary->fee_count ?? count($selectedFeeIds)) . ' khoản được gộp trong một giao dịch' : $student->student_code . ' · ' . $student->class_name . ' · Khối ' . $student->grade }}</div>
                                        <div class="text-muted small mt-2">Người đóng: <strong>{{ $payerName }}</strong></div>
                                        @if(!empty($currentOrderCode))
                                            <div class="text-muted small mt-2">Mã giao dịch: <strong>{{ $currentOrderCode }}</strong></div>
                                        @endif
                                    </div>
                                    <span class="badge bg-warning text-dark fs-6">{{ count($selectedFeeIds) }} khoản</span>
                                </div>

                                <div class="checkout-group-list mb-4">
                                    @foreach($paymentFeeGroups as $group)
                                        <section class="checkout-group">
                                            <div class="checkout-group__head">
                                                <div>
                                                    <strong>{{ $group->student->fullname }}</strong>
                                                    <div class="text-muted small">{{ $group->student->student_code }} · {{ $group->student->class_name ?: 'Chưa cập nhật lớp' }}</div>
                                                </div>
                                                <strong class="text-danger">{{ number_format($group->total_due, 0, ',', '.') }}đ</strong>
                                            </div>
                                            @foreach($group->fees as $fee)
                                                <div class="selected-fee-item d-flex justify-content-between align-items-start gap-3">
                                                    <div>
                                                        <div class="fw-semibold">{{ $fee->feeCollection->portal_display_name ?? 'Khoản thu' }}</div>
                                                        <div class="text-muted small">{{ $fee->feeCollection->semester_label ?? 'Cả năm' }} · {{ $fee->feeCollection->schoolYear->name ?? 'Chưa có năm học' }}</div>
                                                    </div>
                                                    <div class="text-danger fw-bold">{{ number_format($fee->display_remaining_amount ?? $fee->remaining_amount, 0, ',', '.') }}đ</div>
                                                </div>
                                            @endforeach
                                        </section>
                                    @endforeach
                                </div>

                                <div class="summary-box">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-muted">Tổng thanh toán</span>
                                        <strong class="fs-4 text-danger">{{ number_format($totalAmount, 0, ',', '.') }}đ</strong>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 mt-4">
                                    <a href="{{ route('tuition.payment', $backParams) }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Quay lại chọn khoản thu</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4 text-center">
                                <div id="qrContainer" class="qr-placeholder mb-3">
                                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                                    <div class="mt-3">{{ $autoCreateQr ? 'Đang tạo mã QR thanh toán...' : 'Đang tải phiên thanh toán...' }}</div>
                                </div>

                                <p class="fw-bold text-danger mb-2" id="payosAmount">{{ number_format($totalAmount, 0, ',', '.') }}đ</p>
                                <div id="paymentStatus" class="mb-3">
                                    <div class="alert alert-warning py-2 mb-0"><i class="fas fa-spinner fa-spin me-1"></i>{{ $autoCreateQr ? 'Đang chờ tạo phiên thanh toán...' : 'Đang chờ người dùng thanh toán...' }}</div>
                                </div>
                                <div id="qrMeta" class="small text-muted mb-3"></div>

                                <div class="d-flex flex-column flex-md-row justify-content-center gap-2">
                                    <button type="button" class="btn btn-primary" id="checkPaymentStatusBtn"><i class="fas fa-sync-alt me-2"></i>Kiểm tra trạng thái</button>
                                    <button type="button" class="btn btn-outline-primary" id="reloadQrBtn"><i class="fas fa-rotate me-2"></i>Tạo lại mã QR</button>
                                </div>

                                <div class="alert alert-light border mt-4 mb-0 text-start small">
                                    <div class="fw-semibold mb-2">Lưu ý</div>
                                    <div>- Mã QR này thanh toán chung cho tất cả khoản đang hiển thị bên trái.</div>
                                    <div>- Sau khi thanh toán thành công, hệ thống sẽ tự chuyển sang màn hình kết quả.</div>
                                    <div>- Nếu ngân hàng đã trừ tiền nhưng trạng thái chưa cập nhật, hãy bấm “Kiểm tra trạng thái”.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/tuition-payos-checkout.css') }}?v=1">
@endpush

@push('scripts')
<script>
    let currentPaymentId = @json($currentPaymentId);
    let currentOrderCode = @json($currentOrderCode);
    let paymentCheckInterval = null;
    let paymentStatusRequestInFlight = false;
    let paymentStatusAbortController = null;
    const selectedFeeIds = @json(array_values($selectedFeeIds));
    const autoCreateQr = @json((bool) $autoCreateQr);
    const initialCheckoutUrl = @json($checkoutUrl);
    const initialQrCode = @json($qrCode);
    const initialQrImageUrl = @json($qrImageUrl);
    const initialExpiresAt = @json($expiresAt);
    const fallbackAmount = @json((float) $totalAmount);
    function formatCurrency(amount) {
        return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount || 0);
    }

    function resolveQrImageSource(checkoutUrl, qrCode, qrImageUrl) {
        if (qrImageUrl && /^(https?:|data:)/.test(qrImageUrl)) return qrImageUrl;
        if (qrCode && /^(https?:|data:)/.test(qrCode)) return qrCode;
        if (qrCode) return 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' + encodeURIComponent(qrCode);
        if (checkoutUrl) return 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' + encodeURIComponent(checkoutUrl);
        return '';
    }

    function renderPaymentSession({ checkoutUrl, qrCode, qrImageUrl, amount, expiresAt }) {
        const qrContainer = document.getElementById('qrContainer');
        const qrMeta = document.getElementById('qrMeta');
        const qrImageSource = resolveQrImageSource(checkoutUrl, qrCode, qrImageUrl);
        if (!qrImageSource) {
            qrContainer.innerHTML = '<div class="alert alert-danger py-3 mb-0"><i class="fas fa-circle-exclamation me-1"></i>Không nhận được dữ liệu QR từ PayOS.</div>';
            qrMeta.textContent = '';
            return;
        }
        qrContainer.innerHTML = `<img src="${qrImageSource}" alt="QR PayOS" class="img-fluid" width="260" height="260" loading="eager" decoding="async" style="max-width: 260px;">${checkoutUrl ? `<div class="mt-3"><a href="${checkoutUrl.replace(/"/g, '&quot;')}" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><i class="fas fa-external-link-alt me-1"></i>Mở trang thanh toán</a></div>` : ''}`;
        document.getElementById('payosAmount').textContent = formatCurrency(amount || fallbackAmount);
        qrMeta.textContent = expiresAt ? `Hiệu lực đến: ${new Date(expiresAt).toLocaleString('vi-VN')}` : '';
    }

    function updateStatus(message, type = 'warning', icon = 'spinner fa-spin') {
        document.getElementById('paymentStatus').innerHTML = `<div class="alert alert-${type} py-2 mb-0"><i class="fas fa-${icon} me-1"></i>${message}</div>`;
    }

    function updateTransactionUrl(orderCode) {
        if (!orderCode) return;
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('transaction', orderCode);
        window.history.replaceState({}, '', nextUrl.toString());
    }

    async function initPayOSPayment() {
        const qrContainer = document.getElementById('qrContainer');
        if (paymentCheckInterval) {
            clearInterval(paymentCheckInterval);
            paymentCheckInterval = null;
        }
        qrContainer.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><div class="mt-3">Đang tạo mã QR thanh toán...</div>';
        if (paymentStatusAbortController) {
            paymentStatusAbortController.abort();
            paymentStatusAbortController = null;
        }
        paymentStatusRequestInFlight = false;
        document.getElementById('qrMeta').textContent = '';
        updateStatus('Đang chờ tạo phiên thanh toán...', 'warning', 'spinner fa-spin');

        try {
            const response = await fetch('{{ route("tuition.payos.create") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ student_fee_ids: selectedFeeIds }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Không thể tạo phiên thanh toán PayOS.');

            currentPaymentId = result.data.payment_id || null;
            currentOrderCode = result.data.order_code || null;
            updateTransactionUrl(currentOrderCode);
            renderPaymentSession({
                checkoutUrl: result.data.checkout_url || null,
                qrCode: result.data.qr_code || null,
                qrImageUrl: result.data.qr_image_url || null,
                amount: result.data.amount || fallbackAmount,
                expiresAt: result.data.expires_at || null,
            });
            updateStatus('Đang chờ người dùng thanh toán...', 'warning', 'spinner fa-spin');
            startPaymentMonitoring();
        } catch (error) {
            qrContainer.innerHTML = `<div class="alert alert-danger py-3 mb-0"><i class="fas fa-circle-exclamation me-1"></i>${error.message}</div>`;
            document.getElementById('qrMeta').textContent = '';
            document.getElementById('paymentStatus').innerHTML = '';
        }
    }

    function startPaymentMonitoring() {
        if (paymentCheckInterval) clearInterval(paymentCheckInterval);
        paymentCheckInterval = setInterval(() => checkPaymentStatus(), 10000);
    }

    async function checkPaymentStatus(options = {}) {
        const force = options.force === true;

        if (!currentPaymentId && !currentOrderCode) return;
        if (paymentStatusRequestInFlight && !force) return;

        if (paymentStatusAbortController) {
            paymentStatusAbortController.abort();
        }

        paymentStatusRequestInFlight = true;
        paymentStatusAbortController = typeof AbortController === 'function'
            ? new AbortController()
            : null;
        try {
            const params = new URLSearchParams();
            if (currentPaymentId) params.append('payment_id', currentPaymentId);
            if (currentOrderCode) params.append('order_code', currentOrderCode);
            const response = await fetch(`{{ route('tuition.payos.status') }}?${params.toString()}`, {
                signal: paymentStatusAbortController?.signal,
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Không thể kiểm tra trạng thái.');
            if (result.data.status === 'completed') {
                updateStatus('Đã thanh toán thành công. Đang chuyển trang...', 'success', 'circle-check');
                if (paymentCheckInterval) clearInterval(paymentCheckInterval);
                const successUrl = result.data.success_url
                    || `{{ route('tuition.payos.return') }}?orderCode=${encodeURIComponent(result.data.order_code || currentOrderCode || '')}`;
                window.location.href = successUrl;
                return;
            }
            updateStatus('Giao dịch chưa hoàn tất. Hệ thống sẽ tiếp tục kiểm tra tự động...', 'warning', 'spinner fa-spin');
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            updateStatus(error.message, 'danger', 'circle-exclamation');
        } finally {
            paymentStatusRequestInFlight = false;
            paymentStatusAbortController = null;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (initialCheckoutUrl || initialQrCode || initialQrImageUrl) {
            renderPaymentSession({
                checkoutUrl: initialCheckoutUrl,
                qrCode: initialQrCode,
                qrImageUrl: initialQrImageUrl,
                amount: fallbackAmount,
                expiresAt: initialExpiresAt,
            });
            updateStatus('Đang chờ người dùng thanh toán...', 'warning', 'spinner fa-spin');
            startPaymentMonitoring();
        } else if (autoCreateQr) {
            initPayOSPayment();
        }
        document.getElementById('reloadQrBtn')?.addEventListener('click', initPayOSPayment);
        document.getElementById('checkPaymentStatusBtn')?.addEventListener('click', () => checkPaymentStatus({ force: true }));
    });
</script>
@endpush
