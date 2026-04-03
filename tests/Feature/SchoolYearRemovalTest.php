<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolYearRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_school_year_index_route_is_not_available(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tuition/school-years')
            ->assertNotFound();
    }

    public function test_dashboard_sidebar_no_longer_shows_school_year_link(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.dashboard'));

        $response->assertOk();
        $response->assertDontSee('/admin/tuition/school-years');
    }

    public function test_legacy_school_year_store_route_is_not_available(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this
            ->actingAs($admin)
            ->post('/admin/tuition/school-years', [
                'name' => '2026-2027',
                'start_year' => 2026,
                'end_year' => 2027,
                'is_active' => 1,
            ]);

        $response->assertNotFound();
        $this->assertDatabaseCount('school_years', 0);
    }
}
