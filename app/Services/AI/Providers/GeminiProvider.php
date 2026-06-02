<?php

namespace App\Services\AI\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiProvider implements AIProviderInterface
{
    protected ?string $apiKey;
    protected string $model = 'gemini-1.5-flash';
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
    }

    /**
     * Generate a response using Google Gemini API
     */
    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300
    ): array {
        try {
            // Build the message array
            $messages = [];

            // Add system instruction as first message
            if (!empty($systemPrompt)) {
                // Gemini uses a different approach - we'll prepend to first user message
                $userMessage = "SYSTEM INSTRUCTION: $systemPrompt\n\n$userMessage";
            }

            // Add conversation history
            foreach ($messageHistory as $msg) {
                $messages[] = [
                    'role' => $msg['role'] === 'assistant' ? 'model' : 'user',
                    'parts' => [
                        ['text' => $msg['content']]
                    ]
                ];
            }

            // Add current user message
            $messages[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => $userMessage]
                ]
            ];

            // Calculate estimated tokens for input
            $inputTokens = $this->estimateTokens($systemPrompt . ' ' . $userMessage);

            // Call Gemini API
            $response = Http::timeout(30)
                ->post("{$this->baseUrl}/{$this->model}:generateContent", [
                    'contents' => $messages,
                    'generationConfig' => [
                        'temperature' => $temperature,
                        'maxOutputTokens' => $maxTokens,
                        'topP' => 0.95,
                        'topK' => 40,
                    ],
                    'safetySettings' => [
                        [
                            'category' => 'HARM_CATEGORY_HARASSMENT',
                            'threshold' => 'BLOCK_MEDIUM_AND_ABOVE',
                        ],
                        [
                            'category' => 'HARM_CATEGORY_HATE_SPEECH',
                            'threshold' => 'BLOCK_MEDIUM_AND_ABOVE',
                        ],
                    ],
                ], [
                    'key' => $this->apiKey,
                ]);

            if (!$response->successful()) {
                Log::error('Gemini API Error', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                throw new \Exception('Gemini API Error: ' . $response->status());
            }

            $data = $response->json();

            // Extract response content
            if (empty($data['candidates'][0]['content']['parts'][0]['text'])) {
                throw new \Exception('No content in Gemini response');
            }

            $content = $data['candidates'][0]['content']['parts'][0]['text'];
            $outputTokens = $this->estimateTokens($content);

            return [
                'content' => $content,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $inputTokens + $outputTokens,
                'model' => $this->model,
            ];

        } catch (\Exception $e) {
            Log::error('Gemini Provider Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Estimate tokens (rough calculation: ~4 chars per token)
     */
    public function estimateTokens(string $text): int
    {
        // Rough estimation: average 4 characters per token
        // More accurate would require tokenizer, but this is good for estimation
        $wordCount = str_word_count($text);
        return intval(ceil($wordCount / 1.3)); // 1.3 words per token average
    }

    /**
     * Test if Gemini API is available
     */
    public function isAvailable(): bool
    {
        if (empty($this->apiKey)) {
            return false;
        }

        try {
            $response = Http::timeout(5)
                ->get("{$this->baseUrl}/{$this->model}:generateContent", [
                    'key' => $this->apiKey,
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::warning('Gemini availability check failed', [
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get provider name
     */
    public function getName(): string
    {
        return 'Google Gemini';
    }
}
