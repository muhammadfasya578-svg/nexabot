<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationExecution extends Model
{
    protected $fillable = [
        'automation_id',
        'status',
        'started_at',
        'completed_at',
        'execution_time',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'execution_time' => 'integer',
    ];

    /**
     * Get the automation that was executed.
     */
    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }

    /**
     * Get the logs for this execution.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(AutomationLog::class, 'execution_id');
    }
}
