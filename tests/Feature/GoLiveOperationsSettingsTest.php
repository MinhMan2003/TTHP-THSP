<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OperationsReadinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoLiveOperationsSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config()->set('operations.backup.disk', 'local');
        config()->set('operations.backup.path', 'ops-settings-test');
        config()->set('operations.backup.retention_days', 7);
    }

    public function test_admin_can_open_settings_page_and_see_backup_health_and_checklist_cards(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tuition.settings.index'))
            ->assertOk()
            ->assertSeeText('Backup dữ liệu')
            ->assertSeeText('Health Check Go-Live')
            ->assertSeeText('Checklist Go-Live');
    }

    public function test_admin_can_trigger_manual_backup_from_settings(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tuition.settings.backup.run'))
            ->assertRedirect(route('admin.tuition.settings.index'));

        $files = Storage::disk('local')->allFiles('ops-settings-test');

        $this->assertCount(1, $files);
    }

    public function test_admin_can_run_operations_health_check_from_settings(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Cache::forget(OperationsReadinessService::CACHE_KEY);

        $this->actingAs($admin)
            ->post(route('admin.tuition.settings.operations-health.run'))
            ->assertRedirect(route('admin.tuition.settings.index'));

        $this->assertIsArray(Cache::get(OperationsReadinessService::CACHE_KEY));
    }
}
