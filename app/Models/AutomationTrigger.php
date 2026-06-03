<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationTrigger extends Model
{
    protected $fillable = [
        'automation_id',
        'node_id',
        'trigger_type',
        'configuration',
    ];

    protected $casts = [
        'configuration' => 'json',
    ];

    /**
     * Get the automation that owns the trigger.
     */
    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }
}
