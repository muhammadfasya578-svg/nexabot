<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;

class KnowledgeSearchEngine
{
    /**
     * Search for relevant chunks based on a query.
     *
     * @param string $query User query
     * @param int $knowledgeBaseId Knowledge base to search in
     * @param int $limit Maximum results to return
     * @return array Array of relevant chunks with sources
     */
    public function search(string $query, int $knowledgeBaseId, int $limit = 5): array
    {
        $results = [];

        // Search in chunks using full-text search
        $chunkResults = $this->searchChunks($query, $knowledgeBaseId, $limit);
        $results['chunks'] = $chunkResults;

        // Search in FAQ/manual entries
        $sourceResults = $this->searchSources($query, $knowledgeBaseId, max(3, $limit - count($chunkResults)));
        $results['sources'] = $sourceResults;

        // Combine and sort by relevance
        $results['combined'] = $this->mergeResults($chunkResults, $sourceResults, $limit);

        return $results;
    }

    /**
     * Search chunks using full-text search.
     */
    private function searchChunks(string $query, int $knowledgeBaseId, int $limit): array
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $rawQuery = preg_replace('/[+\-><"()~*:\.\\@]/', '', $query);

        $baseQuery = KnowledgeChunk::with(['document.knowledgeBase'])
            ->whereHas('document', function ($q) use ($knowledgeBaseId) {
                $q->where('knowledge_base_id', $knowledgeBaseId)
                  ->where('status', 'completed');
            });

        $words = array_filter(explode(' ', strtolower($rawQuery)), function($w) {
            $cleaned = preg_replace('/[^a-zA-Z0-9]/', '', $w);
            return strlen($cleaned) >= 3;
        });

        $chunks = collect();

        if ($driver !== 'sqlite' && !empty($words)) {
            try {
                $chunks = (clone $baseQuery)
                    ->whereRaw("MATCH(content) AGAINST(? IN NATURAL LANGUAGE MODE)", [$query])
                    ->limit($limit * 2)
                    ->get();
            } catch (\Exception $e) {
                // Fallback
            }
        }

        if ($chunks->isEmpty() && !empty($words)) {
            $chunks = (clone $baseQuery)->where(function($q) use ($words) {
                foreach ($words as $word) {
                    $q->orWhere('content', 'like', "%{$word}%");
                }
            })->limit($limit * 3)->get();
        }

        if ($chunks->isEmpty()) {
            $chunks = (clone $baseQuery)->where('content', 'like', "%{$rawQuery}%")->limit($limit)->get();
        }

        return $chunks->map(function ($chunk) use ($words) {
                $contentLower = strtolower($chunk->content);
                $matchCount = 0;
                foreach ($words as $word) {
                    if (str_contains($contentLower, $word)) {
                        $matchCount++;
                    }
                }
                
                $keywordRelevance = count($words) > 0 ? ($matchCount / count($words)) : 0.5;
                $lengthRelevance = $this->calculateRelevance($chunk->content);
                $relevance = min(1.0, ($keywordRelevance * 0.7) + ($lengthRelevance * 0.3));

                return [
                    'type' => 'chunk',
                    'id' => $chunk->id,
                    'content' => $chunk->content,
                    'source' => $chunk->document->file_name,
                    'source_type' => $chunk->document->source_type,
                    'relevance' => $relevance,
                ];
            })
            ->sortByDesc('relevance')
            ->take($limit)
            ->values()
            ->toArray();
    }

    /**
     * Search knowledge sources (FAQ, manual entries).
     */
    private function searchSources(string $query, int $knowledgeBaseId, int $limit): array
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $rawQuery = preg_replace('/[+\-><"()~*:\.\\@]/', '', $query);

        $baseQuery = KnowledgeSource::where('knowledge_base_id', $knowledgeBaseId)
            ->where('status', 'active');

        $words = array_filter(explode(' ', strtolower($rawQuery)), function($w) {
            $cleaned = preg_replace('/[^a-zA-Z0-9]/', '', $w);
            return strlen($cleaned) >= 3;
        });

        $sources = collect();

        if ($driver !== 'sqlite' && !empty($words)) {
            try {
                $sources = (clone $baseQuery)
                    ->whereRaw("MATCH(question, answer) AGAINST(? IN NATURAL LANGUAGE MODE)", [$query])
                    ->limit($limit * 2)
                    ->get();
            } catch (\Exception $e) {
                // Fallback
            }
        }

        if ($sources->isEmpty() && !empty($words)) {
            $sources = (clone $baseQuery)->where(function($q) use ($words) {
                foreach ($words as $word) {
                    $q->orWhere('question', 'like', "%{$word}%")
                      ->orWhere('answer', 'like', "%{$word}%")
                      ->orWhere('title', 'like', "%{$word}%")
                      ->orWhere('category', 'like', "%{$word}%");
                }
            })->limit($limit * 3)->get();
        }

        if ($sources->isEmpty()) {
            $sources = (clone $baseQuery)->where(function($q) use ($rawQuery) {
                $q->where('question', 'like', "%{$rawQuery}%")
                  ->orWhere('answer', 'like', "%{$rawQuery}%")
                  ->orWhere('title', 'like', "%{$rawQuery}%");
            })->limit($limit)->get();
        }

        return $sources->map(function ($source) use ($words) {
                $content = ($source->answer ?? '') . ' ' . ($source->question ?? '') . ' ' . ($source->title ?? '') . ' ' . ($source->category ?? '');
                $contentLower = strtolower($content);
                
                $matchCount = 0;
                foreach ($words as $word) {
                    if (str_contains($contentLower, $word)) {
                        $matchCount++;
                    }
                }
                
                $keywordRelevance = count($words) > 0 ? ($matchCount / count($words)) : 0.5;
                $lengthRelevance = $this->calculateRelevance($source->answer ?? $source->question);
                $relevance = min(1.0, ($keywordRelevance * 0.7) + ($lengthRelevance * 0.3));

                return [
                    'type' => 'source',
                    'id' => $source->id,
                    'content' => $source->answer ?? $source->question,
                    'source' => $source->title,
                    'source_type' => $source->type,
                    'relevance' => $relevance,
                ];
            })
            ->sortByDesc('relevance')
            ->take($limit)
            ->values()
            ->toArray();
    }

    /**
     * Merge and sort results by relevance.
     */
    private function mergeResults(array $chunks, array $sources, int $limit): array
    {
        $combined = array_merge($chunks, $sources);

        // Sort by relevance
        usort($combined, function ($a, $b) {
            return $b['relevance'] <=> $a['relevance'];
        });

        return array_slice($combined, 0, $limit);
    }

    /**
     * Sanitize search query for full-text search.
     */
    private function sanitizeQuery(string $query): string
    {
        // Remove special MySQL full-text search operators
        $query = preg_replace('/[+\-><"()~*:\.\\@]/', '', $query);

        // Add wildcard for better matching
        $words = explode(' ', trim($query));
        $words = array_filter($words);

        if (empty($words)) {
            return '*';
        }

        return '+' . implode(' +', $words) . '*';
    }

    /**
     * Calculate relevance score (simple implementation).
     */
    private function calculateRelevance(string $content): float
    {
        // Length-based relevance: prefer medium-sized chunks
        $length = strlen($content);

        if ($length < 100) {
            return 0.5;
        } elseif ($length > 2000) {
            return 0.7;
        } else {
            return 0.9; // Optimal length
        }
    }
}
