<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappDevice extends Model
{
    protected $fillable = [
        'user_id',
        'subscription_id',
        'session_name',
        'phone_number',
        'status',
        'profile_name',
        'profile_picture',
        'connected_at',
        'last_seen',
    ];

    protected $casts = [
        'connected_at' => 'datetime',
        'last_seen' => 'datetime',
    ];

    /**
     * Get the user that owns the device.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscription associated with the device.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
