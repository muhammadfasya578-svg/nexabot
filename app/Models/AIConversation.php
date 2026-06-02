<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIConversation extends Model
{
    protected $table = 'ai_conversations';

    protected $fillable = [
        'user_id',
        'conversation_id',
        'ai_usage_log_id',
        'role',
        'content',
        'tokens',
        'metadata',
    ];

    protected $casts = [
        'tokens' => 'integer',
        'metadata' => 'json',
    ];

    /**
     * Get the user that owns the conversation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the conversation this AI message belongs to.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Get the usage log associated with this message.
     */
    public function usageLog(): BelongsTo
    {
        return $this->belongsTo(AIUsageLog::class);
    }

    /**
     * Check if this is an assistant message
     */
    public function isAssistantMessage(): bool
    {
        return $this->role === 'assistant';
    }

    /**
     * Check if this is a user message
     */
    public function isUserMessage(): bool
    {
        return $this->role === 'user';
    }

    /**
     * Get display role label
     */
    public function getDisplayRole(): string
    {
        return $this->role === 'assistant' ? 'AI Assistant' : 'Customer';
    }
}
