<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Automation extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
        'status',
    ];

    /**
     * Get the user that owns the automation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the nodes for the automation.
     */
    public function nodes(): HasMany
    {
        return $this->hasMany(AutomationNode::class);
    }

    /**
     * Get the connections for the automation.
     */
    public function connections(): HasMany
    {
        return $this->hasMany(AutomationConnection::class);
    }

    /**
     * Get the triggers for the automation.
     */
    public function triggers(): HasMany
    {
        return $this->hasMany(AutomationTrigger::class);
    }

    /**
     * Get the executions for the automation.
     */
    public function executions(): HasMany
    {
        return $this->hasMany(AutomationExecution::class);
    }
}
