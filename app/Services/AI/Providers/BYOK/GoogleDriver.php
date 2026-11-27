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

    public function __construct(string $apiKey, string $model = 'gemini-2.5-flash')
    {
        $this->apiKey = $apiKey;
        $model = $model ?: 'gemini-2.5-flash';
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
            $role = ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user';

            if (!empty($msg['image_url'])) {
                $parts = [];
                $parts[] = ['text' => $content !== '' ? $content : 'Identify the content of this image'];

                $imgUrl = $msg['image_url'];
                if (str_starts_with($imgUrl, 'data:')) {
                    preg_match('/data:([^;]+);base64,(.+)/', $imgUrl, $m);
                    $parts[] = ['inline_data' => ['mime_type' => $m[1] ?? 'image/jpeg', 'data' => $m[2]]];
                } else {
                    $localPath = null;
                    if (str_contains($imgUrl, '/storage/')) {
                        $relativePath = explode('/storage/', $imgUrl)[1] ?? '';
                        if (!empty($relativePath)) {
                            $storagePath = storage_path('app/public/' . $relativePath);
                            if (file_exists($storagePath)) {
                                $localPath = $storagePath;
                            }
                        }
                    }
                    try {
                        $fileContent = $localPath ? file_get_contents($localPath) : file_get_contents($imgUrl);
                        if ($fileContent) {
                            $parts[] = ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => base64_encode($fileContent)]];
                        }
                    } catch (\Exception $e) {
                        Log::error("Failed to read history image for GoogleDriver: " . $e->getMessage());
                    }
                }
                $messages[] = ['role' => $role, 'parts' => $parts];
            } elseif ($content !== '') {
                $messages[] = [
                    'role' => $role,
                    'parts' => [
                        ['text' => $content]
                    ]
                ];
            }
        }

        $userContent = trim($userMessage);

        if ($imageUrl) {
            $parts = [];
            $parts[] = !empty($userContent)
                ? ['text' => $userContent]
                : ['text' => 'Baca dan ekstrak semua teks yang ada di gambar ini.'];

            if (str_starts_with($imageUrl, 'data:')) {
                preg_match('/data:([^;]+);base64,(.+)/', $imageUrl, $m);
                $parts[] = ['inline_data' => ['mime_type' => $m[1] ?? 'image/jpeg', 'data' => $m[2]]];
            } else {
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
                        $parts[] = ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => base64_encode($fileContent)]];
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to read image for GoogleDriver: " . $e->getMessage());
                }
            }

            $messages[] = ['role' => 'user', 'parts' => $parts];
        } else {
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
        }

        // Merge consecutive roles to prevent Google Gemini API validation errors
        $mergedMessages = [];
        foreach ($messages as $msg) {
            if (empty($mergedMessages)) {
                $mergedMessages[] = $msg;
            } else {
                $lastIndex = count($mergedMessages) - 1;
                if ($mergedMessages[$lastIndex]['role'] === $msg['role']) {
                    $mergedMessages[$lastIndex]['parts'] = array_merge(
                        $mergedMessages[$lastIndex]['parts'],
                        $msg['parts']
                    );
                } else {
                    $mergedMessages[] = $msg;
                }
            }
        }
        $messages = $mergedMessages;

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

            $modelsToTry = $this->resolveModelsToTry();

            $response = null;
            $success = false;
            $lastException = null;

            foreach ($modelsToTry as $currentModel) {
                try {
                    Log::info("GoogleDriver: trying model {$currentModel}");
                    $response = Http::timeout(30)
                        ->post("{$this->baseUrl}/{$currentModel}:generateContent?key={$this->apiKey}", $payload);

                    if ($response->status() === 400 || $response->status() === 403) {
                        $body = $response->json();
                        $errMsg = $body['error']['message'] ?? '';
                        if (str_contains(strtolower($errMsg), 'api_key')) {
                            throw new \Exception('API Key is invalid');
                        }
                    }

                    if ($response->status() === 429) {
                        Log::warning("GoogleDriver: 429 rate limit/quota exceeded for model {$currentModel}");
                        continue;
                    }

                    if (!$response->successful()) {
                        Log::warning("GoogleDriver: failed for model {$currentModel}: " . ($response->json()['error']['message'] ?? $response->body()));
                        continue;
                    }

                    $this->model = $currentModel;
                    $success = true;
                    break;
                } catch (\Exception $reqEx) {
                    if ($reqEx->getMessage() === 'API Key is invalid') {
                        throw $reqEx;
                    }
                    $lastException = $reqEx;
                    Log::warning("GoogleDriver exception for model {$currentModel}: " . $reqEx->getMessage());
                }
            }

            if (!$success) {
                throw $lastException ?: new \Exception('Google Gemini API Error: All model endpoints failed or were exhausted.');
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
        $configuredFallback = array_map(fn (string $m) => [
            'id' => $m,
            'name' => $m,
            'context' => '1M tokens',
            'pricing' => 'Configured',
            'speed' => 5,
            'recommended' => false,
            'filters' => ['all'],
        ], config('ai.gemini_models', []));

        try {
            $response = Http::timeout(10)
                ->get("{$this->baseUrl}?key={$this->apiKey}");

            if (!$response->successful()) {
                return $configuredFallback;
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

            // 2. Gabungkan model dari config (.env) dengan model hasil fetch dari Google
            return array_values(array_merge($configuredFallback, $fetchedModels));

        } catch (\Exception $e) {
            Log::error('Google list models failed: ' . $e->getMessage());
            return $configuredFallback;
        }
    }

    /**
     * Build ordered list of Gemini models from selected/configured model, .env list, and live API.
     */
    protected function resolveModelsToTry(): array
    {
        $configured = config('ai.gemini_models', []);
        $cacheKey = 'gemini_available_models:' . substr(hash('sha256', (string) $this->apiKey), 0, 12);

        $liveModels = \Illuminate\Support\Facades\Cache::remember($cacheKey, 600, function () {
            try {
                $resp = Http::timeout(8)->get("{$this->baseUrl}?key={$this->apiKey}");
                if (!$resp->successful()) {
                    return [];
                }
                $items = $resp->json()['models'] ?? [];
                $ids = [];
                foreach ($items as $item) {
                    $methods = $item['supportedGenerationMethods'] ?? [];
                    if (!in_array('generateContent', $methods, true)) {
                        continue;
                    }
                    $id = str_replace('models/', '', (string) ($item['name'] ?? ''));
                    if ($id !== '' && str_starts_with(strtolower($id), 'gemini')) {
                        $ids[] = $id;
                    }
                }
                return $ids;
            } catch (\Throwable $e) {
                return [];
            }
        });

        return array_values(array_unique(array_filter(array_merge(
            [$this->model],
            is_array($configured) ? $configured : [],
            is_array($liveModels) ? $liveModels : []
        ))));
    }
}