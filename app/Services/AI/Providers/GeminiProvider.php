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
        $modelLower = strtolower($model);
        if (str_contains($modelLower, 'gemma') || !str_starts_with($modelLower, 'gemini')) {
            Log::warning('GeminiProvider: invalid/unsupported model name detected, auto-correcting', [
                'invalid_model' => $model,
                'corrected_to' => 'gemini-2.0-flash',
            ]);
            return 'gemini-2.0-flash';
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
            $modelsToTry = array_unique([
                $this->model,
                'gemini-2.5-flash',
                'gemini-2.5-flash-lite',
                'gemini-2.0-flash',
                'gemini-2.0-flash-lite',
                'gemini-1.5-flash'
            ]);

            $response = null;
            $success = false;
            $lastException = null;

            // Pick the initial key
            $activeKey = $this->pickAvailableKey();
            if ($activeKey === null && !empty($poolKeys)) {
                $activeKey = $poolKeys[0];
            }

            $attempt = 0;
            $maxAttempts = max(5, count($poolKeys) * count($modelsToTry));

            while ($attempt < $maxAttempts && $activeKey !== null) {
                $quotaErrorOnThisKey = false;

                foreach ($modelsToTry as $currentModel) {
                    try {
                        $timeout = $this->isPlatformFallback ? 25 : 30;
                        Log::info("GeminiProvider: Trying to generate content using model {$currentModel} on key suffix " . substr($activeKey, -8));
                        
                        $response = Http::timeout($timeout)
                            ->post("{$this->baseUrl}/{$currentModel}:generateContent?key={$activeKey}", $payload);

                        if ($response->status() === 429) {
                            $attempt++;
                            $quotaErrorOnThisKey = true;
                            Log::warning("GeminiProvider: 429 rate limit or quota exceeded for model {$currentModel} on key " . substr($activeKey, -8));
                            continue; // try next model
                        }

                        if (!$response->successful()) {
                            $attempt++;
                            Log::warning("GeminiProvider: Request unsuccessful (status {$response->status()}) for model {$currentModel} on key " . substr($activeKey, -8), [
                                'response' => $response->body()
                            ]);
                            continue; // try next model
                        }

                        $this->model = $currentModel;
                        $success = true;
                        break 2; // exit both loops
                    } catch (\Illuminate\Http\Client\ConnectionException $connEx) {
                        // Network timeouts must NOT trip the circuit breaker
                        $attempt++;
                        $lastException = $connEx;
                        Log::warning("GeminiProvider: network timeout for model {$currentModel} on key " . substr($activeKey, -8) . ": " . $connEx->getMessage());
                        throw $connEx; // propagate immediately — don't try more keys
                    } catch (\Exception $reqEx) {
                        $attempt++;
                        $lastException = $reqEx;
                        Log::warning("GeminiProvider exception for model {$currentModel} on key " . substr($activeKey, -8) . ": " . $reqEx->getMessage());
                    }
                }

                // Only trip the circuit breaker if 429/quota errors were encountered
                if (!$success && $quotaErrorOnThisKey) {
                    $this->tripCircuitBreaker($activeKey);
                }

                // Pick the next available key
                $activeKey = $this->pickAvailableKey();
            }

            if (!$success) {
                Log::error('GeminiProvider: all API keys and fallback models are exhausted', [
                    'last_error' => $lastException ? $lastException->getMessage() : 'No exception recorded',
                ]);
                throw $lastException ?: new \Exception('Quota Exceeded or rate limited');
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
