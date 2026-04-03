<?php

namespace Tests\Feature;

use App\Mail\FeeNoticeMail;
use Tests\TestCase;

class FeeNoticeMailTest extends TestCase
{
    public function test_fee_notice_mail_uses_remote_qr_url_without_inline_image_embedding(): void
    {
        $mail = new FeeNoticeMail(
            [
                'student_code' => 'MN26A016',
                'fullname' => 'Hoang Minh Viet',
                'class_name' => '1A',
                'email' => 'parent@example.test',
            ],
            null,
            null,
            10000,
            10000,
            [
                'checkout_url' => 'https://payos.test/checkout/900001201',
                'qr_image_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=QR-900001201',
            ],
            []
        );

        $mail->assertDontSeeInHtml('data:image/png;base64,', false);
        $mail->assertSeeInHtml('src="https://api.qrserver.com/v1/create-qr-code/?size=320x320&amp;data=QR-900001201"', false);
    }

    public function test_fee_notice_mail_renders_fee_statement_rows_in_email_body(): void
    {
        $mail = new FeeNoticeMail(
            [
                'student_code' => 'MN26A016',
                'fullname' => 'Hoang Minh Viet',
                'class_name' => '1A',
                'email' => 'parent@example.test',
            ],
            null,
            null,
            70000,
            70000,
            [
                'transaction_id' => '260402153513632',
            ],
            [],
            [
                [
                    'name' => 'Học phí tháng 4',
                    'school_year' => '2025-2026',
                    'semester' => 'Tháng 4',
                    'due_date' => '20/09/2025',
                    'amount' => 10000,
                    'remaining_amount' => 10000,
                    'status_key' => 'unpaid',
                    'status_label' => 'Chưa đóng',
                ],
                [
                    'name' => 'Tiền ăn bán trú',
                    'school_year' => '2025-2026',
                    'semester' => 'Tháng 4',
                    'due_date' => '20/09/2025',
                    'amount' => 60000,
                    'remaining_amount' => 60000,
                    'status_key' => 'unpaid',
                    'status_label' => 'Chưa đóng',
                ],
            ]
        );

        $mail->assertSeeInHtml('Chi tiết bảng kê');
        $mail->assertSeeInHtml('Học phí tháng 4');
        $mail->assertSeeInHtml('Tiền ăn bán trú');
        $mail->assertSeeInHtml('Chưa đóng');
    }
}
