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
        'media_type',
        'title',
        'question',
        'answer',
        'media_file',
        'media_url',
        'media_caption',
        'media_file_size',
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

    public static function search(string $query, int $knowledgeBaseId = null, int $limit = 5)
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $search = self::where('status', 'active');

        if ($knowledgeBaseId) {
            $search->where('knowledge_base_id', $knowledgeBaseId);
        }

        if ($driver === 'sqlite') {
            return $search->where(function($q) use ($query) {
                $q->where('question', 'like', "%{$query}%")
                  ->orWhere('answer', 'like', "%{$query}%");
            })->limit($limit)->get();
        }

        try {
            return $search->whereRaw("MATCH(question, answer) AGAINST(? IN BOOLEAN MODE)", [$query])
                ->limit($limit)
                ->get();
        } catch (\Exception $e) {
            return $search->where(function($q) use ($query) {
                $q->where('question', 'like', "%{$query}%")
                  ->orWhere('answer', 'like', "%{$query}%");
            })->limit($limit)->get();
        }
    }
}
