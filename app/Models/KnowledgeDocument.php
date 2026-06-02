<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeDocument extends Model
{
    protected $fillable = [
        'knowledge_base_id',
        'title',
        'content',
        'type',
        'embeddings',
        'file_path',
        'url',
        'chunk_count',
    ];

    protected $casts = [
        'embeddings' => 'json',
    ];

    /**
     * Get the knowledge base that owns the document.
     */
    public function knowledgeBase(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBase::class);
    }
}
