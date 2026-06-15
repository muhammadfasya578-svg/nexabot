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
    public function index(Request $request)
    {
        $user = $request->user();
        
        $activeSub = $user->activeSubscription();
        $packageSlug = $activeSub?->package?->slug ?? 'default';
        if ($packageSlug === 'basic') {
            return redirect()->route('dashboard.knowledge-base')
                ->with('error', 'Fitur Tes/Pencarian Lanjutan hanya tersedia untuk Paket Pro ke atas. Silakan upgrade paket Anda.');
        }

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

         $activeSub = $user->activeSubscription();
         $packageSlug = $activeSub?->package?->slug ?? 'default';
         if ($packageSlug === 'basic') {
             return response()->json(['error' => 'Fitur ini tidak tersedia untuk paket Basic.'], 403);
         }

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

         $activeSub = $user->activeSubscription();
         $packageSlug = $activeSub?->package?->slug ?? 'default';
         if ($packageSlug === 'basic') {
             return response()->json(['error' => 'Fitur ini tidak tersedia untuk paket Basic.'], 403);
         }

         $knowledgeBase = $user->knowledgeBases()->first();
 
         if (!$knowledgeBase) {
             return response()->json(['error' => 'Knowledge base not found'], 404);
         }
 
         $request->validate([
             'message' => 'required|string|max:2000',
         ]);
 
         try {
            $message = $request->input('message');
            $aiSetting = $user->aiSetting;
            $priorityMode = $aiSetting?->priority_mode ?? 'balanced';
            $knowledgeSource = $aiSetting?->knowledge_source ?? 'use_knowledge';

            $relevantChunks = [];
 
            // Only search knowledge base if it's active
            if ($knowledgeSource === 'use_knowledge') {
                $searchResults = $this->searchEngine->search($message, $knowledgeBase->id, 5);
                $relevantChunks = $searchResults['combined'] ?? [];
            }
 
            // Build context from chunks
            $context = !empty($relevantChunks) ? $this->buildContext($relevantChunks) : '';
 
            // Get AI settings
            $aiSetting = $user->aiSetting;
 
            if (!$aiSetting || !$aiSetting->is_enabled || !$aiSetting->active_connection_id) {
                return response()->json([
                    'status' => 'success',
                    'response' => $context . "\n\n(AI Assistant not fully enabled or no active connection)",
                    'chunks' => $relevantChunks,
                    'sources' => array_map(fn ($chunk) => $chunk['source'] ?? 'Unknown', $relevantChunks),
                    'sources_used' => count($relevantChunks),
                ]);
            }
 
            $connection = $aiSetting->activeConnection;
            if ($connection) {
                $systemPrompt = $aiSetting->system_prompt;
 
                // Append context
                if (!empty($relevantChunks)) {
                    $knowledgeContext = "Available Knowledge Base Information:\n";
                    foreach ($relevantChunks as $idx => $chunk) {
                        $knowledgeContext .= "[" . ($idx + 1) . "] Content: " . $chunk['content'] . " (Source: " . ($chunk['source'] ?? 'Unknown') . ")\n";
                    }
                    
                    $priorityInstruction = match ($priorityMode) {
                        'knowledge_first' => "\n\nCRITICAL: You MUST answer the user's question using ONLY the provided Knowledge Base Context. However, if the user greets you (e.g. Hello, Hi, etc.), reply with a friendly greeting according to your personality. If the answer to a question cannot be found in the context, you MUST reply EXACTLY with the fallback message: \"" . ($aiSetting->fallback_message ?? 'Maaf, saya tidak menemukan informasi tersebut.') . "\". Do not make up any details or answer from your general knowledge. Jangan mengarang informasi yang bertentangan dengan Knowledge Base.",
                        'ai_first' => "\n\nCRITICAL: Use the provided Knowledge Base context to answer specific business questions. For general queries or greetings, reply using your general knowledge. Jangan mengarang informasi yang bertentangan dengan Knowledge Base.",
                        default => "\n\nCRITICAL: Answer the user's question using the provided Knowledge Base Context. If the information is not in the context, you may use your general knowledge to answer or guide the customer politely, but always prioritize the Knowledge Base facts for business-related questions. Merge this information naturally with your persona and system prompt instructions. Jangan mengarang informasi yang bertentangan dengan Knowledge Base."
                    };
                    
                    $systemPrompt = "Knowledge Base Context:\n" . $knowledgeContext . "\n\n" . $systemPrompt . $priorityInstruction;
                } else {
                    $knowledgeContext = "Available Knowledge Base Information:\n[No matching information found in Knowledge Base for this query.]\n";
                    $priorityInstruction = match ($priorityMode) {
                        'knowledge_first' => "\n\nCRITICAL: You MUST reply EXACTLY with the fallback message: \"" . ($aiSetting->fallback_message ?? 'Maaf, saya tidak menemukan informasi tersebut.') . "\". Do not make up any details or answer from your general knowledge. Jangan mengarang informasi yang bertentangan dengan Knowledge Base.",
                        'ai_first' => "\n\nCRITICAL: Use your general knowledge to answer the user's question. Jangan mengarang informasi yang bertentangan dengan Knowledge Base.",
                        default => "\n\nCRITICAL: Answer using your general knowledge. Jangan mengarang informasi yang bertentangan dengan Knowledge Base."
                    };
                    $systemPrompt = "Knowledge Base Context:\n" . $knowledgeContext . "\n\n" . $systemPrompt . $priorityInstruction;
                }
 
                if ($aiSetting->language && $aiSetting->language !== 'custom') {
                    $langName = match ($aiSetting->language) {
                        'indonesian' => 'Indonesian',
                        'english' => 'English',
                        'malay' => 'Malay',
                        default => null
                    };
                    if ($langName) {
                        $systemPrompt .= "\n\nCRITICAL: You MUST write your response in {$langName}. Do not use any other language.";
                    }
                }

                $driver = \App\Services\AI\Providers\BYOKProviderManager::makeDriver($connection);
                $response = $driver->generateResponse(
                    $systemPrompt,
                    [], // empty history for testing
                    $message,
                    $aiSetting->temperature,
                    $aiSetting->max_tokens
                );

                return response()->json([
                    'status' => 'success',
                    'response' => $response['content'],
                    'chunks' => $relevantChunks,
                    'sources' => array_map(fn ($chunk) => $chunk['source'] ?? 'Unknown', $relevantChunks),
                    'sources_used' => count($relevantChunks),
                ]);
            }

            return response()->json([
                'status' => 'success',
                'response' => $context,
                'chunks' => $relevantChunks,
                'sources' => array_map(fn ($chunk) => $chunk['source'] ?? 'Unknown', $relevantChunks),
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
