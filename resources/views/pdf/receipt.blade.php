<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Biên lai thanh toán - {{ $receipt->receipt_number }}</title>
    @include('tuition.partials.document-styles')
</head>
<body class="document-body">
    @include('tuition.partials.receipt-sheet', [
        'receipt' => $receipt,
        'actions' => [],
    ])
</body>
</html>
