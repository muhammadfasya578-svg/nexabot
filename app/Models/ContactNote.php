<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactNote extends Model
{
    protected $fillable = [
        'contact_id',
        'user_id',
        'content',
        'note_type',
        'is_pinned',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
    ];

    /**
     * Get the contact that owns the note.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the user that created the note.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get note type badge color.
     */
    public function getNoteTypeBadgeColor(): string
    {
        return match ($this->note_type) {
            'sales' => 'bg-emerald-100 text-emerald-800',
            'support' => 'bg-blue-100 text-blue-800',
            'internal' => 'bg-slate-100 text-slate-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    /**
     * Get note type label.
     */
    public function getNoteTypeLabel(): string
    {
        return match ($this->note_type) {
            'sales' => 'Sales Note',
            'support' => 'Support Note',
            'internal' => 'Internal Note',
            default => 'General Note',
        };
    }
}
