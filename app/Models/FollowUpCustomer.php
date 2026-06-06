<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FollowUpCustomer extends Model
{
    protected $fillable = [
        'user_id',
        'campaign_id',
        'contact_id',
        'follow_up_count',
        'cycle_count',
        'last_follow_up_at',
        'next_follow_up_at',
        'status',
    ];

    protected $casts = [
        'follow_up_count' => 'integer',
        'cycle_count' => 'integer',
        'last_follow_up_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(FollowUpCampaign::class, 'campaign_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(FollowUpLog::class, 'follow_up_customer_id');
    }
}
