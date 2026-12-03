<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SpatieDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function actingAsSuperAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_authorization_is_enforced_on_spatie_dashboard_endpoints(): void
    {
        $this->getJson('/api/v1/admin/roles')->assertUnauthorized();

        $regularUser = User::factory()->create();
        Sanctum::actingAs($regularUser);

        $this->getJson('/api/v1/admin/roles')->assertForbidden();
        $this->postJson('/api/v1/admin/permissions', ['name' => 'articles.create'])->assertForbidden();

        $regularUser->givePermissionTo('roles.view');

        $this->getJson('/api/v1/admin/roles')->assertOk();
        $this->postJson('/api/v1/admin/roles', ['name' => 'editor'])->assertForbidden();
    }

    public function test_super_admin_can_crud_permissions(): void
    {
        $this->actingAsSuperAdmin();

        $createResponse = $this->postJson('/api/v1/admin/permissions', [
            'name' => 'articles.publish',
        ]);

        $createResponse->assertCreated()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJsonPath('data.name', 'articles.publish')
            ->assertJsonPath('data.guard_name', 'web');

        $permissionId = $createResponse->json('data.id');

        $this->postJson('/api/v1/admin/permissions', [
            'name' => 'articles.publish',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->getJson('/api/v1/admin/permissions?search=articles')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'articles.publish');

        $this->getJson("/api/v1/admin/permissions/{$permissionId}")
            ->assertOk()
            ->assertJsonPath('data.id', $permissionId);

        $this->putJson("/api/v1/admin/permissions/{$permissionId}", [
            'name' => 'articles.archive',
        ])->assertOk()
            ->assertJsonPath('data.name', 'articles.archive');

        $this->deleteJson("/api/v1/admin/permissions/{$permissionId}")
            ->assertOk();

        $this->assertDatabaseMissing('permissions', ['id' => $permissionId]);
    }

    public function test_super_admin_can_crud_roles_and_sync_permissions(): void
    {
        $this->actingAsSuperAdmin();

        Permission::findOrCreate('posts.view', 'web');
        Permission::findOrCreate('posts.create', 'web');

        $createResponse = $this->postJson('/api/v1/admin/roles', [
            'name' => 'editor',
            'permissions' => ['posts.view'],
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'editor')
            ->assertJsonCount(1, 'data.permissions')
            ->assertJsonPath('data.permissions.0.name', 'posts.view');

        $roleId = $createResponse->json('data.id');

        $this->getJson('/api/v1/admin/roles?search=editor')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permissions_count', 1);

        $this->putJson("/api/v1/admin/roles/{$roleId}", [
            'name' => 'senior-editor',
        ])->assertOk()
            ->assertJsonPath('data.name', 'senior-editor');

        $this->putJson("/api/v1/admin/roles/{$roleId}/permissions", [
            'permissions' => ['posts.view', 'posts.create'],
        ])->assertOk()
            ->assertJsonCount(2, 'data.permissions');

        $this->deleteJson("/api/v1/admin/roles/{$roleId}")
            ->assertOk();

        $this->assertDatabaseMissing('roles', ['id' => $roleId]);
    }

    public function test_protected_super_admin_role_cannot_be_renamed_or_deleted(): void
    {
        $this->actingAsSuperAdmin();

        $superAdminRole = Role::findByName('super-admin', 'web');

        $this->putJson("/api/v1/admin/roles/{$superAdminRole->id}", [
            'name' => 'renamed-super-admin',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->deleteJson("/api/v1/admin/roles/{$superAdminRole->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_super_admin_can_manage_user_roles_and_direct_permissions(): void
    {
        $this->actingAsSuperAdmin();

        $targetUser = User::factory()->create([
            'name' => 'Target Member',
            'username' => 'target_member',
        ]);

        $p1 = Permission::findOrCreate('reports.view', 'web');
        Permission::findOrCreate('reports.export', 'web');
        $moderatorRole = Role::create(['name' => 'moderator', 'guard_name' => 'web']);
        $moderatorRole->givePermissionTo('reports.view');

        $this->putJson("/api/v1/admin/users/{$targetUser->id}/roles", [
            'roles' => ['moderator'],
        ])->assertOk()
            ->assertJsonPath('data.roles.0.name', 'moderator')
            ->assertJsonPath('data.effective_permissions', ['reports.view']);

        $this->postJson("/api/v1/admin/users/{$targetUser->id}/roles", [
            'roles' => ['admin'],
        ])->assertOk()
            ->assertJsonCount(2, 'data.roles');

        $this->deleteJson("/api/v1/admin/users/{$targetUser->id}/roles/{$moderatorRole->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.roles');

        $this->putJson("/api/v1/admin/users/{$targetUser->id}/permissions", [
            'permissions' => ['reports.export'],
        ])->assertOk()
            ->assertJsonCount(1, 'data.direct_permissions');

        $this->postJson("/api/v1/admin/users/{$targetUser->id}/permissions", [
            'permissions' => ['reports.view'],
        ])->assertOk()
            ->assertJsonCount(2, 'data.direct_permissions');

        $this->deleteJson("/api/v1/admin/users/{$targetUser->id}/permissions/{$p1->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.direct_permissions');

        $this->getJson('/api/v1/admin/users?search=target_member')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $targetUser->id);

        $this->getJson("/api/v1/admin/users/{$targetUser->id}/access")
            ->assertOk()
            ->assertJsonPath('data.id', $targetUser->id);
    }

    public function test_authenticated_user_can_fetch_their_own_access_summary(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/me/access')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles.0.name', 'admin');
    }
}
