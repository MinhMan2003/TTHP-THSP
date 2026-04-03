<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biên lai thanh toán - {{ $receipt->receipt_number }}</title>
    @include('tuition.partials.document-styles')
</head>
<body class="document-body">
    @include('tuition.partials.receipt-sheet', [
        'receipt' => $receipt,
        'actions' => array_values(array_filter([
            !empty($pdfDownloadUrl ?? null)
                ? [
                    'label' => 'Tải PDF',
                    'href' => $pdfDownloadUrl,
                    'variant' => 'secondary',
                ]
                : null,
            [
                'label' => 'In biên lai',
                'type' => 'button',
                'onclick' => 'window.print()',
            ],
        ])),
    ])
</body>
</html>
