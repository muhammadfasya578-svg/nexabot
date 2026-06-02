<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeBase extends Model
{
    protected $fillable = [
        'user_id',
        'subscription_id',
        'name',
        'description',
        'embedding_model',
        'status',
    ];

    /**
     * Get the user that owns the knowledge base.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscription associated with the knowledge base.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the documents in the knowledge base.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(KnowledgeDocument::class);
    }
}
