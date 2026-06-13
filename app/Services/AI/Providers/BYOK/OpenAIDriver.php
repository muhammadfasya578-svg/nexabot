<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIDriver implements BYOKDriverInterface
{
    use HasRateLimitHeaders;

    protected string $apiKey;
    protected string $model;

    public function __construct(string $apiKey, string $model = 'gpt-4o-mini')
    {
        $this->apiKey = $apiKey;
        $this->model = $model ?: 'gpt-4o-mini';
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
            $role = $msg['role'] === 'assistant' ? 'assistant' : 'user';
            if (!empty($msg['image_url'])) {
                // OpenAI strict rule: 'image_url' is ONLY allowed for role 'user'.
                if ($role === 'assistant') {
                    $messages[] = [
                        'role'    => $role,
                        'content' => !empty($msg['content']) ? $msg['content'] : '[Image]',
                    ];
                } else {
                    $content = [];
                    $content[] = [
                        'type' => 'text',
                        'text' => !empty($msg['content']) ? $msg['content'] : 'Identify the content of this image'
                    ];
                    
                    $imgDataUri = $msg['image_url'];
                    if (!str_starts_with($imgDataUri, 'data:')) {
                        $mimeType = 'image/jpeg';
                        $localPath = null;
                        if (str_contains($imgDataUri, '/storage/')) {
                            $relativePath = explode('/storage/', $imgDataUri)[1] ?? '';
                            if (!empty($relativePath)) {
                                $storagePath = storage_path('app/public/' . $relativePath);
                                if (file_exists($storagePath)) {
                                    $localPath = $storagePath;
                                }
                            }
                        }
                        
                        try {
                            $fileContent = $localPath ? file_get_contents($localPath) : file_get_contents($imgDataUri);
                            if ($fileContent) {
                                $ext = strtolower(pathinfo($localPath ?: parse_url($imgDataUri, PHP_URL_PATH), PATHINFO_EXTENSION));
                                $mimeType = match ($ext) {
                                    'png' => 'image/png',
                                    'webp' => 'image/webp',
                                    'gif' => 'image/gif',
                                    default => 'image/jpeg'
                                };
                                $imgDataUri = 'data:' . $mimeType . ';base64,' . base64_encode($fileContent);
                            }
                        } catch (\Exception $e) {
                            Log::error("Failed to convert history image to base64 for OpenAI: " . $e->getMessage());
                        }
                    }
                    
                    $content[] = [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => $imgDataUri
                        ]
                    ];
                    
                    $messages[] = ['role' => $role, 'content' => $content];
                }
            } else {
                $messages[] = [
                    'role' => $role,
                    'content' => $msg['content']
                ];
            }
        }
        if ($imageUrl) {
            $userContent = [];
            $userContent[] = [
                'type' => 'text',
                'text' => !empty($userMessage) ? $userMessage : 'Identify the content of this image'
            ];
            
            $imgDataUri = $imageUrl;
            if (!str_starts_with($imageUrl, 'data:')) {
                $mimeType = 'image/jpeg';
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
                        $ext = strtolower(pathinfo($localPath ?: parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
                        $mimeType = match ($ext) {
                            'png' => 'image/png',
                            'webp' => 'image/webp',
                            'gif' => 'image/gif',
                            default => 'image/jpeg'
                        };
                        $imgDataUri = 'data:' . $mimeType . ';base64,' . base64_encode($fileContent);
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to convert image to base64 for OpenAI: " . $e->getMessage());
                }
            }
            
            $userContent[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => $imgDataUri
                ]
            ];
            
            $messages[] = ['role' => 'user', 'content' => $userContent];
        } else {
            $messages[] = ['role' => 'user', 'content' => $userMessage];
        }

        // Merge consecutive roles to prevent API validation errors
        $messages = \App\Services\AI\PromptBuilder::mergeConsecutiveRoles($messages);

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json'
            ])
                ->timeout(12)
                ->post('https://api.openai.com/v1/chat/completions', [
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
                throw new \Exception('OpenAI API Error: ' . ($response->json()['error']['message'] ?? $response->body()));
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
            Log::error('OpenAI Driver error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validateConnection(): string
    {
        try {
            // Retrieve list of models as test
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])
                ->timeout(10)
                ->get('https://api.openai.com/v1/models');

            if ($response->status() === 401) {
                return 'invalid_key';
            }

            if ($response->successful()) {
                return 'connected';
            }

            return 'invalid_key';
        } catch (\Exception $e) {
            Log::error('OpenAI key validation failed: ' . $e->getMessage());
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
                ->get('https://api.openai.com/v1/models');

            if (!$response->successful()) {
                return [];
            }

            $models = $response->json()['data'] ?? [];
            return array_map(fn($item) => [
                'id' => $item['id'] ?? 'unknown',
                'name' => $item['id'] ?? 'Unknown Model',
                'context' => 'Unknown',
                'pricing' => 'See OpenAI',
                'speed' => 3,
                'recommended' => false,
                'filters' => ['all']
            ], $models);
        } catch (\Exception $e) {
            Log::error('OpenAI list models failed: ' . $e->getMessage());
            return [];
        }
    }
}
