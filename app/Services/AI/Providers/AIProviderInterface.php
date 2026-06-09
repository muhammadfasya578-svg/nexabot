<?php

namespace App\Services\AI\Providers;

interface AIProviderInterface
{
    /**
     * Generate a response using the AI provider
     *
     * @param string $systemPrompt The system prompt/instructions
     * @param array $messageHistory Array of messages with 'role' and 'content'
     * @param string $userMessage The current user message
     * @param float $temperature Controls randomness (0.0 = deterministic, 1.0 = creative)
     * @param int $maxTokens Maximum tokens in response
     *
     * @return array{
     *     content: string,
     *     input_tokens: int,
     *     output_tokens: int,
     *     total_tokens: int,
     *     model: string
     * }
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
     * Estimate tokens for input text
     *
     * @param string $text
     * @return int
     */
    public function estimateTokens(string $text): int;

    /**
     * Test if provider is available
     *
     * @return bool
     */
    public function isAvailable(): bool;

    /**
     * Get provider name
     *
     * @return string
     */
    public function getName(): string;
}
