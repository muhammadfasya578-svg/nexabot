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
            'basic' => 20,
            'pro', 'pro-ai' => 200,
            'business', 'business-ai' => 999999, // Effectively unlimited
            default => 20,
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
            'basic' => 100 * 1024 * 1024, // 100 MB
            'pro', 'pro-ai' => 2 * 1024 * 1024 * 1024, // 2 GB
            'business', 'business-ai' => 999999 * 1024 * 1024 * 1024, // Effectively unlimited
            default => 100 * 1024 * 1024,
        };
    }

    /**
     * Get maximum chunks allowed.
     */
    public function getMaxChunks(): int
    {
        $subscription = $this->user->activeSubscription();

        if (!$subscription) {
            return 0;
        }

        return match ($subscription->package->slug) {
            'basic' => 2000,
            'pro', 'pro-ai' => 20000,
            'business', 'business-ai' => 999999, // Effectively unlimited
            default => 2000,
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
     * Check if chunk limit reached.
     */
    public function isChunkLimitReached(): bool
    {
        return $this->total_chunks >= $this->getMaxChunks();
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

    /**
     * Get remaining chunk slots.
     */
    public function getRemainingChunkSlots(): int
    {
        return max(0, $this->getMaxChunks() - $this->total_chunks);
    }
}
