<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AILeadAssistantSetting extends Model
{
    protected $table = 'ai_lead_assistant_settings';

    protected $fillable = [
        'user_id',
        'enabled',
        'min_confidence',
        'analyze_chat_history',
        'analyze_latest_message',
        'analyze_customer_intent',
        'analyze_pipeline_status',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'min_confidence' => 'integer',
        'analyze_chat_history' => 'boolean',
        'analyze_latest_message' => 'boolean',
        'analyze_customer_intent' => 'boolean',
        'analyze_pipeline_status' => 'boolean',
    ];

    /**
     * Get the user that owns the settings.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
