<?php

namespace Tests\Feature;

use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeCollectionsPageEncodingTest extends TestCase
{
    use RefreshDatabase;

    public function test_fee_collections_page_renders_utf8_vietnamese_copy(): void
    {
        $admin = $this->createAdminAndReferenceData();

        $response = $this
            ->actingAs($admin)
            ->withCookie('ui_locale', 'vi')
            ->get(route('admin.tuition.fee-collections.index'));

        $response->assertOk();
        $response->assertSee('lang="vi"', false);
        $response->assertSeeText('Quản lý đợt thu');
        $response->assertSeeText('Danh sách đợt thu');
        $response->assertSeeText('Tạo đợt thu');
        $response->assertDontSeeText('Quáº£n lÃ½');
        $response->assertDontSeeText('Danh sÃ¡ch');
    }

    public function test_fee_collections_page_uses_english_copy_from_preferences(): void
    {
        $admin = $this->createAdminAndReferenceData();

        $response = $this
            ->actingAs($admin)
            ->withCookie('ui_locale', 'en')
            ->get(route('admin.tuition.fee-collections.index'));

        $response->assertOk();
        $response->assertSee('lang="en"', false);
        $response->assertSeeText('Fee collection management');
        $response->assertSeeText('Fee collection list');
        $response->assertSeeText('Create collection');
        $response->assertSeeText('Navigation');
        $response->assertSeeText('Students');
        $response->assertSeeText('Collections');
        $response->assertSeeText('Personal profile');
        $response->assertSeeText('Sign out');
        $response->assertDontSeeText('Quản lý đợt thu');
        $response->assertDontSeeText('Danh sách đợt thu');
    }

    private function createAdminAndReferenceData(): User
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        SchoolYear::create([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        FeeType::create([
            'name' => 'Học phí thử',
            'description' => 'Khoản thu kiểm tra mã hóa',
            'amount' => 100000,
            'is_active' => true,
        ]);

        return $admin;
    }
}