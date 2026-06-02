<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Broadcast extends Model
{
    protected $fillable = [
        'user_id',
        'subscription_id',
        'title',
        'content',
        'type',
        'status',
        'scheduled_at',
        'sent_at',
        'contacts_count',
        'success_count',
        'failed_count',
        'contact_filter',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'contact_filter' => 'json',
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
     * Get the logs for the broadcast.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(BroadcastLog::class);
    }
}
