<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleDriver implements BYOKDriverInterface
{
    use HasRateLimitHeaders;

    protected string $apiKey;
    protected string $model;
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct(string $apiKey, string $model = 'gemini-1.5-flash-001')
    {
        $this->apiKey = $apiKey;
        $model = $model ?: 'gemini-1.5-flash-001';
        if (str_starts_with($model, 'models/')) {
            $model = substr($model, 7);
        }
        $this->model = $model;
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

        $userContent = trim($userMessage);
        if ($userContent === '') {
            return [
                'content' => '',
                'input_tokens' => 0,
                'output_tokens' => 0,
                'total_tokens' => 0,
                'model' => $this->model,
                'rate_limit' => [],
            ];
        }

        $messages[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $userContent]
            ]
        ];

        try {
            $payload = [
                'contents' => $messages,
                'generationConfig' => [
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens,
                ]
            ];

            $systemPrompt = trim($systemPrompt);
            if ($systemPrompt !== '') {
                $payload['systemInstruction'] = [
                    'parts' => [
                        ['text' => $systemPrompt]
                    ]
                ];
            }

            $response = Http::timeout(30)
                ->post("{$this->baseUrl}/{$this->model}:generateContent?key={$this->apiKey}", $payload);

            if ($response->status() === 400 || $response->status() === 403) {
                $body = $response->json();
                if (str_contains(strtolower($body['error']['message'] ?? ''), 'api_key')) {
                    throw new \Exception('API Key is invalid');
                }
            }

            if ($response->status() === 429) {
                throw new \Exception('Quota Exceeded or rate limited');
            }

            if (!$response->successful()) {
                throw new \Exception('Google Gemini API Error: ' . ($response->json()['error']['message'] ?? $response->body()));
            }

            $data = $response->json();
            $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

            // Estimating tokens roughly
            $inputLen = strlen($systemPrompt . $userMessage);
            foreach ($messageHistory as $m) {
                $inputLen += strlen($m['content']);
            }
            $inputTokens = intval(ceil(str_word_count($systemPrompt . ' ' . $userMessage) / 1.3));
            $outputTokens = intval(ceil(str_word_count($content) / 1.3));

            return [
                'content' => $content,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $inputTokens + $outputTokens,
                'model' => $this->model,
                'rate_limit' => $this->extractRateLimitHeaders($response, 'google'),
            ];
        } catch (\Exception $e) {
            Log::error('Google Driver error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validateConnection(): string
    {
        try {
            // Test with a lightweight list models request
            $response = Http::timeout(10)
                ->get("{$this->baseUrl}?key={$this->apiKey}");

            if ($response->status() === 400 || $response->status() === 403) {
                return 'invalid_key';
            }

            if ($response->successful()) {
                return 'connected';
            }

            return 'invalid_key';
        } catch (\Exception $e) {
            Log::error('Google key validation failed: ' . $e->getMessage());
            return 'network_error';
        }
    }

    public function listModels(): array
    {
        // 1. Siapkan daftar model default/wajib yang pasti stabil dan terjangkau
        $defaultModels = [
            [
                'id' => 'gemini-1.5-flash-001',
                'name' => 'Gemini 1.5 Flash (Recommended)',
                'context' => '1M tokens',
                'pricing' => 'Murah & Cepat',
                'speed' => 5,
                'recommended' => true,
                'filters' => ['all']
            ],
            [
                'id' => 'gemini-1.5-pro-001',
                'name' => 'Gemini 1.5 Pro',
                'context' => '2M tokens',
                'pricing' => 'Standar',
                'speed' => 4,
                'recommended' => false,
                'filters' => ['all']
            ]
        ];

        try {
            $response = Http::timeout(10)
                ->get("{$this->baseUrl}?key={$this->apiKey}");

            if (!$response->successful()) {
                // Jika API bermasalah/denied, tetap kembalikan model default agar user bisa pilih
                return $defaultModels;
            }

            $models = $response->json()['models'] ?? [];

            $filtered = array_filter($models, function ($item) {
                $methods = $item['supportedGenerationMethods'] ?? [];
                return in_array('generateContent', $methods);
            });

            $fetchedModels = array_map(function ($item) {
                $id = $item['name'] ?? 'unknown';
                if (str_starts_with($id, 'models/')) {
                    $id = substr($id, 7);
                }

                return [
                    'id' => $id,
                    'name' => $item['displayName'] ?? $id,
                    'context' => ($item['inputTokenLimit'] ?? '128K') . ' tokens',
                    'pricing' => 'See Google AI Studio',
                    'speed' => 3,
                    'recommended' => false,
                    'filters' => ['all']
                ];
            }, $filtered);

            // 2. Gabungkan model manual dengan model hasil fetch dari Google
            return array_merge($defaultModels, $fetchedModels);

        } catch (\Exception $e) {
            Log::error('Google list models failed: ' . $e->getMessage());
            return $defaultModels; // Tetap amankan tampilan dashboard dengan model default jika crash
        }
    }
}