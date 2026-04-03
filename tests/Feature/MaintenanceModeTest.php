<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SiteMaintenance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    protected string $maintenanceStatePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->maintenanceStatePath = storage_path('framework/testing/maintenance-' . uniqid('', true) . '.json');
        config()->set('site_maintenance.state_path', $this->maintenanceStatePath);

        if (is_file($this->maintenanceStatePath)) {
            @unlink($this->maintenanceStatePath);
        }
    }

    protected function tearDown(): void
    {
        if (is_file($this->maintenanceStatePath)) {
            @unlink($this->maintenanceStatePath);
        }

        parent::tearDown();
    }

    public function test_public_routes_show_maintenance_page_when_enabled(): void
    {
        app(SiteMaintenance::class)->update([
            'enabled' => true,
            'title' => 'Bảo trì hệ thống học phí',
            'message' => 'Vui lòng quay lại sau khi nhà trường hoàn tất cập nhật.',
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(503);
        $response->assertSeeText('Bảo trì hệ thống học phí');
        $response->assertSeeText('Vui lòng quay lại sau khi nhà trường hoàn tất cập nhật.');
    }

    public function test_login_page_stays_accessible_during_maintenance(): void
    {
        app(SiteMaintenance::class)->update([
            'enabled' => true,
        ]);

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee(route('password.request'));
    }

    public function test_admin_can_access_settings_page_during_maintenance(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        app(SiteMaintenance::class)->update([
            'enabled' => true,
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.settings.index'));

        $response->assertOk();
        $response->assertSeeText('Chế độ bảo trì');
    }

    public function test_admin_can_update_maintenance_mode_from_settings(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.settings.maintenance.update'), [
                'enabled' => '1',
                'title' => 'Tạm dừng để nâng cấp',
                'message' => 'Hệ thống đang được bảo trì trong thời gian ngắn.',
                'estimated_back_at' => '2026-03-23T23:15',
            ]);

        $response->assertRedirect(route('admin.tuition.settings.index'));

        $state = app(SiteMaintenance::class)->state();

        $this->assertTrue($state['enabled']);
        $this->assertSame('Tạm dừng để nâng cấp', $state['title']);
        $this->assertSame('Hệ thống đang được bảo trì trong thời gian ngắn.', $state['message']);
        $this->assertSame($admin->id, $state['updated_by_id']);
        $this->assertSame($admin->name, $state['updated_by_name']);
        $this->assertNotNull($state['estimated_back_at']);
    }
}
