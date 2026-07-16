<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsage extends Model
{
    protected $table = 'ai_usage';

    protected $fillable = [
        'user_id',
        'ai_subscription_id',
        'usage_type',
        'feature',
        'model_used',
        'tokens_used',
        'metadata',
    ];

    protected $casts = [
        'tokens_used' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * Get the user that owns this usage record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the AI subscription associated with this usage.
     */
    public function aiSubscription(): BelongsTo
    {
        return $this->belongsTo(AiSubscription::class, 'ai_subscription_id');
    }

    /**
     * Scope: only vision usage.
     */
    public function scopeVision($query)
    {
        return $query->where('usage_type', 'vision');
    }

    /**
     * Scope: only text usage.
     */
    public function scopeText($query)
    {
        return $query->where('usage_type', 'text');
    }

    /**
     * Scope: usage in current month.
     */
    public function scopeCurrentMonth($query)
    {
        return $query->where('created_at', '>=', now()->startOfMonth());
    }

    /**
     * Scope: usage for a specific subscription period.
     */
    public function scopeForPeriod($query, $startDate, $endDate = null)
    {
        $query->where('created_at', '>=', $startDate);
        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }
        return $query;
    }
}
