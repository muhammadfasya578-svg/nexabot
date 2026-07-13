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

#[Fillable(['name', 'email', 'phone', 'password', 'google_id', 'avatar', 'status', 'onboarding_completed', 'onboarding_completed_at', 'dashboard_tour_completed', 'dashboard_tour_completed_at', 'business_type', 'business_goal', 'checklist_completed', 'checklist_completed_at'])]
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
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->exists();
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

        return match ($packageSlug) {
            'basic' => 1,
            'pro', 'pro-ai' => 2,
            'business', 'business-ai' => 5,
            'smart-admission' => 5,
            default => 1,
        };
    }

    public function canAccessKnowledgeBase(): bool
    {
        $sub = $this->activeSubscription();
        if (!$sub) {
            return false;
        }
        return in_array($sub->package->slug, ['basic', 'pro', 'pro-ai', 'business', 'business-ai', 'smart-admission']);
    }

    /**
     * Check if the user is authorized to use the NexaBot AI Server engine.
     * Normally only for AI-included packages (pro-ai, business-ai).
     * Bypassed/opened for all packages for a duration of 1 month (30 days) from subscription start.
     */
    public function canAccessAIServer(): bool
    {
        $sub = $this->activeSubscription();
        if (!$sub) {
            return false;
        }

        $packageSlug = $sub->package->slug;

        // AI-included packages have unlimited access
        if (in_array($packageSlug, ['pro-ai', 'business-ai'])) {
            return true;
        }

        // Other packages get a 1-month trial (30 days) starting from the subscription start date
        $startedAt = $sub->started_at ?? $sub->created_at;
        if ($startedAt) {
            return $startedAt->diffInDays(now()) <= 30;
        }

        return false;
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
}
