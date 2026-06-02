<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationLog extends Model
{
    protected $fillable = [
        'automation_id',
        'trigger_contact_id',
        'device_id',
        'status',
        'executed_nodes',
        'error_message',
        'execution_time_ms',
    ];

    protected $casts = [
        'executed_nodes' => 'json',
    ];

    /**
     * Get the automation that owns the log.
     */
    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }

    /**
     * Get the contact that triggered the automation.
     */
    public function triggerContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'trigger_contact_id');
    }

    /**
     * Get the device associated with the automation.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsappDevice::class, 'device_id');
    }
}
