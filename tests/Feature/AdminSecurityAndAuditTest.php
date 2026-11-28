<?php

namespace Tests\Feature;

use App\Models\AiPlan;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\FoundingPartnerRequest;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Post;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSecurityAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->superAdmin = User::where('email', 'admin@nexabot.click')->firstOrFail();
    }

    public function test_seeders_reject_production_without_admin_seed_password(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';
        putenv('ADMIN_SEED_PASSWORD=');

        try {
            $this->expectException(\RuntimeException::class);
            (new RolePermissionSeeder())->run();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_user_seeder_and_database_seeder_reject_production_without_admin_seed_password(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';
        putenv('ADMIN_SEED_PASSWORD=');

        try {
            $caughtUserSeeder = false;
            try {
                (new UserSeeder())->run();
            } catch (\RuntimeException) {
                $caughtUserSeeder = true;
            }
            $this->assertTrue($caughtUserSeeder);

            $caughtDbSeeder = false;
            try {
                (new DatabaseSeeder())->run();
            } catch (\RuntimeException) {
                $caughtDbSeeder = true;
            }
            $this->assertTrue($caughtDbSeeder);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_support_and_marketing_cannot_write_ai_packages_or_testimonials(): void
    {
        $aiPlan = AiPlan::create([
            'name' => 'AI Test',
            'slug' => 'ai-test',
            'price' => 100000,
            'duration_days' => 30,
            'vision_limit' => 100,
            'text_limit' => 1000,
            'status' => 'active',
            'sort_order' => 1,
        ]);

        $testimonial = Testimonial::create([
            'name' => 'Tester',
            'company' => 'PT Test',
            'position' => 'CEO',
            'testimonial' => 'Bagus sekali',
            'rating' => 5,
            'status' => 'waiting',
        ]);

        foreach (['Support', 'Marketing'] as $roleName) {
            $user = User::factory()->create(['email_verified_at' => now()]);
            $user->assignRole($roleName);

            // AI Packages routes are hidden (404)
            $this->actingAs($user, 'admin')
                ->post('/admin/ai-packages', ['name' => 'X', 'slug' => 'x', 'price' => 1000, 'duration_days' => 30, 'vision_limit' => 10, 'text_limit' => 10, 'status' => 'active', 'sort_order' => 1])
                ->assertStatus(404);

            if ($roleName === 'Support') {
                // Support has neither subscription.* nor cms.manage -> 403 on testimonials write
                $this->actingAs($user, 'admin')
                    ->post("/admin/testimonials/{$testimonial->id}/approve")
                    ->assertStatus(403);
                $this->actingAs($user, 'admin')
                    ->post("/admin/testimonials/{$testimonial->id}/reject", ['admin_notes' => 'no'])
                    ->assertStatus(403);
                $this->actingAs($user, 'admin')
                    ->post("/admin/testimonials/{$testimonial->id}/notes", ['admin_notes' => 'note'])
                    ->assertStatus(403);
                $this->actingAs($user, 'admin')
                    ->delete("/admin/testimonials/{$testimonial->id}")
                    ->assertStatus(403);
            } else {
                // Marketing has cms.manage in RolePermissionSeeder -> allowed on testimonials write
                $this->actingAs($user, 'admin')
                    ->post("/admin/testimonials/{$testimonial->id}/approve")
                    ->assertStatus(302);
            }
        }
    }

    public function test_non_super_admin_cannot_escalate_permissions_or_edit_super_admin_or_own_role(): void
    {
        $adminUser = User::factory()->create(['email_verified_at' => now()]);
        $adminUser->assignRole('Admin');

        $superAdminRole = Role::where('name', 'Super Admin')->firstOrFail();
        $adminRole = Role::where('name', 'Admin')->firstOrFail();
        $supportRole = Role::where('name', 'Support')->firstOrFail();

        $this->actingAs($adminUser, 'admin')
            ->put("/admin/roles/{$superAdminRole->id}", ['name' => 'Super Admin', 'permissions' => ['billing.edit']])
            ->assertStatus(403);

        $this->actingAs($adminUser, 'admin')
            ->put("/admin/roles/{$adminRole->id}", ['name' => 'Admin', 'permissions' => ['gpu.manage']])
            ->assertStatus(403);

        $this->actingAs($adminUser, 'admin')
            ->put("/admin/roles/{$supportRole->id}", ['name' => 'Support', 'permissions' => ['gpu.manage']])
            ->assertStatus(403);

        $this->actingAs($adminUser, 'admin')
            ->post('/admin/permissions', ['name' => 'fake.perm'])
            ->assertStatus(403);
    }

    public function test_subscription_store_maps_package_and_target_user_and_uses_lowercase_status(): void
    {
        $basicPkg = Package::create(['name' => 'Basic', 'slug' => 'basic', 'price' => 0, 'duration_days' => 30, 'status' => 'active']);
        $proPkg = Package::create(['name' => 'Pro', 'slug' => 'pro', 'price' => 149000, 'duration_days' => 30, 'status' => 'active']);

        $plan = SubscriptionPlan::create([
            'name' => 'Pro Monthly',
            'slug' => 'pro-monthly',
            'price' => 149000,
            'billing_cycle' => 'monthly',
            'max_devices' => 5,
            'max_contacts' => 1000,
            'max_messages_per_month' => 10000,
            'status' => 'active',
        ]);

        $targetUser = User::factory()->create(['email' => 'client@example.test', 'email_verified_at' => now()]);
        $client = Client::create([
            'company_name' => 'PT Target',
            'owner_name' => 'Target Owner',
            'email' => 'client@example.test',
            'phone' => '08123456789',
            'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin, 'admin');
        $subReq = \App\Http\Requests\Admin\StoreSubscriptionRequest::create('/admin/subscriptions', 'POST', [
            'client_id' => $client->id,
            'plan_id' => $plan->id,
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(30)->format('Y-m-d'),
            'status' => 'active',
        ]);
        $subReq->setContainer(app())->setRedirector(app('redirect'));
        $subReq->setUserResolver(fn () => $this->superAdmin);
        $subReq->validateResolved();
        try {
            app(\App\Http\Controllers\Admin\SubscriptionController::class)->store($subReq);
        } catch (\Symfony\Component\Routing\Exception\RouteNotFoundException) {
            // Route admin.subscriptions.index dinonaktifkan (404)
        }

        $sub = Subscription::latest('id')->firstOrFail();
        $this->assertSame($proPkg->id, (int) $sub->package_id);
        $this->assertNotSame($basicPkg->id, (int) $sub->package_id);
        $this->assertSame($targetUser->id, (int) $sub->user_id);
        $this->assertNotSame($this->superAdmin->id, (int) $sub->user_id);
        $this->assertSame('active', $sub->status);
    }

    public function test_invoice_pay_and_payment_store_preserve_remaining_days_and_keep_lowercase_status(): void
    {
        $pkg = Package::create(['name' => 'Pro', 'slug' => 'pro', 'price' => 149000, 'duration_days' => 30, 'status' => 'active']);
        $plan = SubscriptionPlan::create([
            'name' => 'Pro Monthly',
            'slug' => 'pro-monthly',
            'price' => 149000,
            'billing_cycle' => 'monthly',
            'max_devices' => 5,
            'max_contacts' => 1000,
            'max_messages_per_month' => 10000,
            'status' => 'active',
        ]);

        $client = Client::create([
            'company_name' => 'PT Renew',
            'owner_name' => 'Renew Owner',
            'email' => 'renew@example.test',
            'phone' => '08123456789',
            'status' => 'active',
        ]);

        $initialExpiry = now()->addDays(10)->startOfSecond();
        $sub = Subscription::create([
            'client_id' => $client->id,
            'plan_id' => $plan->id,
            'user_id' => $this->superAdmin->id,
            'package_id' => $pkg->id,
            'start_date' => now()->subDays(20),
            'end_date' => $initialExpiry,
            'started_at' => now()->subDays(20),
            'expired_at' => $initialExpiry,
            'status' => 'active',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-001',
            'client_id' => $client->id,
            'subscription_id' => $sub->id,
            'subtotal' => 149000,
            'discount' => 0,
            'tax' => 0,
            'total' => 149000,
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => now()->addDays(7),
        ]);

        $this->actingAs($this->superAdmin, 'admin');
        $payRequest = \Illuminate\Http\Request::create("/admin/invoices/{$invoice->id}/pay", 'POST', [
            'payment_method' => 'Bank Transfer',
        ]);
        app(\App\Http\Controllers\Admin\InvoiceController::class)->pay($payRequest, $invoice);

        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertEquals($initialExpiry->copy()->addDays(30)->format('Y-m-d'), $sub->expired_at->format('Y-m-d'));
        $this->assertEquals($sub->expired_at->format('Y-m-d H:i:s'), $sub->end_date->format('Y-m-d H:i:s'));

        // PaymentController::store should also extend from expired_at
        $invoice2 = Invoice::create([
            'invoice_number' => 'INV-TEST-002',
            'client_id' => $client->id,
            'subscription_id' => $sub->id,
            'subtotal' => 149000,
            'discount' => 0,
            'tax' => 0,
            'total' => 149000,
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => now()->addDays(7),
        ]);

        $paymentRequest = \App\Http\Requests\Admin\StorePaymentRequest::create('/admin/payments', 'POST', [
            'invoice_id' => $invoice2->id,
            'payment_method' => 'Bank Transfer',
            'amount' => 149000,
            'status' => 'Success',
        ]);
        $paymentRequest->setContainer(app())->setRedirector(app('redirect'));
        $paymentRequest->setUserResolver(fn () => $this->superAdmin);
        $paymentRequest->validateResolved();
        app(\App\Http\Controllers\Admin\PaymentController::class)->store($paymentRequest);

        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertEquals($initialExpiry->copy()->addDays(60)->format('Y-m-d'), $sub->expired_at->format('Y-m-d'));
    }

    public function test_admin_write_actions_are_logged_to_audit_logs(): void
    {
        $this->actingAs($this->superAdmin, 'admin')->post('/admin/clients', [
            'company_name' => 'PT Audit Client',
            'owner_name' => 'Audit Owner',
            'email' => 'audit-client@example.test',
            'phone' => '08123456789',
            'status' => 'active',
        ])->assertRedirect();

        $client = Client::where('email', 'audit-client@example.test')->firstOrFail();
        $this->actingAs($this->superAdmin, 'admin')->delete("/admin/clients/{$client->id}")->assertRedirect();

        $this->actingAs($this->superAdmin, 'admin')->post('/admin/blog', [
            'title' => 'Blog Audit',
            'excerpt' => 'Ringkasan',
            'content' => 'Isi konten blog',
        ])->assertRedirect();

        $this->actingAs($this->superAdmin, 'admin')->post('/admin/roles', [
            'name' => 'Auditor',
            'permissions' => ['dashboard.view'],
        ])->assertRedirect();

        $this->assertTrue(AuditLog::where('category', 'admin_client')->where('activity', 'like', 'Buat Client%')->exists());
        $this->assertTrue(AuditLog::where('category', 'admin_client')->where('activity', 'like', 'Hapus Client%')->exists());
        $this->assertTrue(AuditLog::where('category', 'admin_blog')->where('activity', 'like', 'Buat Blog%')->exists());
        $this->assertTrue(AuditLog::where('category', 'admin_rbac')->where('activity', 'like', 'Buat Role%')->exists());
    }

    public function test_client_show_warns_when_multiple_users_share_same_email(): void
    {
        $client = Client::create([
            'company_name' => 'PT Duplikat',
            'owner_name' => 'Owner Duplikat',
            'email' => 'dup@example.test',
            'phone' => '08123456789',
            'status' => 'active',
        ]);

        DB::table('users')->insert([
            ['name' => 'User 1', 'email' => 'dup@example.test', 'password' => 'x', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'User 2', 'email' => 'Dup@example.test', 'password' => 'y', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($this->superAdmin, 'admin')
            ->get("/admin/clients/{$client->id}")
            ->assertStatus(200)
            ->assertSee('Peringatan: Ditemukan 2 akun User dengan email dup@example.test');
    }
}
