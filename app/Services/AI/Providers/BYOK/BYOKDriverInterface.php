<?php

namespace App\Services\AI\Providers\BYOK;

interface BYOKDriverInterface
{
    /**
     * Generate response from prompt and history.
     */
    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300,
        ?string $imageUrl = null
    ): array;

    /**
     * Validate if the connection is successful (API key is valid).
     */
    public function validateConnection(): string; // 'connected', 'invalid_key', 'quota_exceeded', 'network_error'

    /**
     * Retrieve available models from provider if supported.
     */
    public function listModels(): array;
}
