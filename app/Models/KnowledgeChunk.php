<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeChunk extends Model
{
    protected $table = 'knowledge_chunks';

    protected $fillable = [
        'document_id',
        'content',
        'chunk_index',
        'token_count',
        'metadata_source',
    ];

    protected $casts = [
        'chunk_index' => 'integer',
        'token_count' => 'integer',
    ];

    /**
     * Get the document this chunk belongs to.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(KnowledgeDocument::class, 'document_id');
    }

    /**
     * Estimate token count from content length.
     * Rough estimation: 1 token ≈ 4 characters
     */
    public static function estimateTokens(string $content): int
    {
        return (int) ceil(strlen($content) / 4);
    }

    /**
     * Search for relevant chunks using full-text search.
     */
    public static function search(string $query, int $limit = 5)
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            return self::where('content', 'like', "%{$query}%")
                ->limit($limit)
                ->get();
        }

        try {
            return self::whereRaw("MATCH(content) AGAINST(? IN BOOLEAN MODE)", [$query])
                ->limit($limit)
                ->get();
        } catch (\Exception $e) {
            return self::where('content', 'like', "%{$query}%")
                ->limit($limit)
                ->get();
        }
    }
}
