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
        $this->model = config('services.gemini.model', 'gemini-1.5-flash');
    }

    /**
     * Generate a response using Google Gemini API
     */
    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300,
        ?string $imageUrl = null
    ): array {
        try {
            // Build the message array
            $messages = [];

            // Add conversation history
            foreach ($messageHistory as $msg) {
                $content = trim($msg['content'] ?? '');
                if ($content !== '') {
                    $messages[] = [
                        'role' => ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                        'parts' => [
                            ['text' => $content]
                        ]
                    ];
                }
            }

            // Add current user message
            $userContent = trim($userMessage);

            if ($imageUrl) {
                $parts = [];
                if (!empty($userContent)) {
                    $parts[] = ['text' => $userContent];
                } else {
                    $parts[] = ['text' => 'Baca dan ekstrak semua teks yang ada di gambar ini.'];
                }

                if (str_starts_with($imageUrl, 'data:')) {
                    preg_match('/data:([^;]+);base64,(.+)/', $imageUrl, $matches);
                    $parts[] = [
                        'inline_data' => [
                            'mime_type' => $matches[1] ?? 'image/jpeg',
                            'data' => $matches[2]
                        ]
                    ];
                } else {
                    // Download image lalu kirim sebagai base64
                    $imageData = file_get_contents($imageUrl);
                    $base64 = base64_encode($imageData);
                    $parts[] = [
                        'inline_data' => [
                            'mime_type' => 'image/jpeg',
                            'data' => $base64
                        ]
                    ];
                }

                $messages[] = ['role' => 'user', 'parts' => $parts];

            } else {
                if ($userContent === '') {
                    return ['content' => '', 'input_tokens' => 0, 'output_tokens' => 0, 'total_tokens' => 0, 'model' => $this->model];
                }
                $messages[] = ['role' => 'user', 'parts' => [['text' => $userContent]]];
            }

            // Calculate estimated tokens for input
            $inputTokens = $this->estimateTokens($systemPrompt . ' ' . $userContent);

            // Build payload
            $payload = [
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
            ];

            // Use the official systemInstruction parameter if system prompt is present
            $systemPrompt = trim($systemPrompt);
            if ($systemPrompt !== '') {
                $payload['systemInstruction'] = [
                    'parts' => [
                        ['text' => $systemPrompt]
                    ]
                ];
            }

            // Call Gemini API
            $response = Http::timeout(30)
                ->post("{$this->baseUrl}/{$this->model}:generateContent?key={$this->apiKey}", $payload);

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
            $response = Http::timeout(10)
                ->get("{$this->baseUrl}?key={$this->apiKey}");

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
