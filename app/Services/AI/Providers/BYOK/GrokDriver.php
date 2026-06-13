<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GrokDriver implements BYOKDriverInterface
{
    use HasRateLimitHeaders;

    protected string $apiKey;
    protected string $model;
    protected string $baseUrl = 'https://api.x.ai/v1';

    public function __construct(string $apiKey, string $model = 'grok-1')
    {
        $this->apiKey = $apiKey;
        $this->model = $model ?: 'grok-1';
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

        // Merge consecutive roles to prevent API validation errors
        $messages = \App\Services\AI\PromptBuilder::mergeConsecutiveRoles($messages);

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json'
            ])
            ->timeout(12)
            ->post("{$this->baseUrl}/chat/completions", [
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
                throw new \Exception('Grok API Error: ' . ($response->json()['error']['message'] ?? $response->body()));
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
                'rate_limit' => $this->extractRateLimitHeaders($response),
            ];
        } catch (\Exception $e) {
            Log::error('Grok Driver error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validateConnection(): string
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])
            ->timeout(10)
            ->get("{$this->baseUrl}/models");

            if ($response->status() === 401) {
                return 'invalid_key';
            }

            if ($response->successful()) {
                return 'connected';
            }

            return 'invalid_key';
        } catch (\Exception $e) {
            Log::error('Grok key validation failed: ' . $e->getMessage());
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
            ->get("{$this->baseUrl}/models");

            if (!$response->successful()) {
                return [];
            }

            $models = $response->json()['data'] ?? $response->json()['models'] ?? [];
            return array_map(fn($item) => [
                'id' => $item['id'] ?? $item['name'] ?? 'unknown',
                'name' => $item['id'] ?? $item['name'] ?? 'Unknown Model',
                'context' => $item['context'] ?? 'Unknown',
                'pricing' => 'See xAI',
                'speed' => 3,
                'recommended' => false,
                'filters' => ['all']
            ], $models);
        } catch (\Exception $e) {
            Log::error('Grok list models failed: ' . $e->getMessage());
            return [];
        }
    }
}
