<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Phiếu học phí - {{ $student->student_code }}</title>
    @include('tuition.partials.document-styles')
</head>
<body class="document-body">
    @include('tuition.partials.fee-notice-sheet', [
        'student' => $student,
        'items' => $items,
        'summary' => $summary,
        'school' => $school,
        'schoolYearLabel' => $schoolYearLabel,
        'noticeNumber' => $noticeNumber,
        'preparedBy' => $preparedBy,
        'expiresAtLabel' => $expiresAtLabel,
        'generatedAtLabel' => $generatedAtLabel,
        'transactionId' => $transactionId,
        'qrDataUri' => $qrDataUri,
        'amountInWords' => $amountInWords,
        'statusLabel' => ($summary['remaining_amount'] ?? 0) > 0 ? 'Chờ thanh toán' : 'Đã hoàn tất',
        'actions' => [],
    ])
</body>
</html>
