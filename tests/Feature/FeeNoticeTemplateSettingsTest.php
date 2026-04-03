<?php

namespace Tests\Feature;

use App\Models\FeeNoticeTemplate;
use App\Models\User;
use App\Services\FeeNoticeTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeNoticeTemplateSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_settings_page_and_see_all_reminder_template_tools(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.settings.index'));

        $response->assertOk();
        $response->assertSeeText('Mẫu email nhắc nợ');
        $response->assertSeeText('Nhắc nợ thủ công');
        $response->assertSeeText('Nhắc sắp đến hạn');
        $response->assertSeeText('Nhắc quá hạn');
        $response->assertSee('{{student_name}}', false);
        $response->assertSeeText('Xem trước');
    }

    public function test_admin_can_update_due_fee_notice_template_from_settings_page(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.settings.reminder-template.update'), [
                'template_key' => FeeNoticeTemplateService::TEMPLATE_KEY_DUE,
                'subject_template' => 'Nhắc đến hạn học phí - {{student_name}}',
                'heading_template' => 'Kính gửi phụ huynh của {{student_name}}',
                'intro_template' => 'Học sinh {{student_code}} còn nợ {{remaining_amount}}.',
                'qr_intro_template' => 'Quét mã để thanh toán trước {{expires_at}}.',
                'attachment_note_template' => 'File đính kèm đã được gửi.',
                'no_attachment_note_template' => 'Tạm thời chưa có file đính kèm.',
                'closing_template' => 'Vui lòng liên hệ nhà trường nếu cần hỗ trợ.',
                'signature_template' => "Trân trọng,\n{{school_name}}",
            ]);

        $response->assertRedirect(route('admin.tuition.settings.index'));

        $template = FeeNoticeTemplate::query()
            ->where('template_key', FeeNoticeTemplateService::TEMPLATE_KEY_DUE)
            ->first();

        $this->assertNotNull($template);
        $this->assertSame('Nhắc đến hạn học phí - {{student_name}}', $template->subject_template);
        $this->assertSame($admin->id, $template->updated_by_user_id);
    }

    public function test_accountant_cannot_access_admin_only_settings_page(): void
    {
        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);

        $this->actingAs($accountant)
            ->get(route('admin.tuition.settings.index'))
            ->assertForbidden();
    }
}
