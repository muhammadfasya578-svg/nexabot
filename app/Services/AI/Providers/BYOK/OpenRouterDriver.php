<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterDriver implements BYOKDriverInterface
{
    use HasRateLimitHeaders;

    protected string $apiKey;
    protected string $model;

    public function __construct(string $apiKey, string $model = 'google/gemini-2.5-flash')
    {
        $this->apiKey = $apiKey;
        $this->model = $model ?: 'google/gemini-2.5-flash';
    }

    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300,
        ?string $imageUrl = null
    ): array {
        // Cap tokens conservatively — free/low-credit accounts may have very limited balance.
        $maxTokens = min($maxTokens, 150);
        $messages = [];
        if (!empty($systemPrompt)) {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        foreach ($messageHistory as $msg) {
            $role = $msg['role'] === 'assistant' ? 'assistant' : 'user';
            if (!empty($msg['image_url'])) {
                // For history images, send the URL directly — never re-encode to base64.
                // Embedding large base64 strings in history blows up the payload and causes
                // 422 "Provider returned error" from OpenRouter's upstream models.
                $msgImageUrl = $msg['image_url'];
                
                // OpenAI/Azure API strict rule: 'image_url' is ONLY allowed for role 'user'.
                // If it was already base64-encoded, or if the role is 'assistant', 
                // skip the image from history entirely to avoid validation errors.
                if ($role === 'assistant' || str_starts_with($msgImageUrl, 'data:')) {
                    $messages[] = [
                        'role'    => $role,
                        'content' => !empty($msg['content']) ? $msg['content'] : '[Image]',
                    ];
                } else {
                    $content = [];
                    $content[] = [
                        'type' => 'text',
                        'text' => !empty($msg['content']) ? $msg['content'] : 'Identify the content of this image',
                    ];
                    $content[] = [
                        'type'      => 'image_url',
                        'image_url' => ['url' => $msgImageUrl],
                    ];
                    $messages[] = ['role' => $role, 'content' => $content];
                }
            } else {
                $messages[] = [
                    'role'    => $role,
                    'content' => $msg['content'],
                ];
            }
        }
        if ($imageUrl) {
            $userContent = [];
            $userContent[] = [
                'type' => 'text',
                'text' => !empty($userMessage) ? $userMessage : 'Identify the content of this image'
            ];
            
            $imgDataUri = $imageUrl;
            if (!str_starts_with($imageUrl, 'data:')) {
                $mimeType = 'image/jpeg';
                $localPath = null;
                if (str_contains($imageUrl, '/storage/')) {
                    $relativePath = explode('/storage/', $imageUrl)[1] ?? '';
                    if (!empty($relativePath)) {
                        $storagePath = storage_path('app/public/' . $relativePath);
                        if (file_exists($storagePath)) {
                            $localPath = $storagePath;
                        }
                    }
                }
                
                try {
                    $fileContent = $localPath ? file_get_contents($localPath) : file_get_contents($imageUrl);
                    if ($fileContent) {
                        $ext = strtolower(pathinfo($localPath ?: parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
                        $mimeType = match ($ext) {
                            'png' => 'image/png',
                            'webp' => 'image/webp',
                            'gif' => 'image/gif',
                            default => 'image/jpeg'
                        };
                        $imgDataUri = 'data:' . $mimeType . ';base64,' . base64_encode($fileContent);
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to convert image to base64 for OpenRouter: " . $e->getMessage());
                }
            }
            
            $userContent[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => $imgDataUri
                ]
            ];
            
            $messages[] = ['role' => 'user', 'content' => $userContent];
        } else {
            $messages[] = ['role' => 'user', 'content' => $userMessage];
        }

        // Merge consecutive roles to prevent API validation errors
        $messages = \App\Services\AI\PromptBuilder::mergeConsecutiveRoles($messages);

        Log::info('OpenRouter request payload details:', [
            'model' => $this->model,
            'messages_count' => count($messages),
            'messages' => $messages,
        ]);

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json',
                'X-Title' => 'NexaBot Platform'
            ])
            ->timeout(30)
            ->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens
            ]);

            $httpStatus = $response->status();

            if ($httpStatus === 401) {
                // 401 = auth failure — NOT an infra outage, must NOT trip circuit breaker.
                throw new \Exception('[client_error] API Key is invalid');
            }

            if ($httpStatus === 429) {
                // 429 = genuine rate-limit — SHOULD trip circuit breaker.
                throw new \Exception('[rate_limit] Quota Exceeded or rate limited');
            }

            if (!$response->successful()) {
                $errorBody = $response->json()['error']['message'] ?? $response->body();
                Log::error('OpenRouter request failed details:', [
                    'status' => $httpStatus,
                    'body'   => $response->body(),
                ]);

                // Credits / balance errors → treat as quota (CB-worthy).
                $isCreditsError = str_contains(strtolower($errorBody), 'credits') ||
                    str_contains(strtolower($errorBody), 'cannot afford') ||
                    str_contains(strtolower($errorBody), 'insufficient');
                if ($isCreditsError) {
                    throw new \Exception('[rate_limit] Quota Exceeded or rate limited');
                }

                // 4xx validation / provider errors — NOT infra, must NOT trip circuit breaker.
                if ($httpStatus >= 400 && $httpStatus < 500) {
                    throw new \Exception('[client_error] OpenRouter API Error: ' . $errorBody);
                }

                // 5xx server errors — treat as infrastructure outage (CB-worthy).
                throw new \Exception('[infra_error] OpenRouter API Error: ' . $errorBody);
            }

            $data = $response->json();
            $content = $data['choices'][0]['message']['content'] ?? '';
            $inputTokens = $data['usage']['prompt_tokens'] ?? 0;
            $outputTokens = $data['usage']['completion_tokens'] ?? 0;

            return [
                'content' => $content,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $inputTokens + $outputTokens,
                'model' => $this->model,
                'rate_limit' => $this->extractRateLimitHeaders($response, 'openrouter'),
            ];
        } catch (\Exception $e) {
            // Strip the internal error tag from the log message for readability.
            $logMsg = preg_replace('/^\[(client_error|rate_limit|infra_error)\] /', '', $e->getMessage());
            Log::error('OpenRouter driver error: ' . $logMsg);
            throw $e;
        }
    }

    public function validateConnection(): string
    {
        try {
            $maskedKey = substr($this->apiKey, 0, 15) . '...' . substr($this->apiKey, -4);
            Log::info('OpenRouter key validation request details', [
                'api_key_masked' => $maskedKey,
                'key_length' => strlen($this->apiKey)
            ]);

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])
            ->timeout(10)
            ->get('https://openrouter.ai/api/v1/auth/key');

            Log::info('OpenRouter key validation response received', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            if ($response->status() === 401) {
                return 'invalid_key';
            }

            if ($response->successful()) {
                return 'connected';
            }

            return 'invalid_key';
        } catch (\Exception $e) {
            Log::error('OpenRouter key validation failed: ' . $e->getMessage());
            return 'network_error';
        }
    }

    public function listModels(): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])
            ->timeout(10)
            ->get('https://openrouter.ai/api/v1/models');

            if (!$response->successful()) {
                return [];
            }

            $models = $response->json()['data'] ?? $response->json()['models'] ?? [];
            return array_map(fn($item) => [
                'id' => $item['id'] ?? $item['name'] ?? 'unknown',
                'name' => $item['id'] ?? $item['name'] ?? 'Unknown Model',
                'context' => $item['context'] ?? 'Unknown',
                'pricing' => 'See OpenRouter',
                'speed' => 3,
                'recommended' => false,
                'filters' => ['all']
            ], $models);
        } catch (\Exception $e) {
            Log::error('OpenRouter list models failed: ' . $e->getMessage());
            return [];
        }
    }
}
