<?php

namespace App\Services\AI;

use App\Models\Message;
use App\Models\KnowledgeBase;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiAIService
{
    protected string $apiKey;
    protected string $model;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key', '');
        $this->model = config('services.gemini.model', 'gemini-2.0-flash');
        $this->baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';
    }

    /**
     * Generate AI reply for incoming message.
     */
    public function generateReply(Message $message, string $prompt, ?KnowledgeBase $knowledgeBase = null): ?string
    {
        try {
            $messageText = trim($message->message_text ?? '');
            if ($messageText === '') {
                return null;
            }

            $systemPrompt = $this->buildSystemPrompt($prompt, $knowledgeBase);
            
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->timeout(30)
            ->post("{$this->baseUrl}/{$this->model}:generateContent?key=" . urlencode($this->apiKey), [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $systemPrompt . "\n\nCustomer Message: " . $messageText],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'topP' => 0.9,
                    'maxOutputTokens' => 500,
                ],
                'safetySettings' => [
                    [
                        'category' => 'HARM_CATEGORY_HARASSMENT',
                        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE',
                    ],
                ],
            ]);

            if ($response->failed()) {
                Log::error('Gemini API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            $content = $response->json();
            
            if (isset($content['candidates'][0]['content']['parts'][0]['text'])) {
                return $content['candidates'][0]['content']['parts'][0]['text'];
            }

            return null;
        } catch (Exception $e) {
            Log::error('Gemini AI Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Build system prompt with knowledge base context.
     */
    protected function buildSystemPrompt(string $prompt, ?KnowledgeBase $knowledgeBase = null): string
    {
        $systemPrompt = "You are a helpful customer service AI assistant.\n\n";
        $systemPrompt .= "Instructions: " . $prompt . "\n\n";

        if ($knowledgeBase) {
            $systemPrompt .= "Use the following knowledge base to answer questions:\n\n";
            
            $documents = $knowledgeBase->documents()
                ->limit(5)
                ->get();

            foreach ($documents as $doc) {
                $systemPrompt .= "- " . $doc->title . ": " . substr($doc->content, 0, 500) . "\n\n";
            }
        }

        $systemPrompt .= "Respond concisely and professionally. Keep responses under 500 characters.";

        return $systemPrompt;
    }

    /**
     * Generate embeddings for knowledge base documents.
     */
    public function generateEmbeddings(string $text): ?array
    {
        try {
            $text = trim($text);
            if ($text === '') {
                return null;
            }

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->timeout(30)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/text-embedding-004:embedContent?key=" . urlencode($this->apiKey), [
                'model' => 'models/text-embedding-004',
                'content' => [
                    'parts' => [
                        ['text' => $text],
                    ],
                ],
            ]);

            if ($response->failed()) {
                return null;
            }

            $content = $response->json();
            return $content['embedding']['values'] ?? null;
        } catch (Exception $e) {
            Log::error('Embedding Generation Error: ' . $e->getMessage());
            return null;
        }
    }
}
