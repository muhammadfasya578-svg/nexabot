<?php

namespace App\Services\AI\Providers;

use Illuminate\Support\Facades\Cache;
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
    protected int $circuitBreakerTtl = 3600;
    /** @var string[] */
    protected array $apiKeyPool = [];

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->model = self::sanitizeModelName(config('services.gemini.model', 'gemini-2.0-flash'));
    }

    /**
     * Validate and normalise a model name before it reaches the API.
     * Replaces known non-existent Gemma 3 variants with the closest valid Gemma 4 model.
     */
    protected static function sanitizeModelName(string $model): string
    {
        // Known invalid / deprecated patterns → safe replacement to a verified working model
        $replacements = [
            'gemma-2-27b-it' => 'gemini-2.0-flash',
            'gemma-2-9b-it' => 'gemini-2.0-flash',
            'gemma-3-27b-it' => 'gemini-2.0-flash',
            'gemma-3-12b-it' => 'gemini-2.0-flash',
            'gemma-3-4b-it' => 'gemini-2.0-flash',
            'gemma-3-1b-it' => 'gemini-2.0-flash',
            'gemma-4-27b-it' => 'gemini-2.0-flash',
            'gemma-4-26b-a4b-it' => 'gemini-2.0-flash',
            'gemma-4-12b-it' => 'gemini-2.0-flash',
            'gemma-4-4b-it' => 'gemini-2.0-flash',
            'gemma-4-1b-it' => 'gemini-2.0-flash',
        ];

        if (isset($replacements[$model])) {
            Log::warning('GeminiProvider: invalid model name detected, auto-correcting', [
                'invalid_model' => $model,
                'corrected_to' => $replacements[$model],
            ]);
            return $replacements[$model];
        }

        return $model;
    }

    public static function forPlatformFallback(): self
    {
        $provider = new self();
        $provider->isPlatformFallback = true;

        $rawModel = config('ai.fallback.model', config('services.gemini.model', 'gemini-2.0-flash'));
        $provider->model = self::sanitizeModelName($rawModel);
        $provider->historyLimit = (int) config('ai.fallback.history_limit', 6);
        $provider->maxRetries = (int) config('ai.fallback.max_retries', 1);
        $provider->circuitBreakerTtl = (int) config('ai.fallback.circuit_breaker_ttl', 3600);

        // Build key pool: AI_FALLBACK_API_KEYS first (dedicated keys),
        // then GEMINI_API_KEY as last resort — deduplicated.
        $poolRaw = config('ai.fallback.api_keys', '');
        $poolKeys = array_values(array_filter(array_map('trim', explode(',', $poolRaw))));
        $lastResort = config('ai.fallback.api_key') ?: config('services.gemini.api_key');

        $allKeys = array_values(array_unique(array_filter(array_merge($poolKeys, [$lastResort]))));
        $provider->apiKeyPool = $allKeys;

        // Primary key = first available in pool
        $provider->apiKey = $allKeys[0] ?? null;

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
     * Pick the first API key that hasn't tripped the circuit breaker.
     * Returns null if all keys are exhausted.
     */
    protected function pickAvailableKey(): ?string
    {
        $pool = !empty($this->apiKeyPool) ? $this->apiKeyPool : array_filter([$this->apiKey]);

        foreach ($pool as $key) {
            $cacheKey = 'gemini_cb:' . substr($key, -8);
            if (!Cache::has($cacheKey)) {
                return $key;
            }
        }

        return null; // all keys are circuit-broken
    }

    /** Mark a key as quota-exceeded so it's skipped for $ttl seconds. */
    protected function tripCircuitBreaker(string $key): void
    {
        $cacheKey = 'gemini_cb:' . substr($key, -8);
        Cache::put($cacheKey, true, now()->addSeconds($this->circuitBreakerTtl));
        Log::warning('GeminiProvider: circuit breaker tripped for key', [
            'key_suffix' => substr($key, -8),
            'ttl_seconds' => $this->circuitBreakerTtl,
        ]);
    }

    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300,
        ?string $imageUrl = null
    ): array {
        // Pick an available (non-circuit-broken) key
        $activeKey = $this->pickAvailableKey();

        if ($activeKey === null) {
            Log::error('GeminiProvider: all API keys are circuit-broken (quota exceeded)', [
                'model' => $this->model,
                'platform_fallback' => $this->isPlatformFallback,
            ]);
            throw new \Exception('Quota Exceeded or rate limited');
        }

        try {
            $messages = [];
            $trimmedHistory = array_slice($messageHistory, -$this->historyLimit);

            foreach ($trimmedHistory as $msg) {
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
                            Log::error("Failed to read history image for GeminiProvider: " . $e->getMessage());
                        }
                    }
                    $messages[] = ['role' => $role, 'parts' => $parts];
                } elseif ($content !== '') {
                    $messages[] = [
                        'role' => $role,
                        'parts' => [['text' => $content]],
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
                        Log::error("Failed to read image for GeminiProvider: " . $e->getMessage());
                    }
                }

                $messages[] = ['role' => 'user', 'parts' => $parts];
            } else {
                if ($userContent === '') {
                    return ['content' => '', 'input_tokens' => 0, 'output_tokens' => 0, 'total_tokens' => 0, 'model' => $this->model];
                }
                $messages[] = ['role' => 'user', 'parts' => [['text' => $userContent]]];
            }

            // Merge consecutive roles to prevent Gemini API validation errors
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

            $systemPrompt = trim($systemPrompt);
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
                    ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
                    ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
                ],
            ];

            $modelLower = strtolower($this->model);
            $isThinking = str_contains($modelLower, 'gemini-2.5') ||
                str_contains($modelLower, 'gemini-3') ||
                str_contains($modelLower, 'thinking');

            if ($isThinking) {
                $payload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0];
            }

            if ($systemPrompt !== '') {
                $payload['systemInstruction'] = ['parts' => [['text' => $systemPrompt]]];
            }

            $poolKeys = !empty($this->apiKeyPool) ? $this->apiKeyPool : array_filter([$this->apiKey]);
            $maxAttempts = max($this->maxRetries, count($poolKeys));
            $attempt = 0;
            $response = null;

            while ($attempt < $maxAttempts) {
                try {
                    $timeout = $this->isPlatformFallback ? 25 : 30;
                    $response = Http::timeout($timeout)
                        ->post("{$this->baseUrl}/{$this->model}:generateContent?key={$activeKey}", $payload);

                    if ($response->status() === 429) {
                        $attempt++;
                        $this->tripCircuitBreaker($activeKey);

                        // Try next available key immediately
                        $nextKey = $this->pickAvailableKey();
                        if ($nextKey === null) {
                            throw new \Exception('Quota Exceeded or rate limited');
                        }
                        $activeKey = $nextKey;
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
                } catch (\Exception $reqEx) {
                    $attempt++;
                    Log::warning('Gemini request failed, trying next key if available', [
                        'attempt' => $attempt,
                        'error' => $reqEx->getMessage(),
                    ]);

                    $errLower = strtolower($reqEx->getMessage());
                    $isNetworkError = str_contains($errLower, 'curl error') ||
                                      str_contains($errLower, 'timeout') ||
                                      str_contains($errLower, 'timed out') ||
                                      str_contains($errLower, 'connection refused') ||
                                      str_contains($errLower, 'resolve host');

                    $isQuotaError = str_contains($errLower, '429') ||
                                    str_contains($errLower, 'quota') ||
                                    str_contains($errLower, 'rate limit');

                    if ($isNetworkError) {
                        Log::error("Gemini API Fallback - Network Timeout/Connection Issue: {$reqEx->getMessage()}", [
                            'key_suffix' => substr($activeKey, -8),
                        ]);
                    } elseif ($isQuotaError) {
                        Log::error("Gemini API Fallback - Quota/Rate Limit Exceeded: {$reqEx->getMessage()}", [
                            'key_suffix' => substr($activeKey, -8),
                        ]);
                    } else {
                        Log::error("Gemini API Fallback - Provider-side Server/Client Error: {$reqEx->getMessage()}", [
                            'key_suffix' => substr($activeKey, -8),
                        ]);
                    }

                    if (!$isNetworkError) {
                        $this->tripCircuitBreaker($activeKey);
                    }

                    $nextKey = $this->pickAvailableKey();
                    if ($nextKey === null || $attempt >= $maxAttempts) {
                        throw $reqEx;
                    }
                    $activeKey = $nextKey;
                }
            }

            $data = $response->json();

            if (empty($data['candidates'])) {
                Log::warning('Gemini response has no candidates', ['model' => $this->model, 'response_body' => $data]);
                return ['content' => '', 'input_tokens' => $inputTokens, 'output_tokens' => 0, 'total_tokens' => $inputTokens, 'model' => $this->model];
            }

            $contentParts = $data['candidates'][0]['content']['parts'] ?? [];
            $content = '';
            foreach ($contentParts as $part) {
                if (isset($part['text'])) {
                    $content .= $part['text'];
                }
            }
            $content = trim($content);

            if ($content === '') {
                Log::warning('Gemini response candidate content is empty', ['model' => $this->model, 'response_body' => $data]);
                return ['content' => '', 'input_tokens' => $inputTokens, 'output_tokens' => 0, 'total_tokens' => $inputTokens, 'model' => $this->model];
            }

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
        return intval(ceil(str_word_count($text) / 1.3));
    }

    public function isAvailable(): bool
    {
        return $this->pickAvailableKey() !== null;
    }

    public function getName(): string
    {
        $label = str_contains(strtolower($this->model), 'gemma') ? 'Gemma' : 'Google Gemini';
        return $this->isPlatformFallback ? 'Platform Fallback (' . $label . ')' : $label;
    }
}
