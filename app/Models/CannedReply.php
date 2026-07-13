<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CannedReply extends Model
{
    protected $fillable = [
        'user_id',
        'shortcut',
        'text',
    ];

    /**
     * Get the user that owns the canned reply.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
