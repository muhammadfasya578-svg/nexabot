<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoundingPartnerNote extends Model
{
    protected $table = 'founding_partner_notes';

    protected $fillable = [
        'founding_partner_request_id',
        'user_id',
        'note',
    ];

    /**
     * Get the founding partner request that owns the note.
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(FoundingPartnerRequest::class, 'founding_partner_request_id');
    }

    /**
     * Get the admin user who created the note.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
