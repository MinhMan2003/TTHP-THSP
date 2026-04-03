<?php

namespace App\Services;

use App\Models\PaymentReceipt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReceiptPdfService
{
    private const PAGE_WIDTH = 1240;
    private const PAGE_HEIGHT = 1754;
    private const PREPARED_BY = 'Admin Phạm Minh Mẫn';
    private const FALLBACK_PAGE_WIDTH = 595.28;
    private const FALLBACK_PAGE_HEIGHT = 841.89;
    private const FALLBACK_TOP_Y = 800;
    private const FALLBACK_BOTTOM_Y = 70;

    public function render(PaymentReceipt $receipt): string
    {
        try {
            return $this->renderBrowserPdf($receipt);
        } catch (\Throwable $exception) {
            Log::warning('Không thể tạo biên lai PDF bằng trình duyệt headless, chuyển sang renderer đồ họa.', [
                'receipt_id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'message' => $exception->getMessage(),
            ]);
        }

        try {
            return $this->renderGraphicPdf($receipt);
        } catch (\Throwable $exception) {
            Log::warning('Không thể tạo biên lai PDF dạng đồ họa, chuyển sang PDF dự phòng.', [
                'receipt_id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'message' => $exception->getMessage(),
            ]);

            return $this->renderFallbackPdf($receipt);
        }
    }

    private function renderBrowserPdf(PaymentReceipt $receipt): string
    {
        $browserPath = $this->resolvePdfBrowserExecutable();
        $html = \Illuminate\Support\Facades\View::make('pdf.receipt', ['receipt' => $receipt])->render();

        $tempBase = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'receipt-' . \Illuminate\Support\Str::uuid();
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

    private function renderGraphicPdf(PaymentReceipt $receipt): string
    {
        $this->ensureGraphicRendererAvailable();

        $student = $receipt->payment?->studentFee?->student;
        $payment = $receipt->payment;
        $issueDate = $receipt->payment_date instanceof Carbon
            ? $receipt->payment_date
            : Carbon::parse($receipt->payment_date);

        $schoolYear = (string) ($receipt->school_year ?: ($payment?->studentFee?->feeCollection?->schoolYear?->name ?? ''));
        $studentName = (string) ($receipt->student_name ?: ($student?->fullname ?? ''));
        $className = (string) ($receipt->class_name ?: ($student?->class_name ?? ''));
        $studentCode = (string) ($student?->student_code ?? '');
        $birthdate = $student?->birthdate ? $student->birthdate->format('d/m/Y') : 'Chưa cập nhật';
        $feeTypeName = (string) ($receipt->fee_type_name ?: ($payment?->studentFee?->feeCollection?->feeType?->name ?? 'Học phí'));
        $amount = (float) $receipt->amount;
        $preparedBy = self::PREPARED_BY;
        $transactionId = (string) ($payment?->transaction_id ?? 'N/A');
        $paymentMethod = $payment?->payment_method === 'payos' ? 'QR PayOS' : 'Tiền mặt';
        $note = (string) ($payment?->note ?: '');
        $description = $feeTypeName . ($schoolYear !== '' ? ' (Niên học ' . $schoolYear . ')' : '');

        $canvas = imagecreatetruecolor(self::PAGE_WIDTH, self::PAGE_HEIGHT);
        imageantialias($canvas, true);

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 17, 24, 39);
        $line = imagecolorallocate($canvas, 75, 85, 99);
        $red = imagecolorallocate($canvas, 220, 38, 38);

        imagefill($canvas, 0, 0, $white);

        $fontRegular = $this->resolveFont('arial.ttf');
        $fontBold = $this->resolveFont('arialbd.ttf');
        $fontItalic = $this->resolveFont('ariali.ttf');

        imagettftext($canvas, 17, 0, 105, 120, $black, $fontRegular, 'Trường Thực Hành Sư Phạm');
        imagettftext($canvas, 15, 0, 105, 150, $black, $fontRegular, 'Địa chỉ: Thành phố Trà Vinh');
        imagettftext($canvas, 15, 0, 105, 180, $black, $fontRegular, 'Điện thoại: Chưa có thông tin');

        $this->centerText($canvas, $fontBold, 24, 620, 270, 'GIẤY BÁO THU VÀ THANH TOÁN', $black);
        $subtitle = 'Cả năm, Niên học ' . ($schoolYear !== '' ? $schoolYear : '---');
        $this->centerText($canvas, $fontItalic, 17, 620, 305, $subtitle, $black);

        imagettftext($canvas, 17, 0, 105, 395, $black, $fontRegular, '- Học sinh: ' . $studentName);
        imagettftext($canvas, 17, 0, 105, 445, $black, $fontRegular, '- Lớp học: ' . ($className !== '' ? $className : '---') . '    Ngày sinh: ' . $birthdate);
        imagettftext($canvas, 17, 0, 105, 495, $black, $fontRegular, '- Mã học sinh: ' . ($studentCode !== '' ? $studentCode : '---'));

        $this->centerText($canvas, $fontItalic, 15, 620, 575, '(Số khoản thu: 1 khoản)', $black);

        $left = 95;
        $top = 620;
        $right = 1145;
        $bottom = 1425;
        $col1 = 180;
        $col2 = 730;
        $col3 = 915;
        $headerBottom = 690;
        $itemBottom = 895;
        $summaryLabelX = 630;
        $summaryValueX = 1085;

        imagerectangle($canvas, $left, $top, $right, $bottom, $line);
        imageline($canvas, $col1, $top, $col1, $itemBottom, $line);
        imageline($canvas, $col2, $top, $col2, $itemBottom, $line);
        imageline($canvas, $col3, $top, $col3, $itemBottom, $line);
        imageline($canvas, $left, $headerBottom, $right, $headerBottom, $line);
        imageline($canvas, $left, $itemBottom, $right, $itemBottom, $line);

        $this->centerText($canvas, $fontBold, 15, 137, 665, 'STT', $black);
        $this->centerText($canvas, $fontBold, 15, 455, 665, 'Nội dung', $black);
        $this->centerText($canvas, $fontBold, 15, 822, 665, 'Ghi chú', $black);
        $this->centerText($canvas, $fontBold, 15, 1030, 665, 'Số tiền', $black);

        $this->centerText($canvas, $fontRegular, 18, 137, 790, '1', $black);
        $this->drawWrappedText($canvas, $fontRegular, 15, 200, 760, 500, $description, $black, 27);
        $noteText = $note !== '' ? $note : $paymentMethod . ' | ' . $transactionId;
        $this->drawWrappedText($canvas, $fontRegular, 14, 755, 760, 140, $noteText, $black, 24);
        $this->drawRightAlignedText($canvas, $fontRegular, 16, 1100, 790, number_format($amount, 0, ',', '.'), $black);

        $summaryRows = [
            ['- Công nợ kỳ này:', $amount],
            ['- Nợ kỳ trước:', 0],
            ['- Khấu trừ kỳ trước:', 0],
            ['- Khấu trừ kỳ này:', 0],
            ['- Tổng cộng:', $amount],
        ];

        $rowY = 945;
        foreach ($summaryRows as $index => [$label, $value]) {
            $font = $index === array_key_last($summaryRows) ? $fontBold : $fontRegular;
            imagettftext($canvas, 16, 0, $summaryLabelX, $rowY, $black, $font, $label);
            $this->drawRightAlignedText($canvas, $font, 16, $summaryValueX, $rowY, number_format($value, 0, ',', '.'), $black);
            $rowY += 48;
        }

        $words = ucfirst(number_to_vietnamese_words($amount));
        imagettftext($canvas, 16, 0, 115, 1385, $black, $fontBold, '- Viết bằng chữ:');
        imagettftext($canvas, 16, 0, 300, 1385, $black, $fontRegular, $words);

        $this->centerText(
            $canvas,
            $fontBold,
            15,
            620,
            1470,
            '*Vui lòng kiểm tra đúng số tiền trước khi thanh toán và lưu lại biên lai PDF',
            $red
        );

        $footer = 'In: ' . $issueDate->format('d/m/Y') . ' · Người lập: ' . $preparedBy;
        $this->centerText($canvas, $fontItalic, 14, 620, 1525, $footer, $black);

        ob_start();
        imagejpeg($canvas, null, 92);
        $jpegData = (string) ob_get_clean();
        imagedestroy($canvas);

        return $this->wrapJpegInPdf($jpegData, self::PAGE_WIDTH, self::PAGE_HEIGHT);
    }

    private function renderFallbackPdf(PaymentReceipt $receipt): string
    {
        $student = $receipt->payment?->studentFee?->student;
        $payment = $receipt->payment;
        $issueDate = $receipt->payment_date instanceof Carbon
            ? $receipt->payment_date
            : Carbon::parse($receipt->payment_date);

        $schoolYear = (string) ($receipt->school_year ?: ($payment?->studentFee?->feeCollection?->schoolYear?->name ?? ''));
        $studentName = (string) ($receipt->student_name ?: ($student?->fullname ?? ''));
        $className = (string) ($receipt->class_name ?: ($student?->class_name ?? ''));
        $studentCode = (string) ($student?->student_code ?? '---');
        $birthdate = $student?->birthdate ? $student->birthdate->format('d/m/Y') : 'Chưa cập nhật';
        $feeTypeName = (string) ($receipt->fee_type_name ?: ($payment?->studentFee?->feeCollection?->feeType?->name ?? 'Học phí'));
        $amount = (float) $receipt->amount;
        $transactionId = (string) ($payment?->transaction_id ?? 'N/A');
        $paymentMethod = $payment?->payment_method === 'payos' ? 'QR PayOS' : 'Tiền mặt';
        $note = (string) ($payment?->note ?: '');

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

        $writeLine('GIẤY BÁO THU VÀ THANH TOÁN', 'F2', 18, 52, 26, 72);
        $writeLine('Trường Thực Hành Sư Phạm - Trà Vinh', 'F1', 11, 52, 18, 90);
        $writeLine('Số biên lai: ' . ($receipt->receipt_number ?: '---'), 'F1', 11, 52, 18, 90);
        $writeLine('Ngày in: ' . $issueDate->format('d/m/Y'), 'F1', 11, 52, 18, 90);

        $skip(8);
        $writeLine('Thông tin học sinh', 'F2', 13, 52, 20, 90);
        $writeLine('Học sinh: ' . $studentName);
        $writeLine('Mã học sinh: ' . $studentCode);
        $writeLine('Lớp: ' . ($className !== '' ? $className : '---'));
        $writeLine('Ngày sinh: ' . $birthdate);
        if ($schoolYear !== '') {
            $writeLine('Niên học: ' . $schoolYear);
        }

        $skip(8);
        $writeLine('Thông tin thanh toán', 'F2', 13, 52, 20, 90);
        $writeLine('Khoản thu: ' . $feeTypeName);
        $writeLine('Số tiền: ' . number_format($amount, 0, ',', '.') . ' VND');
        $writeLine('Mã giao dịch: ' . $transactionId);
        $writeLine('Phương thức thanh toán: ' . $paymentMethod);

        if (trim($note) !== '') {
            $writeLine('Ghi chú: ' . $note, 'F1', 10.5, 52, 17, 96);
        }

        $skip(8);
        $writeLine('Tổng hợp', 'F2', 13, 52, 20, 90);
        $writeLine('Công nợ kỳ này: ' . number_format($amount, 0, ',', '.') . ' VND');
        $writeLine('Nợ kỳ trước: 0 VND');
        $writeLine('Khấu trừ kỳ trước: 0 VND');
        $writeLine('Khấu trừ kỳ này: 0 VND');
        $writeLine('Tổng cộng: ' . number_format($amount, 0, ',', '.') . ' VND');
        $writeLine('Viết bằng chữ: ' . ucfirst(number_to_vietnamese_words($amount)), 'F1', 10.5, 52, 17, 96);

        $skip(10);
        $writeLine('Ghi chú hệ thống', 'F2', 13, 52, 20, 90);
        $writeLine('PDF này là bản dự phòng văn bản do máy chủ chưa bật thư viện đồ họa GD.', 'F1', 10.5, 52, 17, 96);
        $writeLine('Người lập: ' . self::PREPARED_BY, 'F1', 10.5, 52, 17, 96);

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
        ];

        foreach ($requiredFunctions as $function) {
            if (!function_exists($function)) {
                throw new \RuntimeException('Thiếu thư viện đồ họa GD: ' . $function);
            }
        }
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
        $pageHeight = 841.89;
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
