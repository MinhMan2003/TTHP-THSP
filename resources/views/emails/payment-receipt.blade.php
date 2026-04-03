<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Biên lai học phí</title>
</head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,sans-serif;color:#0f172a;">
    @php
        $receipts = collect($receipts ?? []);
        $meta = $meta ?? [];
        $totalAmount = (float) ($meta['total_amount'] ?? $receipts->sum('amount'));
        $transactionId = $meta['transaction_id'] ?? null;
        $studentEntries = collect($student->students ?? [])
            ->filter(fn ($item) => filled($item['fullname'] ?? null))
            ->values();
        $studentCount = max((int) ($student->student_count ?? 0), $studentEntries->count(), 1);
        $isMultiStudent = $studentCount > 1;
        $classSummary = $studentEntries->pluck('class_name')->filter()->unique()->values();
    @endphp

    <div style="max-width:760px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:18px;padding:28px;">
        <h2 style="margin:0 0 12px;font-size:24px;color:#1e3a5f;">Biên lai học phí đã được ghi nhận</h2>

        <p style="margin:0 0 16px;line-height:1.7;color:#475569;">
            @if($isMultiStudent)
                Nhà trường xác nhận đã ghi nhận thanh toán học phí cho <strong>{{ $studentCount }} học sinh</strong> trong cùng một giao dịch.
            @else
                Nhà trường xác nhận đã ghi nhận thanh toán học phí cho học sinh <strong>{{ $student->fullname ?? '---' }}</strong>.
            @endif
            Biên lai được đính kèm trong email này để phụ huynh lưu trữ và đối chiếu khi cần.
        </p>

        <div style="margin:0 0 18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
            @if($isMultiStudent)
                <div style="margin-bottom:8px;"><strong>Học sinh đã thanh toán:</strong> {{ $studentCount }} học sinh</div>
                <div style="margin-bottom:10px;"><strong>Lớp:</strong> {{ $classSummary->isNotEmpty() ? $classSummary->implode(', ') : 'Nhiều lớp' }}</div>
                <div style="margin:0 0 10px;"><strong>Danh sách học sinh:</strong></div>
                <ul style="margin:0 0 10px 18px;padding:0;color:#334155;">
                    @foreach($studentEntries as $entry)
                        <li style="margin-bottom:6px;">
                            <strong>{{ $entry['fullname'] ?? '---' }}</strong>
                            <span style="color:#64748b;"> - {{ $entry['student_code'] ?? '---' }}</span>
                            @if(filled($entry['class_name'] ?? null))
                                <span style="color:#64748b;"> - {{ $entry['class_name'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <div style="margin-bottom:8px;"><strong>Mã học sinh:</strong> {{ $student->student_code ?? '---' }}</div>
                <div style="margin-bottom:8px;"><strong>Học sinh:</strong> {{ $student->fullname ?? '---' }}</div>
                <div style="margin-bottom:8px;"><strong>Lớp:</strong> {{ $student->class_name ?: 'Chưa xếp lớp' }}</div>
            @endif
            <div><strong>Tổng đã thanh toán:</strong> {{ number_format($totalAmount, 0, ',', '.') }}đ</div>
            @if(filled($transactionId))
                <div style="margin-top:8px;"><strong>Mã giao dịch:</strong> {{ $transactionId }}</div>
            @endif
        </div>

        <div style="margin:0 0 18px;">
            <div style="margin:0 0 10px;font-size:18px;font-weight:700;color:#1e3a5f;">Danh sách biên lai</div>
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe2ea;">Số biên lai</th>
                        @if($isMultiStudent)
                            <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe2ea;">Học sinh</th>
                        @endif
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe2ea;">Khoản thu</th>
                        <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe2ea;">Ngày thanh toán</th>
                        <th style="text-align:right;padding:10px;border-bottom:1px solid #dbe2ea;">Số tiền</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($receipts as $receipt)
                        <tr>
                            <td style="padding:10px;border-bottom:1px solid #eef2f7;">
                                <div style="font-weight:700;">{{ $receipt['receipt_number'] ?? '---' }}</div>
                                @if(filled($receipt['view_url'] ?? null))
                                    <div style="margin-top:4px;font-size:12px;">
                                        <a href="{{ $receipt['view_url'] }}" style="color:#2563eb;text-decoration:none;">Xem online</a>
                                        @if(filled($receipt['pdf_url'] ?? null))
                                            <span style="color:#94a3b8;"> | </span>
                                            <a href="{{ $receipt['pdf_url'] }}" style="color:#2563eb;text-decoration:none;">Tải PDF</a>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            @if($isMultiStudent)
                                <td style="padding:10px;border-bottom:1px solid #eef2f7;">
                                    <div style="font-weight:700;">{{ $receipt['student_name'] ?? '---' }}</div>
                                    @if(filled($receipt['student_code'] ?? null))
                                        <div style="margin-top:4px;font-size:12px;color:#64748b;">{{ $receipt['student_code'] }}</div>
                                    @endif
                                </td>
                            @endif
                            <td style="padding:10px;border-bottom:1px solid #eef2f7;">{{ $receipt['fee_type_name'] ?? 'Khoản thu' }}</td>
                            <td style="padding:10px;border-bottom:1px solid #eef2f7;">{{ $receipt['payment_date'] ?? '---' }}</td>
                            <td style="padding:10px;border-bottom:1px solid #eef2f7;text-align:right;font-weight:700;">{{ number_format((float) ($receipt['amount'] ?? 0), 0, ',', '.') }}đ</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p style="margin:0;line-height:1.7;color:#475569;">
            Nếu phụ huynh cần hỗ trợ thêm, vui lòng liên hệ bộ phận kế toán của nhà trường.
        </p>

        <p style="margin:24px 0 0;color:#334155;">
            Trân trọng,<br>
            <strong>Trường Thực Hành Sư Phạm</strong>
        </p>
    </div>
</body>
</html>
