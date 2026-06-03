<?php

namespace App\Services\Knowledge;

class ChunkingEngine
{
    private const MIN_CHUNK_SIZE = 500;
    private const MAX_CHUNK_SIZE = 1000;
    private const OVERLAP = 100;

    /**
     * Split content into chunks.
     *
     * @param string $content Content to chunk
     * @param array $metadata Additional metadata
     * @return array Array of chunks with metadata
     */
    public function chunk(string $content, array $metadata = []): array
    {
        $content = $this->cleanContent($content);
        $sentences = $this->splitIntoSentences($content);

        $chunks = [];
        $currentChunk = '';
        $chunkIndex = 0;

        foreach ($sentences as $sentence) {
            $testChunk = $currentChunk . ($currentChunk ? ' ' : '') . $sentence;

            if (strlen($testChunk) > self::MAX_CHUNK_SIZE && $currentChunk) {
                // Save current chunk
                $chunks[] = [
                    'content' => trim($currentChunk),
                    'chunk_index' => $chunkIndex,
                    'token_count' => $this->estimateTokens($currentChunk),
                    'metadata_source' => $metadata['source'] ?? null,
                ];

                // Start new chunk with overlap
                $currentChunk = $this->getOverlapText($currentChunk, self::OVERLAP) . $sentence;
                $chunkIndex++;
            } else {
                $currentChunk = $testChunk;
            }
        }

        // Add last chunk
        if ($currentChunk) {
            $chunks[] = [
                'content' => trim($currentChunk),
                'chunk_index' => $chunkIndex,
                'token_count' => $this->estimateTokens($currentChunk),
                'metadata_source' => $metadata['source'] ?? null,
            ];
        }

        return $chunks;
    }

    /**
     * Split content into sentences.
     */
    private function splitIntoSentences(string $content): array
    {
        // Split by sentence-ending punctuation
        $sentences = preg_split('/(?<=[.!?])\s+/', $content, -1, PREG_SPLIT_NO_EMPTY);
        return $sentences ?: [$content];
    }

    /**
     * Get overlap text from end of chunk.
     */
    private function getOverlapText(string $chunk, int $overlapSize): string
    {
        $length = strlen($chunk);
        if ($length <= $overlapSize) {
            return '';
        }

        // Get last sentences that fit in overlap size
        $overlap = substr($chunk, -$overlapSize);

        // Find the last sentence boundary within overlap
        $lastDot = strrpos($overlap, '. ');
        if ($lastDot !== false) {
            return substr($overlap, $lastDot + 2);
        }

        return $overlap;
    }

    /**
     * Clean content.
     */
    private function cleanContent(string $content): string
    {
        // Remove extra whitespace
        $content = preg_replace('/\s+/', ' ', $content);

        // Remove special characters but keep punctuation
        $content = preg_replace('/[^\w\s.!?,;:()\-]/', '', $content);

        return trim($content);
    }

    /**
     * Estimate tokens from content.
     * Rough estimation: 1 token ≈ 4 characters
     */
    private function estimateTokens(string $content): int
    {
        return (int) ceil(strlen($content) / 4);
    }
}
