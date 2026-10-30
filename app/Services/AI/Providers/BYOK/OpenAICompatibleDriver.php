<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAICompatibleDriver implements BYOKDriverInterface
{
    use HasRateLimitHeaders;

    protected ?string $apiKey;
    protected string $model;
    protected string $customUrl;

    public function __construct(?string $apiKey, string $customUrl, string $model = 'custom-model')
    {
        $this->apiKey = $apiKey;
        $this->model = $model ?: 'custom-model';
        $this->customUrl = rtrim($customUrl, '/');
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
        $requestModel = $this->model;
        if (!empty($imageUrl)) {
            $formattedImageUrl = $imageUrl;
            if (str_contains($imageUrl, '/storage/')) {
                $relativePath = explode('/storage/', $imageUrl)[1] ?? '';
                $localPath = storage_path('app/public/' . $relativePath);
                if (file_exists($localPath)) {
                    $mime = mime_content_type($localPath) ?: 'image/jpeg';
                    $base64 = base64_encode(file_get_contents($localPath));
                    $formattedImageUrl = "data:{$mime};base64,{$base64}";
                }
            }

            $userContent = [
                ['type' => 'text', 'text' => $userMessage],
                ['type' => 'image_url', 'image_url' => ['url' => $formattedImageUrl]]
            ];
            $messages[] = ['role' => 'user', 'content' => $userContent];

            if (!str_contains(strtolower($requestModel), 'vision') && !str_contains(strtolower($requestModel), 'gemini') && !str_contains(strtolower($requestModel), 'maverick')) {
                $requestModel = 'gemini/gemini-3-flash-preview';
            }
        } else {
            $messages[] = ['role' => 'user', 'content' => $userMessage];
        }

        // Merge consecutive roles to prevent API validation errors
        $messages = \App\Services\AI\PromptBuilder::mergeConsecutiveRoles($messages);

        // Clean target endpoint URL
        $url = $this->customUrl;
        if (!str_contains($url, '/chat/completions')) {
            $url .= '/chat/completions';
        }

        try {
            $headers = ['Content-Type' => 'application/json'];
            if (!empty($this->apiKey)) {
                $headers['Authorization'] = "Bearer {$this->apiKey}";
            }

            $response = Http::retry(3, 2000)->withHeaders($headers)
                ->timeout(120)
                ->post($url, [
                    'model' => $requestModel,
                    'messages' => $messages,
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                    'stream' => false,
                ]);

            if ($response->status() === 401) {
                throw new \Exception('API Key is invalid');
            }

            if ($response->status() === 429) {
                throw new \Exception('Quota Exceeded or rate limited');
            }

            if (!$response->successful()) {
                throw new \Exception('OpenAI Compatible API Error: ' . $response->body());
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
                'rate_limit' => $this->extractRateLimitHeaders($response, 'openai_compatible'),
            ];
        } catch (\Exception $e) {
            Log::error('OpenAI Compatible Driver error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validateConnection(): string
    {
        try {
            // First try a lightweight model retrieval
            $url = $this->customUrl;
            $modelsUrl = str_replace('/chat/completions', '', $url);
            if (!str_contains($modelsUrl, '/models')) {
                $modelsUrl = rtrim($modelsUrl, '/') . '/models';
            }

            $headers = [];
            if (!empty($this->apiKey)) {
                $headers['Authorization'] = "Bearer {$this->apiKey}";
            }

            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->get($modelsUrl);

            if ($response->successful()) {
                return 'connected';
            }

            // Fallback: send simple chat request
            $chatUrl = $this->customUrl;
            if (!str_contains($chatUrl, '/chat/completions')) {
                $chatUrl .= '/chat/completions';
            }

            $testResponse = Http::withHeaders($headers)
                ->timeout(10)
                ->post($chatUrl, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Hello']
                    ],
                    'max_tokens' => 1
                ]);

            if ($testResponse->status() === 401) {
                return 'invalid_key';
            }

            if ($testResponse->successful()) {
                return 'connected';
            }

            return 'invalid_key';
        } catch (\Exception $e) {
            Log::error('OpenAI Compatible key validation failed: ' . $e->getMessage());
            return 'network_error';
        }
    }

    public function listModels(): array
    {
        try {
            $url = $this->customUrl;
            $modelsUrl = str_replace('/chat/completions', '', $url);
            if (!str_contains($modelsUrl, '/models')) {
                $modelsUrl = rtrim($modelsUrl, '/') . '/models';
            }

            $headers = [];
            if (!empty($this->apiKey)) {
                $headers['Authorization'] = "Bearer {$this->apiKey}";
            }

            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->get($modelsUrl);

            if (!$response->successful()) {
                return [];
            }

            $models = $response->json()['data'] ?? $response->json()['models'] ?? [];
            return array_map(fn($item) => [
                'id' => $item['id'] ?? $item['name'] ?? 'unknown',
                'name' => $item['id'] ?? $item['name'] ?? 'Unknown Model',
                'context' => $item['context'] ?? 'Variable',
                'pricing' => 'See endpoint',
                'speed' => 3,
                'recommended' => false,
                'filters' => ['all']
            ], $models);
        } catch (\Exception $e) {
            Log::error('OpenAI Compatible list models failed: ' . $e->getMessage());
            return [];
        }
    }
}
