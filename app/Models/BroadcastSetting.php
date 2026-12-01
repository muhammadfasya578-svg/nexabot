<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class BroadcastSetting extends Model
{
    public const DEFAULT_SEND_DELAY = 8;
    public const MIN_SEND_DELAY = 5;
    public const MAX_SEND_DELAY = 86400;
    public const DEFAULT_DAILY_LIMIT_PER_DEVICE = 200;
    public const DEFAULT_MESSAGES_PER_RECIPIENT = 1;
    public const DEFAULT_INTRA_MESSAGE_DELAY = 8;

    protected $fillable = [
        'user_id',
        'send_delay_seconds',
        'jitter_enabled',
        'daily_limit_per_device',
        'messages_per_recipient',
        'intra_message_delay_seconds',
    ];

    protected $casts = [
        'send_delay_seconds' => 'integer',
        'jitter_enabled' => 'boolean',
        'daily_limit_per_device' => 'integer',
        'messages_per_recipient' => 'integer',
        'intra_message_delay_seconds' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Resolve setting for workspace owner, returning an unsaved default instance if no row exists.
     */
    public static function forOwner(?User $owner): self
    {
        $defaults = [
            'user_id' => $owner?->id,
            'send_delay_seconds' => self::DEFAULT_SEND_DELAY,
            'jitter_enabled' => false,
            'daily_limit_per_device' => self::DEFAULT_DAILY_LIMIT_PER_DEVICE,
            'messages_per_recipient' => self::DEFAULT_MESSAGES_PER_RECIPIENT,
            'intra_message_delay_seconds' => self::DEFAULT_INTRA_MESSAGE_DELAY,
        ];

        if (!$owner || !Schema::hasTable('broadcast_settings')) {
            return new self($defaults);
        }

        return self::where('user_id', $owner->id)->first() ?? new self($defaults);
    }

    /**
     * Enforce minimum send delay of 5 seconds regardless of stored or legacy value.
     */
    public function effectiveDelaySeconds(): int
    {
        return max(self::MIN_SEND_DELAY, (int) ($this->send_delay_seconds ?: self::DEFAULT_SEND_DELAY));
    }

    public function effectiveIntraMessageDelaySeconds(): int
    {
        return max(self::MIN_SEND_DELAY, (int) ($this->intra_message_delay_seconds ?: self::DEFAULT_INTRA_MESSAGE_DELAY));
    }
}
