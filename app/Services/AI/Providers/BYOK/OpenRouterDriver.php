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
            $messages[] = [
                'role' => $msg['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $msg['content']
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json',
                'X-Title' => 'NexaBot Platform'
            ])
            ->timeout(12)
            ->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens
            ]);

            if ($response->status() === 401) {
                throw new \Exception('API Key is invalid');
            }

            if ($response->status() === 429) {
                throw new \Exception('Quota Exceeded or rate limited');
            }

            if (!$response->successful()) {
                $errorBody = $response->json()['error']['message'] ?? $response->body();
                // Treat "requires more credits" / "cannot afford" as a quota/rate-limit error
                // so the upstream fallback chain handles it the same way as a 429.
                $isCreditsError = str_contains(strtolower($errorBody), 'credits') ||
                    str_contains(strtolower($errorBody), 'cannot afford') ||
                    str_contains(strtolower($errorBody), 'insufficient');
                if ($isCreditsError) {
                    throw new \Exception('Quota Exceeded or rate limited');
                }
                throw new \Exception('OpenRouter API Error: ' . $errorBody);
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
            Log::error('OpenRouter driver error: ' . $e->getMessage());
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
