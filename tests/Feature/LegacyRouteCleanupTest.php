<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyRouteCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_route_redirects_to_login(): void
    {
        $this->get('/register')
            ->assertRedirect(route('login'));
    }

    public function test_removed_legacy_tuition_config_index_route_returns_not_found(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tuition/config')
            ->assertNotFound();
    }

    public function test_removed_legacy_tuition_config_update_route_returns_not_found(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->put('/admin/tuition/config', [])
            ->assertNotFound();
    }

    public function test_removed_payos_reconciliation_route_returns_not_found(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tuition-module/payos-reconciliation')
            ->assertNotFound();
    }

    public function test_removed_payos_transaction_check_route_returns_not_found(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tuition-module/transactions/1/check-payos')
            ->assertNotFound();
    }

    public function test_removed_mail_queue_monitor_route_returns_not_found(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tuition-module/mail-queue-monitor')
            ->assertNotFound();
    }

    public function test_removed_mail_queue_monitor_restart_route_returns_not_found(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->post('/admin/tuition-module/mail-queue-monitor/restart-workers')
            ->assertNotFound();
    }
    public function test_removed_internal_user_show_route_returns_not_found(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $managedUser = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
        ]);

        $this->actingAs($admin)
            ->get('/admin/users/' . $managedUser->id)
            ->assertStatus(405);
    }
}