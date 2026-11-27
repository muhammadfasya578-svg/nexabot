<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrate existing legacy subscriptions:
     * - Active pro-ai / business-ai users receive an active ai-standard add-on subscription
     *   matching their current platform expiry so they never lose AI access.
     * - Subscriptions that only have plan_id (from deprecated subscription_plans) are linked
     *   to the corresponding packages row if missing package_id.
     */
    public function up(): void
    {
        if (!Schema::hasTable('subscriptions') || !Schema::hasTable('packages')) {
            return;
        }

        DB::transaction(function () {
            // 1. Backfill package_id from deprecated subscription_plans if any row lacks package_id
            if (Schema::hasTable('subscription_plans')) {
                $planToPackage = [
                    'basic-free' => 'basic',
                    'pro-monthly' => 'pro',
                    'business-yearly' => 'business',
                ];

                $orphanSubs = DB::table('subscriptions')
                    ->whereNull('package_id')
                    ->whereNotNull('plan_id')
                    ->get();

                foreach ($orphanSubs as $sub) {
                    $plan = DB::table('subscription_plans')->where('id', $sub->plan_id)->first();
                    if (!$plan) {
                        continue;
                    }
                    $targetSlug = $planToPackage[$plan->slug] ?? 'basic';
                    $pkgId = DB::table('packages')->where('slug', $targetSlug)->value('id');
                    if ($pkgId) {
                        DB::table('subscriptions')
                            ->where('id', $sub->id)
                            ->update(['package_id' => $pkgId, 'updated_at' => now()]);
                    }
                }
            }

            // 2. Grant ai-standard add-on to existing active pro-ai / business-ai subscribers
            if (!Schema::hasTable('ai_plans') || !Schema::hasTable('ai_subscriptions')) {
                return;
            }

            $aiStandardId = DB::table('ai_plans')->where('slug', 'ai-standard')->value('id');
            if (!$aiStandardId) {
                return;
            }

            $legacyAiSubs = DB::table('subscriptions as s')
                ->join('packages as p', 'p.id', '=', 's.package_id')
                ->whereIn('p.slug', ['pro-ai', 'business-ai'])
                ->where('s.status', 'active')
                ->where(function ($q) {
                    $q->whereNull('s.expired_at')
                      ->orWhere('s.expired_at', '>', now());
                })
                ->select('s.user_id', 's.started_at', 's.expired_at')
                ->get();

            foreach ($legacyAiSubs as $sub) {
                $hasActiveAi = DB::table('ai_subscriptions')
                    ->where('user_id', $sub->user_id)
                    ->where('status', 'active')
                    ->where(function ($q) {
                        $q->whereNull('expired_at')
                          ->orWhere('expired_at', '>', now());
                    })
                    ->exists();

                if (!$hasActiveAi) {
                    DB::table('ai_subscriptions')->insert([
                        'user_id' => $sub->user_id,
                        'ai_plan_id' => $aiStandardId,
                        'started_at' => $sub->started_at ?? now(),
                        'expired_at' => $sub->expired_at,
                        'status' => 'active',
                        'auto_renew' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Keep legacy users.ai_expired_at aligned if needed
                if ($sub->expired_at && Schema::hasColumn('users', 'ai_expired_at')) {
                    $userAiExp = DB::table('users')->where('id', $sub->user_id)->value('ai_expired_at');
                    if (!$userAiExp || $userAiExp < $sub->expired_at) {
                        DB::table('users')
                            ->where('id', $sub->user_id)
                            ->update(['ai_expired_at' => $sub->expired_at]);
                    }
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data migration is intentionally non-destructive on rollback.
    }
};
