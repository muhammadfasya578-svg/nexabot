<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnthropicDriver implements BYOKDriverInterface
{
    use HasRateLimitHeaders;

    protected string $apiKey;
    protected string $model;

    public function __construct(string $apiKey, string $model = 'claude-3-5-sonnet-20241022')
    {
        $this->apiKey = $apiKey;
        $this->model = $model ?: 'claude-3-5-sonnet-20241022';
    }

    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300,
        ?string $imageUrl = null
    ): array {
        $messages = [];
        foreach ($messageHistory as $msg) {
            $messages[] = [
                'role' => $msg['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $msg['content']
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        // Merge consecutive roles to prevent API validation errors
        $messages = \App\Services\AI\PromptBuilder::mergeConsecutiveRoles($messages);

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'max_tokens' => $maxTokens,
            'temperature' => $temperature
        ];

        if (!empty($systemPrompt)) {
            $payload['system'] = $systemPrompt;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json'
            ])
            ->timeout(12)
            ->post('https://api.anthropic.com/v1/messages', $payload);

            if ($response->status() === 401) {
                throw new \Exception('API Key is invalid');
            }

            if ($response->status() === 429) {
                throw new \Exception('Quota Exceeded or rate limited');
            }

            if (!$response->successful()) {
                throw new \Exception('Anthropic API Error: ' . ($response->json()['error']['message'] ?? $response->body()));
            }

            $data = $response->json();
            $content = $data['content'][0]['text'] ?? '';
            $inputTokens = $data['usage']['input_tokens'] ?? 0;
            $outputTokens = $data['usage']['output_tokens'] ?? 0;

            return [
                'content' => $content,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $inputTokens + $outputTokens,
                'model' => $this->model,
                'rate_limit' => $this->extractRateLimitHeaders($response),
            ];
        } catch (\Exception $e) {
            Log::error('Anthropic Driver error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validateConnection(): string
    {
        try {
            // Anthropic requires a validation request. Let's send a minimal message.
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json'
            ])
            ->timeout(10)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'user', 'content' => 'Hello']
                ],
                'max_tokens' => 1
            ]);

            if ($response->status() === 401) {
                return 'invalid_key';
            }

            if ($response->successful()) {
                return 'connected';
            }

            return 'invalid_key';
        } catch (\Exception $e) {
            Log::error('Anthropic key validation failed: ' . $e->getMessage());
            return 'network_error';
        }
    }

    public function listModels(): array
    {
        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json'
            ])
            ->timeout(10)
            ->get('https://api.anthropic.com/v1/models');

            if (!$response->successful()) {
                return [];
            }

            $models = $response->json()['data'] ?? [];
            return array_map(fn($item) => [
                'id' => $item['id'] ?? 'unknown',
                'name' => $item['id'] ?? 'Unknown Model',
                'context' => $item['context'] ?? 'Unknown',
                'pricing' => 'See Anthropic',
                'speed' => 3,
                'recommended' => false,
                'filters' => ['all']
            ], $models);
        } catch (\Exception $e) {
            Log::error('Anthropic list models failed: ' . $e->getMessage());
            return [];
        }
    }
}
