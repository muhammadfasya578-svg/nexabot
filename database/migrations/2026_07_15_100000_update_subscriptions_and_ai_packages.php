<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add ai_expired_at to users table
        if (!Schema::hasColumn('users', 'ai_expired_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('ai_expired_at')->nullable()->after('status');
            });
        }

        if (!app()->runningUnitTests()) {
            // 2. Insert new packages into packages table
            $packages = [
                [
                    'name' => 'Starter',
                    'slug' => 'starter',
                    'price' => 99000,
                    'description' => '1 WhatsApp Device, 1 Team Member.',
                    'status' => 'active',
                    'duration_days' => 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Professional',
                    'slug' => 'professional',
                    'price' => 299000,
                    'description' => '2 WhatsApp Device, 3 Team Member.',
                    'status' => 'active',
                    'duration_days' => 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Business',
                    'slug' => 'business',
                    'price' => 699000,
                    'description' => '5 WhatsApp Device, 10 Team Member.',
                    'status' => 'active',
                    'duration_days' => 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Enterprise',
                    'slug' => 'enterprise',
                    'price' => 0,
                    'description' => 'Custom / Unlimited WhatsApp Devices and Team Members.',
                    'status' => 'active',
                    'duration_days' => 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'AI Subscription',
                    'slug' => 'ai-subscription',
                    'price' => 149000,
                    'description' => 'Akses penuh ke fitur AI Center, RAG Knowledge Base, AI Reply, AI Follow Up, dan AI CRM Assistant.',
                    'status' => 'active',
                    'duration_days' => 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ];

            foreach ($packages as $pkg) {
                DB::table('packages')->updateOrInsert(
                    ['slug' => $pkg['slug']],
                    [
                        'name' => $pkg['name'],
                        'price' => $pkg['price'],
                        'description' => $pkg['description'],
                        'status' => $pkg['status'],
                        'duration_days' => $pkg['duration_days'],
                        'updated_at' => now(),
                    ]
                );
            }

            // Set old packages that are not starter/professional/business/enterprise/ai-subscription to status inactive
            // (but do NOT delete them to prevent breaking foreign key constraints)
            DB::table('packages')
                ->whereNotIn('slug', ['starter', 'professional', 'business', 'enterprise', 'ai-subscription'])
                ->update(['status' => 'inactive']);

            // 3. Insert new plans into subscription_plans table
            if (Schema::hasTable('subscription_plans')) {
                $plans = [
                    [
                        'name' => 'Starter',
                        'slug' => 'starter',
                        'description' => '1 WhatsApp Device, 1 Team Member.',
                        'price' => 99000,
                        'billing_cycle' => 'monthly',
                        'max_whatsapp_device' => 1,
                        'max_user' => 1,
                        'max_ai_request' => 0,
                        'max_knowledge_base' => 0,
                        'max_storage' => 100,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Professional',
                        'slug' => 'professional',
                        'description' => '2 WhatsApp Device, 3 Team Member.',
                        'price' => 299000,
                        'billing_cycle' => 'monthly',
                        'max_whatsapp_device' => 2,
                        'max_user' => 3,
                        'max_ai_request' => 0,
                        'max_knowledge_base' => 0,
                        'max_storage' => 500,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Business',
                        'slug' => 'business',
                        'description' => '5 WhatsApp Device, 10 Team Member.',
                        'price' => 699000,
                        'billing_cycle' => 'monthly',
                        'max_whatsapp_device' => 5,
                        'max_user' => 10,
                        'max_ai_request' => 0,
                        'max_knowledge_base' => 0,
                        'max_storage' => 2000,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Enterprise',
                        'slug' => 'enterprise',
                        'description' => 'Custom / Unlimited WhatsApp Devices and Team Members.',
                        'price' => 0,
                        'billing_cycle' => 'monthly',
                        'max_whatsapp_device' => 999999,
                        'max_user' => 999999,
                        'max_ai_request' => 999999,
                        'max_knowledge_base' => 999999,
                        'max_storage' => 999999,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'AI Subscription',
                        'slug' => 'ai-subscription',
                        'description' => 'Akses penuh ke fitur AI Center, RAG Knowledge Base, AI Reply, AI Follow Up, dan AI CRM Assistant.',
                        'price' => 149000,
                        'billing_cycle' => 'monthly',
                        'max_whatsapp_device' => 0,
                        'max_user' => 0,
                        'max_ai_request' => 999999,
                        'max_knowledge_base' => 999999,
                        'max_storage' => 999999,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ];

                foreach ($plans as $plan) {
                    DB::table('subscription_plans')->updateOrInsert(
                        ['slug' => $plan['slug']],
                        [
                            'name' => $plan['name'],
                            'description' => $plan['description'],
                            'price' => $plan['price'],
                            'billing_cycle' => $plan['billing_cycle'],
                            'max_whatsapp_device' => $plan['max_whatsapp_device'],
                            'max_user' => $plan['max_user'],
                            'max_ai_request' => $plan['max_ai_request'],
                            'max_knowledge_base' => $plan['max_knowledge_base'],
                            'max_storage' => $plan['max_storage'],
                            'status' => $plan['status'],
                            'updated_at' => now(),
                        ]
                    );
                }

                // Set old plans to status inactive
                DB::table('subscription_plans')
                    ->whereNotIn('slug', ['starter', 'professional', 'business', 'enterprise', 'ai-subscription'])
                    ->update(['status' => 'inactive']);
            }

            // 4. Map existing active subscriptions to new packages
            $activeSubscriptions = DB::table('subscriptions')
                ->where('status', 'active')
                ->get();

            $starterPkg = DB::table('packages')->where('slug', 'starter')->first();
            $proPkg = DB::table('packages')->where('slug', 'professional')->first();
            $bizPkg = DB::table('packages')->where('slug', 'business')->first();
            $entPkg = DB::table('packages')->where('slug', 'enterprise')->first();

            $starterPlan = DB::table('subscription_plans')->where('slug', 'starter')->first();
            $proPlan = DB::table('subscription_plans')->where('slug', 'professional')->first();
            $bizPlan = DB::table('subscription_plans')->where('slug', 'business')->first();
            $entPlan = DB::table('subscription_plans')->where('slug', 'enterprise')->first();

            foreach ($activeSubscriptions as $sub) {
                $oldPackage = DB::table('packages')->where('id', $sub->package_id)->first();
                if (!$oldPackage) continue;

                $newPackageId = $sub->package_id;
                $newPlanId = $sub->plan_id;

                // Map old slugs
                if (in_array($oldPackage->slug, ['basic'])) {
                    $newPackageId = $starterPkg->id;
                    $newPlanId = $starterPlan ? $starterPlan->id : $newPlanId;
                } elseif (in_array($oldPackage->slug, ['pro', 'pro-ai'])) {
                    $newPackageId = $proPkg->id;
                    $newPlanId = $proPlan ? $proPlan->id : $newPlanId;

                    // For pro-ai, we grant active AI subscription during their billing cycle
                    if ($oldPackage->slug === 'pro-ai' && $sub->expired_at) {
                        DB::table('users')
                            ->where('id', $sub->user_id)
                            ->update(['ai_expired_at' => $sub->expired_at]);
                    }
                } elseif (in_array($oldPackage->slug, ['business', 'business-ai'])) {
                    $newPackageId = $bizPkg->id;
                    $newPlanId = $bizPlan ? $bizPlan->id : $newPlanId;

                    // For business-ai, we grant active AI subscription during their billing cycle
                    if ($oldPackage->slug === 'business-ai' && $sub->expired_at) {
                        DB::table('users')
                            ->where('id', $sub->user_id)
                            ->update(['ai_expired_at' => $sub->expired_at]);
                    }
                } elseif ($oldPackage->slug === 'smart-admission') {
                    // Mapping smart-admission to professional
                    $newPackageId = $proPkg->id;
                    $newPlanId = $proPlan ? $proPlan->id : $newPlanId;
                }

                DB::table('subscriptions')
                    ->where('id', $sub->id)
                    ->update([
                        'package_id' => $newPackageId,
                        'plan_id' => $newPlanId,
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'ai_expired_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('ai_expired_at');
            });
        }
    }
};
