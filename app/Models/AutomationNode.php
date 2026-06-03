<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationNode extends Model
{
    protected $fillable = [
        'automation_id',
        'node_id',
        'node_type',
        'configuration',
        'position_x',
        'position_y',
    ];

    protected $casts = [
        'configuration' => 'json',
        'position_x' => 'double',
        'position_y' => 'double',
    ];

    /**
     * Get the automation that owns the node.
     */
    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }
}
