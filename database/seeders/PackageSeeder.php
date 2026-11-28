<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageEntitlement;
use App\Models\PackageSlugAlias;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds (idempotent Single Source of Truth for platform packages & entitlements).
     */
    public function run(): void
    {
        $baseEntitlements = [
            'basic' => [
                'whatsapp_devices_max' => ['integer', 1],
                'team_members_max' => ['integer', 1],
                'crm_leads_max' => ['integer', 50],
                'data_ai_entries_max' => ['integer', 5],
                'kb_documents_max' => ['integer', 20],
                'data_ai_storage_bytes' => ['integer', 512000], // 500 KB
                'kb_storage_bytes' => ['integer', 104857600], // 100 MB (legacy KnowledgeBase::getMaxStorage)
                'broadcast_enabled' => ['boolean', false],
                'broadcast_recipients_max' => ['integer', 0],
                'workflow_enabled' => ['boolean', false],
                'workflow_action_nodes_max' => ['integer', 0],
                'live_monitor_analytics' => ['boolean', false],
                'team_feature' => ['boolean', false],
                'ai_lead_assistant' => ['boolean', false],
                'followup_enabled' => ['boolean', true],
                'followup_campaigns_max' => ['integer', 1],
                'followup_steps_max' => ['integer', 1],
                'followup_adaptive_ai' => ['boolean', false],
                'ai_daily_requests_max' => ['integer', 50],
                'prompt_max_length' => ['integer', 1000],
                'custom_fallback_ai' => ['boolean', false],
                'dedicated_support' => ['boolean', false],
            ],
            'pro' => [
                'whatsapp_devices_max' => ['integer', 2],
                'team_members_max' => ['integer', 3],
                'crm_leads_max' => ['integer', 500],
                'data_ai_entries_max' => ['integer', 200],
                'kb_documents_max' => ['integer', 200],
                'data_ai_storage_bytes' => ['integer', 209715200], // 200 MB
                'kb_storage_bytes' => ['integer', 2147483648], // 2 GB (legacy KnowledgeBase::getMaxStorage)
                'broadcast_enabled' => ['boolean', true],
                'broadcast_recipients_max' => ['integer', 1000],
                'workflow_enabled' => ['boolean', true],
                'workflow_action_nodes_max' => ['integer', 5],
                'live_monitor_analytics' => ['boolean', true],
                'team_feature' => ['boolean', true],
                'ai_lead_assistant' => ['boolean', true],
                'followup_enabled' => ['boolean', true],
                'followup_campaigns_max' => ['integer', 10],
                'followup_steps_max' => ['integer', 3],
                'followup_adaptive_ai' => ['boolean', false],
                'ai_daily_requests_max' => ['integer', 1000],
                'prompt_max_length' => ['integer', 5000],
                'custom_fallback_ai' => ['boolean', true],
                'dedicated_support' => ['boolean', false],
            ],
            'business' => [
                'whatsapp_devices_max' => ['integer', 5],
                'team_members_max' => ['integer', 10],
                'crm_leads_max' => ['integer', 999999],
                'data_ai_entries_max' => ['integer', 999999],
                'kb_documents_max' => ['integer', 999999],
                'data_ai_storage_bytes' => ['integer', -1], // Unlimited
                'kb_storage_bytes' => ['integer', -1], // Unlimited (legacy KnowledgeBase::getMaxStorage)
                'broadcast_enabled' => ['boolean', true],
                'broadcast_recipients_max' => ['integer', 999999],
                'workflow_enabled' => ['boolean', true],
                'workflow_action_nodes_max' => ['integer', 999999],
                'live_monitor_analytics' => ['boolean', true],
                'team_feature' => ['boolean', true],
                'ai_lead_assistant' => ['boolean', true],
                'followup_enabled' => ['boolean', true],
                'followup_campaigns_max' => ['integer', 999999],
                'followup_steps_max' => ['integer', 999999],
                'followup_adaptive_ai' => ['boolean', true],
                'ai_daily_requests_max' => ['integer', 999999],
                'prompt_max_length' => ['integer', 200000],
                'custom_fallback_ai' => ['boolean', true],
                'dedicated_support' => ['boolean', false],
            ],
            'enterprise' => [
                'whatsapp_devices_max' => ['integer', 999999],
                'team_members_max' => ['integer', 999999],
                'crm_leads_max' => ['integer', 999999],
                'data_ai_entries_max' => ['integer', 999999],
                'kb_documents_max' => ['integer', 999999],
                'data_ai_storage_bytes' => ['integer', -1], // Unlimited
                'kb_storage_bytes' => ['integer', -1], // Unlimited (legacy KnowledgeBase::getMaxStorage)
                'broadcast_enabled' => ['boolean', true],
                'broadcast_recipients_max' => ['integer', 999999],
                'workflow_enabled' => ['boolean', true],
                'workflow_action_nodes_max' => ['integer', 999999],
                'live_monitor_analytics' => ['boolean', true],
                'team_feature' => ['boolean', true],
                'ai_lead_assistant' => ['boolean', true],
                'followup_enabled' => ['boolean', true],
                'followup_campaigns_max' => ['integer', 999999],
                'followup_steps_max' => ['integer', 999999],
                'followup_adaptive_ai' => ['boolean', true],
                'ai_daily_requests_max' => ['integer', 999999],
                'prompt_max_length' => ['integer', 200000],
                'custom_fallback_ai' => ['boolean', true],
                'dedicated_support' => ['boolean', true],
            ],
        ];

        $packages = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'price' => 0,
                'original_price' => null,
                'description' => 'Pilihan gratis untuk mencoba integrasi WhatsApp dasar, follow-up awal, dan AI Auto Reply.',
                'ui_features' => [
                    '1 WhatsApp Device',
                    '1 Team Member',
                    'Lead Management (50)',
                    '5 Entri Data AI & 20 Dokumen KB (500 KB)',
                    '1 Campaign Follow-Up (1 Step)',
                    '50 AI Request / hari',
                ],
                'status' => 'active',
                'is_popular' => false,
                'is_enterprise' => false,
                'is_active' => true,
                'sort_order' => 1,
                'duration_days' => 30,
                'billing_cycle' => 'monthly',
                'entitlements' => $baseEntitlements['basic'],
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 149000,
                'original_price' => null,
                'description' => 'Cocok untuk UMKM, personal brand, dan toko online yang membutuhkan broadcast, workflow, dan CRM.',
                'ui_features' => [
                    '2 WhatsApp Device',
                    '3 Team Member',
                    'Lead Management (500) & AI Lead Assistant',
                    '200 Entri Data AI & 200 Dokumen KB (200 MB)',
                    'WhatsApp Broadcast (1.000 Penerima)',
                    'Workflow Automation (5 Action Nodes)',
                    'Analytics & Live Monitor',
                    '10 Campaign Follow-Up (3 Step)',
                    '1.000 AI Request / hari + Custom Fallback AI',
                ],
                'status' => 'active',
                'is_popular' => true,
                'is_enterprise' => false,
                'is_active' => true,
                'sort_order' => 2,
                'duration_days' => 30,
                'billing_cycle' => 'monthly',
                'entitlements' => $baseEntitlements['pro'],
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'price' => 349000,
                'original_price' => null,
                'description' => 'Untuk bisnis dengan tim CS aktif, broadcast massal, workflow tanpa batas, dan adaptive AI follow-up.',
                'ui_features' => [
                    '5 WhatsApp Device',
                    '10 Team Member',
                    'Lead Management Unlimited & AI Lead Assistant',
                    'Data AI & Dokumen KB Unlimited',
                    'WhatsApp Broadcast Unlimited',
                    'Workflow Automation Unlimited',
                    'Analytics, Live Monitor & Audit Logs',
                    'Follow-Up Unlimited + Adaptive AI',
                    'AI Request Unlimited + Custom Fallback AI',
                ],
                'status' => 'active',
                'is_popular' => false,
                'is_enterprise' => false,
                'is_active' => true,
                'sort_order' => 3,
                'duration_days' => 30,
                'billing_cycle' => 'monthly',
                'entitlements' => $baseEntitlements['business'],
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'price' => 569000,
                'original_price' => null,
                'description' => 'Kapasitas tinggi untuk skala korporasi dengan dedicated support.',
                'ui_features' => [
                    'WhatsApp Device Unlimited',
                    'Team Member Unlimited',
                    'Lead Management Unlimited',
                    'Data AI & Dokumen KB Unlimited',
                    'Broadcast & Workflow Unlimited',
                    'Follow-Up Unlimited + Adaptive AI',
                    'Dedicated Support',
                ],
                'status' => 'active',
                'is_popular' => false,
                'is_enterprise' => false,
                'is_active' => true,
                'sort_order' => 4,
                'duration_days' => 30,
                'billing_cycle' => 'monthly',
                'entitlements' => $baseEntitlements['enterprise'],
            ],
            // Grandfathered legacy packages (not sold anymore, retained for active existing users)
            [
                'name' => 'Smart Admission (Legacy)',
                'slug' => 'smart-admission',
                'price' => 0,
                'original_price' => null,
                'description' => 'Paket legacy grandfathered Smart Admission.',
                'ui_features' => [],
                'status' => 'inactive',
                'is_popular' => false,
                'is_enterprise' => false,
                'is_active' => false,
                'sort_order' => 97,
                'duration_days' => 30,
                'billing_cycle' => 'monthly',
                'entitlements' => [
                    'whatsapp_devices_max' => ['integer', 5],
                    'team_members_max' => ['integer', 3],
                    'crm_leads_max' => ['integer', 500],
                    'data_ai_entries_max' => ['integer', 200],
                    'kb_documents_max' => ['integer', 200],
                    'data_ai_storage_bytes' => ['integer', 209715200], // 200 MB
                    'kb_storage_bytes' => ['integer', 104857600], // 100 MB (legacy KnowledgeBase default)
                    'broadcast_enabled' => ['boolean', true],
                    'broadcast_recipients_max' => ['integer', 1000],
                    'workflow_enabled' => ['boolean', true],
                    'workflow_action_nodes_max' => ['integer', 5],
                    'live_monitor_analytics' => ['boolean', true],
                    'team_feature' => ['boolean', false],
                    'ai_lead_assistant' => ['boolean', true],
                    'followup_enabled' => ['boolean', true],
                    'followup_campaigns_max' => ['integer', 10],
                    'followup_steps_max' => ['integer', 3],
                    'followup_adaptive_ai' => ['boolean', false],
                    'ai_daily_requests_max' => ['integer', 1000],
                    'prompt_max_length' => ['integer', 5000],
                    'custom_fallback_ai' => ['boolean', true],
                    'dedicated_support' => ['boolean', false],
                ],
            ],
            [
                'name' => 'Pro + AI (Legacy)',
                'slug' => 'pro-ai',
                'price' => 249000,
                'original_price' => null,
                'description' => 'Paket legacy grandfathered (Pro + kuota 10 Juta Token AI / bulan).',
                'ui_features' => [],
                'status' => 'inactive',
                'is_popular' => false,
                'is_enterprise' => false,
                'is_active' => false,
                'sort_order' => 98,
                'duration_days' => 30,
                'billing_cycle' => 'monthly',
                'entitlements' => array_merge($baseEntitlements['pro'], [
                    'legacy_token_quota_monthly' => ['integer', 10000000],
                ]),
            ],
            [
                'name' => 'Business + AI (Legacy)',
                'slug' => 'business-ai',
                'price' => 499000,
                'original_price' => null,
                'description' => 'Paket legacy grandfathered (Business + kuota 33,3 Juta Token AI / bulan).',
                'ui_features' => [],
                'status' => 'inactive',
                'is_popular' => false,
                'is_enterprise' => false,
                'is_active' => false,
                'sort_order' => 99,
                'duration_days' => 30,
                'billing_cycle' => 'monthly',
                'entitlements' => array_merge($baseEntitlements['business'], [
                    'legacy_token_quota_monthly' => ['integer', 33300000],
                ]),
            ],
        ];

        $knownSlugs = array_column($packages, 'slug');
        Package::whereNotIn('slug', $knownSlugs)->update([
            'status' => 'inactive',
            'is_active' => false,
        ]);

        // Ensure legacy starter row (aliased to basic) has price 0 and remains inactive
        Package::where('slug', 'starter')->update([
            'price' => 0,
            'original_price' => null,
            'status' => 'inactive',
            'is_active' => false,
        ]);

        $seededPackages = [];
        foreach ($packages as $pkgData) {
            $entitlements = $pkgData['entitlements'];
            unset($pkgData['entitlements']);

            $package = Package::updateOrCreate(
                ['slug' => $pkgData['slug']],
                $pkgData
            );
            $seededPackages[$package->slug] = $package;

            $keys = array_keys($entitlements);
            PackageEntitlement::where('package_id', $package->id)
                ->whereNotIn('key', $keys)
                ->delete();

            foreach ($entitlements as $key => [$type, $val]) {
                PackageEntitlement::updateOrCreate(
                    ['package_id' => $package->id, 'key' => $key],
                    [
                        'value_type' => $type,
                        'value' => $type === 'boolean' ? ($val ? '1' : '0') : (string) $val,
                    ]
                );
            }
        }

        // Seed legacy slug aliases (smart-admission intentionally omitted pending user confirmation)
        $aliases = [
            'starter' => ['target' => 'basic', 'notes' => 'Legacy landing page slug mapped to basic'],
            'professional' => ['target' => 'pro', 'notes' => 'Legacy landing page slug mapped to pro'],
            'pro-ai' => ['target' => 'pro', 'notes' => 'Grandfathered plan; platform entitlement = pro'],
            'business-ai' => ['target' => 'business', 'notes' => 'Grandfathered plan; platform entitlement = business'],
        ];

        foreach ($aliases as $legacySlug => $meta) {
            $target = $seededPackages[$meta['target']] ?? null;
            if (!$target) {
                continue;
            }
            PackageSlugAlias::updateOrCreate(
                ['legacy_slug' => $legacySlug],
                [
                    'target_package_id' => $target->id,
                    'target_slug' => $target->slug,
                    'notes' => $meta['notes'],
                ]
            );
        }
    }
}
