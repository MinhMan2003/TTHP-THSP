<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu đặt hàng #{{ $order->order_code ?? $order->id }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            color: #2c3e50;
        }

        .receipt-wrapper {
            max-width: 720px;
            margin: 30px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.10);
            overflow: hidden;
        }

        .receipt-header {
            background: linear-gradient(135deg, #0BBAF4 0%, #0077b6 100%);
            color: white;
            padding: 36px 40px 28px;
            position: relative;
        }

        .receipt-header .brand-logo {
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 4px;
        }

        .receipt-header .brand-tagline {
            font-size: 0.85rem;
            opacity: 0.85;
        }

        .receipt-header .order-badge {
            position: absolute;
            top: 36px;
            right: 40px;
            text-align: right;
        }

        .receipt-header .order-number {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .receipt-header .order-date {
            font-size: 0.82rem;
            opacity: 0.85;
            margin-top: 2px;
        }

        .receipt-body {
            padding: 32px 40px;
        }

        .section-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6c757d;
            margin-bottom: 10px;
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 24px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            font-size: 0.9rem;
        }

        .info-row .label {
            color: #6c757d;
        }

        .info-row .value {
            font-weight: 600;
            color: #2c3e50;
        }

        .divider {
            border: none;
            border-top: 1px dashed #dee2e6;
            margin: 6px 0;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        .items-table thead th {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #6c757d;
            font-weight: 700;
            border-bottom: 2px solid #dee2e6;
            padding: 10px 12px;
        }

        .items-table tbody td {
            padding: 14px 12px;
            font-size: 0.9rem;
            border-bottom: 1px solid #f1f1f1;
            vertical-align: middle;
        }

        .items-table tbody tr:last-child td {
            border-bottom: none;
        }

        .course-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .total-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            border-radius: 12px;
            padding: 18px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .total-label {
            font-size: 1rem;
            font-weight: 600;
            color: #495057;
        }

        .total-amount {
            font-size: 1.6rem;
            font-weight: 800;
            color: #0077b6;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .status-pending {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
            color: #000;
        }

        .status-cancelled {
            background: linear-gradient(135deg, #dc3545, #e83e8c);
            color: white;
        }

        .receipt-footer {
            background: #f8f9fa;
            padding: 20px 40px;
            text-align: center;
            font-size: 0.82rem;
            color: #6c757d;
            border-top: 1px solid #dee2e6;
        }

        .btn-print {
            background: linear-gradient(135deg, #0BBAF4 0%, #0077b6 100%);
            color: white;
            border: none;
            padding: 10px 28px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .btn-print:hover {
            opacity: 0.9;
            color: white;
        }

        .btn-back {
            background: #fff;
            color: #495057;
            border: 1px solid #dee2e6;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.9rem;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-back:hover {
            background: #f8f9fa;
            color: #2c3e50;
        }

        .btn-pdf {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 10px 28px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .btn-pdf:hover {
            opacity: 0.9;
            color: white;
        }

        .btn-pdf:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .action-bar {
            max-width: 720px;
            margin: 0 auto 16px;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        /* ===== PRINT STYLES ===== */
        @media print {
            body {
                background: white !important;
            }

            .action-bar {
                display: none !important;
            }

            .receipt-wrapper {
                box-shadow: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }

            .receipt-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .total-box {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .status-badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="action-bar">
    <a href="{{ route('orders.history') }}" class="btn-back">
        <i class="fas fa-arrow-left me-1"></i> Quay lại
    </a>
    <button class="btn-print" onclick="window.print()">
        <i class="fas fa-print me-1"></i> In phiếu
    </button>
    <button class="btn-pdf" id="btnExportPdf" onclick="exportPdf()">
        <i class="fas fa-file-pdf me-1"></i> Xuất PDF
    </button>
</div>

<div class="receipt-wrapper">

    {{-- Header --}}
    <div class="receipt-header">
        <div class="brand-logo">
            <i class="fas fa-bolt me-1"></i>DevStark
        </div>
        <div class="brand-tagline">Nền tảng học lập trình trực tuyến</div>

        <div class="order-badge">
            <div class="order-number">#{{ $order->order_code ?? $order->id }}</div>
            <div class="order-date">
                <i class="far fa-calendar-alt me-1"></i>
                {{ $order->created_at->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>

    {{-- Body --}}
    <div class="receipt-body">

        {{-- Thông tin khách hàng --}}
        <div class="section-label">Thông tin khách hàng</div>
        <div class="info-box">
            <div class="info-row">
                <span class="label"><i class="fas fa-user me-2 text-muted"></i>Họ tên</span>
                <span class="value">{{ $order->user->name }}</span>
            </div>
            <hr class="divider">
            <div class="info-row">
                <span class="label"><i class="fas fa-envelope me-2 text-muted"></i>Email</span>
                <span class="value">{{ $order->user->email }}</span>
            </div>
        </div>

        {{-- Thông tin đơn hàng --}}
        <div class="section-label">Thông tin đơn hàng</div>
        <div class="info-box mb-4">
            <div class="info-row">
                <span class="label"><i class="fas fa-hashtag me-2 text-muted"></i>Mã đơn hàng</span>
                <span class="value">#{{ $order->order_code ?? $order->id }}</span>
            </div>
            <hr class="divider">
            <div class="info-row">
                <span class="label"><i class="fas fa-calendar-alt me-2 text-muted"></i>Ngày đặt</span>
                <span class="value">{{ $order->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <hr class="divider">
            <div class="info-row">
                <span class="label"><i class="fas fa-info-circle me-2 text-muted"></i>Trạng thái</span>
                <span>
                    @if(is_paid_order($order->status))
                        <span class="status-badge status-success">
                            <i class="fas fa-check-circle"></i> Thành công
                        </span>
                    @elseif($order->status == 'pending')
                        <span class="status-badge status-pending">
                            <i class="fas fa-clock"></i> Chờ thanh toán
                        </span>
                    @else
                        <span class="status-badge status-cancelled">
                            <i class="fas fa-times-circle"></i> Đã hủy
                        </span>
                    @endif
                </span>
            </div>
        </div>

        {{-- Danh sách khóa học --}}
        <div class="section-label">Danh sách khóa học</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Tên khóa học</th>
                    <th style="text-align: right;">Giá</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems as $i => $item)
                <tr>
                    <td style="color: #6c757d;">{{ $i + 1 }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-graduation-cap text-primary" style="font-size: 1rem;"></i>
                            <span class="course-name">{{ $item->course->title ?? 'Khóa học không tồn tại' }}</span>
                        </div>
                    </td>
                    <td style="text-align: right; font-weight: 600; color: #0077b6;">
                        {{ format_price($item->price ?? 0) }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Tổng tiền --}}
        <div class="total-box">
            <span class="total-label">
                <i class="fas fa-receipt me-2"></i>Tổng thanh toán
            </span>
            <span class="total-amount">
                {{ format_price($order->total_amount) }}
            </span>
        </div>

    </div>

    {{-- Footer --}}
    <div class="receipt-footer">
        <p class="mb-1">
            <i class="fas fa-heart text-danger me-1"></i>
            Cảm ơn bạn đã tin tưởng và học tập tại <strong>DevStark</strong>!
        </p>
        <p class="mb-0">Mọi thắc mắc vui lòng liên hệ: <strong>support@devstark.vn</strong></p>
    </div>
</div>

<script>
    // Auto-trigger PDF export if ?export=pdf in URL
    window.addEventListener('load', function() {
        var params = new URLSearchParams(window.location.search);
        if (params.get('export') === 'pdf') {
            setTimeout(exportPdf, 800);
        }
    });

    function exportPdf() {
        var btn = document.getElementById('btnExportPdf');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Đang tạo PDF...';

        var element = document.querySelector('.receipt-wrapper');
        var filename = 'phieu-don-hang-{{ $order->order_code ?? $order->id }}.pdf';

        var opt = {
            margin:       [10, 10, 10, 10],
            filename:     filename,
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true, logging: false },
            jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };

        html2pdf().set(opt).from(element).save().then(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-file-pdf me-1"></i> Xuất PDF';
        });
    }
</script>

</body>
</html>
