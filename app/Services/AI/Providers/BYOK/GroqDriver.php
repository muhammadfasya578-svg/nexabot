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

    // FIX #5: Explicit context window mapping (lebih akurat dari string matching)
    protected array $contextWindows = [
        'llama-3.3-70b-versatile' => '128K tokens',
        'llama-3.1-70b-versatile' => '128K tokens',
        'llama-3.1-8b-instant' => '128K tokens',
        'llama3-70b-8192' => '8K tokens',
        'llama3-8b-8192' => '8K tokens',
        'mixtral-8x7b-32768' => '32K tokens',
        'gemma2-9b-it' => '8K tokens',
        'gemma-7b-it' => '8K tokens',
    ];

    // FIX #6: Default model diganti ke yang lebih hemat
    public function __construct(string $apiKey, string $model = 'llama-3.1-8b-instant')
    {
        $this->apiKey = $apiKey;
        $this->model = $model ?: 'llama-3.1-8b-instant';
    }

    /**
     * Generate AI response.
     *
     * @param string      $systemPrompt
     * @param array       $messageHistory  Full chat history (will be trimmed automatically)
     * @param string      $userMessage
     * @param float       $temperature
     * @param int         $maxTokens
     * @param string|null $imageUrl        Currently not supported by Groq text models; reserved for future use
     */
    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300,
        ?string $imageUrl = null   // FIX #4: didokumentasikan tapi belum diimplementasi
    ): array {
        $messages = [];

        if (!empty($systemPrompt)) {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        // FIX #1: Trim history — hanya kirim 10 pesan terakhir (5 pasang tanya-jawab)
        // Ini penyebab utama token membengkak tanpa disadari
        $trimmedHistory = array_slice($messageHistory, -10);
        foreach ($trimmedHistory as $msg) {
            $messages[] = [
                'role' => $msg['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $msg['content'],
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];

        // Merge consecutive roles to prevent API validation errors
        $messages = \App\Services\AI\PromptBuilder::mergeConsecutiveRoles($messages);

        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$this->apiKey}",
                    'Content-Type' => 'application/json',
                ])
                    ->timeout(12)
                    ->post("{$this->baseUrl}/chat/completions", [
                        'model' => $this->model,
                        'messages' => $messages,
                        'temperature' => $temperature,
                        'max_tokens' => $maxTokens,
                    ]);

                if ($response->status() === 401) {
                    throw new \Exception('API Key is invalid');
                }

                if ($response->status() === 429) {
                    $attempt++;

                    if ($attempt >= $maxRetries) {
                        throw new \Exception('Quota Exceeded or rate limited');
                    }

                    // FIX #3: Catat warning tapi jangan block terlalu lama di production
                    // Idealnya gunakan queue job dengan delay, bukan sleep()
                    $waitSeconds = pow(2, $attempt); // 2, 4 detik
                    Log::warning("Groq rate limited. Retrying in {$waitSeconds}s (attempt {$attempt}/{$maxRetries})");
                    sleep($waitSeconds);
                    continue;
                }

                if (!$response->successful()) {
                    throw new \Exception(
                        'Groq API Error: ' . ($response->json()['error']['message'] ?? $response->body())
                    );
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
                // Error yang tidak perlu di-retry → langsung lempar
                if (
                    str_contains($e->getMessage(), 'API Key is invalid') ||
                    str_contains($e->getMessage(), 'Quota Exceeded or rate limited') ||
                    str_contains($e->getMessage(), 'Groq API Error')
                ) {
                    Log::error('Groq Driver fatal error: ' . $e->getMessage());
                    throw $e;
                }

                // FIX #2: Increment $attempt di catch agar tidak infinite loop
                $attempt++;

                if ($attempt >= $maxRetries) {
                    Log::error('Groq Driver error after retries: ' . $e->getMessage());
                    throw $e;
                }

                // Backoff sebelum retry untuk error non-429
                $waitSeconds = pow(2, $attempt);
                Log::warning("Groq transient error, retrying in {$waitSeconds}s: " . $e->getMessage());
                sleep($waitSeconds);
            }
        }

        throw new \Exception('Groq API failed after maximum retries');
    }

    public function validateConnection(): string
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
            ])
                ->timeout(10)
                ->get("{$this->baseUrl}/models");

            if ($response->status() === 401) {
                return 'invalid_key';
            }

            return $response->successful() ? 'connected' : 'invalid_key';

        } catch (\Exception $e) {
            Log::error('Groq key validation failed: ' . $e->getMessage());
            return 'network_error';
        }
    }

    public function listModels(): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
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

            $result = [];
            foreach ($models as $item) {
                $id = $item['id'] ?? '';
                if (empty($id)) {
                    continue;
                }

                // Exclude audio/whisper models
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
                    'filters' => ['all'],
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

    // FIX #5: Gunakan array mapping eksplisit, bukan string matching
    protected function getContextWindow(string $id): string
    {
        return $this->contextWindows[$id] ?? 'Variable';
    }

    protected function getDefaultModels(): array
    {
        return [
            [
                'id' => 'llama-3.1-8b-instant',
                'name' => 'Llama 3.1 8B Instant',
                'context' => '128K tokens',
                'pricing' => 'Ultra fast & hemat token',
                'speed' => 5,
                'recommended' => true,   // FIX #6: model hemat jadi recommended
                'filters' => ['popular', 'fast', 'cheap'],
            ],
            [
                'id' => 'llama-3.3-70b-versatile',
                'name' => 'Llama 3.3 70B Versatile',
                'context' => '128K tokens',
                'pricing' => 'High speed reasoning',
                'speed' => 5,
                'recommended' => false,
                'filters' => ['all'],
            ],
            [
                'id' => 'mixtral-8x7b-32768',
                'name' => 'Mixtral 8x7B Instruct',
                'context' => '32K tokens',
                'pricing' => 'High quality mixture of experts',
                'speed' => 4,
                'recommended' => false,
                'filters' => ['all'],
            ],
            [
                'id' => 'gemma2-9b-it',
                'name' => 'Gemma 2 9B IT',
                'context' => '8K tokens',
                'pricing' => 'Lightweight and fast',
                'speed' => 5,
                'recommended' => false,
                'filters' => ['all'],
            ],
        ];
    }
}