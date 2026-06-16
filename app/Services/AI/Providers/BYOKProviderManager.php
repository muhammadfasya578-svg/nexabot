<?php

namespace App\Services\AI\Providers;

use App\Models\UserAIConnection;
use App\Services\AI\Providers\BYOK\BYOKDriverInterface;
use App\Services\AI\Providers\BYOK\OpenRouterDriver;
use App\Services\AI\Providers\BYOK\GoogleDriver;
use App\Services\AI\Providers\BYOK\OpenAIDriver;
use App\Services\AI\Providers\BYOK\AnthropicDriver;
use App\Services\AI\Providers\BYOK\DeepSeekDriver;
use App\Services\AI\Providers\BYOK\GrokDriver;
use App\Services\AI\Providers\BYOK\GroqDriver;
use App\Services\AI\Providers\BYOK\OpenAICompatibleDriver;

class BYOKProviderManager
{
    /**
     * Resolve a connection to its corresponding driver.
     */
    public static function makeDriver(UserAIConnection $connection): BYOKDriverInterface
    {
        return app(self::class)->makeDriverInstance($connection);
    }

    public function makeDriverInstance(UserAIConnection $connection): BYOKDriverInterface
    {
        $apiKey = $connection->api_key;
        $provider = $connection->provider;
        $model = $connection->selected_model ?: '';
        $customUrl = $connection->custom_url ?: '';

        return match ($provider) {
            'openrouter' => new OpenRouterDriver($apiKey ?: '', $model),
            'google' => new GoogleDriver($apiKey ?: '', $model),
            'openai' => new OpenAIDriver($apiKey ?: '', $model),
            'anthropic' => new AnthropicDriver($apiKey ?: '', $model),
            'deepseek' => new DeepSeekDriver($apiKey ?: '', $model),
            'grok' => new GrokDriver($apiKey ?: '', $model),
            'groq' => new GroqDriver($apiKey ?: '', $model),
            'ollama' => new OpenAICompatibleDriver($apiKey, $customUrl, $model),
            'openai_compatible' => new OpenAICompatibleDriver($apiKey, $customUrl, $model),
            default => throw new \InvalidArgumentException("Unsupported AI provider: {$provider}"),
        };
    }

    /**
     * Get the master list of all available models.
     */
    public static function getModelCatalog(): array
    {
        return app(self::class)->getModelCatalogInstance();
    }

    public function getModelCatalogInstance(): array
    {
        return [
            // OpenRouter
            [
                'id' => 'google/gemini-2.5-flash',
                'name' => 'Gemini 2.5 Flash',
                'provider' => 'openrouter',
                'context' => '1M tokens',
                'pricing' => 'Input: $0.075/M, Output: $0.3/M',
                'speed' => 5, // out of 5
                'reasoning' => false,
                'recommended' => true,
                'filters' => ['fast', 'cheap', 'popular', 'large_context']
            ],
            [
                'id' => 'google/gemini-2.5-pro',
                'name' => 'Gemini 2.5 Pro',
                'provider' => 'openrouter',
                'context' => '2M tokens',
                'pricing' => 'Input: $1.25/M, Output: $5.00/M',
                'speed' => 3,
                'reasoning' => true,
                'recommended' => false,
                'filters' => ['reasoning', 'large_context', 'popular']
            ],
            [
                'id' => 'deepseek/deepseek-chat',
                'name' => 'DeepSeek V3',
                'provider' => 'openrouter',
                'context' => '64K tokens',
                'pricing' => 'Input: $0.14/M, Output: $0.28/M',
                'speed' => 4,
                'reasoning' => false,
                'recommended' => true,
                'filters' => ['cheap', 'popular']
            ],
            [
                'id' => 'deepseek/deepseek-r1',
                'name' => 'DeepSeek R1',
                'provider' => 'openrouter',
                'context' => '128K tokens',
                'pricing' => 'Input: $0.55/M, Output: $2.19/M',
                'speed' => 2,
                'reasoning' => true,
                'recommended' => true,
                'filters' => ['reasoning', 'popular']
            ],

            // Google AI Studio
            [
                'id' => 'gemini-1.5-flash',
                'name' => 'Gemini 1.5 Flash',
                'provider' => 'google',
                'context' => '1M tokens',
                'pricing' => 'Input: $0.075/M, Output: $0.30/M',
                'speed' => 5,
                'reasoning' => false,
                'recommended' => true,
                'filters' => ['fast', 'cheap', 'popular', 'large_context']
            ],
            [
                'id' => 'gemini-1.5-pro',
                'name' => 'Gemini 1.5 Pro',
                'provider' => 'google',
                'context' => '2M tokens',
                'pricing' => 'Input: $1.25/M, Output: $5.00/M',
                'speed' => 3,
                'reasoning' => true,
                'recommended' => false,
                'filters' => ['reasoning', 'large_context']
            ],

            // OpenAI
            [
                'id' => 'gpt-4o-mini',
                'name' => 'GPT-4o Mini',
                'provider' => 'openai',
                'context' => '128K tokens',
                'pricing' => 'Input: $0.150/M, Output: $0.600/M',
                'speed' => 5,
                'reasoning' => false,
                'recommended' => true,
                'filters' => ['fast', 'cheap', 'popular']
            ],
            [
                'id' => 'gpt-4o',
                'name' => 'GPT-4o',
                'provider' => 'openai',
                'context' => '128K tokens',
                'pricing' => 'Input: $2.500/M, Output: $10.000/M',
                'speed' => 4,
                'reasoning' => false,
                'recommended' => false,
                'filters' => ['popular']
            ],
            [
                'id' => 'o1-mini',
                'name' => 'o1 Mini (Reasoning)',
                'provider' => 'openai',
                'context' => '128K tokens',
                'pricing' => 'Input: $3.000/M, Output: $12.000/M',
                'speed' => 3,
                'reasoning' => true,
                'recommended' => false,
                'filters' => ['reasoning']
            ],

            // Anthropic
            [
                'id' => 'claude-3-5-sonnet-20241022',
                'name' => 'Claude 3.5 Sonnet',
                'provider' => 'anthropic',
                'context' => '200K tokens',
                'pricing' => 'Input: $3.00/M, Output: $15.00/M',
                'speed' => 4,
                'reasoning' => true,
                'recommended' => true,
                'filters' => ['reasoning', 'popular']
            ],
            [
                'id' => 'claude-3-5-haiku-20241022',
                'name' => 'Claude 3.5 Haiku',
                'provider' => 'anthropic',
                'context' => '200K tokens',
                'pricing' => 'Input: $0.80/M, Output: $4.00/M',
                'speed' => 5,
                'reasoning' => false,
                'recommended' => false,
                'filters' => ['fast']
            ],

            // DeepSeek Official
            [
                'id' => 'deepseek-chat',
                'name' => 'DeepSeek Chat (V3)',
                'provider' => 'deepseek',
                'context' => '64K tokens',
                'pricing' => 'Input: $0.14/M, Output: $0.28/M',
                'speed' => 4,
                'reasoning' => false,
                'recommended' => true,
                'filters' => ['cheap', 'popular']
            ],
            [
                'id' => 'deepseek-reasoner',
                'name' => 'DeepSeek Reasoner (R1)',
                'provider' => 'deepseek',
                'context' => '64K tokens',
                'pricing' => 'Input: $0.55/M, Output: $2.19/M',
                'speed' => 2,
                'reasoning' => true,
                'recommended' => true,
                'filters' => ['reasoning', 'popular']
            ],

            // Groq
            [
                'id' => 'llama-3.3-70b-versatile',
                'name' => 'Llama 3.3 70B Versatile',
                'provider' => 'groq',
                'context' => '128K tokens',
                'pricing' => 'High speed reasoning',
                'speed' => 5,
                'reasoning' => false,
                'recommended' => true,
                'filters' => ['popular', 'fast']
            ],
            [
                'id' => 'llama-3.1-8b-instant',
                'name' => 'Llama 3.1 8B Instant',
                'provider' => 'groq',
                'context' => '128K tokens',
                'pricing' => 'Ultra fast',
                'speed' => 5,
                'reasoning' => false,
                'recommended' => false,
                'filters' => ['fast', 'cheap']
            ],
            [
                'id' => 'mixtral-8x7b-32768',
                'name' => 'Mixtral 8x7B Instruct',
                'provider' => 'groq',
                'context' => '32K tokens',
                'pricing' => 'Mixture of Experts',
                'speed' => 4,
                'reasoning' => false,
                'recommended' => false,
                'filters' => ['all']
            ],

            // OpenAI Compatible
            [
                'id' => 'custom-model',
                'name' => 'Custom / Local Model',
                'provider' => 'openai_compatible',
                'context' => 'Variable',
                'pricing' => 'Determined by endpoint',
                'speed' => 4,
                'reasoning' => false,
                'recommended' => false,
                'filters' => ['cheap', 'fast']
            ]
        ];
    }

    /**
     * Get models for a specific provider.
     */
    public static function getModelsByProvider(string $provider): array
    {
        return app(self::class)->getModelsByProviderInstance($provider);
    }

    public function getModelsByProviderInstance(string $provider): array
    {
        return array_filter($this->getModelCatalogInstance(), function ($model) use ($provider) {
            return $model['provider'] === $provider;
        });
    }
}
