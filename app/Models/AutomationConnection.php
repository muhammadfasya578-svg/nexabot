<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationConnection extends Model
{
    protected $fillable = [
        'automation_id',
        'source_node_id',
        'target_node_id',
        'source_port',
        'target_port',
    ];

    /**
     * Get the automation that owns the connection.
     */
    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }
}
