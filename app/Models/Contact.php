<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Contact extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'phone_number',
        'whatsapp_lid',
        'name',
        'profile_picture',
        'last_interaction',
        'is_blocked',
        'total_messages',
        'status',
        'lead_status',
        'lead_status_id',
        'agent_id',
        'agent_name',
        'claimed_by',
        'claimed_at',
        'released_at',
        'transfer_by',
        'transfer_status',
        'transfer_requested_to',
        'transfer_requested_by',
        'transfer_requested_at',
        'lead_label',
        'lead_value',
        'reset_ai_at',
        'ai_recommended_status',
        'ai_confidence',
        'ai_recommendation_reason',
        'ai_recommendation_status',
        'telegram_id',
        'telegram_username',
        'channel',
    ];

    protected $casts = [
        'last_interaction' => 'datetime',
        'is_blocked' => 'boolean',
        'total_messages' => 'integer',
        'claimed_at' => 'datetime',
        'released_at' => 'datetime',
        'transfer_requested_at' => 'datetime',
        'reset_ai_at' => 'datetime',
    ];

    protected $appends = [
        'clean_phone',
        'display_phone',
    ];

    /**
     * Get the custom lead status of this contact.
     */
    public function leadStatus(): BelongsTo
    {
        return $this->belongsTo(LeadStatus::class, 'lead_status_id');
    }

    /**
     * Get the user that owns the contact.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->agent();
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function transferRequestedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transfer_requested_to');
    }

    public function transferRequestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transfer_requested_by');
    }

    /**
     * Get the device associated with the contact.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsappDevice::class, 'device_id');
    }

    /**
     * Get the messages for the contact.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get the conversation for the contact.
     */
    public function conversation(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * Get the tags for the contact.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            ContactTag::class,
            'contact_tag',           // pivot table
            'contact_id',            // foreign key on pivot for this model
            'contact_tag_id'         // foreign key on pivot for related model
        );
    }

    /**
     * Get the notes for the contact.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ContactNote::class)->orderBy('is_pinned', 'desc')->orderBy('created_at', 'desc');
    }

    /**
     * Get the activities for the contact.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ContactActivity::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get the reminders for the contact.
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(ContactReminder::class)->orderBy('reminder_at', 'asc');
    }

    /**
     * Get the broadcast logs for the contact.
     */
    public function broadcastLogs(): HasMany
    {
        return $this->hasMany(BroadcastLog::class);
    }

    public function followUpCustomers(): HasMany
    {
        return $this->hasMany(FollowUpCustomer::class);
    }

    public function followUpLogs(): HasMany
    {
        return $this->hasMany(FollowUpLog::class);
    }

    /**
     * Get unread message count
     */
    public function getUnreadCountAttribute(): int
    {
        return $this->messages()->where('direction', 'inbound')->whereNull('read_at')->count();
    }

    public function getCleanPhoneAttribute(): string
    {
        if (empty($this->phone_number)) {
            return '';
        }
        return explode('@', $this->phone_number)[0];
    }

    /**
     * Get human-readable display representation of phone number
     */
    public function getDisplayPhoneAttribute(): string
    {
        $clean = $this->clean_phone;
        if (str_starts_with($clean, '1203')) {
            return $clean;
        }

        if (
            str_contains($this->phone_number, '@lid')
            || (!empty($this->whatsapp_lid) && $clean === $this->whatsapp_lid)
            || strlen($clean) >= 14
        ) {
            return 'WhatsApp User (Private ID)';
        }
        return $clean;
    }

    /**
     * Return the best recipient identifier for WhatsApp engine calls.
     */
    public function whatsappRecipient(): string
    {
        $phone = trim((string) $this->phone_number);
        $lid = trim((string) $this->whatsapp_lid);

        if ($phone !== '' && str_contains($phone, '@lid')) {
            return $phone;
        }

        $cleanPhone = preg_replace('/\D+/', '', $phone) ?: '';

        if ($cleanPhone !== '' && !$this->looksLikePrivateWhatsAppId($cleanPhone, $lid)) {
            return $cleanPhone;
        }

        if ($lid !== '') {
            return str_contains($lid, '@lid') ? $lid : "{$lid}@lid";
        }

        return $cleanPhone;
    }

    private function looksLikePrivateWhatsAppId(string $value, string $lid = ''): bool
    {
        return $value !== ''
            && (
                $value === preg_replace('/\D+/', '', $lid)
                || str_starts_with($value, '1203')
                || strlen($value) >= 14
            );
    }
}
