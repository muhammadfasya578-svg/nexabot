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

    public const ADMIN_ROLES = [
        'Super Admin',
        'Admin',
        'Developer',
        'Support',
        'Finance',
        'Marketing',
    ];

    protected string $guard_name = 'web';

    public function isAdminUser(): bool
    {
        return $this->hasAnyRole(self::ADMIN_ROLES);
    }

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

        $package = app(\App\Services\EntitlementService::class)->resolvePackageBySlug('starter')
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
     * Check if the user has an active AI subscription (unified via EntitlementService).
     */
    public function hasActiveAISubscription(): bool
    {
        return app(\App\Services\EntitlementService::class)->hasActiveAi($this);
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
        return app(\App\Services\EntitlementService::class)->limit($this, 'whatsapp_devices_max', 0);
    }

    /**
     * Get the team member limit based on active subscription package.
     */
    public function teamMemberLimit(): int
    {
        return app(\App\Services\EntitlementService::class)->limit($this, 'team_members_max', 0);
    }

    /**
     * Check if user's active subscription package has a specific feature.
     */
    public function hasFeature(string $feature): bool
    {
        return app(\App\Services\EntitlementService::class)->can($this, $feature);
    }

    public function canAccessKnowledgeBase(): bool
    {
        return app(\App\Services\EntitlementService::class)->canAccessMenu($this, 'knowledge_base');
    }

    /**
     * Check whether the user's configured AI engine is Cloud AI (BYOK).
     */
    public function isUsingByokEngine(): bool
    {
        $engine = $this->aiSetting()->value('ai_engine') ?? 'byok';

        return $engine === 'byok';
    }

    /**
     * Check if the user is authorized to use the NexaBot AI Server engine (Nexa AI).
     */
    public function canAccessAIServer(): bool
    {
        return app(\App\Services\EntitlementService::class)->hasActiveNexaAiSubscription($this);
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

    public function broadcastSetting()
    {
        return $this->hasOne(BroadcastSetting::class);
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
     * Check if user has an active AI subscription (unified via EntitlementService).
     */
    public function hasActiveAiPlan(): bool
    {
        return app(\App\Services\EntitlementService::class)->hasActiveAi($this);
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
     * Check if user can use a specific AI feature based on their AI plan or Enterprise.
     */
    public function canUseAiFeature(string $feature): bool
    {
        return app(\App\Services\EntitlementService::class)->can($this, $feature);
    }

    /**
     * Check if user's AI vision limit is reached (only applies to Nexa AI; BYOK is unlimited).
     */
    public function isAiVisionLimitReached(): bool
    {
        if ($this->isUsingByokEngine()) {
            return false;
        }

        $activeSub = $this->activeAiSubscription();
        if (!$activeSub) {
            return true;
        }

        return $activeSub->isVisionLimitReached();
    }
}
