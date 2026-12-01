<?php

namespace App\Services;

use App\Models\AiPlan;
use App\Models\Package;
use App\Models\PackageSlugAlias;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EntitlementService
{
    /**
     * Map legacy feature/limit keys used in older controllers/views to canonical entitlement keys.
     */
    private const KEY_ALIASES = [
        'broadcast' => 'broadcast_enabled',
        'automation' => 'workflow_enabled',
        'workflow_ai' => 'workflow_enabled',
        'analytics' => 'live_monitor_analytics',
        'leads_crm' => 'live_monitor_analytics',
        'team_members' => 'team_feature',
        'ai_lead_assistant_enabled' => 'ai_lead_assistant',
        'ai_follow_up' => 'followup_enabled',
        'follow_up_enabled' => 'followup_enabled',
        'follow_up_campaigns_max' => 'followup_campaigns_max',
        'follow_up_steps_max' => 'followup_steps_max',
        'follow_up_adaptive_ai' => 'followup_adaptive_ai',
    ];

    /**
     * AI add-on feature keys (mapped to ai_plans.has_<key>).
     */
    private const AI_PLAN_FEATURES = [
        'ai_chat',
        'ai_auto_reply',
        'ai_reply',
        'faq',
        'knowledge_base',
        'basic_prompt',
        'ai_reply_suggestions',
        'ai_memory',
        'conversation_context',
        'translation',
        'summary',
        'vision_ai',
        'ocr',
        'document_reader',
        'invoice_reader',
        'screenshot_reader',
        'product_image_analysis',
        'identity_card_reader',
        'ai_lead_scoring',
        'ai_sentiment_analysis',
        'ai_business_insight',
        'ai_recommendation_engine',
        'dedicated_ai_resource',
        'priority_processing',
        'dedicated_ai_model',
        'topup_credits',
        'byok',
    ];

    /**
     * AI add-on numeric limit keys (mapped to ai_plans columns).
     */
    private const AI_PLAN_LIMITS = [
        'vision_limit',
        'text_limit',
        'token_limit',
        'fair_use_monthly_requests',
    ];

    /**
     * Resolve the active platform Package for a user.
     *
     * Rules:
     * - An active subscription's package is ALWAYS returned as itself (including
     *   grandfathered packages like pro-ai, business-ai, smart-admission).
     * - Returns null if the user has no active platform subscription.
     */
    public function plan(?User $user): ?Package
    {
        if (!$user) {
            return null;
        }

        $activeSub = $user->activeSubscription();
        if (!$activeSub) {
            return null;
        }

        if ($activeSub->relationLoaded('package') && $activeSub->package) {
            return $activeSub->package;
        }

        return $activeSub->package()->first();
    }

    /**
     * Resolve a Package by slug, falling back to package_slug_aliases ONLY when
     * the exact slug does not exist in packages.
     */
    public function resolvePackageBySlug(string $slug): ?Package
    {
        $package = Package::where('slug', $slug)->first();
        if ($package) {
            return $package;
        }

        if (!Schema::hasTable('package_slug_aliases')) {
            return null;
        }

        $alias = PackageSlugAlias::where('legacy_slug', $slug)
            ->with('targetPackage')
            ->first();

        return $alias?->targetPackage;
    }

    /**
     * Resolve the user's active AI add-on plan (AiPlan), if any.
     */
    public function aiPlan(?User $user): ?AiPlan
    {
        if (!$user) {
            return null;
        }

        $activeAiSub = $user->activeAiSubscription();
        if ($activeAiSub && $activeAiSub->aiPlan) {
            return $activeAiSub->aiPlan;
        }

        if ($this->isFullEntitlementPackage($this->plan($user))) {
            return AiPlan::where('slug', 'ai-core')->first();
        }

        return null;
    }

    /**
     * Determine whether a package grants full/unlimited platform + AI entitlements
     * via entitlement key (`dedicated_support`) or legacy `is_enterprise` flag.
     */
    public function isFullEntitlementPackage(?Package $package): bool
    {
        if (!$package) {
            return false;
        }

        if ($package->is_enterprise) {
            return true;
        }

        if (!Schema::hasTable('package_entitlements')) {
            return (bool) config("package_features.{$package->slug}.dedicated_support", false);
        }

        return $this->findEntitlement($package, 'dedicated_support')?->typedValue() === true;
    }

    /**
     * Unified check for whether a user can use AI features:
     * - Cloud AI (BYOK) is always allowed without an AI subscription or NexaBot quota.
     * - Nexa AI requires an active AI add-on subscription (even on Enterprise platform plans).
     */
    public function hasActiveAi(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->isUsingByokEngine()) {
            return true;
        }

        return $this->hasActiveNexaAiSubscription($user);
    }

    /**
     * Check whether a user has an active Nexa AI add-on subscription
     * (via ai_subscriptions, legacy users.ai_expired_at, or grandfathered pro-ai/business-ai).
     */
    public function hasActiveNexaAiSubscription(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $hasNewAiSub = $user->aiSubscriptions()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->exists();

        if ($hasNewAiSub) {
            return true;
        }

        if ($user->ai_expired_at && $user->ai_expired_at->isFuture()) {
            return true;
        }

        if ($this->isFullEntitlementPackage($this->plan($user))) {
            return true;
        }

        $package = $this->plan($user);
        if ($package && in_array($package->slug, ['pro-ai', 'business-ai'], true)) {
            return true;
        }

        return false;
    }

    /**
     * Single source of truth for whether a user can access a given menu/feature
     * (used identically by routes/middleware and sidebar UI).
     */
    public function canAccessMenu(?User $user, string $menu): bool
    {
        $plan = $this->plan($user);
        if (!$user || !$plan) {
            return false;
        }

        if ($this->isFullEntitlementPackage($plan)) {
            return true;
        }

        return match ($menu) {
            'dashboard', 'subscription', 'billing', 'profile' => true,
            'devices', 'inbox', 'contacts' => true,
            'leads_crm' => $this->can($user, 'leads_crm'),
            'broadcast' => $this->can($user, 'broadcast_enabled'),
            'automation' => $this->can($user, 'workflow_enabled'),
            'analytics', 'live_monitor' => $this->can($user, 'live_monitor_analytics'),
            'team_management' => $this->can($user, 'team_feature'),
            'audit_logs' => $this->limit($user, 'team_members_max', 0) >= 10,
            'ai_settings' => true,
            'knowledge_base' => $this->limit($user, 'data_ai_entries_max', 0) > 0 || $this->limit($user, 'kb_documents_max', 0) > 0,
            'documents' => $this->limit($user, 'data_ai_entries_max', 0) > 5,
            'ai_follow_up' => $this->can($user, 'followup_enabled'),
            'ai_lead_assistant' => $this->can($user, 'ai_lead_assistant'),
            default => $this->can($user, $menu),
        };
    }

    /**
     * Check whether a user has access to a boolean feature (platform or AI add-on).
     */
    public function can(?User $user, string $feature): bool
    {
        if (!$user) {
            return false;
        }

        if (in_array($feature, self::AI_PLAN_FEATURES, true)) {
            return $this->canAiFeature($user, $feature);
        }

        $package = $this->plan($user);
        if (!$package) {
            return false;
        }

        $canonicalKey = self::KEY_ALIASES[$feature] ?? $feature;

        // Special case: crm_leads_max > 0 grants CRM leads access
        if ($feature === 'leads_crm') {
            return $this->limit($user, 'crm_leads_max', 0) > 0;
        }

        $entitlement = $this->findEntitlement($package, $canonicalKey);
        if ($entitlement === null) {
            if (!Schema::hasTable('package_entitlements')) {
                return (bool) config("package_features.{$package->slug}.{$feature}", false);
            }
            return false;
        }

        if ($entitlement->value_type === 'boolean') {
            return filter_var($entitlement->value, FILTER_VALIDATE_BOOLEAN);
        }

        return (int) $entitlement->value > 0;
    }

    /**
     * Get a numeric limit entitlement for a user (platform or AI add-on).
     */
    public function limit(?User $user, string $key, int $default = 0): int
    {
        if (!$user) {
            return $default;
        }

        if (in_array($key, self::AI_PLAN_LIMITS, true)) {
            if ($user->isUsingByokEngine()) {
                return in_array($key, ['vision_limit', 'text_limit', 'token_limit'], true) ? -1 : 999999;
            }
            $aiPlan = $this->aiPlan($user);
            if (!$aiPlan) {
                return $default;
            }
            $val = $aiPlan->{$key};
            return $val === null ? $default : (int) $val;
        }

        $package = $this->plan($user);
        if (!$package) {
            return $default;
        }

        $canonicalKey = self::KEY_ALIASES[$key] ?? $key;
        $entitlement = $this->findEntitlement($package, $canonicalKey);

        if ($entitlement === null) {
            if (!Schema::hasTable('package_entitlements')) {
                return (int) config("package_features.{$package->slug}.{$key}", $default);
            }
            return $default;
        }

        return (int) $entitlement->value;
    }

    /**
     * Return all entitlements for a user's active platform package as key => typed value.
     *
     * @return array<string, bool|int>
     */
    public function all(?User $user): array
    {
        $package = $this->plan($user);
        if (!$package || !Schema::hasTable('package_entitlements')) {
            return [];
        }

        return $package->entitlements()
            ->get()
            ->mapWithKeys(fn ($item) => [$item->key => $item->typedValue()])
            ->all();
    }

    protected function canAiFeature(User $user, string $feature): bool
    {
        // Cloud AI (BYOK) has no AI add-on restriction
        if ($user->isUsingByokEngine() || $feature === 'byok') {
            return true;
        }

        if (!$this->hasActiveNexaAiSubscription($user)) {
            return false;
        }

        // Map legacy alias 'ai_reply' -> 'ai_auto_reply'
        $normalized = $feature === 'ai_reply' ? 'ai_auto_reply' : $feature;

        $aiPlan = $this->aiPlan($user);
        if (!$aiPlan) {
            // Legacy fallback (users.ai_expired_at or grandfathered pro-ai/business-ai) grants AI Standard features
            return in_array($normalized, [
                'ai_chat',
                'ai_auto_reply',
                'faq',
                'knowledge_base',
                'basic_prompt',
                'ai_reply_suggestions',
                'ai_memory',
                'conversation_context',
                'translation',
                'summary',
                'vision_ai',
            ], true);
        }

        $column = 'has_' . $normalized;
        return isset($aiPlan->{$column}) && (bool) $aiPlan->{$column};
    }

    protected function findEntitlement(Package $package, string $key)
    {
        if (!Schema::hasTable('package_entitlements')) {
            return null;
        }

        $entitlement = $package->relationLoaded('entitlements')
            ? $package->entitlements->firstWhere('key', $key)
            : $package->entitlements()->where('key', $key)->first();

        if ($entitlement !== null) {
            return $entitlement;
        }

        if (Schema::hasTable('package_slug_aliases')) {
            $alias = PackageSlugAlias::where('legacy_slug', $package->slug)
                ->with('targetPackage.entitlements')
                ->first();

            if ($alias?->targetPackage) {
                return $alias->targetPackage->entitlements->firstWhere('key', $key);
            }
        }

        return null;
    }

    /**
     * Build WhatsApp Sales CTA URL from config('services.sales_wa').
     * Returns null and logs a warning if SALES_WA_NUMBER is not configured.
     */
    public function salesWaUrl(?string $message = null): ?string
    {
        $number = preg_replace('/\D+/', '', (string) config('services.sales_wa', ''));
        if ($number === '') {
            Log::warning('SALES_WA_NUMBER is not configured; Enterprise Sales CTA disabled.');
            return null;
        }

        $base = "https://wa.me/{$number}";
        if ($message !== null && $message !== '') {
            return $base . '?text=' . urlencode($message);
        }

        return $base;
    }

    /**
     * Convert a Package's entitlements from DB into consistent UI bullet lists.
     *
     * @return array{included: array<int, string>, excluded: array<int, string>}
     */
    public function formatUiFeatures(Package $package): array
    {
        $map = [];
        if (Schema::hasTable('package_entitlements')) {
            $items = $package->relationLoaded('entitlements')
                ? $package->entitlements
                : $package->entitlements()->get();

            if ($items->isEmpty() && Schema::hasTable('package_slug_aliases')) {
                $alias = PackageSlugAlias::where('legacy_slug', $package->slug)
                    ->with('targetPackage.entitlements')
                    ->first();
                if ($alias?->targetPackage) {
                    $items = $alias->targetPackage->entitlements;
                }
            }

            foreach ($items as $item) {
                $map[$item->key] = $item->typedValue();
            }
        }

        $fmtNum = static fn (int $n): string => $n >= 999999 ? 'Unlimited' : number_format($n, 0, ',', '.');
        $fmtBytes = static function (int $bytes): string {
            if ($bytes < 0) {
                return 'Unlimited';
            }
            if ($bytes >= 1024 * 1024) {
                return round($bytes / (1024 * 1024)) . ' MB';
            }
            return round($bytes / 1024) . ' KB';
        };

        $included = [];
        $excluded = [];

        $waMax = (int) ($map['whatsapp_devices_max'] ?? 0);
        if ($waMax > 0) {
            $included[] = $fmtNum($waMax) . ' Device WhatsApp';
        }

        $teamMax = (int) ($map['team_members_max'] ?? 0);
        if ($teamMax > 0) {
            $included[] = $fmtNum($teamMax) . ' Anggota Tim';
        }

        $leadsMax = (int) ($map['crm_leads_max'] ?? 0);
        if ($leadsMax > 0) {
            $included[] = $fmtNum($leadsMax) . ' CRM Leads';
        }

        $dataAiMax = (int) ($map['data_ai_entries_max'] ?? 0);
        $kbDocsMax = (int) ($map['kb_documents_max'] ?? 0);
        $storageBytes = (int) ($map['data_ai_storage_bytes'] ?? 0);
        if ($dataAiMax > 0 || $kbDocsMax > 0) {
            if ($dataAiMax >= 999999 && $kbDocsMax >= 999999) {
                $included[] = 'Unlimited Data AI & Dokumen KB';
            } else {
                $included[] = $fmtNum($dataAiMax) . ' Entri Data AI & ' . $fmtNum($kbDocsMax) . ' Dokumen KB (' . $fmtBytes($storageBytes) . ')';
            }
        }

        if ($this->isFullEntitlementPackage($package)) {
            $included[] = 'Bonus AI Core (1.500 balasan & 3 juta token/bln)';
        } else {
            $included[] = 'AI Auto-Reply: butuh add-on AI';
        }

        if (!empty($map['broadcast_enabled'])) {
            $bcMax = (int) ($map['broadcast_recipients_max'] ?? 0);
            $included[] = $bcMax >= 999999
                ? 'Broadcast Tanpa Batas Penerima'
                : 'Broadcast hingga ' . $fmtNum($bcMax) . ' penerima/bulan';
        } else {
            $excluded[] = 'WhatsApp Broadcast';
        }

        if (!empty($map['workflow_enabled'])) {
            $wfMax = (int) ($map['workflow_action_nodes_max'] ?? 0);
            $included[] = $wfMax >= 999999
                ? 'Workflow Automation Unlimited'
                : 'Workflow Automation (maks ' . $fmtNum($wfMax) . ' aksi)';
        } else {
            $excluded[] = 'Workflow Automation';
        }

        if (!empty($map['followup_enabled'])) {
            $fuCamp = (int) ($map['followup_campaigns_max'] ?? 0);
            $fuSteps = (int) ($map['followup_steps_max'] ?? 0);
            $included[] = $fuCamp >= 999999
                ? 'Follow-Up Unlimited Campaign & Step'
                : 'Follow-Up ' . $fmtNum($fuCamp) . ' campaign (' . $fmtNum($fuSteps) . ' step)';
        } else {
            $excluded[] = 'AI Follow-Up';
        }

        if (!empty($map['followup_adaptive_ai'])) {
            $included[] = 'Adaptive AI Follow-Up';
        } else {
            $excluded[] = 'Adaptive AI Follow-Up';
        }

        if (!empty($map['live_monitor_analytics'])) {
            $included[] = 'Analytics & Live Monitor';
        } else {
            $excluded[] = 'Analytics & Live Monitor';
        }

        if (!empty($map['team_feature'])) {
            $included[] = 'Kolaborasi Tim';
        } else {
            $excluded[] = 'Kolaborasi Tim';
        }

        if (!empty($map['ai_lead_assistant'])) {
            $included[] = 'AI Lead Assistant';
        } else {
            $excluded[] = 'AI Lead Assistant';
        }

        if (!empty($map['custom_fallback_ai'])) {
            $included[] = 'Custom Fallback AI';
        } else {
            $excluded[] = 'Custom Fallback AI';
        }

        if (!empty($map['dedicated_support'])) {
            $included[] = 'Dedicated Support';
        }

        return [
            'included' => $included,
            'excluded' => $excluded,
        ];
    }

    /**
     * Format AI Plan capabilities from ai_plans columns without hardcoded unsupported claims.
     *
     * @return array<int, string>
     */
    public function formatAiPlanFeatures(AiPlan $plan): array
    {
        $features = [];

        if ($plan->text_limit > 0) {
            $features[] = number_format($plan->text_limit, 0, ',', '.') . ' Balasan AI / bln';
        } elseif ($plan->text_limit < 0 && !$plan->isComingSoon()) {
            $features[] = 'Balasan AI Unlimited';
        }

        if (($plan->token_limit ?? -1) > 0) {
            $tokens = (int) $plan->token_limit;
            $tokenLabel = $tokens >= 1000000
                ? rtrim(rtrim(number_format($tokens / 1000000, 1, ',', '.'), '0'), ',') . ' juta'
                : number_format($tokens, 0, ',', '.');
            $features[] = $tokenLabel . ' Token AI / bln';
        }

        if ($plan->has_ai_auto_reply) {
            $features[] = 'AI Auto Reply 24/7 + BYOK';
        }
        if ($plan->has_knowledge_base) {
            $features[] = 'Knowledge Base & Data AI';
        }
        if ($plan->has_ai_reply_suggestions) {
            $features[] = 'AI Reply Suggestions di Inbox';
        }
        if ($plan->has_ai_memory || $plan->has_conversation_context) {
            $features[] = 'AI Memory & Konteks Percakapan';
        }
        if ($plan->has_vision_ai || $plan->vision_limit !== 0) {
            $features[] = $plan->vision_limit < 0
                ? 'Vision AI Unlimited'
                : 'Vision AI: ' . number_format($plan->vision_limit, 0, ',', '.') . ' / bln';
        }
        if ($plan->has_ocr || $plan->has_document_reader) {
            $features[] = 'OCR & Ekstraksi Dokumen';
        }
        if ($plan->has_ai_lead_scoring || $plan->has_ai_sentiment_analysis) {
            $features[] = 'AI Lead Scoring & Sentiment';
        }
        if ($plan->has_priority_processing) {
            $features[] = 'Priority AI Processing';
        }
        if ($plan->has_dedicated_ai_resource) {
            $features[] = 'Dedicated AI Resource';
        }

        return $features;
    }
}
