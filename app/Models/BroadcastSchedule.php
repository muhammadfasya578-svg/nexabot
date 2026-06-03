<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BroadcastSchedule extends Model
{
    protected $table = 'broadcast_schedules';

    protected $fillable = [
        'broadcast_id',
        'scheduled_at',
        'timezone',
        'status',
        'error_message',
        'executed_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'executed_at' => 'datetime',
    ];

    /**
     * Get the broadcast associated with the schedule.
     */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }

    /**
     * Check if schedule is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending' && $this->scheduled_at <= now();
    }
}
