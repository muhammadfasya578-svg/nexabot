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
        'auto_analyze_chat',
        'rec_lead_status',
        'detect_closing',
        'detect_negotiation',
        'detect_cancelled',
        'detect_prospect',
        'show_ai_confidence',
        'auto_create_lead',
        'closing_keywords',
        'cancelled_keywords',
        'follow_up_days',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'auto_analyze_chat' => 'boolean',
        'rec_lead_status' => 'boolean',
        'detect_closing' => 'boolean',
        'detect_negotiation' => 'boolean',
        'detect_cancelled' => 'boolean',
        'detect_prospect' => 'boolean',
        'show_ai_confidence' => 'boolean',
        'auto_create_lead' => 'boolean',
        'follow_up_days' => 'integer',
    ];

    /**
     * Get the user that owns the settings.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
