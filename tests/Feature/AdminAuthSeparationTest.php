<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminAuthSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $billingView = Permission::firstOrCreate(['name' => 'billing.view', 'guard_name' => 'web']);
        $dashView = Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']);
        $adminRole->givePermissionTo([$billingView, $dashView]);
    }

    public function test_admin_login_page_renders_without_google_or_register(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);
        $response->assertSee('Masuk Panel Admin');
        $response->assertDontSee(route('auth.google'));
        $response->assertDontSee('Daftar');
    }

    public function test_admin_can_login_and_logout_with_audit_logs(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('SecretAdmin#2026'),
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('Admin');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'SecretAdmin#2026',
        ]);

        $response->assertRedirect(route('admin.index'));
        $response->assertCookie(config('auth.admin_session_cookie', 'nexabot-admin-session'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'category' => 'admin_auth',
            'activity' => 'Login admin berhasil',
        ]);

        // Admin does not need subscription or workspace context to access /admin/billing
        $this->actingAs($admin, 'admin')
            ->get(route('admin.billing.index'))
            ->assertStatus(200);

        // Logout logs audit
        $this->actingAs($admin, 'admin')
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'category' => 'admin_auth',
            'activity' => 'Logout admin',
        ]);
    }

    public function test_regular_user_rejected_at_admin_login_and_redirected_from_admin_routes(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('UserPass#2026'),
            'email_verified_at' => now(),
        ]);

        // Unauthenticated -> redirect to admin.login
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/billing')->assertRedirect(route('admin.login'));

        // Regular user tries /admin/login -> rejected with generic message + audit
        $response = $this->post(route('admin.login.submit'), [
            'email' => $user->email,
            'password' => 'UserPass#2026',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertGuest('admin');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'category' => 'admin_auth',
            'activity' => 'Percobaan login admin ditolak (bukan role admin atau ditangguhkan)',
        ]);

        // Logged in as web user cannot open /admin
        $this->actingAs($user, 'web')
            ->get('/admin')
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_rejected_at_user_login_and_admin_session_cannot_open_user_dashboard(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('SecretAdmin#2026'),
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('Admin');

        // Admin tries user /login -> rejected
        $response = $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'SecretAdmin#2026',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest('web');

        // Real admin login session does NOT open user dashboard
        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'SecretAdmin#2026',
        ])->assertRedirect(route('admin.index'));

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_admin_login_rate_limit_and_lockout_logged_to_audit(): void
    {
        $email = 'unknown-admin@nexabot.click';
        RateLimiter::clear("admin_login:{$email}|127.0.0.1");
        RateLimiter::clear('admin_login_ip:127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => $email,
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        // 6th attempt triggers lockout
        $locked = $this->post(route('admin.login.submit'), [
            'email' => $email,
            'password' => 'wrong-password',
        ]);

        $locked->assertRedirect();
        $locked->assertSessionHas('error');

        $this->assertDatabaseHas('audit_logs', [
            'category' => 'admin_auth',
            'activity' => 'Login admin diblokir sementara (rate limit/lockout)',
        ]);

        $lockoutLog = AuditLog::where('activity', 'Login admin diblokir sementara (rate limit/lockout)')->first();
        $this->assertNotNull($lockoutLog);
        $this->assertStringNotContainsString('wrong-password', (string) $lockoutLog->detail);
    }
}
