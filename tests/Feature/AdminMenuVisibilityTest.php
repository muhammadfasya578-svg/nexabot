<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMenuVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->superAdmin = User::where('email', 'admin@nexabot.click')->firstOrFail();
    }

    public function test_placeholder_admin_routes_return_404(): void
    {
        $placeholderPaths = [
            '/admin/ai-infra',
            '/admin/support',
            '/admin/analytics',
            '/admin/cms',
            '/admin/announcements',
            '/admin/users',
            '/admin/activities',
            '/admin/settings',
            '/admin/invoices',
            '/admin/payments',
            '/admin/plans',
            '/admin/subscriptions',
            '/admin/ai-packages',
        ];

        foreach ($placeholderPaths as $path) {
            $this->actingAs($this->superAdmin, 'admin')
                ->get($path)
                ->assertStatus(404);
        }
    }

    public function test_admin_sidebar_hides_placeholder_menus_and_keeps_active_menus(): void
    {
        $response = $this->actingAs($this->superAdmin, 'admin')
            ->get('/admin');

        $response->assertStatus(200);

        // 8 placeholder menus + empty Dukungan group must not appear
        $response->assertDontSee('AI Infrastructure');
        $response->assertDontSee('Support Tickets');
        $response->assertDontSee('Platform Stats');
        $response->assertDontSee('Landing Page');
        $response->assertDontSee('Announcements');
        $response->assertDontSee('User Management');
        $response->assertDontSee('Activity Log');
        $response->assertDontSee('Platform Settings');
        $response->assertDontSee('Dukungan');
        $response->assertDontSee('Infrastruktur');
        $response->assertDontSee('Invoices');
        $response->assertDontSee('Payments');
        $response->assertDontSee('Subscription Plans');
        $response->assertDontSee('Subscriptions');
        $response->assertDontSee('AI Packages');
        $response->assertDontSee('Role Management');
        $response->assertDontSee('Permission Management');

        // Active menus remain visible
        $response->assertSee('Client Management');
        $response->assertSee('Billing Management');
        $response->assertSee('Testimonials');
        $response->assertSee('Blog Articles');
    }

    public function test_active_admin_pages_open_and_respect_permissions(): void
    {
        $activePaths = [
            '/admin',
            '/admin/clients',
            '/admin/billing',
            '/admin/founding-partners',
            '/admin/blog',
            '/admin/testimonials',
            '/admin/roles',
            '/admin/permissions',
        ];

        foreach ($activePaths as $path) {
            $this->actingAs($this->superAdmin, 'admin')
                ->get($path)
                ->assertStatus(200);
        }

        // Support role has client.view but not billing.view
        $support = User::factory()->create(['email_verified_at' => now()]);
        $support->assignRole('Support');

        $this->actingAs($support, 'admin')
            ->get('/admin/clients')
            ->assertStatus(200);

        $this->actingAs($support, 'admin')
            ->get('/admin/billing')
            ->assertStatus(403);
    }
}
