<?php

namespace App\Services\AI\Providers\BYOK;

use Illuminate\Http\Client\Response;

trait HasRateLimitHeaders
{
    /**
     * Extract rate limit headers from response.
     */
    protected function extractRateLimitHeaders(Response $response, ?string $provider = null): array
    {
        $headers = [
            // Standard OpenAI & Groq
            'x-ratelimit-limit-requests' => $response->header('x-ratelimit-limit-requests'),
            'x-ratelimit-remaining-requests' => $response->header('x-ratelimit-remaining-requests'),
            'x-ratelimit-reset-requests' => $response->header('x-ratelimit-reset-requests'),
            'x-ratelimit-limit-tokens' => $response->header('x-ratelimit-limit-tokens'),
            'x-ratelimit-remaining-tokens' => $response->header('x-ratelimit-remaining-tokens'),
            'x-ratelimit-reset-tokens' => $response->header('x-ratelimit-reset-tokens'),
            
            // Anthropic
            'anthropic-ratelimit-requests-limit' => $response->header('anthropic-ratelimit-requests-limit'),
            'anthropic-ratelimit-requests-remaining' => $response->header('anthropic-ratelimit-requests-remaining'),
            'anthropic-ratelimit-requests-reset' => $response->header('anthropic-ratelimit-requests-reset'),
            'anthropic-ratelimit-tokens-limit' => $response->header('anthropic-ratelimit-tokens-limit'),
            'anthropic-ratelimit-tokens-remaining' => $response->header('anthropic-ratelimit-tokens-remaining'),
            'anthropic-ratelimit-tokens-reset' => $response->header('anthropic-ratelimit-tokens-reset'),
        ];

        // Format to a clean, standardized structure
        $limitRequests = $headers['x-ratelimit-limit-requests'] ?? $headers['anthropic-ratelimit-requests-limit'];
        $remainingRequests = $headers['x-ratelimit-remaining-requests'] ?? $headers['anthropic-ratelimit-requests-remaining'];
        $resetRequests = $headers['x-ratelimit-reset-requests'] ?? $headers['anthropic-ratelimit-requests-reset'];

        $limitTokens = $headers['x-ratelimit-limit-tokens'] ?? $headers['anthropic-ratelimit-tokens-limit'];
        $remainingTokens = $headers['x-ratelimit-remaining-tokens'] ?? $headers['anthropic-ratelimit-tokens-remaining'];
        $resetTokens = $headers['x-ratelimit-reset-tokens'] ?? $headers['anthropic-ratelimit-tokens-reset'];

        if ($limitRequests === null && $remainingRequests === null && $limitTokens === null) {
            if ($provider === 'google') {
                return [
                    'limit_requests' => '1,500 / day',
                    'remaining_requests' => '15 RPM limit',
                    'reset_requests' => 'N/A',
                    'limit_tokens' => '1,000,000 / min',
                    'remaining_tokens' => 'Standard free tier',
                    'reset_tokens' => 'N/A',
                ];
            }
            if ($provider === 'ollama' || $provider === 'openai_compatible') {
                return [
                    'limit_requests' => 'Unlimited',
                    'remaining_requests' => 'Unlimited',
                    'reset_requests' => 'N/A',
                    'limit_tokens' => 'Unlimited',
                    'remaining_tokens' => 'Unlimited',
                    'reset_tokens' => 'N/A',
                ];
            }
            if ($provider === 'openrouter') {
                return [
                    'limit_requests' => 'Unlimited (or key budget)',
                    'remaining_requests' => 'Unlimited',
                    'reset_requests' => 'N/A',
                    'limit_tokens' => 'Unlimited',
                    'remaining_tokens' => 'Unlimited',
                    'reset_tokens' => 'N/A',
                ];
            }
            return [];
        }

        return [
            'limit_requests' => $limitRequests,
            'remaining_requests' => $remainingRequests,
            'reset_requests' => $resetRequests,
            'limit_tokens' => $limitTokens,
            'remaining_tokens' => $remainingTokens,
            'reset_tokens' => $resetTokens,
        ];
    }
}
