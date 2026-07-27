<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Package $businessPackage;
    protected Package $proPackage;
    protected Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        // Create packages
        $this->proPackage = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Pro package',
            'price' => 250000,
            'features' => json_encode(['whatsapp_limit' => 3]),
        ]);

        $this->businessPackage = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 10]),
        ]);

        // Create owner user
        $this->owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@nexabot.click',
            'google_id' => 'google_owner_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Create workspace for owner
        $this->workspace = Workspace::create([
            'owner_id' => $this->owner->id,
            'name' => 'Owner Workspace',
            'slug' => 'owner-workspace',
        ]);

        // Subscribe to Business by default
        Subscription::create([
            'user_id' => $this->owner->id,
            'package_id' => $this->businessPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);
    }

    /**
     * Test audit log dashboard access under Business Package.
     */
    public function test_owner_can_access_audit_log_dashboard_on_business_package(): void
    {
        // Seed some audit logs
        AuditLog::create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->owner->id,
            'category' => 'team',
            'activity' => 'Mengundang anggota tim',
            'detail' => json_encode(['email' => 'cs@nexabot.click']),
            'ip_address' => '127.0.0.1',
            'device' => 'Mozilla/5.0',
        ]);

        $response = $this->actingAs($this->owner)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $this->owner->id,
            ])
            ->get(route('dashboard.audit-logs.index'));

        $response->assertStatus(200);
        $response->assertSee('Monitoring');
        $response->assertSee('Audit Log');
        $response->assertSee('Mengundang anggota tim');
    }

    /**
     * Test audit log dashboard access is locked under basic/pro Package.
     */
    public function test_owner_cannot_access_audit_logs_under_pro_package(): void
    {
        // Change owner's subscription to Pro
        Subscription::where('user_id', $this->owner->id)->update([
            'package_id' => $this->proPackage->id,
        ]);

        $response = $this->actingAs($this->owner)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $this->owner->id,
            ])
            ->get(route('dashboard.audit-logs.index'));

        // Should return the feature placeholder (middleware blocks before controller)
        $response->assertStatus(200);
        $response->assertSee('Tingkatkan Paket Anda');
    }

    /**
     * Test audit log filters.
     */
    public function test_audit_log_filters_are_correctly_applied(): void
    {
        // Log 1: CRM category
        AuditLog::create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->owner->id,
            'category' => 'crm',
            'activity' => 'Membuat lead baru',
            'detail' => json_encode(['name' => 'Budi']),
        ]);

        // Log 2: AI category
        AuditLog::create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->owner->id,
            'category' => 'ai',
            'activity' => 'Mengubah model AI',
            'detail' => json_encode(['model' => 'gemma-4']),
        ]);

        // Filter by category: CRM
        $response = $this->actingAs($this->owner)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $this->owner->id,
            ])
            ->get(route('dashboard.audit-logs.index', ['category' => 'crm']));

        $response->assertStatus(200);
        
        $logs = $response->original->getData()['logs'];
        $this->assertCount(1, $logs);
        $this->assertEquals('Membuat lead baru', $logs->first()->activity);
    }

    /**
     * Test audit log correctly attributes action to team member when running in workspace context.
     */
    public function test_audit_log_attributes_action_to_team_member_correctly(): void
    {
        $memberUser = User::create([
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'google_id' => 'google_charlie_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $memberUser->id,
            ]);

        // Trigger log
        $log = \App\Services\AuditLogger::log('Mengubah detail anggota tim', 'team');

        $this->assertNotNull($log);
        $this->assertEquals($memberUser->id, $log->user_id);
        $this->assertNotEquals($this->owner->id, $log->user_id);
    }
}
