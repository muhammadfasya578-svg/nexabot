<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeSource extends Model
{
    protected $table = 'knowledge_sources';

    protected $fillable = [
        'knowledge_base_id',
        'type',
        'title',
        'question',
        'answer',
        'category',
        'status',
        'chunk_id',
    ];

    protected $casts = [
        'chunk_id' => 'integer',
    ];

    /**
     * Get the knowledge base this source belongs to.
     */
    public function knowledgeBase(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBase::class);
    }

    /**
     * Get human-readable type label.
     */
    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'faq' => 'FAQ',
            'manual' => 'Manual',
            'product' => 'Product Info',
            'policy' => 'Policy',
            'sop' => 'SOP',
            default => $this->type,
        };
    }

    /**
     * Search for relevant sources.
     */
    public static function search(string $query, int $knowledgeBaseId = null, int $limit = 5)
    {
        $search = self::whereRaw("MATCH(question, answer) AGAINST(? IN BOOLEAN MODE)", [$query])
            ->where('status', 'active');

        if ($knowledgeBaseId) {
            $search->where('knowledge_base_id', $knowledgeBaseId);
        }

        return $search->limit($limit)->get();
    }
}
