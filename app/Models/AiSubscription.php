<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiSubscription extends Model
{
    protected $table = 'ai_subscriptions';

    protected $fillable = [
        'user_id',
        'ai_plan_id',
        'started_at',
        'expired_at',
        'status',
        'auto_renew',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expired_at' => 'datetime',
        'auto_renew' => 'boolean',
    ];

    /**
     * Get the user that owns this AI subscription.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the AI plan associated with this subscription.
     */
    public function aiPlan(): BelongsTo
    {
        return $this->belongsTo(AiPlan::class, 'ai_plan_id');
    }

    /**
     * Get usage records for this subscription.
     */
    public function usageRecords(): HasMany
    {
        return $this->hasMany(AiUsage::class, 'ai_subscription_id');
    }

    /**
     * Check if subscription is active and not expired.
     */
    public function isActive(): bool
    {
        return $this->status === 'active'
            && ($this->expired_at === null || $this->expired_at->isFuture());
    }

    /**
     * Get days remaining on subscription.
     */
    public function getDaysLeftAttribute(): int
    {
        if (!$this->expired_at) {
            return 999;
        }
        return max(0, (int) ceil(now()->diffInHours($this->expired_at, false) / 24));
    }

    /**
     * Get subscription progress percentage.
     */
    public function getProgressPercentAttribute(): int
    {
        if (!$this->started_at || !$this->expired_at) {
            return 100;
        }
        $totalDays = $this->started_at->diffInDays($this->expired_at) ?: 30;
        return max(0, min(100, round(($this->days_left / $totalDays) * 100)));
    }

    /**
     * Get vision usage count for current billing period.
     */
    public function getVisionUsageCountAttribute(): int
    {
        return $this->usageRecords()
            ->where('usage_type', 'vision')
            ->where('created_at', '>=', $this->started_at ?? now()->startOfMonth())
            ->count();
    }

    /**
     * Get text usage count for current billing period.
     */
    public function getTextUsageCountAttribute(): int
    {
        return $this->usageRecords()
            ->where('usage_type', 'text')
            ->where('created_at', '>=', $this->started_at ?? now()->startOfMonth())
            ->count();
    }

    /**
     * Check if vision limit is reached.
     */
    public function isVisionLimitReached(): bool
    {
        $plan = $this->aiPlan;
        if (!$plan || $plan->vision_limit <= 0) {
            // 0 means no vision allowed, -1 means unlimited
            return $plan && $plan->vision_limit === 0;
        }
        return $this->vision_usage_count >= $plan->vision_limit;
    }

    /**
     * Check if a specific feature is available in this subscription's plan.
     */
    public function hasFeature(string $feature): bool
    {
        $plan = $this->aiPlan;
        if (!$plan) {
            return false;
        }

        $column = 'has_' . $feature;
        if (isset($plan->$column)) {
            return (bool) $plan->$column;
        }

        return false;
    }

    /**
     * Scope: only active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            });
    }
}
