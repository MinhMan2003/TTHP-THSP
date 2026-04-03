@php
    $student = $receipt->payment?->studentFee?->student;
    $payment = $receipt->payment;
    $preparedBy = $preparedBy ?? 'Admin trường Trường Thực Hành Sư Phạm';
    $schoolYearLabel = trim((string) ($receipt->school_year ?: ($payment?->studentFee?->feeCollection?->schoolYear?->name ?? '')));
    $birthdateLabel = $student?->birthdate?->format('d/m/Y') ?? 'Chưa cập nhật';
    $paymentDateLabel = $receipt->payment_date ? \Carbon\Carbon::parse($receipt->payment_date)->format('d/m/Y') : now()->format('d/m/Y');
    $paymentMethodLabel = ($payment?->payment_method ?? null) === 'payos' ? 'QR PayOS' : 'Tiền mặt';
    $description = trim((string) $receipt->fee_type_name);
    $descriptionLine = $schoolYearLabel !== ''
        ? $description . ' (Niên học ' . $schoolYearLabel . ')'
        : $description;
    $studentEntries = collect($receipt->getAttribute('student_entries') ?? [])
        ->filter(fn ($entry) => filled($entry['fullname'] ?? null))
        ->values();
    $studentBreakdown = collect($receipt->getAttribute('student_breakdown') ?? [])
        ->filter(fn ($entry) => filled($entry['student_name'] ?? null))
        ->values();
    $isMultiStudentReceipt = $studentEntries->count() > 1;
    $aggregatedItemCount = (int) ($receipt->getAttribute('aggregated_item_count') ?? 0);
    if ($aggregatedItemCount <= 0) {
        $aggregatedItemCount = filled($receipt->original_receipt_numbers ?? null)
            ? collect($receipt->original_receipt_numbers)->count()
            : 1;
    }
    $aggregatedItemCount = max(1, $aggregatedItemCount);
    $baseNoteLines = collect([
        filled($payment?->note ?? null) ? (string) $payment->note : null,
        'Phương thức: ' . $paymentMethodLabel,
        filled($payment?->transaction_id ?? null) ? 'Mã GD: ' . $payment->transaction_id : null,
        !$isMultiStudentReceipt && filled($receipt->original_receipt_numbers ?? null)
            ? 'Biên lai gốc: ' . collect($receipt->original_receipt_numbers)->join(', ')
            : null,
    ])->filter()->values()->all();
    $amountLabel = number_format((float) $receipt->amount, 0, ',', '.');
    $voidWarning = filled($receipt->voided_at)
        ? 'Biên lai này đã bị hoàn tiền và không còn hiệu lực từ '
            . \Carbon\Carbon::parse($receipt->voided_at)->format('d/m/Y H:i')
            . (filled($receipt->void_reason) ? '. Lý do: ' . $receipt->void_reason : '.')
        : null;

    if ($isMultiStudentReceipt) {
        $infoLines = array_merge(
            ['Thanh toán gộp cho ' . $studentEntries->count() . ' học sinh'],
            $studentEntries->map(function (array $entry) {
                $parts = array_filter([
                    $entry['fullname'] ?? null,
                    $entry['student_code'] ?? null,
                    $entry['class_name'] ?? null,
                ]);

                return implode(' - ', $parts);
            })->all()
        );

        $rows = $studentBreakdown->isNotEmpty()
            ? $studentBreakdown->values()->map(function (array $entry, int $index) use ($paymentDateLabel, $paymentMethodLabel) {
                return [
                    'index' => $index + 1,
                    'content_lines' => array_values(array_filter([
                        trim(($entry['student_name'] ?? '---') . ' - ' . ($entry['student_code'] ?? '---'), ' -'),
                        filled($entry['fee_type_name'] ?? null) ? $entry['fee_type_name'] : 'Học phí',
                        filled($entry['school_year'] ?? null) ? 'Niên học: ' . $entry['school_year'] : null,
                    ])),
                    'note_lines' => array_values(array_filter([
                        filled($entry['class_name'] ?? null) ? 'Lớp: ' . $entry['class_name'] : null,
                        filled($entry['birthdate'] ?? null) ? 'Ngày sinh: ' . $entry['birthdate'] : null,
                        'Số khoản: ' . max(1, (int) ($entry['payment_count'] ?? 0)) . ' khoản',
                        'Ngày thu: ' . $paymentDateLabel,
                        'Phương thức: ' . $paymentMethodLabel,
                    ])),
                    'amount_label' => number_format((float) ($entry['amount'] ?? 0), 0, ',', '.'),
                ];
            })->all()
            : [[
                'index' => 1,
                'content_lines' => array_values(array_filter([
                    $descriptionLine !== '' ? $descriptionLine : 'Học phí',
                    'Ngày thu: ' . $paymentDateLabel,
                ])),
                'note_lines' => $baseNoteLines,
                'amount_label' => $amountLabel,
            ]];

        $documentSubtitle = $schoolYearLabel !== ''
            ? 'Thanh toán gộp cho ' . $studentEntries->count() . ' học sinh - Niên học ' . $schoolYearLabel
            : 'Biên lai thanh toán học phí';
    } else {
        $infoLines = [
            'Học sinh: ' . ($receipt->student_name ?: ($student?->fullname ?? '---')),
            'Lớp học: ' . ($receipt->class_name ?: ($student?->class_name ?? '---')) . '    Ngày sinh: ' . $birthdateLabel,
            'Mã học sinh: ' . ($student?->student_code ?? '---'),
        ];

        $rows = [[
            'index' => 1,
            'content_lines' => array_values(array_filter([
                $descriptionLine !== '' ? $descriptionLine : 'Học phí',
                'Ngày thu: ' . $paymentDateLabel,
            ])),
            'note_lines' => $baseNoteLines,
            'amount_label' => $amountLabel,
        ]];

        $documentSubtitle = $schoolYearLabel !== ''
            ? 'Cả năm, Niên học ' . $schoolYearLabel
            : 'Biên lai thanh toán học phí';
    }
@endphp

@include('tuition.partials.payment-sheet', [
    'actions' => $actions ?? [],
    'school' => [
        'name' => 'Trường Thực Hành Sư Phạm',
        'address' => 'Thành phố Trà Vinh',
        'phone' => 'Chưa có thông tin',
    ],
    'documentTitle' => 'GIẤY BÁO THU VÀ THANH TOÁN',
    'documentSubtitle' => $documentSubtitle,
    'headerMeta' => [
        ['label' => 'Số biên lai', 'value' => $receipt->receipt_number ?: '---'],
        ['label' => 'Ngày thanh toán', 'value' => $paymentDateLabel],
        ['label' => 'Mã giao dịch', 'value' => $payment?->transaction_id ?? 'N/A'],
    ],
    'infoLines' => $infoLines,
    'itemCountLabel' => '(Số khoản thu: ' . $aggregatedItemCount . ' khoản)',
    'rows' => $rows,
    'summaryRows' => [
        ['label' => '- Công nợ kỳ này:', 'value' => $amountLabel],
        ['label' => '- Nợ kỳ trước:', 'value' => '0'],
        ['label' => '- Khấu trừ kỳ trước:', 'value' => '0'],
        ['label' => '- Khấu trừ kỳ này:', 'value' => '0'],
        ['label' => '- Tổng cộng:', 'value' => $amountLabel, 'is_total' => true],
    ],
    'amountInWords' => ucfirst(number_to_vietnamese_words((float) $receipt->amount)),
    'warning' => $voidWarning ?: '*Vui lòng nhập đúng số tiền khi thanh toán liên ngân hàng qua QrCode',
    'footer' => 'In: ' . $paymentDateLabel . ' · Người lập: ' . $preparedBy,
])
