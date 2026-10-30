<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    protected static function booted()
    {
        static::created(function ($message) {
            event(new \App\Events\MessageSent($message));
        });

        static::updated(function ($message) {
            if ($message->wasChanged(['status', 'message_text', 'message_type', 'reply_to_message_id'])) {
                event(new \App\Events\MessageSent($message));
            }
        });
    }

    protected $fillable = [
        'user_id',
        'conversation_id',
        'whatsapp_device_id',
        'contact_id',
        'wa_message_id',
        'direction',
        'message_text',
        'message_type',
        'file_url',
        'file_name',
        'file_mime',
        'file_size',
        'thumbnail_url',
        'status',
        'read_at',
        'delivered_at',
        'ai_reply',
        'ai_response',
        'reply_to_message_id',
    ];

    protected $casts = [
        'ai_reply' => 'boolean',
        'read_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected $appends = [
        'is_from_me',
    ];

    public function getIsFromMeAttribute(): bool
    {
        return $this->direction === 'outbound';
    }

    /**
     * Get the user that owns the message.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the conversation associated with the message.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Get the device associated with the message.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsappDevice::class, 'whatsapp_device_id');
    }

    /**
     * Get the contact associated with the message.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    /**
     * Get the message that this message is replying to.
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reply_to_message_id');
    }

    /**
     * Check if message is from user (outbound)
     */
    public function isOutbound(): bool
    {
        return $this->direction === 'outbound';
    }

    /**
     * Check if message is from contact (inbound)
     */
    public function isInbound(): bool
    {
        return $this->direction === 'inbound';
    }

    /**
     * Check if message is read
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * Mark message as read
     */
    public function markAsRead(): void
    {
        if (!$this->isRead()) {
            $this->update(['read_at' => now()]);
        }
    }

    /**
     * Mark message as delivered
     */
    public function markAsDelivered(): void
    {
        if ($this->delivered_at === null) {
            $this->update(['delivered_at' => now()]);
        }
    }
}
