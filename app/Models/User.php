<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'password', 'google_id', 'avatar', 'status', 'onboarding_completed', 'onboarding_completed_at', 'dashboard_tour_completed', 'dashboard_tour_completed_at', 'business_type', 'business_goal', 'checklist_completed', 'checklist_completed_at', 'ai_expired_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ai_expired_at' => 'datetime',
        ];
    }

    /**
     * Get the user's avatar with proper asset URL generation.
     */
    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value) {
                    return null;
                }

                // If already a full URL, return as is
                if (str_starts_with($value, 'http')) {
                    return $value;
                }

                // If it's just a filename, generate storage URL
                if (!str_contains($value, '/')) {
                    return asset('storage/avatars/' . $value);
                }

                // If it contains storage/ path
                if (str_contains($value, 'storage/')) {
                    return asset($value);
                }

                // Default: treat as avatar subdirectory filename
                return asset('storage/avatars/' . $value);
            }
        );
    }

    /**
     * Get the latest subscription associated with the user.
     */
    public function subscription()
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    /**
     * Get the subscriptions associated with the user.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the transactions associated with the user.
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the user's active subscription model.
     */
    public function activeSubscription()
    {
        return $this->subscription()
            ->where('status', 'active')
            ->whereHas('package', function ($query) {
                $query->where('slug', '!=', 'ai-subscription');
            })
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->first();
    }

    /**
     * Check if the user has an active subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscription()
            ->where('status', 'active')
            ->whereHas('package', function ($query) {
                $query->where('slug', '!=', 'ai-subscription');
            })
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->exists();
    }

    /**
     * Check if the user is an expired paid user.
     * An expired paid user is someone who has had a paid subscription (non-basic, non-ai-subscription)
     * but does not currently have any active platform subscription.
     */
    public function isExpiredPaidUser(): bool
    {
        if ($this->hasActiveSubscription()) {
            return false;
        }

        $latestSub = $this->subscription()->latest()->first();
        if (!$latestSub) {
            return true;
        }

        return !in_array($latestSub->package?->slug, ['basic', 'starter']);
    }

    /**
     * Provision a default starter subscription for the user.
     */
    public function provisionStarterSubscription(): void
    {
        // Don't provision if user already has any subscription to prevent overriding
        if ($this->subscription()->exists()) {
            return;
        }

        // Try to get starter package first, fallback to basic package
        $package = \App\Models\Package::where('slug', 'starter')->first()
            ?? \App\Models\Package::where('slug', 'basic')->first();

        if ($package) {
            $plan = \App\Models\SubscriptionPlan::where('slug', $package->slug)->first();

            $this->subscription()->create([
                'package_id' => $package->id,
                'plan_id' => $plan ? $plan->id : null,
                'status' => 'active',
                'started_at' => now(),
                'expired_at' => now()->addDays($package->duration_days ?? 30),
            ]);
        }
    }

    /**
     * Check if the user has an active AI subscription.
     */
    public function hasActiveAISubscription(): bool
    {
        return (bool) ($this->ai_expired_at && $this->ai_expired_at->isFuture());
    }

    /**
     * Get the WhatsApp devices associated with the user.
     */
    public function devices()
    {
        return $this->hasMany(WhatsappDevice::class);
    }

    /**
     * Alias for devices() - get the WhatsApp devices associated with the user.
     */
    public function whatsappDevices()
    {
        return $this->devices();
    }

    /**
     * Get the device limit based on active subscription package.
     */
    public function whatsappDeviceLimit(): int
    {
        $activeSub = $this->activeSubscription();
        if (!$activeSub) {
            return 0;
        }

        $packageSlug = $activeSub->package->slug;
        $features = config('package_features.' . $packageSlug, config('package_features.default'));
        return $features['whatsapp_devices_max'] ?? 1;
    }

    /**
     * Get the team member limit based on active subscription package.
     */
    public function teamMemberLimit(): int
    {
        $activeSub = $this->activeSubscription();
        if (!$activeSub) {
            return 0;
        }

        $packageSlug = $activeSub->package->slug;
        $features = config('package_features.' . $packageSlug, config('package_features.default'));
        return $features['team_members_max'] ?? 0;
    }

    /**
     * Check if user's active subscription package has a specific feature.
     */
    public function hasFeature(string $feature): bool
    {
        $activeSub = $this->activeSubscription();
        if (!$activeSub) {
            return false;
        }

        $packageSlug = $activeSub->package->slug;

        // Features mapping (aligned with CheckFeature middleware)
        $features = [
            'starter' => [
            ],
            'professional' => [
                'broadcast',
                'automation',
                'team_members',
                'analytics',
                'leads_crm',
            ],
            'business' => [
                'broadcast',
                'automation',
                'api_access',
                'analytics',
                'team_members',
                'leads_crm',
            ],
            'enterprise' => [
                'broadcast',
                'automation',
                'api_access',
                'analytics',
                'team_members',
                'leads_crm',
            ],
            'basic' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_unlimited',
                'knowledge_base',
            ],
            'pro' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_1000',
                'knowledge_base',
                'broadcast',
                'automation',
                'analytics',
                'leads_crm',
            ],
            'pro-ai' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_1000',
                'knowledge_base',
                'broadcast',
                'automation',
                'analytics',
                'leads_crm',
            ],
            'smart-admission' => [
                'ai_reply',
                'device_limit_3',
                'daily_reply_1000',
                'knowledge_base',
                'broadcast',
                'automation',
                'analytics',
                'leads_crm',
            ],
            'business-ai' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_unlimited',
                'knowledge_base',
                'broadcast',
                'automation',
                'api_access',
                'analytics',
                'team_members',
                'leads_crm',
            ],
        ];

        $packageFeatures = $features[$packageSlug] ?? [];
        return in_array($feature, $packageFeatures);
    }

    public function canAccessKnowledgeBase(): bool
    {
        return $this->hasActiveAISubscription();
    }

    /**
     * Check if the user is authorized to use the NexaBot AI Server engine.
     */
    public function canAccessAIServer(): bool
    {
        return $this->hasActiveAISubscription();
    }

    /**
     * Check if the user has reached their WhatsApp device limit.
     */
    public function hasReachedWhatsappDeviceLimit(): bool
    {
        $limit = $this->whatsappDeviceLimit();
        $currentCount = $this->devices()->count();

        return $currentCount >= $limit;
    }

    /**
     * Get the contacts associated with the user.
     */
    public function contacts()
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * Get the messages associated with the user.
     */
    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get the knowledge bases associated with the user.
     */
    public function knowledgeBases()
    {
        return $this->hasMany(KnowledgeBase::class);
    }

    /**
     * Get the broadcasts associated with the user.
     */
    public function broadcasts()
    {
        return $this->hasMany(Broadcast::class);
    }

    /**
     * Get the automations associated with the user.
     */
    public function automations()
    {
        return $this->hasMany(Automation::class);
    }

    public function followUpCampaigns()
    {
        return $this->hasMany(FollowUpCampaign::class);
    }

    public function followUpCustomers()
    {
        return $this->hasMany(FollowUpCustomer::class);
    }

    public function followUpLogs()
    {
        return $this->hasMany(FollowUpLog::class);
    }

    /**
     * Get the mock sheets associated with the user.
     */
    public function mockSheets()
    {
        return $this->hasMany(AutomationMockSheet::class);
    }

    /**
     * Get the API keys associated with the user.
     */
    public function apiKeys()
    {
        return $this->hasMany(ApiKey::class);
    }

    /**
     * Get the activity logs for the user.
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Get the AI settings for the user.
     */
    public function aiSetting()
    {
        return $this->hasOne(AISetting::class);
    }

    /**
     * Get the AI usage logs for the user.
     */
    public function aiUsageLogs()
    {
        return $this->hasMany(AIUsageLog::class);
    }

    /**
     * Get the AI conversations for the user.
     */
    public function aiConversations()
    {
        return $this->hasMany(AIConversation::class);
    }

    /**
     * Get the AI connections for the user.
     */
    public function aiConnections()
    {
        return $this->hasMany(UserAIConnection::class);
    }

    /**
     * Get the notifications for the user.
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Get the unread notifications for the user.
     */
    public function unreadNotifications()
    {
        return $this->notifications()->whereNull('read_at');
    }

    /**
     * Get the AI Lead Assistant settings for the user.
     */
    public function aiLeadAssistantSetting()
    {
        return $this->hasOne(AILeadAssistantSetting::class);
    }

    /**
     * Get the AI Lead Assistant settings or create with default values.
     */
    public function getAiLeadAssistantSetting()
    {
        return $this->aiLeadAssistantSetting()->firstOrCreate(
            ['user_id' => $this->id],
            [
                'enabled' => false,
                'min_confidence' => 75,
                'analyze_chat_history' => true,
                'analyze_latest_message' => true,
                'analyze_customer_intent' => true,
                'analyze_pipeline_status' => true,
            ]
        );
    }

    // ─── AI Subscription System (Decoupled from Platform) ──────────────

    /**
     * Get the latest AI subscription for the user.
     */
    public function aiSubscription()
    {
        return $this->hasOne(AiSubscription::class)->latestOfMany();
    }

    /**
     * Get all AI subscriptions for the user.
     */
    public function aiSubscriptions()
    {
        return $this->hasMany(AiSubscription::class);
    }

    /**
     * Get all AI transactions for the user.
     */
    public function aiTransactions()
    {
        return $this->hasMany(AiTransaction::class);
    }

    /**
     * Get AI usage records for the user.
     */
    public function aiUsageRecords()
    {
        return $this->hasMany(AiUsage::class);
    }

    /**
     * Get the active AI subscription model (fully loaded).
     */
    public function activeAiSubscription()
    {
        return $this->aiSubscriptions()
            ->with('aiPlan')
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->latest()
            ->first();
    }

    /**
     * Check if user has an active AI subscription (new system).
     * Falls back to legacy ai_expired_at for backward compatibility.
     */
    public function hasActiveAiPlan(): bool
    {
        // Check new AI subscription system first
        $hasNewAiSub = $this->aiSubscriptions()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->exists();

        if ($hasNewAiSub) {
            return true;
        }

        // Fallback to legacy ai_expired_at field for backward compatibility
        return $this->hasActiveAISubscription();
    }

    /**
     * Get the active AI plan details.
     */
    public function getActiveAiPlan(): ?AiPlan
    {
        $sub = $this->activeAiSubscription();
        return $sub ? $sub->aiPlan : null;
    }

    /**
     * Get vision usage count for this billing period.
     */
    public function getAiVisionUsageThisMonth(): int
    {
        $activeSub = $this->activeAiSubscription();
        if (!$activeSub) {
            return 0;
        }

        return AiUsage::where('user_id', $this->id)
            ->where('usage_type', 'vision')
            ->where('created_at', '>=', $activeSub->started_at ?? now()->startOfMonth())
            ->count();
    }

    /**
     * Get text usage count for this billing period.
     */
    public function getAiTextUsageThisMonth(): int
    {
        $activeSub = $this->activeAiSubscription();
        if (!$activeSub) {
            return 0;
        }

        return AiUsage::where('user_id', $this->id)
            ->where('usage_type', 'text')
            ->where('created_at', '>=', $activeSub->started_at ?? now()->startOfMonth())
            ->count();
    }

    /**
     * Check if user can use a specific AI feature based on their AI plan.
     */
    public function canUseAiFeature(string $feature): bool
    {
        $plan = $this->getActiveAiPlan();
        if (!$plan) {
            // Legacy fallback: if user has ai_expired_at, grant basic AI
            return $this->hasActiveAISubscription();
        }

        $column = 'has_' . $feature;
        return isset($plan->$column) && (bool) $plan->$column;
    }

    /**
     * Check if user's AI vision limit is reached.
     */
    public function isAiVisionLimitReached(): bool
    {
        $activeSub = $this->activeAiSubscription();
        if (!$activeSub) {
            return true;
        }

        return $activeSub->isVisionLimitReached();
    }
}
