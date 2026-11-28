<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Define all permissions
        $permissions = [
            // Dashboard
            'dashboard.view',
            'dashboard.manage',
            
            // Client
            'client.view',
            'client.create',
            'client.edit',
            'client.delete',
            'client.suspend',
            'client.activate',
            
            // Billing
            'billing.view',
            'billing.create',
            'billing.edit',
            'billing.delete',
            
            // Subscription
            'subscription.view',
            'subscription.create',
            'subscription.edit',
            'subscription.delete',

            // Invoice
            'invoice.view',
            'invoice.create',
            'invoice.edit',
            'invoice.delete',

            // Payment
            'payment.view',
            'payment.create',
            'payment.edit',
            
            // Founding Partner
            'partner.view',
            'partner.review',
            'partner.meeting',
            'partner.approve',
            'partner.reject',
            'partner.delete',
            
            // AI Infrastructure
            'ai.view',
            'ai.manage',
            'gpu.manage',
            'provider.manage',
            
            // Knowledge Base
            'knowledge.view',
            'knowledge.manage',
            
            // CMS
            'cms.view',
            'cms.manage',
            
            // Blog
            'blog.view',
            'blog.create',
            'blog.edit',
            'blog.delete',
            
            // Announcement
            'announcement.view',
            'announcement.create',
            'announcement.edit',
            'announcement.delete',
            
            // Support
            'ticket.view',
            'ticket.reply',
            'ticket.close',
            
            // Analytics
            'analytics.view',
            
            // Settings
            'settings.view',
            'settings.manage',
            
            // User Management
            'user.view',
            'user.create',
            'user.edit',
            'user.delete',
            
            // Role Management
            'role.view',
            'role.create',
            'role.edit',
            'role.delete',
            
            // Permission Management
            'permission.view',
            'permission.manage',
            
            // Activity Log
            'activity.view',

            // Client Portal Permissions
            'client.dashboard',
            'client.subscription',
            'client.billing',
            'client.profile',
            'client.settings',
        ];

        // Create permissions
        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        // 2. Define Roles
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $developerRole = Role::firstOrCreate(['name' => 'Developer', 'guard_name' => 'web']);
        $supportRole = Role::firstOrCreate(['name' => 'Support', 'guard_name' => 'web']);
        $financeRole = Role::firstOrCreate(['name' => 'Finance', 'guard_name' => 'web']);
        $marketingRole = Role::firstOrCreate(['name' => 'Marketing', 'guard_name' => 'web']);
        $ownerRole = Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);

        // 3. Assign Permissions to Roles
        
        // Super Admin gets all permissions (handled via Gate::before in AuthServiceProvider/AppServiceProvider, but we also assign here for completeness)
        $superAdminRole->syncPermissions(Permission::all());

        // Admin gets most permissions except infrastructure-level GPU management
        $adminRole->syncPermissions([
            'dashboard.view', 'dashboard.manage',
            'client.view', 'client.create', 'client.edit', 'client.delete', 'client.suspend', 'client.activate',
            'billing.view', 'billing.create', 'billing.edit',
            'subscription.view', 'subscription.create', 'subscription.edit', 'subscription.delete',
            'invoice.view', 'invoice.create', 'invoice.edit', 'invoice.delete',
            'payment.view', 'payment.create', 'payment.edit',
            'partner.view', 'partner.review', 'partner.approve', 'partner.reject',
            'ai.view', 'knowledge.view', 'knowledge.manage',
            'cms.view', 'cms.manage',
            'blog.view', 'blog.create', 'blog.edit', 'blog.delete',
            'announcement.view', 'announcement.create', 'announcement.edit', 'announcement.delete',
            'ticket.view', 'ticket.reply', 'ticket.close',
            'analytics.view',
            'settings.view', 'settings.manage',
            'user.view', 'user.create', 'user.edit',
            'role.view', 'permission.view',
            'activity.view'
        ]);

        // Developer gets AI infra, settings, activity logs, dashboard
        $developerRole->syncPermissions([
            'dashboard.view', 'dashboard.manage',
            'ai.view', 'ai.manage', 'gpu.manage', 'provider.manage',
            'settings.view', 'settings.manage',
            'activity.view'
        ]);

        // Support gets tickets, KB, and basic viewing
        $supportRole->syncPermissions([
            'dashboard.view',
            'client.view',
            'knowledge.view', 'knowledge.manage',
            'ticket.view', 'ticket.reply', 'ticket.close'
        ]);

        // Finance gets billing and subscriptions
        $financeRole->syncPermissions([
            'dashboard.view',
            'billing.view', 'billing.create', 'billing.edit', 'billing.delete',
            'subscription.view', 'subscription.create', 'subscription.edit', 'subscription.delete',
            'invoice.view', 'invoice.create', 'invoice.edit', 'invoice.delete',
            'payment.view', 'payment.create', 'payment.edit',
            'analytics.view'
        ]);

        // Marketing gets CMS, blog, announcements
        $marketingRole->syncPermissions([
            'dashboard.view',
            'cms.view', 'cms.manage',
            'blog.view', 'blog.create', 'blog.edit', 'blog.delete',
            'announcement.view', 'announcement.create', 'announcement.edit', 'announcement.delete'
        ]);

        // Owner gets dashboard, client, billing, sub, partner review, and analytics
        $ownerRole->syncPermissions([
            'dashboard.view',
            'client.view',
            'billing.view',
            'subscription.view',
            'partner.view', 'partner.review', 'partner.meeting', 'partner.approve', 'partner.reject', 'partner.delete',
            'analytics.view'
        ]);

        // Client role and permissions
        $clientRole = Role::firstOrCreate(['name' => 'Client', 'guard_name' => 'web']);
        $clientRole->syncPermissions([
            'client.dashboard',
            'client.subscription',
            'client.billing',
            'client.profile',
            'client.settings'
        ]);

        // 4. Create default Super Admin user
        $adminPassword = env('ADMIN_SEED_PASSWORD');
        if (app()->environment('production') && empty($adminPassword)) {
            throw new \RuntimeException('ADMIN_SEED_PASSWORD wajib diisi di environment production.');
        }
        $adminPassword = $adminPassword ?: \Illuminate\Support\Str::random(24);

        $superAdminUser = User::updateOrCreate(
            ['email' => 'admin@nexabot.click'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make($adminPassword),
                'email_verified_at' => now(),
                'onboarding_completed' => true,
                'onboarding_completed_at' => now(),
            ]
        );

        $superAdminUser->assignRole($superAdminRole);
    }
}
