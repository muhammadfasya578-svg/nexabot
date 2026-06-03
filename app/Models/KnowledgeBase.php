<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeBase extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
        'status',
    ];

    protected $casts = [
        'total_documents' => 'integer',
        'total_chunks' => 'integer',
        'storage_usage' => 'integer',
        'last_trained_at' => 'datetime',
    ];

    /**
     * Get the user that owns this knowledge base.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all documents in this knowledge base.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(KnowledgeDocument::class);
    }

    /**
     * Get all knowledge sources (FAQ, manual entries, etc).
     */
    public function sources(): HasMany
    {
        return $this->hasMany(KnowledgeSource::class);
    }

    /**
     * Check if user has access to this knowledge base.
     */
    public function isAccessibleTo(User $user): bool
    {
        $subscription = $user->activeSubscription();
        if (!$subscription) {
            return false;
        }

        // Basic package has no access
        if ($subscription->package->slug === 'basic') {
            return false;
        }

        // Only owner can access
        return $this->user_id === $user->id;
    }

    /**
     * Get maximum documents allowed.
     */
    public function getMaxDocuments(): int
    {
        $subscription = $this->user->activeSubscription();

        if (!$subscription) {
            return 0;
        }

        return match ($subscription->package->slug) {
            'pro' => 20,
            'business' => 999999,
            'smart-admission' => 50,
            default => 0,
        };
    }

    /**
     * Get maximum storage in bytes.
     */
    public function getMaxStorage(): int
    {
        $subscription = $this->user->activeSubscription();

        if (!$subscription) {
            return 0;
        }

        return match ($subscription->package->slug) {
            'pro' => 100 * 1024 * 1024, // 100 MB
            'business' => 999999 * 1024 * 1024, // Effectively unlimited
            'smart-admission' => 500 * 1024 * 1024, // 500 MB
            default => 0,
        };
    }

    /**
     * Check if document limit reached.
     */
    public function isDocumentLimitReached(): bool
    {
        return $this->total_documents >= $this->getMaxDocuments();
    }

    /**
     * Check if storage limit reached.
     */
    public function isStorageLimitReached(): bool
    {
        return $this->storage_usage >= $this->getMaxStorage();
    }

    /**
     * Get remaining document slots.
     */
    public function getRemainingDocumentSlots(): int
    {
        return max(0, $this->getMaxDocuments() - $this->total_documents);
    }

    /**
     * Get remaining storage in bytes.
     */
    public function getRemainingStorage(): int
    {
        return max(0, $this->getMaxStorage() - $this->storage_usage);
    }
}
