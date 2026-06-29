<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'contact_id',
        'last_message',
        'last_message_at',
        'unread_count',
        'current_city',
        'place_of_pawn',
        'is_pinned',
        'is_muted',
        'is_archived',
        'is_ai_paused',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'is_pinned' => 'boolean',
        'is_muted' => 'boolean',
        'is_archived' => 'boolean',
        'is_ai_paused' => 'boolean',
        'unread_count' => 'integer',
    ];

    /**
     * Get the user that owns the conversation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the device associated with the conversation.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsappDevice::class, 'device_id');
    }

    /**
     * Get the contact associated with the conversation.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the messages in this conversation.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at', 'asc');
    }

    /**
     * Get the latest message in this conversation.
     */
    public function latestMessage(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * Get the latest messages (paginated).
     */
    public function latestMessages($perPage = 20)
    {
        return $this->messages()->latest()->paginate($perPage);
    }

    /**
     * Mark conversation as read.
     */
    public function markAsRead(): void
    {
        $this->messages()
            ->where('direction', 'inbound')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->update(['unread_count' => 0]);
    }

    /**
     * Increment unread count.
     */
    public function incrementUnread(): void
    {
        $this->increment('unread_count');
    }

    /**
     * Get unread message count.
     */
    public function getUnreadCount(): int
    {
        return $this->messages()
            ->where('direction', 'inbound')
            ->whereNull('read_at')
            ->count();
    }
}
