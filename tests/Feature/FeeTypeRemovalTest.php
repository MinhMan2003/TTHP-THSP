<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeTypeRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_fee_type_index_route_is_not_available(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tuition/fee-types')
            ->assertNotFound();
    }

    public function test_dashboard_sidebar_no_longer_shows_fee_type_link(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.dashboard'));

        $response->assertOk();
        $response->assertDontSee('/admin/tuition/fee-types');
    }

    public function test_legacy_fee_type_store_route_is_not_available(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->post('/admin/tuition/fee-types', [
                'name' => 'Khoan thu thu nghiem',
                'amount' => 100000,
            ]);

        $response->assertNotFound();
        $this->assertDatabaseCount('fee_types', 0);
    }
}
