<?php

namespace App\Services\AI\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiProvider implements AIProviderInterface
{
    protected ?string $apiKey;
    protected string $model = 'gemini-2.0-flash';
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';
    protected int $historyLimit = 10;
    protected int $maxRetries = 3;
    protected bool $isPlatformFallback = false;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->model = config('services.gemini.model', 'gemini-2.0-flash');
    }

    public static function forPlatformFallback(): self
    {
        $provider = new self();
        $provider->isPlatformFallback = true;
        $provider->apiKey = config('ai.fallback.api_key') ?: config('services.gemini.api_key');
        $provider->model = config('ai.fallback.model', config('services.gemini.model', 'gemini-2.0-flash'));
        $provider->historyLimit = (int) config('ai.fallback.history_limit', 6);
        $provider->maxRetries = (int) config('ai.fallback.max_retries', 3);

        return $provider;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function isPlatformFallbackProvider(): bool
    {
        return $this->isPlatformFallback;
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
            $messages = [];
            $trimmedHistory = array_slice($messageHistory, -$this->historyLimit);

            foreach ($trimmedHistory as $msg) {
                $content = trim($msg['content'] ?? '');
                if ($content !== '') {
                    $messages[] = [
                        'role' => ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                        'parts' => [
                            ['text' => $content],
                        ],
                    ];
                }
            }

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
                            'data' => $matches[2],
                        ],
                    ];
                } else {
                    $imageData = file_get_contents($imageUrl);
                    $base64 = base64_encode($imageData);
                    $parts[] = [
                        'inline_data' => [
                            'mime_type' => 'image/jpeg',
                            'data' => $base64,
                        ],
                    ];
                }

                $messages[] = ['role' => 'user', 'parts' => $parts];
            } else {
                if ($userContent === '') {
                    return ['content' => '', 'input_tokens' => 0, 'output_tokens' => 0, 'total_tokens' => 0, 'model' => $this->model];
                }
                $messages[] = ['role' => 'user', 'parts' => [['text' => $userContent]]];
            }

            $inputTokens = $this->estimateTokens($systemPrompt . ' ' . $userContent);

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

            $systemPrompt = trim($systemPrompt);
            if ($systemPrompt !== '') {
                $payload['systemInstruction'] = [
                    'parts' => [
                        ['text' => $systemPrompt],
                    ],
                ];
            }

            $attempt = 0;
            while ($attempt < $this->maxRetries) {
                $response = Http::timeout(30)
                    ->post("{$this->baseUrl}/{$this->model}:generateContent?key={$this->apiKey}", $payload);

                if ($response->status() === 429) {
                    $attempt++;
                    if ($attempt >= $this->maxRetries) {
                        throw new \Exception('Quota Exceeded or rate limited');
                    }

                    $waitSeconds = pow(2, $attempt);
                    Log::warning("Gemini rate limited. Retrying in {$waitSeconds}s (attempt {$attempt}/{$this->maxRetries})", [
                        'model' => $this->model,
                        'platform_fallback' => $this->isPlatformFallback,
                    ]);
                    sleep($waitSeconds);
                    continue;
                }

                if (!$response->successful()) {
                    Log::error('Gemini API Error', [
                        'status' => $response->status(),
                        'model' => $this->model,
                        'response' => $response->json(),
                    ]);

                    throw new \Exception('Gemini API Error: ' . $response->status());
                }

                break;
            }

            $data = $response->json();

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
                'model' => $this->model,
                'platform_fallback' => $this->isPlatformFallback,
            ]);

            throw $e;
        }
    }

    public function estimateTokens(string $text): int
    {
        $wordCount = str_word_count($text);

        return intval(ceil($wordCount / 1.3));
    }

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

    public function getName(): string
    {
        $label = str_contains(strtolower($this->model), 'gemma')
            ? 'Gemma'
            : 'Google Gemini';

        return $this->isPlatformFallback
            ? 'Platform Fallback (' . $label . ')'
            : $label;
    }
}
