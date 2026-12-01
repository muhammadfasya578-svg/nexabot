<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AISetting extends Model
{
    protected $table = 'ai_settings';

    protected $fillable = [
        'user_id',
        'active_connection_id',
        'active_template_id',
        'bot_name',
        'language',
        'system_prompt',
        'temperature',
        'max_tokens',
        'response_length',
        'fallback_message',
        'is_enabled',
        'is_suggestions_enabled',
        'auto_reply_delay',
        'knowledge_source',
        'priority_mode',
        'fallback_provider',
        'fallback_model',
        'fallback_api_key',
        'fallback_base_url',
        'context_limit',
        'ai_engine',
        'local_server_url',
        'local_server_key',
        'local_server_model',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_suggestions_enabled' => 'boolean',
        'temperature' => 'float',
        'max_tokens' => 'integer',
        'auto_reply_delay' => 'integer',
        'context_limit' => 'integer',
    ];

    /**
     * Whether this row still stores the deprecated ai_server_saya engine in DB.
     */
    public function isDeprecatedAiServerSaya(): bool
    {
        return ($this->attributes['ai_engine'] ?? 'byok') === 'ai_server_saya';
    }

    /**
     * Effective engine at runtime (maps deprecated ai_server_saya to byok without mutating DB).
     */
    public function getEffectiveAiEngine(): string
    {
        $engine = $this->attributes['ai_engine'] ?? 'byok';
        return $engine === 'ai_server_saya' ? 'byok' : $engine;
    }

    /**
     * Whether 9Router env configuration is present.
     */
    public static function isNineRouterConfigured(): bool
    {
        return trim((string) config('ai.ninerouter.base_url', '')) !== ''
            && trim((string) config('ai.ninerouter.api_key', '')) !== '';
    }

    /**
     * Get the active connection accessor to seamlessly support local server engine.
     */
    public function getActiveConnectionAttribute()
    {
        $engine = $this->getEffectiveAiEngine();

        if (in_array($engine, ['nexabot_ai_server', 'ai_nexa', 'ai_9router'], true)) {
            if ($engine === 'ai_9router' && !self::isNineRouterConfigured()) {
                return null;
            }

            $connection = new UserAIConnection();
            $connection->provider = 'openai_compatible';

            if ($engine === 'ai_9router') {
                $connection->custom_url = rtrim((string) config('ai.ninerouter.base_url'), '/');
                $connection->api_key = (string) config('ai.ninerouter.api_key');
                $selectedModel = $this->attributes['local_server_model'] ?? '';
                if (!$selectedModel || $selectedModel === 'auto' || str_contains($selectedModel, 'z-ai') || str_contains($selectedModel, 'Tg/')) {
                    $connection->selected_model = 'groq/llama-3.3-70b-versatile';
                } else {
                    $connection->selected_model = $selectedModel;
                }
            } else {
                // nexabot_ai_server or ai_nexa
                $defaultLocalUrl = (string) config('ai.local_server.default_url');
                $localUrl = $this->attributes['local_server_url'] ?: $defaultLocalUrl;
                if (str_contains($localUrl, 'localhost')) {
                    $localUrl = $defaultLocalUrl;
                }
                if (!str_contains($localUrl, '/v1') && !str_contains($localUrl, '/api')) {
                    $localUrl = rtrim($localUrl, '/') . '/v1';
                }
                $connection->custom_url = $localUrl;
                $connection->api_key = $this->attributes['local_server_key'] ?? '';
                $connection->selected_model = $this->attributes['local_server_model'] ?? 'gemma4:e2b';
            }

            $connection->status = 'connected';
            return $connection;
        }

        if ($this->relationLoaded('activeConnection')) {
            return $this->getRelation('activeConnection');
        }

        $connection = $this->getRelationshipFromMethod('activeConnection');
        $this->setRelation('activeConnection', $connection);
        return $connection;
    }

    /**
     * Get the active connection for the AI settings.
     */
    public function activeConnection(): BelongsTo
    {
        return $this->belongsTo(UserAIConnection::class, 'active_connection_id');
    }

    /**
     * Get the active AI template.
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(AITemplate::class, 'active_template_id');
    }

    /**
     * Get the user that owns the AI settings.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the usage logs for this AI setting.
     */
    public function usageLogs(): HasMany
    {
        return $this->hasMany(AIUsageLog::class, 'user_id', 'user_id');
    }

    /**
     * Get the AI conversations.
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(AIConversation::class, 'user_id', 'user_id');
    }

    /**
     * Get today's request count
     */
    public function getTodayRequestCount(): int
    {
        return $this->usageLogs()
            ->where('created_at', '>=', now()->startOfDay())
            ->where('status', 'success')
            ->where('request_type', '!=', 'test')
            ->count();
    }

    /**
     * Get today's token usage
     */
    public function getTodayTokenUsage(): int
    {
        return $this->usageLogs()
            ->where('created_at', '>=', now()->startOfDay())
            ->where('status', 'success')
            ->sum('total_tokens');
    }

    /**
     * Get daily limit based on package via EntitlementService
     */
    public function getDailyLimit(): int
    {
        $user = $this->user;

        $engine = $this->getEffectiveAiEngine();
        if (in_array($engine, ['nexabot_ai_server', 'ai_nexa', 'ai_9router'], true)) {
            return 999999;
        }

        $entitlements = app(\App\Services\EntitlementService::class);
        if (!$entitlements->plan($user)) {
            return ($user && $entitlements->hasActiveAi($user)) ? 999999 : 0;
        }

        return $entitlements->limit($user, 'ai_daily_requests_max', 0);
    }

    /**
     * Check if daily limit reached
     */
    public function isDailyLimitReached(): bool
    {
        $limit = $this->getDailyLimit();
        $used = $this->getTodayRequestCount();
        $reached = $used >= $limit;

        Log::info('isDailyLimitReached check details:', [
            'user_id' => $this->user_id,
            'limit' => $limit,
            'used' => $used,
            'reached' => $reached
        ]);

        return $reached;
    }

    /**
     * Get remaining daily requests
     */
    public function getRemainingDailyRequests(): int
    {
        $limit = $this->getDailyLimit();
        $used = $this->getTodayRequestCount();
        return max(0, $limit - $used);
    }

    /**
     * Get average response time
     */
    public function getAverageResponseTime(): float
    {
        return $this->usageLogs()
            ->where('status', 'success')
            ->avg('response_time_ms') ?? 0;
    }

    /**
     * Get monthly reply count
     */
    public function getMonthlyReplyCount(): int
    {
        return $this->usageLogs()
            ->where('created_at', '>=', now()->startOfMonth())
            ->where('status', 'success')
            ->count();
    }

    /**
     * Get temperature label
     */
    public function getTemperatureLabel(): string
    {
        if ($this->temperature <= 0.3) {
            return 'Very Accurate';
        } elseif ($this->temperature <= 0.6) {
            return 'Accurate';
        } elseif ($this->temperature <= 0.8) {
            return 'Balanced';
        } else {
            return 'Very Creative';
        }
    }

    /**
     * Get decrypted fallback API Key.
     */
    public function getFallbackApiKeyAttribute(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Set encrypted fallback API Key.
     */
    public function setFallbackApiKeyAttribute(?string $value): void
    {
        if (empty($value)) {
            $this->attributes['fallback_api_key'] = null;
        } else {
            $this->attributes['fallback_api_key'] = \Illuminate\Support\Facades\Crypt::encryptString($value);
        }
    }

    /**
     * Get response length label
     */
    public function getResponseLengthLabel(): string
    {
        return match ($this->response_length) {
            'short'  => 'Singkat (~150 kata)',
            'medium' => 'Menengah (~600 kata)  ← disarankan',
            'long'   => 'Panjang (~1875 kata)',
            default  => 'Menengah (~600 kata)',
        };
    }

    /**
     * Get max response tokens based on length
     */
    public function getMaxResponseTokens(): int
    {
        return match ($this->response_length) {
            'short'  => 200,   // ~150 Indonesian words
            'medium' => 800,   // ~600 Indonesian words — default for most bots
            'long'   => 2500,  // ~1875 Indonesian words — for fully expressive personas
            default  => 800,
        };
    }
}
