<?php

namespace App\Services;

use App\Models\FeeNoticeTemplate;
use Illuminate\Support\Collection;

class FeeNoticeTemplateService
{
    public const TEMPLATE_KEY_MANUAL = 'fee_notice_email_manual';
    public const TEMPLATE_KEY_DUE = 'fee_notice_email_due';
    public const TEMPLATE_KEY_OVERDUE = 'fee_notice_email_overdue';

    public function definitions(): array
    {
        return [
            self::TEMPLATE_KEY_MANUAL => [
                'label' => 'Nhắc nợ thủ công',
                'description' => 'Dùng khi admin hoặc kế toán chủ động gửi email từ màn hình học phí hoặc báo cáo.',
                'defaults' => [
                    'subject_template' => 'Bảng kê học phí - {{student_name}} - {{school_name}}',
                    'heading_template' => 'Kính gửi Quý phụ huynh học sinh {{student_name}}',
                    'intro_template' => 'Nhà trường gửi bảng kê học phí tổng hợp để phụ huynh tiện theo dõi tình hình đã thu và còn phải thu của học sinh.',
                    'qr_intro_template' => 'Phụ huynh có thể quét mã QR dưới đây để thanh toán phần còn nợ. Sau khi thanh toán thành công, hệ thống sẽ cập nhật vào hồ sơ học phí.',
                    'attachment_note_template' => 'Hệ thống đã đính kèm file PDF bảng kê học phí. Nếu thiết bị hỗ trợ, phụ huynh có thể mở file để lưu trữ hoặc in ra đối chiếu.',
                    'no_attachment_note_template' => 'Hiện tại máy chủ chưa tạo được file PDF đính kèm, nhưng thông tin học phí và mã QR thanh toán vẫn có ngay trong email này.',
                    'closing_template' => 'Nếu học sinh đã đóng đủ, email này được gửi để phụ huynh đối chiếu hồ sơ. Nếu cần hỗ trợ thêm, vui lòng liên hệ bộ phận kế toán của nhà trường.',
                    'signature_template' => "Trân trọng,\n{{school_name}}",
                ],
            ],
            self::TEMPLATE_KEY_DUE => [
                'label' => 'Nhắc sắp đến hạn',
                'description' => 'Dùng cho lịch tự động nhắc các khoản học phí sắp đến hạn thanh toán.',
                'defaults' => [
                    'subject_template' => 'Nhắc học phí sắp đến hạn - {{student_name}} - {{school_name}}',
                    'heading_template' => 'Phụ huynh vui lòng theo dõi học phí của {{student_name}}',
                    'intro_template' => 'Nhà trường xin nhắc khoản học phí của học sinh hiện còn {{remaining_amount}} và sắp đến hạn thanh toán. Phụ huynh vui lòng thu xếp để tránh gián đoạn đối soát.',
                    'qr_intro_template' => 'Mã QR thanh toán đang còn hiệu lực đến {{expires_at}}. Phụ huynh có thể thanh toán ngay để hệ thống tự động cập nhật công nợ.',
                    'attachment_note_template' => 'Bảng kê chi tiết đã được đính kèm để phụ huynh đối chiếu trước hạn thanh toán.',
                    'no_attachment_note_template' => 'Nếu chưa xem được file đính kèm, phụ huynh vẫn có thể tham khảo thông tin tổng hợp và mã QR trong email này.',
                    'closing_template' => 'Trường hợp phụ huynh đã thanh toán nhưng hệ thống chưa kịp cập nhật, vui lòng bỏ qua email này hoặc liên hệ bộ phận kế toán để được hỗ trợ.',
                    'signature_template' => "Trân trọng,\nBộ phận kế toán - {{school_name}}",
                ],
            ],
            self::TEMPLATE_KEY_OVERDUE => [
                'label' => 'Nhắc quá hạn',
                'description' => 'Dùng cho lịch tự động hoặc gửi lại các khoản học phí đã quá hạn thanh toán.',
                'defaults' => [
                    'subject_template' => 'Nhắc học phí quá hạn - {{student_name}} - {{school_name}}',
                    'heading_template' => 'Thông báo công nợ quá hạn của học sinh {{student_name}}',
                    'intro_template' => 'Theo dữ liệu hiện tại, học sinh {{student_name}} vẫn còn công nợ học phí {{remaining_amount}} đã quá hạn thanh toán. Nhà trường kính đề nghị phụ huynh kiểm tra và hoàn tất trong thời gian sớm nhất.',
                    'qr_intro_template' => 'Phụ huynh có thể sử dụng mã QR dưới đây để thanh toán ngay. Sau khi giao dịch thành công, hệ thống sẽ tự động cập nhật biên nhận và trạng thái công nợ.',
                    'attachment_note_template' => 'Email có đính kèm bảng kê chi tiết để phụ huynh tiện đối chiếu từng khoản thu còn tồn.',
                    'no_attachment_note_template' => 'Nếu file đính kèm chưa khả dụng, phụ huynh vẫn có thể xem nội dung tóm tắt và thanh toán trực tiếp bằng mã QR trong email.',
                    'closing_template' => 'Nếu phụ huynh đã thanh toán hoặc cần đối chiếu lại dữ liệu, vui lòng liên hệ bộ phận kế toán của nhà trường để được hỗ trợ ngay.',
                    'signature_template' => "Trân trọng,\nBộ phận kế toán - {{school_name}}",
                ],
            ],
        ];
    }

    public function allowedKeys(): array
    {
        return array_keys($this->definitions());
    }

    public function defaults(string $templateKey = self::TEMPLATE_KEY_MANUAL): array
    {
        $definition = $this->definitions()[$templateKey] ?? $this->definitions()[self::TEMPLATE_KEY_MANUAL];

        return array_merge([
            'template_key' => $templateKey,
            'channel' => 'email',
            'locale' => 'vi',
        ], $definition['defaults']);
    }

    public function placeholderLabels(): array
    {
        return [
            '{{student_name}}' => 'Họ tên học sinh',
            '{{student_code}}' => 'Mã học sinh',
            '{{class_name}}' => 'Lớp',
            '{{remaining_amount}}' => 'Số còn nợ',
            '{{paid_amount}}' => 'Số đã thu',
            '{{total_amount}}' => 'Tổng phải thu',
            '{{notice_number}}' => 'Mã phiếu',
            '{{transaction_id}}' => 'Mã thanh toán / QR',
            '{{expires_at}}' => 'Thời gian hết hạn QR',
            '{{school_name}}' => 'Tên trường',
        ];
    }

    public function resolveTemplateKey(array $options = []): string
    {
        $explicitKey = trim((string) ($options['template_key'] ?? ''));
        if (in_array($explicitKey, $this->allowedKeys(), true)) {
            return $explicitKey;
        }

        $scope = strtolower(trim((string) ($options['reminder_scope'] ?? '')));
        $source = strtolower(trim((string) ($options['source'] ?? '')));

        if (in_array($scope, ['overdue', 'filtered_overdue'], true) || str_contains($source, 'overdue')) {
            return self::TEMPLATE_KEY_OVERDUE;
        }

        if (in_array($scope, ['due', 'filtered_due'], true) || str_contains($source, 'scheduled_due')) {
            return self::TEMPLATE_KEY_DUE;
        }

        return self::TEMPLATE_KEY_MANUAL;
    }

    public function current(string $templateKey = self::TEMPLATE_KEY_MANUAL): FeeNoticeTemplate
    {
        return FeeNoticeTemplate::query()->firstOrCreate(
            ['template_key' => $templateKey],
            $this->defaults($templateKey)
        );
    }

    public function currentTemplates(): Collection
    {
        return collect($this->allowedKeys())
            ->mapWithKeys(fn (string $templateKey) => [$templateKey => $this->current($templateKey)]);
    }

    public function update(array $attributes, ?int $updatedByUserId = null, string $templateKey = self::TEMPLATE_KEY_MANUAL): FeeNoticeTemplate
    {
        $template = $this->current($templateKey);
        $defaults = $this->defaults($templateKey);

        $template->fill([
            'channel' => $defaults['channel'],
            'locale' => $defaults['locale'],
            'subject_template' => trim((string) ($attributes['subject_template'] ?? $defaults['subject_template'])),
            'heading_template' => trim((string) ($attributes['heading_template'] ?? $defaults['heading_template'])),
            'intro_template' => trim((string) ($attributes['intro_template'] ?? $defaults['intro_template'])),
            'qr_intro_template' => trim((string) ($attributes['qr_intro_template'] ?? $defaults['qr_intro_template'])),
            'attachment_note_template' => trim((string) ($attributes['attachment_note_template'] ?? $defaults['attachment_note_template'])),
            'no_attachment_note_template' => trim((string) ($attributes['no_attachment_note_template'] ?? $defaults['no_attachment_note_template'])),
            'closing_template' => trim((string) ($attributes['closing_template'] ?? $defaults['closing_template'])),
            'signature_template' => trim((string) ($attributes['signature_template'] ?? $defaults['signature_template'])),
            'updated_by_user_id' => $updatedByUserId,
        ])->save();

        return $template->fresh();
    }

    public function previewVariables(): array
    {
        return [
            'student_name' => 'Nguyễn Văn A',
            'student_code' => 'MN25A001',
            'class_name' => 'Mầm A',
            'remaining_amount' => number_format(1200000, 0, ',', '.') . 'đ',
            'paid_amount' => number_format(800000, 0, ',', '.') . 'đ',
            'total_amount' => number_format(2000000, 0, ',', '.') . 'đ',
            'notice_number' => 'PTHS-MN25A001-' . now()->format('Ymd'),
            'transaction_id' => '260325123456789',
            'expires_at' => now()->addDay()->format('d/m/Y H:i'),
            'school_name' => config('app.name', 'Trường Thực Hành Sư Phạm'),
        ];
    }

    public function renderedPreview(FeeNoticeTemplate|array|null $template = null, ?string $templateKey = null): array
    {
        return $this->render($template ?? $this->defaults($templateKey ?? self::TEMPLATE_KEY_MANUAL), $this->previewVariables(), $templateKey);
    }

    public function renderedPreviews(): array
    {
        $templates = $this->currentTemplates();
        $previews = [];

        foreach ($templates as $templateKey => $template) {
            $previews[$templateKey] = $this->renderedPreview($template, $templateKey);
        }

        return $previews;
    }

    public function render(FeeNoticeTemplate|array|null $template, array $variables, ?string $templateKey = null): array
    {
        $resolvedTemplateKey = $templateKey;

        if ($template instanceof FeeNoticeTemplate) {
            $resolvedTemplateKey ??= (string) $template->template_key;
            $source = $template->only(array_keys($this->defaults($resolvedTemplateKey)));
        } elseif (is_array($template)) {
            $resolvedTemplateKey ??= (string) ($template['template_key'] ?? self::TEMPLATE_KEY_MANUAL);
            $source = $template;
        } else {
            $resolvedTemplateKey ??= self::TEMPLATE_KEY_MANUAL;
            $source = $this->defaults($resolvedTemplateKey);
        }

        $defaults = $this->defaults($resolvedTemplateKey);
        $rendered = [];

        foreach ([
            'subject_template' => 'subject',
            'heading_template' => 'heading',
            'intro_template' => 'intro',
            'qr_intro_template' => 'qr_intro',
            'attachment_note_template' => 'attachment_note',
            'no_attachment_note_template' => 'no_attachment_note',
            'closing_template' => 'closing',
            'signature_template' => 'signature',
        ] as $field => $outputKey) {
            $templateValue = (string) ($source[$field] ?? $defaults[$field]);
            $rendered[$outputKey] = $this->interpolate($templateValue, $variables);
        }

        $rendered['signature_lines'] = preg_split('/\r\n|\r|\n/', $rendered['signature']) ?: [];

        return $rendered;
    }

    protected function interpolate(string $template, array $variables): string
    {
        $replacements = [];

        foreach ($variables as $key => $value) {
            $replacements['{{' . $key . '}}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }
}
