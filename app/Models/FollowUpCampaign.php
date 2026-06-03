<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FollowUpCampaign extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'delay_value',
        'delay_unit',
        'max_follow_up',
        'run_condition',
        'ai_instruction',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'delay_value' => 'integer',
        'max_follow_up' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(FollowUpCustomer::class, 'campaign_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(FollowUpLog::class, 'campaign_id');
    }
}
