@php
    $preparedBy = $preparedBy ?? 'Admin trường Trường Thực Hành Sư Phạm';
    $schoolYearText = trim((string) ($schoolYearLabel ?? ''));
    $birthdateLabel = $student?->birthdate?->format('d/m/Y') ?? 'Chưa cập nhật';
    $generatedLabel = $generatedAtLabel ?? now()->format('d/m/Y H:i');
    $expiresLabel = $expiresAtLabel ?? (filled($expiresAt ?? null) ? \Carbon\Carbon::parse($expiresAt)->format('d/m/Y H:i') : null);
    $qrImage = $qrDataUri ?? $qrImageUrl ?? null;
    $remainingAmount = (float) ($summary['remaining_amount'] ?? 0);
    $amountWordsLabel = $amountInWords ?? ucfirst(number_to_vietnamese_words((int) round($remainingAmount)));
    $documentSubtitle = collect(array_filter([
        $schoolYearText !== '' ? $schoolYearText : null,
        filled($noticeNumber ?? null) ? 'Mã phiếu ' . $noticeNumber : null,
    ]))->join(' - ');

    $normalizedItems = isset($items)
        ? collect($items)->values()
        : collect($studentFees ?? [])->values()->map(function ($fee, int $index) {
            $status = match (($fee->display_status ?? $fee->status)) {
                'paid' => 'paid',
                'partial' => 'partial',
                default => 'unpaid',
            };

            return [
                'index' => $index + 1,
                'name' => (string) ($fee->feeCollection?->portal_display_name ?? 'Học phí'),
                'school_year' => (string) ($fee->feeCollection?->schoolYear?->name ?? ''),
                'semester' => (string) ($fee->feeCollection?->semester_label ?? 'Cả năm'),
                'due_date' => $fee->feeCollection?->due_date?->format('d/m/Y'),
                'status' => $status,
                'amount' => (float) ($fee->display_amount ?? $fee->amount),
                'remaining_amount' => (float) ($fee->display_remaining_amount ?? $fee->remaining_amount),
            ];
        });

    $paidCount = (int) $normalizedItems->where('status', 'paid')->count();
    $partialCount = (int) $normalizedItems->where('status', 'partial')->count();
    $statusLabel = $statusLabel ?? match (true) {
        $remainingAmount <= 0 => 'Đã hoàn tất',
        $partialCount > 0 || $paidCount > 0 => 'Đang đối soát',
        default => 'Chờ thanh toán',
    };

    $rows = $normalizedItems->map(function ($item, int $index) {
        $statusText = match ($item['status'] ?? 'unpaid') {
            'paid' => 'Đã đóng',
            'partial' => 'Còn thiếu',
            default => 'Chưa đóng',
        };

        $detailText = collect([
            $item['school_year'] ?? null,
            $item['semester'] ?? null,
        ])->filter()->join(' - ');

        $contentLines = array_values(array_filter([
            trim((string) ($item['name'] ?? 'Học phí') . ($detailText !== '' ? ' (' . $detailText . ')' : '')),
        ]));

        $noteParts = array_values(array_filter([
            $statusText,
            filled($item['due_date'] ?? null) ? 'Hạn ' . $item['due_date'] : null,
            (float) ($item['remaining_amount'] ?? 0) > 0
                ? 'Còn ' . number_format((float) $item['remaining_amount'], 0, ',', '.')
                : null,
        ]));

        return [
            'index' => $item['index'] ?? ($index + 1),
            'content_lines' => $contentLines,
            'note_lines' => $noteParts !== [] ? [implode(' | ', $noteParts)] : [],
            'amount_label' => number_format((float) ($item['amount'] ?? 0), 0, ',', '.') . 'đ',
        ];
    })->all();

    $qrCard = null;
    if ($remainingAmount <= 0) {
        $qrCard = [
            'state' => 'success',
            'title' => 'Đã hoàn tất',
            'lines' => [
                'Học sinh đã thanh toán đủ các khoản cần thu.',
                'Phiếu này dùng để đối chiếu khi cần.',
            ],
        ];
    } elseif (filled($qrImage)) {
        $qrCard = [
            'image' => $qrImage,
            'alt' => 'QR thanh toán học phí',
            'lines' => array_values(array_filter([
                'Quét QR để thanh toán phần còn nợ',
                'Số tiền cần thanh toán: ' . number_format($remainingAmount, 0, ',', '.') . 'đ',
                filled($transactionId ?? null) ? 'Mã thanh toán: ' . $transactionId : null,
                $expiresLabel ? 'Hiệu lực đến ' . $expiresLabel : null,
            ])),
        ];
    } else {
        $qrCard = [
            'state' => 'warning',
            'title' => 'Chưa có QR',
            'lines' => [
                'Hệ thống chưa lấy được liên kết thanh toán.',
                'Vui lòng làm mới phiếu hoặc kiểm tra lại PayOS.',
            ],
        ];
    }
@endphp

@include('tuition.partials.payment-sheet', [
    'actions' => $actions ?? [],
    'school' => $school ?? [
        'name' => 'Trường Thực Hành Sư Phạm',
        'address' => 'Thành phố Trà Vinh',
        'phone' => 'Chưa cập nhật',
    ],
    'layoutVariant' => 'compact',
    'qrPosition' => 'aside',
    'documentTitle' => 'BẢNG KÊ HỌC PHÍ TỔNG HỢP',
    'documentSubtitle' => $documentSubtitle,
    'headerMeta' => [],
    'qrCard' => $qrCard,
    'infoLines' => [
        'Học sinh: ' . ($student->fullname ?? '---'),
        'Mã học sinh: ' . ($student->student_code ?? '---'),
        'Lớp: ' . ($student->class_name ?: '---'),
        'Tổng số khoản: ' . max(count($rows), 1) . ' khoản',
        'Người lập: ' . $preparedBy,
    ],
    'itemCountLabel' => null,
    'rows' => $rows,
    'summaryRows' => [
        ['label' => '- Công nợ kỳ này:', 'value' => number_format($remainingAmount, 0, ',', '.')],
        ['label' => '- Nợ kỳ trước:', 'value' => '0'],
        ['label' => '- Khấu trừ kỳ trước:', 'value' => '0'],
        ['label' => '- Khấu trừ kỳ này:', 'value' => '0'],
        ['label' => '- Tổng cộng:', 'value' => number_format($remainingAmount, 0, ',', '.'), 'is_total' => true],
    ],
    'amountInWords' => $amountWordsLabel,
    'warning' => '*Vui lòng nhập đúng số tiền khi thanh toán liên ngân hàng qua QrCode',
    'footer' => 'In: ' . $generatedLabel . ' · Người lập: ' . $preparedBy,
])
