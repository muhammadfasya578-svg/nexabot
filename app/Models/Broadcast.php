<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Broadcast extends Model
{
    protected $fillable = [
        'user_id',
        'subscription_id',
        'device_id',
        'campaign_name',
        'message_type',
        'message_content',
        'status',
        'scheduled_at',
        'sent_at',
        'total_recipients',
        'success_count',
        'failed_count',
        'delivered_count',
        'recipient_selection_type',
        'contact_filter',
        'message_delay',
        'variables',
        'media_url',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'contact_filter' => 'json',
        'variables' => 'json',
    ];

    /**
     * Get the user that owns the broadcast.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscription associated with the broadcast.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the device associated with the broadcast.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsappDevice::class, 'device_id');
    }

    /**
     * Get the logs for the broadcast.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(BroadcastLog::class);
    }

    /**
     * Get the recipients for the broadcast.
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(BroadcastRecipient::class);
    }

    /**
     * Get the schedules for the broadcast.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(BroadcastSchedule::class);
    }

    /**
     * Get the contacts through recipients.
     */
    public function contacts(): HasManyThrough
    {
        return $this->hasManyThrough(Contact::class, BroadcastRecipient::class, 'broadcast_id', 'id', 'id', 'contact_id');
    }

    /**
     * Calculate success rate.
     */
    public function successRate(): float
    {
        if ($this->total_recipients === 0) {
            return 0;
        }
        return round(($this->success_count / $this->total_recipients) * 100, 2);
    }

    /**
     * Calculate failure rate.
     */
    public function failureRate(): float
    {
        if ($this->total_recipients === 0) {
            return 0;
        }
        return round(($this->failed_count / $this->total_recipients) * 100, 2);
    }

    /**
     * Calculate delivery rate.
     */
    public function deliveryRate(): float
    {
        if ($this->total_recipients === 0) {
            return 0;
        }
        return round(($this->delivered_count / $this->total_recipients) * 100, 2);
    }

    /**
     * Check if broadcast is locked based on package limits.
     */
    public function isLockedByPackage(): bool
    {
        if (!$this->subscription) {
            return true;
        }

        $package = $this->subscription->package;
        if (!$package) {
            return true;
        }

        // Basic package doesn't have broadcast
        if ($package->slug === 'basic') {
            return true;
        }

        // Pro package has 1000 recipients per month limit
        if ($package->slug === 'pro' || $package->slug === 'pro-ai') {
            $monthStart = now()->startOfMonth();
            $monthEnd = now()->endOfMonth();
            
            $monthlyCount = self::where('user_id', $this->user_id)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('total_recipients');

            return ($monthlyCount + $this->total_recipients) > 1000;
        }

        return false;
    }
}
