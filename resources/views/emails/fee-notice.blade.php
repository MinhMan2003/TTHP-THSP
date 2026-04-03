<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $copy['subject'] ?? 'Bảng kê học phí' }}</title>
    <style>
        @media only screen and (max-width: 640px) {
            .mail-shell {
                padding: 14px !important;
            }

            .mail-card {
                padding: 20px !important;
            }

            .stack-column,
            .stack-column-cell {
                display: block !important;
                width: 100% !important;
            }

            .stack-column-cell {
                padding-right: 0 !important;
                padding-left: 0 !important;
            }

            .fee-table th,
            .fee-table td {
                padding: 10px 8px !important;
                font-size: 12px !important;
            }

            .qr-image {
                width: 180px !important;
            }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#eef4fb;color:#0f172a;font-family:Arial,sans-serif;">
    @php
        $noticeMeta = $noticeMeta ?? [];
        $copy = $copy ?? [];
        $feeItems = collect($feeItems ?? [])->values();
        $checkoutUrl = $noticeMeta['checkout_url'] ?? null;
        $qrCode = $noticeMeta['qr_code'] ?? null;
        $qrImageUrl = $noticeMeta['qr_image_url'] ?? null;
        $expiresAtLabel = $noticeMeta['expires_at_label'] ?? null;
        $noticeNumber = $noticeMeta['notice_number'] ?? null;
        $transactionId = $noticeMeta['transaction_id'] ?? null;
        $payerName = $noticeMeta['payer_name'] ?? null;
        $payerRole = $noticeMeta['payer_role'] ?? null;
        $transferContent = trim((string) ($noticeMeta['transfer_content'] ?? ''));
        $displayQrImageUrl = $qrImageUrl ?: (filled($qrCode) ? ('https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . urlencode((string) $qrCode)) : null);
        $canShowQr = $remainingAmount > 0 && (filled($displayQrImageUrl) || filled($checkoutUrl) || $transferContent !== '');
        $signatureLines = collect($copy['signature_lines'] ?? [])->filter()->values();
        $schoolName = config('app.name', 'Trường Thực Hành Sư Phạm');
        $paidAmount = max(0, $totalAmount - $remainingAmount);
        $outstandingCount = (int) $feeItems->filter(fn (array $item) => (float) ($item['remaining_amount'] ?? 0) > 0)->count();
        $statusLabel = $remainingAmount <= 0
            ? 'Đã hoàn tất'
            : ($paidAmount > 0 ? 'Đang theo dõi công nợ' : 'Cần thanh toán');
        $statusBackground = $remainingAmount <= 0 ? '#dcfce7' : ($paidAmount > 0 ? '#e0f2fe' : '#fee2e2');
        $statusColor = $remainingAmount <= 0 ? '#166534' : ($paidAmount > 0 ? '#075985' : '#b91c1c');
    @endphp

    <div class="mail-shell" style="max-width:760px;margin:0 auto;padding:24px;">
        <div class="mail-card" style="background:#ffffff;border:1px solid #dbe7f3;border-radius:24px;padding:28px;box-shadow:0 24px 60px rgba(15,23,42,0.08);">
            <div style="padding:22px 24px;border-radius:20px;background:linear-gradient(135deg,#173b68 0%,#2f6fcd 100%);color:#ffffff;">
                <div style="font-size:12px;letter-spacing:0.14em;text-transform:uppercase;opacity:0.82;margin-bottom:10px;">Bảng kê học phí</div>
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="stack-column-cell" style="vertical-align:top;padding-right:16px;">
                            <div style="font-size:28px;line-height:1.25;font-weight:700;margin-bottom:8px;">
                                {{ $copy['heading'] ?? ('Kính gửi Quý phụ huynh học sinh ' . ($student->fullname ?? '')) }}
                            </div>
                            <div style="font-size:15px;line-height:1.7;color:rgba(255,255,255,0.9);">
                                {!! nl2br(e($copy['intro'] ?? 'Nhà trường gửi bảng kê học phí để phụ huynh tiện theo dõi tình hình đã thu, còn phải thu và thao tác thanh toán khi cần.')) !!}
                            </div>
                        </td>
                        <td class="stack-column-cell" width="180" style="vertical-align:top;">
                            <div style="background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.18);border-radius:18px;padding:14px 16px;">
                                <div style="font-size:12px;opacity:0.75;margin-bottom:6px;">Trạng thái</div>
                                <div style="font-size:18px;font-weight:700;margin-bottom:12px;">{{ $statusLabel }}</div>
                                <div style="font-size:13px;line-height:1.6;opacity:0.92;">{{ $schoolName }}</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:20px;">
                <tr>
                    <td class="stack-column-cell" width="50%" style="vertical-align:top;padding-right:10px;">
                        <div style="height:100%;background:#f8fbff;border:1px solid #dbe7f3;border-radius:18px;padding:18px 18px 16px;">
                            <div style="font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:#64748b;margin-bottom:12px;">Thông tin học sinh</div>
                            <div style="font-size:14px;line-height:1.8;color:#1e293b;">
                                <div><strong>Mã học sinh:</strong> {{ $student->student_code ?? '---' }}</div>
                                <div><strong>Họ và tên:</strong> {{ $student->fullname ?? '---' }}</div>
                                <div><strong>Lớp:</strong> {{ $student->class_name ?? 'Chưa xếp lớp' }}</div>
                                @if($noticeNumber)
                                    <div><strong>Mã phiếu:</strong> {{ $noticeNumber }}</div>
                                @endif
                                @if($transactionId)
                                    <div><strong>Mã thanh toán:</strong> {{ $transactionId }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="stack-column-cell" width="50%" style="vertical-align:top;padding-left:10px;">
                        <div style="height:100%;background:#fffdf8;border:1px solid #f1e2b8;border-radius:18px;padding:18px 18px 16px;">
                            <div style="font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:#8a6a14;margin-bottom:12px;">Tổng hợp công nợ</div>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="padding:0 0 10px;font-size:14px;color:#475569;">Tổng mức thu</td>
                                    <td style="padding:0 0 10px;font-size:16px;font-weight:700;color:#0f172a;text-align:right;">{{ number_format($totalAmount, 0, ',', '.') }}đ</td>
                                </tr>
                                <tr>
                                    <td style="padding:0 0 10px;font-size:14px;color:#475569;">Đã thu</td>
                                    <td style="padding:0 0 10px;font-size:16px;font-weight:700;color:#15803d;text-align:right;">{{ number_format($paidAmount, 0, ',', '.') }}đ</td>
                                </tr>
                                <tr>
                                    <td style="padding:0;font-size:14px;color:#475569;">Còn phải thu</td>
                                    <td style="padding:0;font-size:18px;font-weight:700;color:#dc2626;text-align:right;">{{ number_format($remainingAmount, 0, ',', '.') }}đ</td>
                                </tr>
                            </table>
                            <div style="margin-top:14px;padding:10px 12px;border-radius:14px;background:{{ $statusBackground }};color:{{ $statusColor }};font-size:13px;line-height:1.6;">
                                {{ $outstandingCount }} khoản còn cần theo dõi trong kỳ bảng kê này.
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

            @if($canShowQr)
                <div style="margin-top:20px;padding:20px;border:1px solid #cfe2ff;border-radius:20px;background:linear-gradient(180deg,#f8fbff 0%,#ffffff 100%);">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                        <tr>
                            <td class="stack-column-cell" style="vertical-align:top;padding-right:16px;">
                                <div style="font-size:20px;font-weight:700;color:#1d4ed8;margin-bottom:10px;">QR thanh toán học phí</div>
                                <div style="font-size:14px;line-height:1.75;color:#475569;">
                                    {!! nl2br(e($copy['qr_intro'] ?? 'Phụ huynh có thể quét mã QR bên dưới để thanh toán phần còn nợ. Sau khi giao dịch thành công, hệ thống sẽ tự động cập nhật vào hồ sơ học phí.')) !!}
                                </div>

                                @if($expiresAtLabel)
                                    <div style="margin-top:12px;font-size:13px;color:#64748b;">
                                        Hiệu lực đến {{ $expiresAtLabel }}
                                    </div>
                                @endif

                                @if($checkoutUrl)
                                    <div style="margin-top:16px;">
                                        <a href="{{ $checkoutUrl }}" style="display:inline-block;padding:12px 18px;border-radius:999px;background:#2563eb;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;">
                                            Mở trang thanh toán
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="stack-column-cell" width="220" style="vertical-align:top;text-align:center;">
                                @if($displayQrImageUrl)
                                    <img
                                        class="qr-image"
                                        src="{{ $displayQrImageUrl }}"
                                        alt="QR thanh toán học phí"
                                        style="display:inline-block;width:220px;max-width:100%;height:auto;border:1px solid #cbd5e1;border-radius:18px;padding:10px;background:#ffffff;"
                                    >
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            @endif

            @if($feeItems->isNotEmpty())
                <div style="margin-top:20px;">
                    <div style="font-size:18px;font-weight:700;color:#0f172a;margin-bottom:12px;">Chi tiết bảng kê</div>
                    <table class="fee-table" role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:separate;border-spacing:0;border:1px solid #dbe7f3;border-radius:18px;overflow:hidden;">
                        <thead>
                            <tr>
                                <th align="left" style="padding:12px 14px;background:#eff6ff;border-bottom:1px solid #dbe7f3;font-size:12px;color:#1d4ed8;text-transform:uppercase;letter-spacing:0.06em;">Khoản thu</th>
                                <th align="left" style="padding:12px 14px;background:#eff6ff;border-bottom:1px solid #dbe7f3;font-size:12px;color:#1d4ed8;text-transform:uppercase;letter-spacing:0.06em;">Kỳ / năm học</th>
                                <th align="right" style="padding:12px 14px;background:#eff6ff;border-bottom:1px solid #dbe7f3;font-size:12px;color:#1d4ed8;text-transform:uppercase;letter-spacing:0.06em;">Phải thu</th>
                                <th align="right" style="padding:12px 14px;background:#eff6ff;border-bottom:1px solid #dbe7f3;font-size:12px;color:#1d4ed8;text-transform:uppercase;letter-spacing:0.06em;">Còn lại</th>
                                <th align="left" style="padding:12px 14px;background:#eff6ff;border-bottom:1px solid #dbe7f3;font-size:12px;color:#1d4ed8;text-transform:uppercase;letter-spacing:0.06em;">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($feeItems as $item)
                                @php
                                    $rowStatusBackground = ($item['status_key'] ?? 'unpaid') === 'paid'
                                        ? '#dcfce7'
                                        : (($item['status_key'] ?? 'unpaid') === 'partial' ? '#e0f2fe' : '#fee2e2');
                                    $rowStatusColor = ($item['status_key'] ?? 'unpaid') === 'paid'
                                        ? '#166534'
                                        : (($item['status_key'] ?? 'unpaid') === 'partial' ? '#075985' : '#b91c1c');
                                @endphp
                                <tr>
                                    <td style="padding:14px;border-bottom:1px solid #e2e8f0;vertical-align:top;">
                                        <div style="font-size:14px;font-weight:700;color:#0f172a;">{{ $item['name'] ?? 'Khoản thu' }}</div>
                                        @if(filled($item['due_date'] ?? null))
                                            <div style="margin-top:4px;font-size:12px;color:#64748b;">Hạn nộp: {{ $item['due_date'] }}</div>
                                        @endif
                                    </td>
                                    <td style="padding:14px;border-bottom:1px solid #e2e8f0;vertical-align:top;font-size:13px;line-height:1.6;color:#334155;">
                                        <div>{{ $item['semester'] ?? 'Cả năm' }}</div>
                                        <div style="color:#64748b;">{{ $item['school_year'] ?? 'Chưa có năm học' }}</div>
                                    </td>
                                    <td align="right" style="padding:14px;border-bottom:1px solid #e2e8f0;vertical-align:top;font-size:14px;font-weight:700;color:#0f172a;">
                                        {{ number_format((float) ($item['amount'] ?? 0), 0, ',', '.') }}đ
                                    </td>
                                    <td align="right" style="padding:14px;border-bottom:1px solid #e2e8f0;vertical-align:top;font-size:14px;font-weight:700;color:{{ (float) ($item['remaining_amount'] ?? 0) > 0 ? '#dc2626' : '#15803d' }};">
                                        {{ number_format((float) ($item['remaining_amount'] ?? 0), 0, ',', '.') }}đ
                                    </td>
                                    <td style="padding:14px;border-bottom:1px solid #e2e8f0;vertical-align:top;">
                                        <span style="display:inline-block;padding:7px 10px;border-radius:999px;background:{{ $rowStatusBackground }};color:{{ $rowStatusColor }};font-size:12px;font-weight:700;">
                                            {{ $item['status_label'] ?? 'Chưa đóng' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if($hasAttachment)
                <div style="margin-top:18px;padding:14px 16px;border-radius:16px;background:#f8fafc;border:1px solid #e2e8f0;font-size:14px;line-height:1.7;color:#475569;">
                    {!! nl2br(e($copy['attachment_note'] ?? 'Hệ thống đã đính kèm file PDF bảng kê học phí. Phụ huynh có thể mở file để lưu trữ hoặc in ra đối chiếu khi cần.')) !!}
                </div>
            @else
                <div style="margin-top:18px;padding:14px 16px;border-radius:16px;background:#fff7ed;border:1px solid #fdba74;font-size:14px;line-height:1.7;color:#9a3412;">
                    {!! nl2br(e($copy['no_attachment_note'] ?? 'Hiện tại máy chủ chưa tạo được file PDF đính kèm, nhưng các thông tin công nợ và mã QR thanh toán vẫn có ngay trong email này.')) !!}
                </div>
            @endif

            <div style="margin-top:18px;font-size:14px;line-height:1.8;color:#475569;">
                {!! nl2br(e($copy['closing'] ?? 'Nếu học sinh đã hoàn tất thanh toán, email này được gửi để phụ huynh đối chiếu hồ sơ. Khi cần hỗ trợ thêm, vui lòng liên hệ bộ phận kế toán của nhà trường.')) !!}
            </div>

            <div style="margin-top:24px;padding-top:18px;border-top:1px solid #e2e8f0;font-size:14px;line-height:1.8;color:#334155;">
                @if($signatureLines->isNotEmpty())
                    @foreach($signatureLines as $line)
                        {!! e($line) !!}@if(!$loop->last)<br>@endif
                    @endforeach
                @else
                    Trân trọng,<br><strong>{{ $schoolName }}</strong>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
