<?php

namespace App\Http\Controllers;

use App\Services\Knowledge\KnowledgeSearchEngine;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class KnowledgeSearchController extends Controller
{
    private KnowledgeSearchEngine $searchEngine;

    public function __construct(KnowledgeSearchEngine $searchEngine)
    {
        $this->searchEngine = $searchEngine;
    }

    /**
     * Show knowledge search page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            abort(404);
        }

        return view('dashboard.knowledge-base.search', compact('knowledgeBase'));
    }

    /**
     * Search knowledge base.
     */
    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            return response()->json(['error' => 'Knowledge base not found'], 404);
        }

        $request->validate([
            'query' => 'required|string|max:500',
        ]);

        try {
            $query = $request->input('query');

            // Search knowledge base
            $results = $this->searchEngine->search($query, $knowledgeBase->id, 5);

            return response()->json([
                'status' => 'success',
                'query' => $query,
                'results' => $results['combined'],
                'total' => count($results['combined']),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Test AI response with knowledge base.
     */
    public function testResponse(Request $request): JsonResponse
    {
        $user = $request->user();
        $knowledgeBase = $user->knowledgeBases()->first();

        if (!$knowledgeBase) {
            return response()->json(['error' => 'Knowledge base not found'], 404);
        }

        $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        try {
            $message = $request->input('message');

            // Search for relevant chunks
            $searchResults = $this->searchEngine->search($message, $knowledgeBase->id, 3);
            $relevantChunks = $searchResults['combined'];

            if (empty($relevantChunks)) {
                return response()->json([
                    'status' => 'success',
                    'response' => 'No relevant information found in knowledge base.',
                    'chunks' => [],
                    'sources' => [],
                ]);
            }

            // Build context from chunks
            $context = $this->buildContext($relevantChunks);

            // Get AI settings
            $aiSetting = $user->aiSettings()->first();

            if (!$aiSetting || !$aiSetting->is_enabled) {
                return response()->json([
                    'status' => 'success',
                    'response' => $context,
                    'chunks' => $relevantChunks,
                    'sources' => array_map(fn ($chunk) => $chunk['source'], $relevantChunks),
                ]);
            }

            // In a real implementation, you would call the AI service here
            // For now, return the context as the response

            return response()->json([
                'status' => 'success',
                'response' => $context,
                'chunks' => $relevantChunks,
                'sources' => array_map(fn ($chunk) => $chunk['source'], $relevantChunks),
                'sources_used' => count($relevantChunks),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Build context from relevant chunks.
     */
    private function buildContext(array $chunks): string
    {
        $context = "Based on the knowledge base:\n\n";

        foreach ($chunks as $i => $chunk) {
            $context .= ($i + 1) . ". " . substr($chunk['content'], 0, 500) . "...\n\n";
        }

        return $context;
    }
}
