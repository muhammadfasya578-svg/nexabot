<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqDriver implements BYOKDriverInterface
{
    use HasRateLimitHeaders;

    protected string $apiKey;
    protected string $model;
    protected string $baseUrl = 'https://api.groq.com/openai/v1';

    public function __construct(string $apiKey, string $model = 'llama-3.3-70b-versatile')
    {
        $this->apiKey = $apiKey;
        $this->model = $model ?: 'llama-3.3-70b-versatile';
    }

    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300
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

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json'
            ])
            ->timeout(30)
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
                throw new \Exception('Groq API Error: ' . ($response->json()['error']['message'] ?? $response->body()));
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
            Log::error('Groq Driver error: ' . $e->getMessage());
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
            Log::error('Groq key validation failed: ' . $e->getMessage());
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
                return $this->getDefaultModels();
            }

            $models = $response->json()['data'] ?? [];
            if (empty($models)) {
                return $this->getDefaultModels();
            }

            // Map and filter text/chat models
            $result = [];
            foreach ($models as $item) {
                $id = $item['id'] ?? '';
                if (empty($id)) continue;
                
                // Exclude whisper/audio/vision or other non-chat models if any, though most groq models are chat
                if (str_contains($id, 'whisper') || str_contains($id, 'vision')) {
                    continue;
                }

                $result[] = [
                    'id' => $id,
                    'name' => $this->friendlyName($id),
                    'context' => $this->getContextWindow($id),
                    'pricing' => 'Free / Pay-as-you-go',
                    'speed' => 5,
                    'recommended' => str_contains($id, 'llama-3.3') || str_contains($id, 'llama3-70b'),
                    'filters' => ['all']
                ];
            }

            return $result ?: $this->getDefaultModels();
        } catch (\Exception $e) {
            Log::error('Groq list models failed: ' . $e->getMessage());
            return $this->getDefaultModels();
        }
    }

    protected function friendlyName(string $id): string
    {
        $parts = explode('/', $id);
        $name = end($parts);
        return ucwords(str_replace(['-', '_'], ' ', $name));
    }

    protected function getContextWindow(string $id): string
    {
        if (str_contains($id, '32k') || str_contains($id, '32768')) {
            return '32K tokens';
        }
        if (str_contains($id, '128k') || str_contains($id, '128000')) {
            return '128K tokens';
        }
        if (str_contains($id, '8k') || str_contains($id, '8192')) {
            return '8K tokens';
        }
        return 'Variable';
    }

    protected function getDefaultModels(): array
    {
        return [
            [
                'id' => 'llama-3.3-70b-versatile',
                'name' => 'Llama 3.3 70B Versatile',
                'context' => '128K tokens',
                'pricing' => 'High speed reasoning',
                'speed' => 5,
                'recommended' => true,
                'filters' => ['popular', 'fast']
            ],
            [
                'id' => 'llama-3.1-8b-instant',
                'name' => 'Llama 3.1 8B Instant',
                'context' => '128K tokens',
                'pricing' => 'Ultra fast',
                'speed' => 5,
                'recommended' => false,
                'filters' => ['fast', 'cheap']
            ],
            [
                'id' => 'mixtral-8x7b-32768',
                'name' => 'Mixtral 8x7B Instruct',
                'context' => '32K tokens',
                'pricing' => 'High quality mixture of experts',
                'speed' => 4,
                'recommended' => false,
                'filters' => ['all']
            ],
            [
                'id' => 'gemma2-9b-it',
                'name' => 'Gemma 2 9B IT',
                'context' => '8K tokens',
                'pricing' => 'Lightweight and fast',
                'speed' => 5,
                'recommended' => false,
                'filters' => ['all']
            ]
        ];
    }
}
