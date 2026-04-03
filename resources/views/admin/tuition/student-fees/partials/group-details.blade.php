@php
    $currentUser = auth()->user();
    $canRecordPayments = $currentUser?->canRecordPayments() ?? false;
    $canSendFeeNotices = $currentUser?->canSendFeeNotices() ?? false;
    $canUpdateStudentFees = $currentUser?->canUpdateStudentFees() ?? false;
    $canAdjustStudentFees = $currentUser?->canAdjustStudentFees() ?? false;
    $canTransferStudentFeeCredits = $currentUser?->canTransferStudentFeeCredits() ?? false;
@endphp

<div class="student-fees-group-panel">
    <div class="student-fees-group-summary">
        <div><strong>{{ $summary['fee_count'] ?? 0 }}</strong> khoản thu khớp bộ lọc</div>
        <div><strong>{{ number_format((float) ($summary['total_amount'] ?? 0), 0, ',', '.') }}đ</strong> tổng phải thu</div>
        <div><strong>{{ number_format((float) ($summary['remaining_amount'] ?? 0), 0, ',', '.') }}đ</strong> còn lại</div>
    </div>

    @if($studentFees->isEmpty())
        <div class="px-4 py-4 text-muted">Không còn khoản thu nào khớp bộ lọc hiện tại.</div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0 student-fees-nested-table">
                <thead>
                    <tr>
                        <th>Khoản thu</th>
                        <th>Năm học</th>
                        <th>Hạn nộp</th>
                        <th>Số tiền</th>
                        <th>Đã đóng</th>
                        <th>Còn lại</th>
                        <th>Trạng thái</th>
                        <th>Giao dịch cuối</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($studentFees as $studentFee)
                        @php
                            $feeCollection = $studentFee->feeCollection;
                            $feeType = $feeCollection?->feeType;
                            $schoolYear = $feeCollection?->schoolYear;
                            $latestAdjustment = $studentFee->latestAdjustment;
                            $latestPayment = $studentFee->latestPayment;
                            $remainingAmount = (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount);
                            $availableCredit = (float) ($studentFee->display_paid_amount ?? $studentFee->paid_amount);
                            $transferCount = (int) ($studentFee->incoming_credit_transfers_count ?? 0) + (int) ($studentFee->outgoing_credit_transfers_count ?? 0);
                            $transferTargets = collect($studentFees)
                                ->filter(function ($targetFee) use ($studentFee) {
                                    return (int) $targetFee->id !== (int) $studentFee->id
                                        && (float) ($targetFee->display_remaining_amount ?? $targetFee->remaining_amount) >= 1000;
                                })
                                ->sortBy(fn ($targetFee) => implode('|', [
                                    $targetFee->feeCollection?->schoolYear?->name ?? '',
                                    $targetFee->feeCollection?->feeType?->name ?? '',
                                    $targetFee->id,
                                ]))
                                ->values();
                            $transferOptions = $transferTargets
                                ->map(function ($targetFee) {
                                    return [
                                        'id' => $targetFee->id,
                                        'label' => ($targetFee->feeCollection?->feeType?->name ?: ('Khoản #' . $targetFee->id))
                                            . ' - '
                                            . ($targetFee->feeCollection?->schoolYear?->name ?: 'Không rõ năm học')
                                            . ' - còn '
                                            . number_format((float) ($targetFee->display_remaining_amount ?? $targetFee->remaining_amount), 0, ',', '.')
                                            . 'đ',
                                    ];
                                })
                                ->values();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $feeType?->name ?: 'N/A' }}</div>
                                <div class="small student-fees-meta">{{ $feeCollection?->name ?: ('Đợt thu #' . $studentFee->fee_collection_id) }}</div>
                            </td>
                            <td>{{ $schoolYear?->name ?: '-' }}</td>
                            <td>{{ $feeCollection?->due_date?->format('d/m/Y') ?: '-' }}</td>
                            <td class="fw-semibold student-fees-amount">
                                <div>{{ number_format((float) ($studentFee->display_amount ?? $studentFee->amount), 0, ',', '.') }}đ</div>
                                @if($latestAdjustment)
                                    <div class="small student-fees-meta mt-1">
                                        {{ $latestAdjustment->adjustment_type === 'discount' ? 'Giảm' : 'Tăng' }}
                                        {{ number_format((float) $latestAdjustment->amount, 0, ',', '.') }}đ
                                        · {{ $latestAdjustment->applied_at?->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-success">{{ number_format((float) ($studentFee->display_paid_amount ?? $studentFee->paid_amount), 0, ',', '.') }}đ</td>
                            <td class="{{ $remainingAmount > 0 ? 'text-danger fw-semibold' : 'text-success fw-semibold' }}">
                                {{ number_format($remainingAmount, 0, ',', '.') }}đ
                            </td>
                            <td>
                                @if(($studentFee->display_status ?? $studentFee->status) === 'paid')
                                    <span class="badge student-fees-status-badge student-fees-status-badge--paid">Đã hoàn tất</span>
                                @elseif(($studentFee->display_status ?? $studentFee->status) === 'partial')
                                    <span class="badge student-fees-status-badge student-fees-status-badge--partial">Đóng một phần</span>
                                @else
                                    <span class="badge student-fees-status-badge student-fees-status-badge--unpaid">Chưa đóng</span>
                                @endif
                            </td>
                            <td>
                                @if($latestPayment)
                                    <div class="fw-semibold">{{ $latestPayment->transaction_id ?: ('PAY-' . $latestPayment->id) }}</div>
                                    <div class="small student-fees-meta">
                                        {{ $latestPayment->payment_method ?: '-' }}
                                        · {{ ($latestPayment->paid_at ?: $latestPayment->created_at)?->format('d/m/Y H:i') ?: '-' }}
                                    </div>
                                    @if($latestPayment->receipt)
                                        <div class="small">
                                            <a href="{{ route('admin.tuition.receipts.show', $latestPayment->receipt->id) }}" class="text-decoration-none student-fees-receipt-link">
                                                {{ $latestPayment->receipt->receipt_number }}
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <span class="student-fees-meta">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-2 justify-content-end student-fees-actions">
                                    <a href="{{ route('admin.tuition.student-fees.notice', $studentFee->id) }}" class="btn btn-sm btn-outline-primary student-fees-action-btn" target="_blank" title="Xem phiếu học phí">
                                        <i class="fas fa-file-lines"></i>
                                    </a>
                                    @if($canRecordPayments && $remainingAmount > 0)
                                        <button type="button" class="btn btn-sm btn-outline-success student-fees-action-btn js-open-student-fee-payment" data-bs-toggle="modal" data-bs-target="#studentFeePaymentModal" data-student-fee-id="{{ $studentFee->id }}" data-student-label="{{ ($student?->fullname ?: '-') . ' - ' . ($student?->student_code ?: '-') }}" data-fee-type-name="{{ $feeType?->name ?: '-' }}" data-remaining-amount="{{ $remainingAmount }}" title="Ghi nhận thu tiền">
                                            <i class="fas fa-money-bill-wave"></i>
                                        </button>
                                    @endif
                                    @if($canSendFeeNotices)
                                        <button type="button" class="btn btn-sm btn-outline-info student-fees-action-btn js-open-student-fee-email" data-bs-toggle="modal" data-bs-target="#studentFeeEmailModal" data-student-label="{{ ($student?->fullname ?: '-') . ' - ' . ($student?->student_code ?: '-') }}" data-recipient-email="{{ $student?->parent_email ?: ($student?->email ?: '') }}" data-action="{{ route('admin.tuition.student-fees.send-email', $studentFee->id) }}" title="Gửi email">
                                            <i class="fas fa-envelope"></i>
                                        </button>
                                    @endif
                                    @if($canUpdateStudentFees)
                                        <button type="button" class="btn btn-sm btn-outline-secondary student-fees-action-btn js-open-student-fee-edit" data-bs-toggle="modal" data-bs-target="#studentFeeEditModal" data-action="{{ route('admin.tuition.student-fees.update', $studentFee->id) }}" data-amount="{{ (float) $studentFee->amount }}" data-paid-amount="{{ (float) $studentFee->paid_amount }}" data-status-label="@if($studentFee->status === 'paid') Đã hoàn tất @elseif($studentFee->status === 'partial') Đóng một phần @else Chưa đóng @endif" title="Chỉnh sửa">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                    @endif
                                    @if($canAdjustStudentFees)
                                        <button type="button" class="btn btn-sm btn-outline-warning student-fees-action-btn js-open-student-fee-adjustment" data-bs-toggle="modal" data-bs-target="#studentFeeAdjustmentModal" data-action="{{ route('admin.tuition.student-fees.adjustments.store', $studentFee->id) }}" data-student-label="{{ ($student?->fullname ?: '-') . ' - ' . ($student?->student_code ?: '-') }}" data-fee-type-name="{{ $feeType?->name ?: '-' }}" data-current-amount="{{ (float) $studentFee->amount }}" data-paid-amount="{{ (float) $studentFee->paid_amount }}" data-remaining-amount="{{ $remainingAmount }}" data-latest-adjustment-note="@if($latestAdjustment){{ ($latestAdjustment->adjustment_type === 'discount' ? 'giảm' : 'tăng') . ' ' . number_format((float) $latestAdjustment->amount, 0, ',', '.') . 'đ' . ($latestAdjustment->note ? ' · ' . $latestAdjustment->note : '') }}@endif" title="Điều chỉnh">
                                            <i class="fas fa-sliders"></i>
                                        </button>
                                    @endif
                                    @if($canTransferStudentFeeCredits && $availableCredit >= 1000 && $transferTargets->isNotEmpty())
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-dark student-fees-action-btn js-open-student-fee-credit-transfer"
                                            data-bs-toggle="modal"
                                            data-bs-target="#studentFeeCreditTransferModal"
                                            data-action="{{ route('admin.tuition.student-fees.credit-transfers.store', $studentFee->id) }}"
                                            data-student-label="{{ ($student?->fullname ?: '-') . ' - ' . ($student?->student_code ?: '-') }}"
                                            data-source-label="{{ ($feeType?->name ?: '-') . ' - ' . ($schoolYear?->name ?: 'Không rõ năm học') }}"
                                            data-available-credit="{{ $availableCredit }}"
                                            data-remaining-amount="{{ $remainingAmount }}"
                                            data-transfer-options='@json($transferOptions)'
                                            title="Chuyển số đã thu"
                                        >
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                    @endif
                                    @if($canUpdateStudentFees)
                                        @if($studentFee->payments_count > 0 || $transferCount > 0)
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger student-fees-action-btn"
                                                title="Không thể xóa khoản học phí đã có giao dịch hoặc lịch sử bù trừ"
                                                disabled
                                            >
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        @else
                                            <form action="{{ route('admin.tuition.student-fees.destroy', $studentFee->id) }}" method="POST" onsubmit="return confirm('Xóa record học phí này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger student-fees-action-btn" title="Xóa">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
