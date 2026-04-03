<?php
namespace App\Services;

use App\Models\Student;
use App\Models\StudentFee;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class FeeNoticePdfService
{
    private const PAGE_WIDTH = 1240;
    private const BASE_PAGE_HEIGHT = 1754;
    private const FALLBACK_PAGE_WIDTH = 595.28;
    private const FALLBACK_PAGE_HEIGHT = 841.89;
    private const FALLBACK_TOP_Y = 800;
    private const FALLBACK_BOTTOM_Y = 70;

    public function render(Student $student, Collection $studentFees, array $noticeData): string
    {
        try {
            return $this->renderBrowserPdf($student, $studentFees, $noticeData);
        } catch (\Throwable $exception) {
            Log::warning('Không thể tạo bảng kê học phí bằng trình duyệt headless, chuyển sang renderer tiếp theo.', [
                'student_id' => $student->id,
                'student_code' => $student->student_code,
                'message' => $exception->getMessage(),
            ]);
        }

        try {
            return $this->renderGraphicPdf($student, $studentFees, $noticeData);
        } catch (\Throwable $exception) {
            Log::warning('Không thể tạo phiếu học phí dạng đồ họa, chuyển sang PDF dự phòng.', [
                'student_id' => $student->id,
                'student_code' => $student->student_code,
                'message' => $exception->getMessage(),
            ]);

            return $this->renderFallbackPdf($student, $studentFees, $noticeData);
        }
    }

    private function renderBrowserPdf(Student $student, Collection $studentFees, array $noticeData): string
    {
        $browserPath = $this->resolvePdfBrowserExecutable();
        $viewData = $this->buildNoticeViewData($student, $studentFees, $noticeData);
        $html = View::make('pdf.fee-notice', $viewData)->render();

        $tempBase = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'fee-notice-' . Str::uuid();
        $htmlPath = $tempBase . '.html';
        $pdfPath = $tempBase . '.pdf';

        file_put_contents($htmlPath, $html);

        try {
            $htmlUrl = 'file:///' . str_replace(['\\', ' '], ['/', '%20'], $htmlPath);
            $command = sprintf(
                '"%s" --headless=new --disable-gpu --allow-file-access-from-files --no-pdf-header-footer --print-to-pdf-no-header --print-to-pdf="%s" "%s" 2>&1',
                $browserPath,
                $pdfPath,
                $htmlUrl
            );

            $output = [];
            $exitCode = 0;
            exec($command, $output, $exitCode);

            if ($exitCode !== 0 || !is_file($pdfPath) || filesize($pdfPath) < 4096) {
                throw new \RuntimeException('Không tạo được PDF bằng trình duyệt headless. ' . trim(implode("\n", $output)));
            }

            return (string) file_get_contents($pdfPath);
        } finally {
            @unlink($htmlPath);
            @unlink($pdfPath);
        }
    }

    private function buildNoticeViewData(Student $student, Collection $studentFees, array $noticeData): array
    {
        $summary = $noticeData['summary'] ?? [
            'total_amount' => (float) $studentFees->sum('amount'),
            'paid_amount' => (float) $studentFees->sum('paid_amount'),
            'remaining_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $fee->remaining_amount),
        ];

        $schoolYearLabel = $studentFees
            ->map(fn (StudentFee $fee) => $fee->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->values()
            ->join(', ');

        $expiresAtValue = $noticeData['expires_at'] ?? null;
        $expiresAt = $expiresAtValue instanceof Carbon
            ? $expiresAtValue
            : (filled($expiresAtValue) ? Carbon::parse($expiresAtValue) : null);

        $items = $studentFees
            ->values()
            ->map(function (StudentFee $fee, int $index) {
                $status = match ($fee->status) {
                    'paid' => 'paid',
                    'partial' => 'partial',
                    default => 'unpaid',
                };

                return [
                    'index' => $index + 1,
                    'name' => (string) ($fee->feeCollection?->feeType?->name ?? 'Học phí'),
                    'school_year' => (string) ($fee->feeCollection?->schoolYear?->name ?? ''),
                    'semester' => (string) ($fee->feeCollection?->semester_label ?? 'Cả năm'),
                    'due_date' => $fee->feeCollection?->due_date?->format('d/m/Y'),
                    'status' => $status,
                    'amount' => (float) $fee->amount,
                    'paid_amount' => (float) $fee->paid_amount,
                    'remaining_amount' => (float) $fee->remaining_amount,
                ];
            });

        return [
            'school' => [
                'name' => 'Trường Thực Hành Sư Phạm',
                'address' => 'Thành phố Trà Vinh',
                'phone' => 'Chưa cập nhật',
                'logo_data_uri' => $this->localFileToDataUri(public_path('images/logothsp.png')),
            ],
            'student' => $student,
            'items' => $items,
            'summary' => $summary,
            'schoolYearLabel' => $schoolYearLabel !== '' ? $schoolYearLabel : 'Tổng hợp toàn bộ năm học',
            'noticeNumber' => (string) ($noticeData['notice_number'] ?? '---'),
            'preparedBy' => (string) ($noticeData['prepared_by'] ?? 'Hệ thống'),
            'expiresAtLabel' => $expiresAt?->format('d/m/Y H:i'),
            'generatedAtLabel' => now()->format('d/m/Y H:i'),
            'checkoutUrl' => $noticeData['checkout_url'] ?? null,
            'transactionId' => $noticeData['transaction_id'] ?? null,
            'qrDataUri' => $this->remoteFileToDataUri($noticeData['qr_image_url'] ?? null),
            'amountInWords' => ucfirst(number_to_vietnamese_words((int) round((float) $summary['remaining_amount']))),
            'statusCounts' => [
                'paid' => (int) $items->where('status', 'paid')->count(),
                'partial' => (int) $items->where('status', 'partial')->count(),
                'unpaid' => (int) $items->where('status', 'unpaid')->count(),
            ],
        ];
    }

    private function resolvePdfBrowserExecutable(): string
    {
        $candidates = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Không tìm thấy Chrome/Edge để xuất PDF bằng trình duyệt.');
    }

    private function localFileToDataUri(?string $path): ?string
    {
        if (!$path || !is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';
        $data = file_get_contents($path);

        return $data === false ? null : 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    private function remoteFileToDataUri(?string $url): ?string
    {
        $payload = $this->resolveRemoteImagePayload($url);

        if (!$payload) {
            return null;
        }

        return 'data:' . $payload['mime'] . ';base64,' . base64_encode($payload['data']);
    }

    private function renderGraphicPdf(Student $student, Collection $studentFees, array $noticeData): string
    {
        $this->ensureGraphicRendererAvailable();

        $summary = $noticeData['summary'] ?? [
            'total_amount' => (float) $studentFees->sum('amount'),
            'paid_amount' => (float) $studentFees->sum('paid_amount'),
            'remaining_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $fee->remaining_amount),
        ];

        $schoolYearLabel = $studentFees
            ->map(fn (StudentFee $fee) => $fee->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->join(', ');

        $expiresAtValue = $noticeData['expires_at'] ?? null;
        $expiresAt = $expiresAtValue instanceof Carbon
            ? $expiresAtValue
            : (filled($expiresAtValue) ? Carbon::parse($expiresAtValue) : null);

        $rowHeight = 66;
        $tableTop = 610;
        $headerBottom = 680;
        $rowsHeight = max($studentFees->count(), 1) * $rowHeight;
        $itemsBottom = $headerBottom + $rowsHeight + 20;
        $summaryTop = $itemsBottom + 70;
        $spelledOutTop = $summaryTop + 250;
        $warningTop = $spelledOutTop + 70;
        $footerTop = $warningTop + 60;
        $pageHeight = max(self::BASE_PAGE_HEIGHT, $footerTop + 130);

        $canvas = imagecreatetruecolor(self::PAGE_WIDTH, $pageHeight);
        imageantialias($canvas, true);

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 31, 41, 55);
        $gray = imagecolorallocate($canvas, 107, 114, 128);
        $line = imagecolorallocate($canvas, 203, 213, 225);
        $red = imagecolorallocate($canvas, 220, 38, 38);
        $blue = imagecolorallocate($canvas, 37, 99, 235);
        $green = imagecolorallocate($canvas, 22, 163, 74);

        imagefill($canvas, 0, 0, $white);

        $fontRegular = $this->resolveFont('arial.ttf');
        $fontBold = $this->resolveFont('arialbd.ttf');
        $fontItalic = $this->resolveFont('ariali.ttf');

        imagettftext($canvas, 16, 0, 98, 100, $black, $fontBold, 'Trường Thực Hành Sư Phạm');
        imagettftext($canvas, 13, 0, 98, 132, $gray, $fontRegular, 'Địa chỉ: Thành phố Trà Vinh');
        imagettftext($canvas, 13, 0, 98, 164, $gray, $fontRegular, 'Điện thoại: Chưa cập nhật');

        $this->centerText($canvas, $fontBold, 28, 620, 250, 'BẢNG KÊ HỌC PHÍ TỔNG HỢP', $black);
        $this->centerText(
            $canvas,
            $fontItalic,
            15,
            620,
            286,
            ($schoolYearLabel !== '' ? $schoolYearLabel : 'Tổng hợp toàn bộ năm học') . ' - Mã phiếu ' . ($noticeData['notice_number'] ?? '---'),
            $gray
        );

        imagettftext($canvas, 16, 0, 98, 360, $black, $fontRegular, '- Học sinh: ' . (string) $student->fullname);
        imagettftext($canvas, 16, 0, 98, 405, $black, $fontRegular, '- Mã học sinh: ' . (string) $student->student_code);
        imagettftext($canvas, 16, 0, 98, 450, $black, $fontRegular, '- Lớp: ' . (string) ($student->class_name ?: 'Chưa cập nhật'));
        imagettftext($canvas, 16, 0, 98, 495, $black, $fontRegular, '- Tổng số khoản: ' . $studentFees->count() . ' khoản');
        imagettftext($canvas, 16, 0, 98, 540, $black, $fontRegular, '- Người lập: ' . (string) ($noticeData['prepared_by'] ?? 'Hệ thống'));

        if (filled($noticeData['qr_image_url'] ?? null)) {
            $qrImage = $this->loadQrImage($noticeData['qr_image_url']);
            if ($qrImage) {
                imagecopyresampled($canvas, $qrImage, 930, 105, 0, 0, 185, 185, imagesx($qrImage), imagesy($qrImage));
                imagedestroy($qrImage);
            }

            imagettftext($canvas, 12, 0, 900, 330, $gray, $fontRegular, 'Quét QR để thanh toán phần còn nợ');

            if ($expiresAt) {
                imagettftext($canvas, 11, 0, 900, 355, $gray, $fontRegular, 'Hiệu lực đến ' . $expiresAt->format('d/m/Y H:i'));
            }
        } else {
            imagettftext($canvas, 12, 0, 900, 260, $green, $fontBold, 'Học sinh hiện không còn khoản nợ');
        }

        $left = 95;
        $right = 1145;
        $bottom = $summaryTop + 210;
        $col1 = 165;
        $col2 = 720;
        $col3 = 915;

        imagerectangle($canvas, $left, $tableTop, $right, $bottom, $line);
        imageline($canvas, $col1, $tableTop, $col1, $itemsBottom, $line);
        imageline($canvas, $col2, $tableTop, $col2, $itemsBottom, $line);
        imageline($canvas, $col3, $tableTop, $col3, $itemsBottom, $line);
        imageline($canvas, $left, $headerBottom, $right, $headerBottom, $line);
        imageline($canvas, $left, $itemsBottom, $right, $itemsBottom, $line);

        $this->centerText($canvas, $fontBold, 14, 130, 655, 'STT', $black);
        $this->centerText($canvas, $fontBold, 14, 442, 655, 'Nội dung', $black);
        $this->centerText($canvas, $fontBold, 14, 817, 655, 'Ghi chú', $black);
        $this->centerText($canvas, $fontBold, 14, 1030, 655, 'Số tiền', $black);

        $rowY = 735;
        foreach ($studentFees->values() as $index => $fee) {
            $content = (string) ($fee->feeCollection?->feeType?->name ?? 'Học phí');
            $year = (string) ($fee->feeCollection?->schoolYear?->name ?? '');
            $semester = ' - ' . (string) ($fee->feeCollection?->semester_label ?? 'Cả năm');

            if ($year !== '') {
                $content .= ' (' . $year . $semester . ')';
            }

            $status = match ($fee->status) {
                'paid' => 'Đã đóng',
                'partial' => 'Còn nợ',
                default => 'Chưa đóng',
            };

            $note = $status;
            if ($fee->feeCollection?->due_date) {
                $note .= ' | Hạn ' . $fee->feeCollection->due_date->format('d/m/Y');
            }
            if ((float) $fee->remaining_amount > 0) {
                $note .= ' | Còn ' . number_format((float) $fee->remaining_amount, 0, ',', '.') . 'đ';
            }

            $lineY = $rowY + ($index * $rowHeight);
            imageline($canvas, $left, $lineY + 24, $right, $lineY + 24, $line);
            $this->centerText($canvas, $fontRegular, 14, 130, $lineY, (string) ($index + 1), $black);
            $this->drawWrappedText($canvas, $fontRegular, 13, 185, $lineY - 18, 500, $content, $black, 20);
            $this->drawWrappedText($canvas, $fontRegular, 12, 742, $lineY - 18, 150, $note, $black, 18);
            $this->drawRightAlignedText($canvas, $fontRegular, 14, 1100, $lineY, number_format((float) $fee->amount, 0, ',', '.') . 'đ', $black);
        }

        imagettftext($canvas, 15, 0, 640, $summaryTop, $black, $fontRegular, '- Tổng mức thu:');
        $this->drawRightAlignedText($canvas, $fontBold, 15, 1090, $summaryTop, number_format((float) $summary['total_amount'], 0, ',', '.') . 'đ', $blue);

        imagettftext($canvas, 15, 0, 640, $summaryTop + 42, $black, $fontRegular, '- Đã thu:');
        $this->drawRightAlignedText($canvas, $fontBold, 15, 1090, $summaryTop + 42, number_format((float) $summary['paid_amount'], 0, ',', '.') . 'đ', $green);

        imagettftext($canvas, 15, 0, 640, $summaryTop + 84, $black, $fontBold, '- Còn phải thu:');
        $this->drawRightAlignedText($canvas, $fontBold, 16, 1090, $summaryTop + 84, number_format((float) $summary['remaining_amount'], 0, ',', '.') . 'đ', $red);

        $amountWords = ucfirst(number_to_vietnamese_words((int) round((float) $summary['remaining_amount'])));
        $this->drawWrappedText(
            $canvas,
            $fontBold,
            15,
            110,
            $spelledOutTop,
            980,
            '- Viết bằng chữ: ' . $amountWords,
            $black,
            22
        );

        $warning = '* File này gồm toàn bộ khoản đã thu và chưa thu. Phụ huynh có thể quét QR ngay trên PDF để thanh toán phần còn nợ.';
        $this->centerText($canvas, $fontBold, 13, 620, $warningTop, $warning, $red);

        $footer = 'In lúc: ' . now()->format('d/m/Y H:i') . ' - Người lập: ' . (string) ($noticeData['prepared_by'] ?? 'Hệ thống');
        $this->centerText($canvas, $fontItalic, 12, 620, $footerTop, $footer, $black);

        ob_start();
        imagejpeg($canvas, null, 92);
        $jpegData = (string) ob_get_clean();
        imagedestroy($canvas);

        return $this->wrapJpegInPdf($jpegData, self::PAGE_WIDTH, $pageHeight);
    }

    private function renderFallbackPdf(Student $student, Collection $studentFees, array $noticeData): string
    {
        $summary = $noticeData['summary'] ?? [
            'total_amount' => (float) $studentFees->sum('amount'),
            'paid_amount' => (float) $studentFees->sum('paid_amount'),
            'remaining_amount' => (float) $studentFees->sum(fn (StudentFee $fee) => $fee->remaining_amount),
        ];

        $schoolYearLabel = $studentFees
            ->map(fn (StudentFee $fee) => $fee->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->join(', ');

        $expiresAtValue = $noticeData['expires_at'] ?? null;
        $expiresAt = $expiresAtValue instanceof Carbon
            ? $expiresAtValue
            : (filled($expiresAtValue) ? Carbon::parse($expiresAtValue) : null);

        $checkoutUrl = filled($noticeData['checkout_url'] ?? null) ? (string) $noticeData['checkout_url'] : null;
        $transactionId = filled($noticeData['transaction_id'] ?? null) ? (string) $noticeData['transaction_id'] : null;

        $pages = [];
        $content = '';
        $y = self::FALLBACK_TOP_Y;

        $writeLine = function (
            string $text,
            string $font = 'F1',
            float $size = 11,
            float $x = 52,
            float $lineHeight = 18,
            int $maxChars = 88
        ) use (&$pages, &$content, &$y): void {
            foreach ($this->wrapPlainText($text, $maxChars) as $line) {
                if ($y < self::FALLBACK_BOTTOM_Y) {
                    $pages[] = $content;
                    $content = '';
                    $y = self::FALLBACK_TOP_Y;
                }

                $content .= sprintf(
                    "BT /%s %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
                    $font,
                    $size,
                    $x,
                    $y,
                    $this->escapePdfText($line)
                );

                $y -= $lineHeight;
            }
        };

        $skip = function (float $height = 10) use (&$pages, &$content, &$y): void {
            $y -= $height;

            if ($y < self::FALLBACK_BOTTOM_Y) {
                $pages[] = $content;
                $content = '';
                $y = self::FALLBACK_TOP_Y;
            }
        };

        $writeLine('BẢNG KÊ HỌC PHÍ TỔNG HỢP', 'F2', 18, 52, 26, 72);
        $writeLine('Trường Thực Hành Sư Phạm - Trà Vinh', 'F1', 11, 52, 18, 90);
        $writeLine('Mã phiếu: ' . ($noticeData['notice_number'] ?? '---'), 'F1', 11, 52, 18, 90);

        if ($schoolYearLabel !== '') {
            $writeLine('Năm học: ' . $schoolYearLabel, 'F1', 11, 52, 18, 90);
        }

        $skip(8);
        $writeLine('Thông tin học sinh', 'F2', 13, 52, 20, 90);
        $writeLine('Học sinh: ' . (string) $student->fullname);
        $writeLine('Mã học sinh: ' . (string) $student->student_code);
        $writeLine('Lớp: ' . (string) ($student->class_name ?: 'Chưa cập nhật'));
        $writeLine('Người lập: ' . (string) ($noticeData['prepared_by'] ?? 'Hệ thống'));
        $writeLine('Tổng số khoản: ' . $studentFees->count() . ' khoản');

        $skip(8);
        $writeLine('Tổng hợp công nợ', 'F2', 13, 52, 20, 90);
        $writeLine('Tổng mức thu: ' . number_format((float) $summary['total_amount'], 0, ',', '.') . ' VND');
        $writeLine('Đã thu: ' . number_format((float) $summary['paid_amount'], 0, ',', '.') . ' VND');
        $writeLine('Còn phải thu: ' . number_format((float) $summary['remaining_amount'], 0, ',', '.') . ' VND');

        if ($expiresAt) {
            $writeLine('Hạn thanh toán QR: ' . $expiresAt->format('d/m/Y H:i'));
        }

        if ($transactionId) {
            $writeLine('Mã thanh toán: ' . $transactionId);
        }

        if ($checkoutUrl) {
            $writeLine('Liên kết thanh toán: ' . $checkoutUrl, 'F1', 10.5, 52, 17, 96);
        }

        $skip(8);
        $writeLine('Danh sách khoản thu', 'F2', 13, 52, 20, 90);

        foreach ($studentFees->values() as $index => $fee) {
            $contentLabel = (string) ($fee->feeCollection?->feeType?->name ?? 'Học phí');
            $year = (string) ($fee->feeCollection?->schoolYear?->name ?? '');
            $semester = (string) ($fee->feeCollection?->semester_label ?? 'Cả năm');
            $status = match ($fee->status) {
                'paid' => 'Đã đóng',
                'partial' => 'Còn nợ',
                default => 'Chưa đóng',
            };

            if ($year !== '') {
                $contentLabel .= ' (' . $year . ' - ' . $semester . ')';
            }

            $line = sprintf(
                '%d. %s | %s | Số tiền %s VND',
                $index + 1,
                $contentLabel,
                $status,
                number_format((float) $fee->amount, 0, ',', '.')
            );

            if ($fee->feeCollection?->due_date) {
                $line .= ' | Hạn ' . $fee->feeCollection->due_date->format('d/m/Y');
            }

            if ((float) $fee->remaining_amount > 0) {
                $line .= ' | Còn ' . number_format((float) $fee->remaining_amount, 0, ',', '.') . ' VND';
            }

            $writeLine($line, 'F1', 10.5, 52, 17, 96);
        }

        $skip(10);
        $writeLine('Ghi chú', 'F2', 13, 52, 20, 90);
        $writeLine('PDF này là bản dự phòng văn bản khi máy chủ chưa bật thư viện đồ họa GD.', 'F1', 10.5, 52, 17, 96);
        $writeLine('Nếu email có mã QR, phụ huynh có thể quét mã QR ngay trong nội dung email để thanh toán.', 'F1', 10.5, 52, 17, 96);
        $writeLine('In lúc: ' . now()->format('d/m/Y H:i'), 'F1', 10.5, 52, 17, 96);

        if ($content !== '') {
            $pages[] = $content;
        }

        return $this->buildTextPdf($pages);
    }

    private function ensureGraphicRendererAvailable(): void
    {
        $requiredFunctions = [
            'imagecreatetruecolor',
            'imageantialias',
            'imagecolorallocate',
            'imagefill',
            'imagettftext',
            'imagettfbbox',
            'imagejpeg',
            'imagecreatefromstring',
        ];

        foreach ($requiredFunctions as $function) {
            if (!function_exists($function)) {
                throw new \RuntimeException('Thiếu thư viện đồ họa GD: ' . $function);
            }
        }
    }

    private function loadQrImage(?string $url)
    {
        $payload = $this->resolveRemoteImagePayload($url);

        return $payload ? @imagecreatefromstring($payload['data']) : null;
    }

    private function resolveRemoteImagePayload(?string $url): ?array
    {
        if (!filled($url)) {
            return null;
        }

        $url = trim((string) $url);

        if (str_starts_with($url, 'data:')) {
            return $this->decodeImageDataUri($url);
        }

        if (!$this->isAllowedRemoteImageUrl($url)) {
            return null;
        }

        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 8,
                    'follow_location' => 0,
                    'user_agent' => 'TTHP-THSP/1.0',
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $data = @file_get_contents($url, false, $context);

            if ($data === false || $data === '') {
                return null;
            }

            $mime = $this->extractImageMimeFromHeaders($http_response_header ?? []);

            if (!$mime || !str_starts_with($mime, 'image/')) {
                return null;
            }

            return [
                'mime' => $mime,
                'data' => $data,
            ];
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function decodeImageDataUri(string $url): ?array
    {
        if (!preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $url, $matches)) {
            return null;
        }

        $data = base64_decode($matches[2], true);

        if ($data === false || $data === '') {
            return null;
        }

        return [
            'mime' => strtolower($matches[1]),
            'data' => $data,
        ];
    }

    private function isAllowedRemoteImageUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        $localHosts = ['localhost', '127.0.0.1', '::1'];

        if (!in_array($scheme, ['https', 'http'], true)) {
            return false;
        }

        if ($scheme === 'http' && !in_array($host, $localHosts, true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $isLocalHost = in_array($host, ['127.0.0.1', '::1'], true);
            $isPublicIp = (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

            if (!$isLocalHost && !$isPublicIp) {
                return false;
            }
        }

        return true;
    }

    private function extractImageMimeFromHeaders(array $headers): ?string
    {
        foreach ($headers as $header) {
            if (stripos($header, 'Content-Type:') !== 0) {
                continue;
            }

            $value = trim(substr($header, strlen('Content-Type:')));
            $mime = strtolower(trim(strtok($value, ';') ?: ''));

            return $mime !== '' ? $mime : null;
        }

        return null;
    }

    private function resolveFont(string $file): string
    {
        $path = 'C:/Windows/Fonts/' . $file;

        if (!is_file($path)) {
            throw new \RuntimeException('Không tìm thấy font để tạo PDF.');
        }

        return $path;
    }

    private function drawWrappedText($canvas, string $font, int $size, int $x, int $y, int $maxWidth, string $text, int $color, int $lineHeight): void
    {
        $lines = $this->wrapText($font, $size, $maxWidth, $text);

        foreach ($lines as $index => $line) {
            imagettftext($canvas, $size, 0, $x, $y + ($index * $lineHeight), $color, $font, $line);
        }
    }

    private function wrapText(string $font, int $size, int $maxWidth, string $text): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = trim($current . ' ' . $word);
            $box = imagettfbbox($size, 0, $font, $candidate);
            $width = $box ? abs($box[2] - $box[0]) : 0;

            if ($current !== '' && $width > $maxWidth) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines ?: [''];
    }

    private function centerText($canvas, string $font, int $size, int $centerX, int $baselineY, string $text, int $color): void
    {
        $box = imagettfbbox($size, 0, $font, $text);
        $width = $box ? abs($box[2] - $box[0]) : 0;
        $x = (int) round($centerX - ($width / 2));

        imagettftext($canvas, $size, 0, $x, $baselineY, $color, $font, $text);
    }

    private function drawRightAlignedText($canvas, string $font, int $size, int $rightX, int $baselineY, string $text, int $color): void
    {
        $box = imagettfbbox($size, 0, $font, $text);
        $width = $box ? abs($box[2] - $box[0]) : 0;
        $x = (int) round($rightX - $width);

        imagettftext($canvas, $size, 0, $x, $baselineY, $color, $font, $text);
    }

    private function wrapJpegInPdf(string $jpegData, int $width, int $height): string
    {
        $pageWidth = 595.28;
        $pageHeight = round($pageWidth * ($height / max($width, 1)), 2);
        $content = "q\n{$pageWidth} 0 0 {$pageHeight} 0 0 cm\n/Im0 Do\nQ\n";

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $pageWidth . ' ' . $pageHeight . '] /Resources << /ProcSet [/PDF /ImageC] /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>';
        $objects[] = '<< /Type /XObject /Subtype /Image /Width ' . $width . ' /Height ' . $height . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($jpegData) . " >>\nstream\n" . $jpegData . "\nendstream";
        $objects[] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= '0 ' . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }

        $pdf .= 'trailer << /Size ' . (count($objects) + 1) . ' /Root 1 0 R >>' . "\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function buildTextPdf(array $pages): string
    {
        if ($pages === []) {
            $pages = [''];
        }

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        $pageIds = [];
        $nextId = 5;

        foreach ($pages as $content) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageIds[] = $pageId;

            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::FALLBACK_PAGE_WIDTH . ' ' . self::FALLBACK_PAGE_HEIGHT . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $objects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', array_map(fn (int $id) => $id . ' 0 R', $pageIds)) . '] /Count ' . count($pageIds) . ' >>';
        ksort($objects);

        return $this->compilePdfObjects($objects);
    }

    private function compilePdfObjects(array $objects): string
    {
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        $maxId = max(array_keys($objects));

        for ($id = 1; $id <= $maxId; $id++) {
            if (!isset($objects[$id])) {
                continue;
            }

            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objects[$id] . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= '0 ' . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $maxId; $id++) {
            if (isset($offsets[$id])) {
                $pdf .= str_pad((string) $offsets[$id], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
            } else {
                $pdf .= "0000000000 00000 f \n";
            }
        }

        $pdf .= 'trailer << /Size ' . ($maxId + 1) . ' /Root 1 0 R >>' . "\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function wrapPlainText(string $text, int $maxChars): array
    {
        $ascii = $this->asciiForPdf($text);
        $wrapped = wordwrap($ascii, $maxChars, "\n", true);
        $lines = preg_split('/\r\n|\r|\n/', $wrapped) ?: [];

        return array_values(array_filter($lines, static fn (string $line) => trim($line) !== '')) ?: ['-'];
    }

    private function asciiForPdf(string $text): string
    {
        $text = trim($text);
        $text = str_replace(['Đ', 'đ'], ['D', 'd'], $text);
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        }

        $converted = preg_replace('/\s+/', ' ', $converted ?? '') ?? '';

        return trim($converted) !== '' ? trim($converted) : '-';
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\(', '\)'],
            $text
        );
    }
}
