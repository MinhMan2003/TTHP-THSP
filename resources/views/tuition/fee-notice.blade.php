<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu học phí - {{ $student->student_code }}</title>
    @include('tuition.partials.document-styles')
</head>
<body class="document-body">
    @php
        $feeNoticeActions = array_values(array_filter([
            !empty($paymentEntryUrl ?? null)
                ? [
                    'label' => 'Mở PayOS',
                    'href' => $paymentEntryUrl,
                    'target' => '_blank',
                    'rel' => 'noopener',
                ]
                : null,
            !empty($pdfDownloadUrl ?? null)
                ? [
                    'label' => 'Tải PDF',
                    'href' => $pdfDownloadUrl,
                    'variant' => 'secondary',
                ]
                : null,
            auth()->user()?->canAccessAdminPanel() && !request()->routeIs('tuition.student-fees.notice.public')
                ? [
                    'label' => 'Làm mới QR',
                    'href' => route('admin.tuition.student-fees.notice', ['id' => $studentFee->id, 'refresh_qr' => 1]),
                    'variant' => 'secondary',
                ]
                : null,
            [
                'label' => 'In / Lưu PDF',
                'type' => 'button',
                'onclick' => 'window.print()',
                'variant' => 'secondary',
            ],
        ]));
    @endphp

    @include('tuition.partials.fee-notice-sheet', [
        'student' => $student,
        'studentFees' => $studentFees,
        'summary' => $summary,
        'noticeNumber' => $noticeNumber,
        'preparedBy' => $preparedBy,
        'statusLabel' => $statusLabel,
        'expiresAt' => $expiresAt,
        'transactionId' => $transactionId,
        'generatedAtLabel' => now()->format('d/m/Y H:i'),
        'qrImageUrl' => $qrImageUrl,
        'actions' => $feeNoticeActions,
    ])
</body>
</html>
