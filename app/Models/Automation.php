<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Automation extends Model
{
    protected $fillable = [
        'user_id',
        'subscription_id',
        'name',
        'description',
        'workflow',
        'trigger_config',
        'status',
        'execution_count',
        'last_executed_at',
    ];

    protected $casts = [
        'workflow' => 'json',
        'trigger_config' => 'json',
        'last_executed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the automation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscription associated with the automation.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the logs for the automation.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(AutomationLog::class);
    }
}
