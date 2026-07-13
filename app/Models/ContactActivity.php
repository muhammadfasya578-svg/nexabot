<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactActivity extends Model
{
    protected $fillable = [
        'contact_id',
        'user_id',
        'activity_type',
        'description',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Get the contact associated with this activity.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the user associated with this activity.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get activity type icon (Lucide name).
     */
    public function getIcon(): string
    {
        return match ($this->activity_type) {
            'first_chat' => 'message-square',
            'message_inbound' => 'arrow-down-left',
            'message_ai' => 'bot',
            'followup_sent' => 'send',
            'status_change' => 'git-commit',
            'note_added' => 'file-text',
            'tag_added' => 'tag',
            default => 'circle',
        };
    }

    /**
     * Get activity type color/style classes.
     */
    public function getColorClasses(): string
    {
        return match ($this->activity_type) {
            'first_chat' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
            'message_inbound' => 'bg-blue-50 text-blue-600 border-blue-100',
            'message_ai' => 'bg-purple-50 text-purple-600 border-purple-100',
            'followup_sent' => 'bg-indigo-50 text-indigo-600 border-indigo-100',
            'status_change' => 'bg-amber-50 text-amber-600 border-amber-100',
            'note_added' => 'bg-slate-50 text-slate-600 border-slate-100',
            'tag_added' => 'bg-pink-50 text-pink-600 border-pink-100',
            default => 'bg-slate-50 text-slate-500 border-slate-100',
        };
    }
}
