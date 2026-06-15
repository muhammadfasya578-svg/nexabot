<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactReminder extends Model
{
    protected $fillable = [
        'contact_id',
        'user_id',
        'reminder_at',
        'note',
        'is_notified',
    ];

    protected $casts = [
        'reminder_at' => 'datetime',
        'is_notified' => 'boolean',
    ];

    /**
     * Get the contact associated with this reminder.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the user associated with this reminder.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
