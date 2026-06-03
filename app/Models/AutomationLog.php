<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationLog extends Model
{
    // Disable Laravel timestamps since we only have created_at in schema
    public $timestamps = false;

    protected $fillable = [
        'execution_id',
        'node_id',
        'status',
        'input_data',
        'output_data',
        'error_message',
        'created_at',
    ];

    protected $casts = [
        'input_data' => 'json',
        'output_data' => 'json',
        'created_at' => 'datetime',
    ];

    /**
     * Get the execution that owns the log.
     */
    public function execution(): BelongsTo
    {
        return $this->belongsTo(AutomationExecution::class, 'execution_id');
    }
}
