@extends('layouts.app')

@section('title', 'Thanh toán học phí')

@section('content')
@php
    $paymentFeeGroups = $paymentFeeGroups ?? collect();
    $paymentTargetSummary = $paymentTargetSummary ?? (object) [
        'primary_student' => $student,
        'student_count' => $paymentFeeGroups->count(),
        'fee_count' => (int) $paymentFeeGroups->sum('fee_count'),
        'total_charged' => (float) $paymentFeeGroups->sum('total_charged'),
        'total_paid' => (float) $paymentFeeGroups->sum('total_paid'),
        'total_due' => (float) $paymentFeeGroups->sum('total_due'),
    ];
    $studentLogin = session()->has('portal_student_id') || auth()->user()?->student_id || (auth()->user()?->isParent() ?? false);
    $totalDue = (float) ($paymentTargetSummary->total_due ?? 0);
    $totalCharged = (float) ($paymentTargetSummary->total_charged ?? $studentFees->sum(fn ($fee) => (float) ($fee->display_amount ?? $fee->amount)));
    $totalPaid = (float) ($paymentTargetSummary->total_paid ?? $studentFees->sum(fn ($fee) => (float) ($fee->display_paid_amount ?? $fee->paid_amount)));
    $oldSelectedFeeIds = array_map('strval', array_values(array_filter((array) old('student_fee_ids', request('student_fee_ids', [])))));
    $cashPaymentEnabled = auth('web')->user()?->canAccessAdminPanel() ?? false;
    $selectedMethod = old('payment_method', request('payment_method', $cashPaymentEnabled ? 'cash' : 'payos'));
    $isParentMultiStudentPayment = ($paymentTargetSummary->student_count ?? 0) > 1;
    $isAllChildrenPaymentScope = (auth()->user()?->isParent() ?? false) && request('scope') === 'all-children';
@endphp

<div class="payment-page page-wrap py-4">
    <div class="container">
        <section class="payment-header">
            <h1>Thanh toán học phí</h1>
            <p>{{ $isAllChildrenPaymentScope ? 'Bạn đang xem tất cả các con trong một lần thanh toán. Hãy kiểm tra từng hồ sơ trước khi xác nhận.' : 'Trang này chỉ thanh toán cho hồ sơ đang xem. Nếu muốn gộp nhiều con, hãy quay lại trang tra cứu và bấm nút thanh toán tất cả.' }}</p>
        </section>

        @if(!empty($systemError))
            <div class="alert alert-danger"><strong>Không thể tải dữ liệu học phí.</strong><div class="mt-1">{{ $systemError }}</div></div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Không thể tiếp tục thanh toán.</strong>
                <ul class="mb-0 mt-2 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($lookupInputIncomplete))
            <div class="alert alert-warning">
                <strong>Thiếu thông tin tra cứu.</strong>
                <div class="mt-1">Hãy nhập đồng thời mã học sinh và họ tên để hệ thống xác định đúng hồ sơ cần thanh toán.</div>
            </div>
        @endif

        @include('tuition.partials.parent-student-switcher', [
            'portalParentStudents' => $portalParentStudents ?? collect(),
            'portalParentActiveStudent' => $portalParentActiveStudent ?? null,
            'portalParentAllSelected' => $isAllChildrenPaymentScope,
            'portalParentSwitchRoute' => $isAllChildrenPaymentScope ? 'tuition.payment' : null,
        ])

        @if(!$studentLogin)
            <section class="payment-panel">
                <h2 class="payment-panel__title">Tra cứu hồ sơ</h2>
                <form action="{{ route('tuition.payment') }}" method="GET" class="row g-3">
                    <div class="col-lg-4 col-md-6">
                        <label for="student_id" class="form-label">Mã học sinh <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="student_id" name="student_id" value="{{ request('student_id') }}" required>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <label for="fullname" class="form-label">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="fullname" name="fullname" value="{{ request('fullname') }}" required>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <label for="school_year" class="form-label">Năm học</label>
                        <select class="form-select" id="school_year" name="school_year">
                            <option value="">Tất cả năm học</option>
                            @foreach($schoolYears as $year)
                                <option value="{{ $year->name }}" {{ request('school_year') == $year->name ? 'selected' : '' }}>{{ $year->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search me-2"></i>Tìm học phí</button>
                    </div>
                </form>
            </section>
        @endif

        @if($student && $studentFees->count() > 0)
            <section class="payment-panel">
                <div class="payment-summary">
                    <div>
                        <h2 class="payment-panel__title mb-2">{{ $isParentMultiStudentPayment ? 'Thanh toán cho ' . $paymentTargetSummary->student_count . ' hồ sơ liên kết' : $student->fullname }}</h2>
                        <div class="payment-summary__meta {{ $isParentMultiStudentPayment ? 'payment-summary__meta--stacked' : '' }}">
                            @if($isParentMultiStudentPayment)
                                @foreach($paymentFeeGroups as $group)
                                    <span class="payment-summary__student">
                                        <strong>{{ $group->student->fullname }}</strong>
                                        <small>{{ $group->student->student_code }}</small>
                                    </span>
                                @endforeach
                            @else
                                <span>{{ $student->student_code }}</span>
                                <span>{{ $student->class_name ?: 'Chưa cập nhật lớp' }}</span>
                                <span>Khối {{ $student->grade ?: 'N/A' }}</span>
                                <span>Niên khóa {{ $student->cohort ?: 'Chưa có' }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="payment-summary__due">
                        <span>Còn phải nộp</span>
                        <strong>{{ number_format($totalDue, 0, ',', '.') }}đ</strong>
                    </div>
                </div>

                <div class="payment-overview">
                    <article class="payment-overview__card">
                        <span>{{ $isParentMultiStudentPayment ? 'Hồ sơ' : 'Tổng học phí' }}</span>
                        <strong>{{ $isParentMultiStudentPayment ? $paymentTargetSummary->student_count . ' hồ sơ' : number_format($totalCharged, 0, ',', '.') . 'đ' }}</strong>
                    </article>
                    <article class="payment-overview__card">
                        <span>{{ $isParentMultiStudentPayment ? 'Khoản cần xử lý' : 'Đã ghi nhận' }}</span>
                        <strong>{{ $isParentMultiStudentPayment ? $paymentTargetSummary->fee_count . ' khoản' : number_format($totalPaid, 0, ',', '.') . 'đ' }}</strong>
                    </article>
                    <article class="payment-overview__card is-danger">
                        <span>Còn phải nộp</span>
                        <strong>{{ number_format($totalDue, 0, ',', '.') }}đ</strong>
                    </article>
                </div>

                <form action="{{ route('tuition.review') }}" method="POST" id="paymentForm">
                    @csrf
                    @if(!$studentLogin)
                        @foreach(['student_id', 'fullname', 'school_year'] as $field)
                            @if(request()->filled($field))
                                <input type="hidden" name="{{ $field }}" value="{{ request($field) }}">
                            @endif
                        @endforeach
                    @endif

                    <div class="payment-tools">
                        <div>
                            <h3>Danh sách khoản thu</h3>
                            <p>{{ $isParentMultiStudentPayment ? 'Mỗi khối là một con. Đây là luồng gộp riêng, chỉ dùng khi bạn chọn thanh toán tất cả các con từ trang tra cứu.' : 'Chọn khoản thu muốn thanh toán cho hồ sơ đang xem rồi chuyển sang bước xác nhận.' }}</p>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="toggleAllFeesBtn"><i class="fas fa-list-check me-2"></i>Chọn tất cả</button>
                    </div>

                    <div class="payment-groups">
                        @foreach($paymentFeeGroups as $group)
                            <section class="payment-group" data-group="{{ $group->student->id }}">
                                <div class="payment-group__head">
                                    <div>
                                        <strong>{{ $group->student->fullname }}</strong>
                                        <span>{{ $group->student->student_code }} · {{ $group->student->class_name ?: 'Chưa cập nhật lớp' }} · Khối {{ $group->student->grade ?: 'N/A' }}</span>
                                    </div>
                                    <div class="payment-group__tools">
                                        <small>{{ $group->fee_count }} khoản · {{ number_format($group->total_due, 0, ',', '.') }}đ</small>
                                        @if($paymentFeeGroups->count() > 1)
                                            <button type="button" class="btn btn-outline-primary btn-sm toggle-group-btn" data-group-id="{{ $group->student->id }}">Chọn hồ sơ này</button>
                                        @endif
                                    </div>
                                </div>

                                <div class="payment-group__fees">
                                    @foreach($group->fees as $fee)
                                        @php $remainingAmount = (float) ($fee->display_remaining_amount ?? $fee->remaining_amount); @endphp
                                        <label class="fee-row" for="fee_{{ $fee->id }}">
                                            <input class="form-check-input fee-checkbox" type="checkbox" name="student_fee_ids[]" value="{{ $fee->id }}" id="fee_{{ $fee->id }}" data-amount="{{ $remainingAmount }}" data-group-id="{{ $group->student->id }}" @checked(in_array((string) $fee->id, $oldSelectedFeeIds, true))>
                                            <div class="fee-row__copy">
                                                <strong>{{ $fee->feeCollection->feeType->name ?? ($fee->feeCollection->portal_display_name ?? 'Khoản thu') }}</strong>
                                                <span>{{ $fee->feeCollection->portal_display_name ?? 'Khoản thu' }}</span>
                                                <span>{{ $fee->feeCollection->semester_label ?? 'Cả năm' }} · {{ $fee->feeCollection->schoolYear->name ?? 'Chưa có năm học' }}</span>
                                            </div>
                                            <div class="fee-row__amount">
                                                <small>Tổng {{ number_format($fee->display_amount ?? $fee->amount, 0, ',', '.') }}đ</small>
                                                <strong>{{ number_format($remainingAmount, 0, ',', '.') }}đ</strong>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>

                    <div class="payment-form-grid">
                        <div class="payment-box">
                            <span class="payment-step">Bước 1</span>
                            <h3>Số tiền thanh toán</h3>
                            <div class="payment-counts">
                                <div><span>Khoản đã chọn</span><strong id="selectedFeeCount">0 khoản</strong></div>
                                <div><span>Tạm tính</span><strong id="selectedAmountPreview">0đ</strong></div>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text">Số tiền</span>
                                <input type="number" class="form-control" name="amount" id="paymentAmount" min="1000" step="1000" value="{{ old('amount', request('amount')) }}" required>
                            </div>
                            <small id="amountHint" class="text-muted d-block mt-2">{{ $cashPaymentEnabled ? 'Chọn một khoản để có thể điều chỉnh số tiền khi thanh toán tiền mặt.' : 'Chọn khoản thu, hệ thống sẽ dùng đúng tổng số tiền cần thanh toán qua PayOS.' }}</small>
                        </div>

                        <div class="payment-box">
                            <span class="payment-step">Bước 2</span>
                            <h3>Phương thức thanh toán</h3>
                            <div class="payment-method-list">
                                @if($cashPaymentEnabled)
                                    <label class="payment-method {{ $selectedMethod === 'cash' ? 'is-selected' : '' }}" data-method="cash">
                                        <input type="radio" name="payment_method" value="cash" class="d-none" @checked($selectedMethod === 'cash')>
                                        <strong>Tiền mặt</strong>
                                        <span>Nộp trực tiếp tại trường.</span>
                                    </label>
                                @else
                                    <div class="payment-method is-disabled" aria-disabled="true">
                                        <strong>Tiền mặt</strong>
                                        <span>Chỉ xác nhận khi phụ huynh hoặc học sinh đến trường đóng trực tiếp.</span>
                                        <small class="payment-method__note">Cổng tra cứu chỉ hỗ trợ thanh toán online qua PayOS.</small>
                                    </div>
                                @endif
                                <label class="payment-method {{ $selectedMethod === 'payos' ? 'is-selected' : '' }}" data-method="payos">
                                    <input type="radio" name="payment_method" value="payos" class="d-none" @checked($selectedMethod === 'payos')>
                                    <strong>Quét QR PayOS</strong>
                                    <span>Thanh toán gộp các khoản đã chọn trong một lượt.</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="payment-submit">
                        <div class="payment-submit__summary">
                            <span>Tổng học phí: {{ number_format($totalCharged, 0, ',', '.') }}đ</span>
                            <span>Đã ghi nhận: {{ number_format($totalPaid, 0, ',', '.') }}đ</span>
                            <span class="is-danger">Còn phải nộp: {{ number_format($totalDue, 0, ',', '.') }}đ</span>
                        </div>
                        <button type="submit" class="btn btn-primary" id="payButton" disabled><i class="fas fa-arrow-right me-2"></i>Kiểm tra và xác nhận</button>
                    </div>
                </form>
            </section>
        @elseif($student)
            <div class="payment-state payment-state--success">
                <i class="fas fa-check-circle fa-2x mb-3"></i>
                <h4>Không còn khoản học phí cần thanh toán</h4>
                <p class="mb-0">{{ $isParentMultiStudentPayment ? 'Tất cả hồ sơ trong luồng thanh toán gộp hiện đã được xử lý hoặc đã hoàn tất miễn giảm.' : 'Tất cả khoản thu của học sinh hiện tại đã được xử lý hoặc đã hoàn tất miễn giảm.' }}</p>
            </div>
        @else
            <div class="payment-state payment-state--info">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>Chưa có dữ liệu thanh toán</h4>
                <p class="mb-0">Đăng nhập học sinh hoặc tra cứu hồ sơ trước khi chuyển sang bước thanh toán.</p>
            </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/tuition-payment.css') }}?v=1">
@endpush

@push('scripts')
<script>
    const preselectedFeeIds = @json($oldSelectedFeeIds);
    const selectedMethodInitial = @json($selectedMethod);
    const cashPaymentEnabled = @json($cashPaymentEnabled);
    const getCheckedFees = () => Array.from(document.querySelectorAll('.fee-checkbox:checked'));
    const getSelectedMethod = () => document.querySelector('.payment-method.is-selected input')?.value || (cashPaymentEnabled ? 'cash' : 'payos');
    const getGroupFees = (groupId) => Array.from(document.querySelectorAll(`.fee-checkbox[data-group-id="${groupId}"]`));

    function updateToggleButtons() {
        const allFees = Array.from(document.querySelectorAll('.fee-checkbox'));
        const checkedFees = getCheckedFees();
        const toggleAllBtn = document.getElementById('toggleAllFeesBtn');
        if (toggleAllBtn) {
            toggleAllBtn.innerHTML = allFees.length > 0 && checkedFees.length === allFees.length
                ? '<i class="fas fa-square-minus me-2"></i>Bỏ chọn tất cả'
                : '<i class="fas fa-list-check me-2"></i>Chọn tất cả';
        }
        document.querySelectorAll('.toggle-group-btn').forEach((button) => {
            const fees = getGroupFees(button.dataset.groupId);
            const allChecked = fees.length > 0 && fees.every((fee) => fee.checked);
            button.textContent = allChecked ? 'Bỏ chọn hồ sơ này' : 'Chọn hồ sơ này';
        });
    }

    function syncAmountInput() {
        const checkedFees = getCheckedFees();
        const amountInput = document.getElementById('paymentAmount');
        const amountHint = document.getElementById('amountHint');
        const total = checkedFees.reduce((sum, fee) => sum + Number(fee.dataset.amount || 0), 0);
        const selectedMethod = getSelectedMethod();
        const singleSelection = checkedFees.length === 1;
        document.getElementById('selectedFeeCount').textContent = `${checkedFees.length} khoản`;
        document.getElementById('selectedAmountPreview').textContent = `${Number(total).toLocaleString('vi-VN')}đ`;

        if (!cashPaymentEnabled) {
            amountInput.readOnly = true;
            amountInput.max = total || '';

            if (!checkedFees.length) {
                amountInput.value = '';
                amountHint.textContent = 'Chọn khoản thu, hệ thống sẽ dùng đúng tổng số tiền cần thanh toán qua PayOS.';
                return total;
            }

            amountInput.value = total;
            amountHint.textContent = 'Hệ thống sẽ dùng đúng tổng số tiền của các khoản đang chọn để tạo mã QR PayOS.';

            return total;
        }

        if (!checkedFees.length) {
            amountInput.value = '';
            amountInput.readOnly = false;
            amountInput.max = '';
            amountHint.textContent = 'Chọn một khoản để có thể điều chỉnh số tiền khi thanh toán tiền mặt.';
            return total;
        }

        if (selectedMethod === 'payos' || !singleSelection) {
            amountInput.value = total;
            amountInput.readOnly = true;
            amountInput.max = total;
            amountHint.textContent = selectedMethod === 'payos'
                ? 'PayOS sẽ thanh toán đúng tổng số tiền của các khoản đang chọn.'
                : 'Khi chọn nhiều khoản, hệ thống dùng đúng tổng số tiền cần thanh toán.';
        } else {
            const remaining = Number(checkedFees[0].dataset.amount || 0);
            amountInput.readOnly = false;
            amountInput.max = remaining;
            if (!amountInput.value || Number(amountInput.value) > remaining) amountInput.value = remaining;
            amountHint.textContent = 'Bạn có thể điều chỉnh số tiền khi thanh toán tiền mặt cho một khoản đơn lẻ.';
        }

        return total;
    }

    function updatePaymentState() {
        const payButton = document.getElementById('payButton');
        const amountInput = document.getElementById('paymentAmount');
        const total = syncAmountInput();
        const checkedFees = getCheckedFees();
        const amountValue = Number(amountInput?.value || 0);
        const singleFeeLimit = checkedFees.length === 1 ? Number(checkedFees[0].dataset.amount || 0) : total;
        const selectedMethod = getSelectedMethod();
        updateToggleButtons();
        payButton.disabled = total < 1000 || amountValue < 1000 || (cashPaymentEnabled && selectedMethod === 'cash' && checkedFees.length === 1 && amountValue > singleFeeLimit);
    }

    function selectPaymentMethod(method, userInitiated = false) {
        if (!cashPaymentEnabled && method !== 'payos') {
            return;
        }
        if (userInitiated && getCheckedFees().length === 0) {
            alert('Vui lòng chọn ít nhất một khoản thu trước khi chọn phương thức thanh toán.');
            return;
        }
        document.querySelectorAll('.payment-method').forEach((card) => {
            const active = card.dataset.method === method;
            card.classList.toggle('is-selected', active);
            card.querySelector('input').checked = active;
        });
        updatePaymentState();
    }

    document.addEventListener('DOMContentLoaded', () => {
        preselectedFeeIds.forEach((feeId) => {
            const checkbox = document.querySelector(`.fee-checkbox[value="${feeId}"]`);
            if (checkbox) checkbox.checked = true;
        });
        document.querySelectorAll('.fee-checkbox').forEach((checkbox) => checkbox.addEventListener('change', updatePaymentState));
        document.querySelectorAll('.payment-method:not(.is-disabled)').forEach((card) => card.addEventListener('click', () => selectPaymentMethod(card.dataset.method, true)));
        document.querySelectorAll('.toggle-group-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const groupFees = getGroupFees(button.dataset.groupId);
                const allChecked = groupFees.length > 0 && groupFees.every((fee) => fee.checked);
                groupFees.forEach((fee) => fee.checked = !allChecked);
                updatePaymentState();
            });
        });
        document.getElementById('toggleAllFeesBtn')?.addEventListener('click', () => {
            const allFees = Array.from(document.querySelectorAll('.fee-checkbox'));
            const allChecked = allFees.length > 0 && allFees.every((fee) => fee.checked);
            allFees.forEach((fee) => fee.checked = !allChecked);
            updatePaymentState();
        });
        document.getElementById('paymentAmount')?.addEventListener('input', updatePaymentState);
        if (document.querySelector('.payment-method')) selectPaymentMethod(selectedMethodInitial);
    });
</script>
@endpush
