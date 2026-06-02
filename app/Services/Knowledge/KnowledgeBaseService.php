<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeBase;
use App\Models\KnowledgeDocument;
use App\Services\AI\GeminiAIService;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class KnowledgeBaseService
{
    protected GeminiAIService $aiService;

    public function __construct(GeminiAIService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Create a new knowledge base.
     */
    public function create(int $userId, int $subscriptionId, array $data): KnowledgeBase
    {
        return KnowledgeBase::create([
            'user_id' => $userId,
            'subscription_id' => $subscriptionId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'embedding_model' => $data['embedding_model'] ?? 'text-embedding-004',
            'status' => 'active',
        ]);
    }

    /**
     * Add document to knowledge base.
     */
    public function addDocument(KnowledgeBase $knowledgeBase, array $data): KnowledgeDocument
    {
        $document = KnowledgeDocument::create([
            'knowledge_base_id' => $knowledgeBase->id,
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'type' => $data['type'],
            'file_path' => $data['file_path'] ?? null,
            'url' => $data['url'] ?? null,
        ]);

        // Generate embeddings
        $embeddings = $this->aiService->generateEmbeddings(
            $data['content'] ?? $data['title']
        );

        if ($embeddings) {
            $document->update(['embeddings' => $embeddings]);
        }

        return $document;
    }

    /**
     * Upload PDF document.
     */
    public function uploadPDF(KnowledgeBase $knowledgeBase, $file, string $title): ?KnowledgeDocument
    {
        try {
            $path = $file->store('knowledge-documents', 'public');
            
            // TODO: Extract text from PDF
            $content = "PDF content extraction not yet implemented";

            return $this->addDocument($knowledgeBase, [
                'title' => $title,
                'content' => $content,
                'type' => 'pdf',
                'file_path' => $path,
            ]);
        } catch (Exception $e) {
            Log::error('PDF Upload Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Search knowledge base by semantic similarity.
     */
    public function search(KnowledgeBase $knowledgeBase, string $query, int $limit = 3): array
    {
        try {
            $queryEmbeddings = $this->aiService->generateEmbeddings($query);

            if (!$queryEmbeddings) {
                return [];
            }

            // Get all documents and calculate similarity
            $documents = $knowledgeBase->documents()->get();
            $results = [];

            foreach ($documents as $doc) {
                if (!$doc->embeddings) {
                    continue;
                }

                $similarity = $this->calculateCosineSimilarity(
                    $queryEmbeddings,
                    $doc->embeddings
                );

                $results[] = [
                    'document' => $doc,
                    'similarity' => $similarity,
                ];
            }

            // Sort by similarity
            usort($results, fn($a, $b) => $b['similarity'] <=> $a['similarity']);

            return array_slice($results, 0, $limit);
        } catch (Exception $e) {
            Log::error('Knowledge Search Error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Calculate cosine similarity between two vectors.
     */
    protected function calculateCosineSimilarity(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            return 0;
        }

        $dotProduct = 0;
        $magnitudeA = 0;
        $magnitudeB = 0;

        for ($i = 0; $i < count($a); $i++) {
            $dotProduct += $a[$i] * $b[$i];
            $magnitudeA += $a[$i] ** 2;
            $magnitudeB += $b[$i] ** 2;
        }

        $magnitudeA = sqrt($magnitudeA);
        $magnitudeB = sqrt($magnitudeB);

        if ($magnitudeA == 0 || $magnitudeB == 0) {
            return 0;
        }

        return $dotProduct / ($magnitudeA * $magnitudeB);
    }
}
