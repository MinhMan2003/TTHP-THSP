<?php

namespace Tests\Feature;

use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_legacy_reports_route_is_not_available(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tuition/reports')
            ->assertNotFound();
    }

    public function test_statistics_page_contains_merged_report_summary_section(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.statistics.index', [
                'school_year' => $schoolYear->id,
            ]));

        $response->assertOk();
        $response->assertSee('T&#7893;ng h&#7907;p t&#236;nh h&#236;nh thu', false);
        $response->assertSee('G&#7897;p d&#7919; li&#7879;u t&#7915; m&#224;n b&#225;o c&#225;o c&#361; v&#224;o th&#7889;ng k&#234;.', false);
    }
}
