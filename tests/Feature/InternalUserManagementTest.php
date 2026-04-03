<?php

namespace Tests\Feature;

use App\Models\ParentAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_management_index_only_lists_internal_accounts(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'name' => 'Admin Internal',
            'email' => 'admin-internal@example.test',
        ]);

        $accountant = User::factory()->create([
            'role' => User::ROLE_ACCOUNTANT,
            'name' => 'Accountant Internal',
            'email' => 'accountant-internal@example.test',
        ]);

        $parent = ParentAccount::create([
            'name' => 'Parent Hidden',
            'email' => 'parent-hidden@example.test',
            'password' => 'Secret123',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSeeText('Quản lý tài khoản nội bộ');
        $response->assertSeeText($accountant->name);
        $response->assertDontSeeText($parent->name);
        $response->assertDontSeeText($parent->email);
    }

    public function test_parent_account_cannot_be_opened_from_internal_user_management_routes(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $parent = User::factory()->create([
            'role' => User::ROLE_PARENT,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $parent))
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $parent))
            ->assertNotFound();
    }
}
