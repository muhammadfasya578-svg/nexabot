<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminRBACPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles and permissions using our seeder
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    /**
     * Test that default roles are created.
     */
    public function test_default_roles_exist()
    {
        $this->assertTrue(Role::where('name', 'Super Admin')->exists());
        $this->assertTrue(Role::where('name', 'Admin')->exists());
        $this->assertTrue(Role::where('name', 'Developer')->exists());
        $this->assertTrue(Role::where('name', 'Support')->exists());
        $this->assertTrue(Role::where('name', 'Finance')->exists());
        $this->assertTrue(Role::where('name', 'Marketing')->exists());
        $this->assertTrue(Role::where('name', 'Owner')->exists());
    }

    /**
     * Test that default permissions are created.
     */
    public function test_default_permissions_exist()
    {
        $this->assertTrue(Permission::where('name', 'dashboard.view')->exists());
        $this->assertTrue(Permission::where('name', 'client.view')->exists());
        $this->assertTrue(Permission::where('name', 'billing.view')->exists());
        $this->assertTrue(Permission::where('name', 'ai.view')->exists());
        $this->assertTrue(Permission::where('name', 'partner.view')->exists());
    }

    /**
     * Test that the default Super Admin user is created and assigned correctly.
     */
    public function test_default_super_admin_created()
    {
        $superAdmin = User::where('email', 'admin@nexabot.click')->first();
        $this->assertNotNull($superAdmin);
        $this->assertTrue($superAdmin->hasRole('Super Admin'));
    }

    /**
     * Test middleware restrictions on admin routes.
     */
    public function test_unauthorized_user_cannot_access_protected_admin_routes()
    {
        // Support role doesn't have billing.view permission
        $supportUser = User::factory()->create();
        $supportUser->assignRole('Support');

        $response = $this->actingAs($supportUser)
            ->get(route('admin.billing.index'));

        // Should return 403 Forbidden
        $response->assertStatus(403);
    }

    /**
     * Test authorized user can access protected admin routes.
     */
    public function test_authorized_user_can_access_protected_admin_routes()
    {
        // Finance role has billing.view permission
        $financeUser = User::factory()->create();
        $financeUser->assignRole('Finance');

        $response = $this->actingAs($financeUser)
            ->get(route('admin.billing.index'));

        $response->assertStatus(200);
    }

    /**
     * Test Super Admin bypass gate.
     */
    public function test_super_admin_can_access_all_routes()
    {
        $superAdmin = User::where('email', 'admin@nexabot.click')->first();

        // Super Admin should be able to access billing even if permissions aren't explicitly assigned because of Gate::before
        $response = $this->actingAs($superAdmin)
            ->get(route('admin.billing.index'));

        $response->assertStatus(200);
    }
}
