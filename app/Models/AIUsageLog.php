<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIUsageLog extends Model
{
    protected $table = 'ai_usage_logs';

    protected $fillable = [
        'user_id',
        'device_id',
        'conversation_id',
        'request_type',
        'input_tokens',
        'output_tokens',
        'total_tokens',
        'response_time_ms',
        'status',
        'error_message',
        'input_text',
        'response_text',
    ];

    protected $casts = [
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'total_tokens' => 'integer',
        'response_time_ms' => 'integer',
    ];

    /**
     * Get the user that owns the usage log.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the device associated with the log.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsappDevice::class);
    }

    /**
     * Get the conversation associated with the log.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Check if request was successful
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }

    /**
     * Get status badge color
     */
    public function getStatusBadgeColor(): string
    {
        return match ($this->status) {
            'success' => 'green',
            'failed' => 'red',
            'pending' => 'yellow',
            default => 'gray',
        };
    }

    /**
     * Get formatted response time
     */
    public function getFormattedResponseTime(): string
    {
        if ($this->response_time_ms < 1000) {
            return $this->response_time_ms . 'ms';
        }
        return round($this->response_time_ms / 1000, 2) . 's';
    }
}
