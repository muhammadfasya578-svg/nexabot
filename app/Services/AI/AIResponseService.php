<?php

namespace App\Services\AI;

use App\Models\AISetting;
use App\Models\AIConversation;
use App\Models\AIUsageLog;
use App\Models\Conversation;
use App\Models\User;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Services\IncomingMessagePreprocessor;
use Illuminate\Support\Facades\Log;

class AIResponseService
{
    protected GeminiProvider $fallbackProvider;
    protected PromptBuilder $promptBuilder;

    public function __construct()
    {
        $this->fallbackProvider = GeminiProvider::forPlatformFallback();
        $this->promptBuilder = new PromptBuilder();
    }

    public static function platformFallbackLabel(): string
    {
        $model = config('ai.fallback.model', config('services.gemini.model', 'gemini-2.0-flash'));

        return 'Google Gemini (' . $model . ')';
    }

    /**
     * Generate AI response for a message
     *
     * @throws \Exception
     */
    public function generateResponse(
        User $user,
        Conversation $conversation,
        string $userMessage,
        ?string $imageUrl = null,
        string $requestType = 'auto_reply',
        ?int $excludeMessageId = null
    ): array {
        $startTime = microtime(true);

        // Get AI settings
        $aiSetting = $user->aiSetting;
        if (!$aiSetting || !$aiSetting->is_enabled) {
            throw new \Exception('AI is not enabled for this user');
        }

        $isNexaEngine = in_array($aiSetting->getEffectiveAiEngine(), ['nexabot_ai_server', 'ai_nexa', 'ai_9router', 'ai_server_saya'], true);

        if ($isNexaEngine && !$user->canAccessAIServer()) {
            throw new \Exception('Anda memerlukan AI Subscription aktif untuk menggunakan Nexa AI. Silakan berlangganan atau gunakan Cloud AI (BYOK).');
        }

        $fallbackMessage = $aiSetting->fallback_message ?: 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.';

        if ($isNexaEngine) {
            $aiSubService = app(\App\Services\AiSubscriptionService::class);
            if ($quotaError = $aiSubService->isNexaAiQuotaExceeded($user, false)) {
                throw new \Exception($quotaError);
            }
            if (!empty($imageUrl) && ($visionQuotaError = $aiSubService->isNexaAiQuotaExceeded($user, true))) {
                return [
                    'status'           => 'fallback',
                    'response'         => $fallbackMessage,
                    'tokens_used'      => 0,
                    'response_time_ms' => round((microtime(true) - $startTime) * 1000),
                    'error'            => $visionQuotaError,
                ];
            }
            if ($aiSetting->isDailyLimitReached()) {
                throw new \Exception('Daily AI limit reached. Limit: ' . $aiSetting->getDailyLimit());
            }
        }

        $connection = $aiSetting->activeConnection;

        // Check monthly token quota limit for legacy grandfathered packages (pro-ai, business-ai)
        $entitlementService = app(\App\Services\EntitlementService::class);
        $subscription = $user->activeSubscription();
        $legacyTokenLimit = $entitlementService->limit($user, 'legacy_token_quota_monthly', 0);
        if ($subscription && $legacyTokenLimit > 0) {
            $startDate = $subscription->started_at ?? now()->startOfMonth();
            $tokensUsed = \App\Models\AIUsageLog::where('user_id', $user->id)
                ->where('created_at', '>=', $startDate)
                ->sum('total_tokens');

            if ($tokensUsed >= $legacyTokenLimit) {
                throw new \Exception('Monthly AI token quota limit reached. Quota: ' . number_format($legacyTokenLimit, 0, ',', '.') . ' tokens');
            }
        }

        try {
            $isVisualPlaceholder = str_contains($userMessage, IncomingMessagePreprocessor::VISUAL_PLACEHOLDER);
            $isDocumentPlaceholder = str_contains($userMessage, IncomingMessagePreprocessor::DOCUMENT_PLACEHOLDER);

            $promptBuild = $this->buildSystemPrompt(
                $user,
                $userMessage,
                null,
                null,
                null,
                $isVisualPlaceholder,
                $isDocumentPlaceholder,
                $imageUrl,
                $conversation
            );
            $systemPrompt = $promptBuild['system_prompt'];
            $detectedMedia = $promptBuild['detected_media'];

            Log::info('AIResponseService constructed system prompt:', [
                'system_prompt' => $systemPrompt,
                'length' => strlen($systemPrompt),
            ]);

            // Determine maximum history length limit
            $contextLimit = isset($aiSetting->context_limit) ? (int)$aiSetting->context_limit : PromptBuilder::DEFAULT_CONTEXT_MESSAGE_LIMIT;
            $isGroq = ($connection && $connection->provider === 'groq');
            $historyCharLimit = $isGroq ? 2000 : ($contextLimit === 0 ? 100000 : 5000);

            // Get conversation history
            $promptData = PromptBuilder::buildPrompt(
                $systemPrompt,
                $conversation,
                $contextLimit,
                $historyCharLimit,
                $excludeMessageId
            );

            Log::info('AIResponseService generateResponse call details:', [
                'has_connection' => !empty($connection),
                'connection_provider' => $connection?->provider,
                'connection_model' => $connection?->model_name,
            ]);

            $usedFallbackProvider = false;
            $connectionFailure = false;
            $response = null;

            // Determine if we are using the local AI server engine.
            // Local AI servers have no cloud rate limits, so the circuit breaker must never block them.
            $isLocalAIEngine = in_array($aiSetting->getEffectiveAiEngine(), ['nexabot_ai_server', 'ai_nexa', 'ai_9router'], true);

            // Treat deprecated/unsupported BYOK providers as unconfigured so auto-reply falls back cleanly
            $allowedByokProviders = array_keys(config('ai.byok_providers', ['google' => [], 'openrouter' => []]));
            if (!$isLocalAIEngine && $connection && !in_array($connection->provider, $allowedByokProviders, true)) {
                Log::warning('AIResponseService: Deprecated BYOK provider treated as unconfigured; falling back.', [
                    'user_id' => $user->id,
                    'provider' => $connection->provider,
                ]);
                $connection = null;
                $connectionFailure = true;
            }

            if ($connection) {
                $cbKey = "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}";

                // Only apply circuit-breaker for cloud providers, NOT for local AI server.
                $cbActive = !$isLocalAIEngine && \Illuminate\Support\Facades\Cache::has($cbKey);

                if ($cbActive) {
                    $connectionFailure = true;
                    Log::warning("AIResponseService: Skipping primary provider {$connection->provider} due to active 5-minute circuit breaker.", [
                        'user_id' => $user->id
                    ]);
                } else {
                    try {
                        $driver = BYOKProviderManager::makeDriver($connection);
                        $res = $driver->generateResponse(
                            $promptData['system_prompt'],
                            $promptData['message_history'],
                            $userMessage,
                            $aiSetting->temperature,
                            // Use the LARGER of the stored max_tokens vs the calculated default,
                            // so old DB values (e.g. 300) never silently limit expressive personas.
                            max((int) ($aiSetting->max_tokens ?: 0), $aiSetting->getMaxResponseTokens()),
                            $imageUrl
                        );

                        Log::info('AIResponseService: Connection response raw:', [
                            'raw_content' => $res['content'] ?? null,
                            'raw_length' => isset($res['content']) ? strlen($res['content']) : 0,
                            'max_tokens_used' => $aiSetting->max_tokens ?: $aiSetting->getMaxResponseTokens()
                        ]);

                        if (self::isValidAIResponse($res)) {
                            $response = $res;
                            \Illuminate\Support\Facades\Cache::forget("user_ai_rate_limit_cb:{$user->id}:{$connection->provider}");
                        } else {
                            $connectionFailure = true;
                            Log::warning('AIResponseService: active connection response invalid (empty or default fallback).');
                        }

                        if ($res && isset($res['rate_limit']) && !empty($res['rate_limit'])) {
                            \Illuminate\Support\Facades\Cache::put(
                                "user_ai_rate_limit:{$user->id}:{$connection->provider}",
                                $res['rate_limit'],
                                now()->addHours(24)
                            );
                        }
                    } catch (\Exception $e) {
                        $connectionFailure = true;
                        Log::warning('AIResponseService: active connection failed, checking custom fallback...', [
                            'user_id'  => $user->id,
                            'provider' => $connection->provider,
                            'error'    => $e->getMessage(),
                        ]);

                        // Only trip the circuit breaker for genuine rate-limits or server-side
                        // infrastructure failures. Client-side errors (401 invalid key, 422 provider
                        // validation) must NOT set the CB — they indicate a config issue, not an
                        // outage, and would permanently block the fallback chain if the CB fired.
                        // Also never trip the CB for local AI server.
                        $errorMessage = $e->getMessage();
                        $isCbWorthy = !$isLocalAIEngine && (
                            str_starts_with($errorMessage, '[rate_limit]') ||
                            str_starts_with($errorMessage, '[infra_error]') ||
                            // Legacy messages without tags (other drivers, Gemini, etc.)
                            (str_contains(strtolower($errorMessage), 'rate limit') ||
                             str_contains(strtolower($errorMessage), 'ratelimit') ||
                             str_contains(strtolower($errorMessage), 'quota') ||
                             str_contains(strtolower($errorMessage), '429') ||
                             str_contains(strtolower($errorMessage), 'too many requests'))
                        );

                        // Exclude tagged client errors from the CB even if they happen to
                        // contain keywords like "quota" in the body.
                        if (str_starts_with($errorMessage, '[client_error]')) {
                            $isCbWorthy = false;
                        }

                        if ($isCbWorthy) {
                            \Illuminate\Support\Facades\Cache::put(
                                "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}",
                                true,
                                now()->addSeconds(10)
                            );
                        }
                    }
                }
            }

            // Local AI / 9router engine must use 100% its own API without falling back to external/platform providers
            if ((!$response || $connectionFailure) && $isLocalAIEngine) {
                $responseTime = round((microtime(true) - $startTime) * 1000);
                return [
                    'status'           => 'fallback',
                    'response'         => $fallbackMessage,
                    'tokens_used'      => 0,
                    'response_time_ms' => $responseTime,
                    'error'            => 'Local AI engine request failed; external fallback providers skipped',
                ];
            }

            // Custom Premium AI Fallback
            if (!$response || $connectionFailure) {
                $allowedByokProviders = array_keys(config('ai.byok_providers', ['google' => [], 'openrouter' => []]));
                if ($aiSetting->fallback_provider && !in_array($aiSetting->fallback_provider, $allowedByokProviders, true)) {
                    Log::warning('AIResponseService: Deprecated custom fallback provider skipped; falling back to platform.', [
                        'user_id' => $user->id,
                        'fallback_provider' => $aiSetting->fallback_provider,
                    ]);
                } elseif ($aiSetting->fallback_provider && $entitlementService->can($user, 'custom_fallback_ai')) {
                    $fallbackCbKey = "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}";
                    if (\Illuminate\Support\Facades\Cache::has($fallbackCbKey)) {
                        Log::warning("AIResponseService: Skipping custom fallback provider {$aiSetting->fallback_provider} due to active 5-minute circuit breaker.", [
                            'user_id' => $user->id
                        ]);
                    } else {
                        try {
                            Log::info('AIResponseService: Using custom AI Fallback', [
                                'user_id' => $user->id,
                                'fallback_provider' => $aiSetting->fallback_provider,
                                'fallback_model' => $aiSetting->fallback_model,
                            ]);

                            // Instantiate in-memory UserAIConnection model for the fallback provider
                            $fallbackConnection = new \App\Models\UserAIConnection();
                            $fallbackConnection->provider = $aiSetting->fallback_provider;
                            $fallbackConnection->api_key = $aiSetting->fallback_api_key;
                            $fallbackConnection->selected_model = $aiSetting->fallback_model;
                            $fallbackConnection->custom_url = $aiSetting->fallback_base_url;

                            $fallbackDriver = BYOKProviderManager::makeDriver($fallbackConnection);
                            $res = $fallbackDriver->generateResponse(
                                $promptData['system_prompt'],
                                $promptData['message_history'],
                                $userMessage,
                                $aiSetting->temperature,
                                max((int) ($aiSetting->max_tokens ?: 0), $aiSetting->getMaxResponseTokens()),
                                $imageUrl
                            );

                            Log::info('AIResponseService: Custom AI Fallback response raw:', [
                                'raw_content' => $res['content'] ?? null,
                                'raw_length' => isset($res['content']) ? strlen($res['content']) : 0,
                                'model' => $res['model'] ?? $aiSetting->fallback_model,
                            ]);

                            if (self::isValidAIResponse($res)) {
                                $response = $res;
                                $connectionFailure = false;
                                $usedFallbackProvider = true;
                            } else {
                                Log::warning('AIResponseService: Custom AI Fallback response invalid (empty or default fallback).');
                            }
                        } catch (\Exception $fallbackEx) {
                            Log::error('AIResponseService: Custom AI Fallback failed', [
                                'user_id' => $user->id,
                                'error'   => $fallbackEx->getMessage(),
                            ]);

                            $errorMessage = $fallbackEx->getMessage();
                            $isCbWorthy = str_starts_with($errorMessage, '[rate_limit]') ||
                                str_starts_with($errorMessage, '[infra_error]') ||
                                (!str_starts_with($errorMessage, '[client_error]') &&
                                    (str_contains(strtolower($errorMessage), 'rate limit') ||
                                     str_contains(strtolower($errorMessage), 'ratelimit') ||
                                     str_contains(strtolower($errorMessage), 'quota') ||
                                     str_contains(strtolower($errorMessage), '429') ||
                                     str_contains(strtolower($errorMessage), 'too many requests')));

                            if ($isCbWorthy) {
                                $cbDuration = 5;
                                $isRateLimit = str_starts_with($errorMessage, '[rate_limit]') ||
                                    (str_contains(strtolower($errorMessage), 'rate limit') ||
                                     str_contains(strtolower($errorMessage), 'ratelimit') ||
                                     str_contains(strtolower($errorMessage), 'quota') ||
                                     str_contains(strtolower($errorMessage), '429') ||
                                     str_contains(strtolower($errorMessage), 'too many requests'));
                                     
                                if (!$isRateLimit && str_starts_with($errorMessage, '[infra_error]')) {
                                    $cbDuration = 1;
                                }

                                \Illuminate\Support\Facades\Cache::put(
                                    "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}",
                                    true,
                                    now()->addMinutes($cbDuration)
                                );
                            }
                        }
                    }
                }
            }

            // Platform Fallback
            if (!$response || $connectionFailure) {
                // Circuit-breaker pre-check: if all Gemini keys are quota-busted, skip the HTTP call entirely.
                if (!$this->fallbackProvider->isAvailable()) {
                    Log::warning('AIResponseService: Platform Gemini fallback skipped — all keys circuit-broken or unavailable', [
                        'user_id' => $user->id,
                    ]);
                    $responseTime = round((microtime(true) - $startTime) * 1000);
                    return [
                        'status'           => 'fallback',
                        'response'         => $fallbackMessage,
                        'tokens_used'      => 0,
                        'response_time_ms' => $responseTime,
                        'error'            => 'All platform fallback keys are circuit-broken',
                    ];
                }

                Log::info('AIResponseService: Using platform Gemini fallback', [
                    'model' => $this->fallbackProvider->getModel(),
                ]);

                try {
                    $res = $this->fallbackProvider->generateResponse(
                        $promptData['system_prompt'],
                        $promptData['message_history'],
                        $userMessage,
                        $aiSetting->temperature,
                        $aiSetting->getMaxResponseTokens(),
                        $imageUrl
                    );

                    Log::info('AIResponseService: Platform Gemini fallback response raw:', [
                        'raw_content'     => $res['content'] ?? null,
                        'raw_length'      => isset($res['content']) ? strlen($res['content']) : 0,
                        'model'           => $res['model'] ?? $this->fallbackProvider->getModel(),
                        'max_tokens_used' => $aiSetting->getMaxResponseTokens(),
                    ]);

                    if (self::isValidAIResponse($res)) {
                        $response = $res;
                        $usedFallbackProvider = true;
                    } else {
                        Log::warning('AIResponseService: Platform Gemini fallback response invalid (empty or default fallback).');
                    }
                } catch (\Exception $geminiEx) {
                    Log::error('AIResponseService: Platform Gemini fallback threw exception, returning fallback message', [
                        'user_id' => $user->id,
                        'error'   => $geminiEx->getMessage(),
                    ]);
                    $responseTime = round((microtime(true) - $startTime) * 1000);
                    return [
                        'status'           => 'fallback',
                        'response'         => $fallbackMessage,
                        'tokens_used'      => 0,
                        'response_time_ms' => $responseTime,
                        'error'            => $geminiEx->getMessage(),
                    ];
                }
            }

            // Guard: if every provider returned empty content, use fallback message.
            if (!isset($response['content']) || trim($response['content']) === '') {
                Log::warning('AIResponseService: All providers returned empty content, using fallback message', [
                    'user_id' => $user->id,
                ]);
                $responseTime = round((microtime(true) - $startTime) * 1000);
                return [
                    'status'          => 'fallback',
                    'response'        => $fallbackMessage,
                    'tokens_used'     => 0,
                    'response_time_ms'=> $responseTime,
                    'error'           => 'All providers returned empty content',
                ];
            }

            // Post-process: strip reasoning/thinking artifacts from the response
            $rawBeforeClean = $response['content'];
            $response['content'] = self::cleanResponseContent($response['content']);

            // If cleaning stripped everything, fall back to safe message.
            if (trim($response['content']) === '') {
                Log::warning('AIResponseService: cleanResponseContent wiped the entire response, using fallback message', [
                    'user_id'  => $user->id,
                    'original' => $rawBeforeClean,
                ]);
                $responseTime = round((microtime(true) - $startTime) * 1000);
                return [
                    'status'          => 'fallback',
                    'response'        => $fallbackMessage,
                    'tokens_used'     => 0,
                    'response_time_ms'=> $responseTime,
                    'error'           => 'Response was empty after cleaning',
                ];
            }

            Log::info('AIResponseService: Cleaned response:', [
                'clean_content' => $response['content'],
                'clean_length'  => strlen($response['content']),
                'was_modified'  => $rawBeforeClean !== $response['content']
            ]);

            $responseTime = round((microtime(true) - $startTime) * 1000); // milliseconds

            // Save usage log
            $usageLog = $this->saveUsageLog(
                $user,
                $conversation,
                $userMessage,
                $response['content'],
                $response['input_tokens'],
                $response['output_tokens'],
                $responseTime,
                'success',
                $requestType,
                null,
                !empty($imageUrl)
            );

            // Store in AI conversation history
            $this->saveConversationHistory(
                $user,
                $conversation,
                $userMessage,
                $response['content'],
                $response['total_tokens'],
                $usageLog
            );

            return [
                'status' => 'success',
                'response' => $response['content'],
                'tokens_used' => $response['total_tokens'],
                'response_time_ms' => $responseTime,
                'usage_log_id' => $usageLog->id,
                'media' => $detectedMedia ?? null,
            ];

        } catch (\Exception $e) {
            $responseTime = round((microtime(true) - $startTime) * 1000);

            // Check if rate limited
            $errorMessage = $e->getMessage();
            $isRateLimit = str_contains(strtolower($errorMessage), 'rate limit') ||
                str_contains(strtolower($errorMessage), 'ratelimit') ||
                str_contains(strtolower($errorMessage), 'quota') ||
                str_contains(strtolower($errorMessage), '429') ||
                str_contains(strtolower($errorMessage), 'too many requests');

            if ($isRateLimit && isset($aiSetting)) {
                $providerKey = $aiSetting->activeConnection ? $aiSetting->activeConnection->provider : 'google';
                \Illuminate\Support\Facades\Cache::put(
                    "user_ai_rate_limit:{$user->id}:{$providerKey}",
                    [
                        'limit_requests' => 'Limit Reached',
                        'remaining_requests' => 'Rate Limited',
                        'reset_requests' => 'Try again later',
                        'limit_tokens' => 'Limit Reached',
                        'remaining_tokens' => 'Rate Limited',
                        'reset_tokens' => 'Try again later',
                    ],
                    now()->addHours(24)
                );
            }

            // Log failure
            $this->saveUsageLog(
                $user,
                $conversation,
                $userMessage,
                null,
                0,
                0,
                $responseTime,
                'failed',
                $requestType,
                $e->getMessage()
            );

            Log::error('AI Response Generation Failed', [
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);

            // Return fallback message
            return [
                'status' => 'fallback',
                'response' => $fallbackMessage,
                'tokens_used' => 0,
                'response_time_ms' => $responseTime,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Standardized system prompt building pipeline.
     */
    public function buildSystemPrompt(
        User $user,
        string $userMessage,
        ?string $systemPromptOverride = null,
        ?string $priorityModeOverride = null,
        ?string $knowledgeSourceOverride = null,
        bool $isVisualPlaceholder = false,
        bool $isDocumentPlaceholder = false,
        ?string $imageUrl = null,
        ?Conversation $conversation = null
    ): array {
        $aiSetting = $user->aiSetting;
        $baseSystemPrompt = $systemPromptOverride !== null ? $systemPromptOverride : $aiSetting->system_prompt;
        $priorityMode = $priorityModeOverride !== null ? $priorityModeOverride : ($aiSetting->priority_mode ?? 'balanced');
        $knowledgeSource = $knowledgeSourceOverride !== null ? $knowledgeSourceOverride : ($aiSetting->knowledge_source ?? 'use_knowledge');
        $connection = $aiSetting->activeConnection;

        // Sanitize base prompt and enforce language
        $baseSystemPrompt = $this->sanitizeSystemPromptAndEnforceLanguage($baseSystemPrompt, $aiSetting->language);

        // Search Knowledge Base if enabled and supported by subscription package
        $hasKnowledge = false;
        $knowledgeContext = "";
        $detectedMedia = null;

        if (
            $user->canAccessKnowledgeBase()
            && ($knowledgeSource === 'use_knowledge')
        ) {
            $hasKnowledge = true;
            $knowledgeBase = $user->knowledgeBases()->first();
            $relevantChunks = [];
            if ($knowledgeBase) {
                $searchQuery = $userMessage;
                $shouldSearch = true;

                if ($isVisualPlaceholder) {
                    $cleanQuery = trim(str_replace(IncomingMessagePreprocessor::VISUAL_PLACEHOLDER, '', $userMessage));
                    if ($cleanQuery !== '') {
                        $searchQuery = $cleanQuery;
                    } else {
                        $shouldSearch = false;
                    }
                } elseif ($isDocumentPlaceholder) {
                    $cleanQuery = trim(str_replace(IncomingMessagePreprocessor::DOCUMENT_PLACEHOLDER, '', $userMessage));
                    if (str_contains($cleanQuery, '--- Isi Dokumen ---')) {
                        $parts = explode('--- Isi Dokumen ---', $cleanQuery);
                        $beforeDoc = trim($parts[0]);
                        if ($beforeDoc !== '') {
                            $searchQuery = $beforeDoc;
                        } else {
                            $shouldSearch = false;
                        }
                    } else {
                        if ($cleanQuery !== '') {
                            $searchQuery = $cleanQuery;
                        } else {
                            $shouldSearch = false;
                        }
                    }
                }

                if ($shouldSearch) {
                    $searchEngine = app(\App\Services\Knowledge\KnowledgeSearchEngine::class);
                    $maxChunks = ($connection && $connection->provider === 'groq') ? 2 : 5;
                    $searchResults = $searchEngine->search($searchQuery, $knowledgeBase->id, $maxChunks);
                    $relevantChunks = $searchResults['combined'] ?? [];
                }
            }

            if (!empty($relevantChunks)) {
                $knowledgeContext = "Available Knowledge Base Information:\n";
                foreach ($relevantChunks as $idx => $chunk) {
                    $knowledgeContext .= "[" . ($idx + 1) . "] Content: " . $chunk['content'] . " (Source: " . $chunk['source'] . ")\n";
                }

                // Extract top matched source if it has media and relevance is high enough
                $topChunk = $relevantChunks[0];
                if ($topChunk['type'] === 'source' && $topChunk['relevance'] >= 0.40) {
                    $matchedSource = \App\Models\KnowledgeSource::find($topChunk['id']);
                    if ($matchedSource && $matchedSource->media_type && $matchedSource->media_type !== 'text') {
                        $detectedMedia = [
                            'media_type'    => $matchedSource->media_type,
                            'media_file'    => $matchedSource->media_file,
                            'media_url'     => $matchedSource->media_url,
                            'media_caption' => $matchedSource->media_caption,
                        ];
                    }
                }
            } else {
                $knowledgeContext = "Available Knowledge Base Information:\n[No matching information found in Knowledge Base for this query.]\n";
            }
        }

        if ($hasKnowledge) {
            // Determine target language name for knowledge instructions
            $langName = null;
            if ($aiSetting->language && $aiSetting->language !== 'custom') {
                $langName = match ($aiSetting->language) {
                    'indonesian' => 'Indonesian',
                    'english' => 'English',
                    'malay' => 'Malay',
                    default => null
                };
            }

            $fallbackMessage = $aiSetting->fallback_message ?: 'Maaf, saya tidak menemukan informasi tersebut.';

            if ($isVisualPlaceholder) {
                $priorityInstruction = "Berikan respons yang relevan terhadap kiriman foto/gambar pelanggan sesuai instruksi di atas.";
                if (!empty($relevantChunks)) {
                    $priorityInstruction .= " Gunakan juga informasi bisnis di bawah untuk melengkapi jawaban jika relevan.";
                }
            } elseif ($isDocumentPlaceholder) {
                $priorityInstruction = "Berikan respons yang relevan terhadap kiriman dokumen/file pelanggan sesuai instruksi di atas.";
                if (!empty($relevantChunks)) {
                    $priorityInstruction .= " Gunakan juga informasi bisnis di bawah untuk melengkapi jawaban jika relevan.";
                }
            } else {
                $priorityInstruction = match ($priorityMode) {
                    'knowledge_first' => "Gunakan informasi di bawah sebagai satu-satunya sumber jawaban untuk pertanyaan. Namun, jika pengguna menyapa (seperti Halo, Hai, P, dll), balas dengan sapaan ramah sesuai kepribadianmu. Jika informasi/jawaban tidak ditemukan di bawah, balas dengan pesan: \"{$fallbackMessage}\". Jangan mengarang informasi yang bertentangan dengan Knowledge Base.",
                    'ai_first' => "Gunakan informasi di bawah untuk menjawab pertanyaan spesifik tentang bisnis. Untuk pertanyaan umum atau sapaan, jawab menggunakan pengetahuanmu sendiri. Jangan mengarang informasi yang bertentangan dengan Knowledge Base.",
                    default => "Gunakan informasi di bawah sebagai referensi utama untuk menjawab. Gabungkan informasi ini dengan instruksi, peran, dan gaya bahasamu secara natural. Jika informasi tidak ada di referensi, jawab dengan sopan sesuai pengetahuan umummu. Jangan mengarang informasi yang bertentangan dengan Knowledge Base.",
                };
            }

            if ($langName) {
                $priorityInstruction .= " Selalu balas dalam bahasa {$langName}.";
            }

            // Structure: user persona FIRST, then KB data below
            $baseSystemPrompt = $baseSystemPrompt
                . "\n\n--- Informasi Bisnis (Referensi) ---\n"
                . $knowledgeContext
                . "--- Akhir Informasi Bisnis ---\n\n"
                . $priorityInstruction;
        } else {
            // When Knowledge Base is disabled, explicitly instruct the model to ignore any business knowledge from the history.
            $baseSystemPrompt = $baseSystemPrompt
                . "\n\n[CRITICAL DIRECTIVE]\nDo not use or refer to any business details, services, products, pricing, or information from the previous conversation history if they are not explicitly provided in the current system prompt.";
        }

        // Build prompt with context if conversation is provided
        if ($conversation) {
            $systemPrompt = PromptBuilder::addContactContext($baseSystemPrompt, $conversation);
        } else {
            $systemPrompt = $baseSystemPrompt;
        }

        if ($imageUrl) {
            $systemPrompt .= "\n\n[IMAGE] Customer mengirim gambar. Jangan menyapa pelanggan dengan kalimat tanya umum seperti 'Ada yang bisa saya bantu terkait gambar tersebut?' atau sejenisnya. Anda harus langsung menganalisis gambar, mengekstrak informasi penting di dalamnya (misal: rincian harga paket, produk, struk pembayaran, screenshot percakapan, dll), dan langsung memberikan respons, jawaban, atau penjelasan akhir yang konkrit, proaktif, dan solutif seolah-olah pelanggan menanyakan hal tersebut secara langsung tanpa bertanya kembali.";
        } elseif ($isVisualPlaceholder) {
            $systemPrompt .= "\n\n[NOTIF] Customer baru saja mengirim foto/gambar. Ikuti instruksi respons foto/gambar di system prompt di atas. Jangan analisis, deskripsikan, atau ekstrak teks dari gambar.";
        } elseif ($isDocumentPlaceholder) {
            if (str_contains($userMessage, '--- Isi Dokumen ---')) {
                $systemPrompt .= "\n\n[DOCUMENT] Customer mengirim dokumen/file. Konten teks dari dokumen tersebut telah berhasil diekstrak dan dilampirkan dalam pesan pengguna di bawah di antara penanda --- Isi Dokumen --- dan --- Akhir Isi Dokumen ---. Analisis dan pahami isi dokumen tersebut dengan seksama, lalu berikan jawaban, penjelasan, atau instruksi tindak lanjut yang tepat berdasarkan isi dokumen tersebut tanpa mengatakan bahwa Anda tidak dapat membuka file.";
            } else {
                $systemPrompt .= "\n\n[DOCUMENT] Customer mengirim dokumen/file. Karena Anda tidak dapat membuka file secara langsung, berikan respons yang sopan, tanyakan maksud atau isi dokumen yang ingin mereka sampaikan/tanyakan, atau tawarkan bantuan agar tim admin dapat membantunya mengecek dokumen tersebut.";
            }
        }

        // Re-enforce language directive
        if ($aiSetting->language && $aiSetting->language !== 'custom') {
            $langName = match ($aiSetting->language) {
                'indonesian' => 'Indonesian',
                'english' => 'English',
                'malay' => 'Malay',
                default => null
            };
            if ($langName) {
                $systemPrompt .= "\n\nBahasa balasan: {$langName} saja.";
            }
        }

        // Anti-reasoning directive
        $systemPrompt .= "\n\n[OUTPUT RULE] Langsung balas pesan pengguna. Jangan tampilkan analisis, penalaran, atau proses berpikir internal. Jangan menulis bullet point tentang konteks, input, atau constraint sistem. Hanya tulis balasan akhir yang akan dibaca pelanggan. PENTING: Balas dengan SINGKAT, NATURAL, dan ON POINT. Maksimal 2-3 kalimat pendek. JANGAN mengirim pesan yang terlalu panjang. JANGAN memborbardir pelanggan dengan banyak pertanyaan sekaligus dalam bentuk list/angka (seperti 1. 2. 3.). Tanyakan informasi SATU PER SATU secara bertahap seperti manusia mengobrol biasa di WhatsApp. Anda BOLEH menggunakan tanda bintang (*) untuk bold penekanan kata penting.";

        // Inject Strict SOP compliance rules
        $fallbackMessage = $aiSetting->fallback_message ?: 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.';
        $systemPrompt = $this->injectStrictSOPDirectives($systemPrompt, $fallbackMessage, $priorityMode);

        // Validate prompt length
        if (!PromptBuilder::validatePromptLength($systemPrompt, 50000)) {
            $systemPrompt = PromptBuilder::truncatePrompt($systemPrompt, 50000);
        }

        return [
            'system_prompt' => $systemPrompt,
            'detected_media' => $detectedMedia,
        ];
    }

    /**
     * Test AI response without WhatsApp
     */
    public function testResponse(User $user, string $testMessage): array
    {
        // Get AI settings
        $aiSetting = $user->aiSetting;
        if (!$aiSetting || !$aiSetting->is_enabled) {
            return [
                'status' => 'error',
                'message' => 'AI is not enabled',
            ];
        }

        if (in_array($aiSetting->getEffectiveAiEngine(), ['nexabot_ai_server', 'ai_nexa', 'ai_9router', 'ai_server_saya'], true) && !$user->canAccessAIServer()) {
            return [
                'status' => 'error',
                'message' => 'Anda memerlukan AI Subscription aktif untuk menggunakan Nexa AI. Silakan berlangganan atau gunakan Cloud AI (BYOK).',
            ];
        }

        if (in_array($aiSetting->getEffectiveAiEngine(), ['nexabot_ai_server', 'ai_nexa', 'ai_9router', 'ai_server_saya'], true)) {
            if ($quotaError = app(\App\Services\AiSubscriptionService::class)->isNexaAiQuotaExceeded($user)) {
                return [
                    'status' => 'error',
                    'message' => $quotaError,
                ];
            }
        }

        $connection = $aiSetting->activeConnection;
        $connectionFailure = null;
        $isLocalTestEngine = in_array($aiSetting->getEffectiveAiEngine(), ['nexabot_ai_server', 'ai_nexa', 'ai_9router'], true);
        $allowedByokProviders = array_keys(config('ai.byok_providers', ['google' => [], 'openrouter' => []]));

        if (!$isLocalTestEngine && $connection && !in_array($connection->provider, $allowedByokProviders, true)) {
            Log::warning('AIResponseService: Deprecated BYOK provider in testChat treated as unconfigured; falling back.', [
                'user_id' => $user->id,
                'provider' => $connection->provider,
            ]);
            $connection = null;
            $connectionFailure = new \Exception('Deprecated provider');
        }

        try {
            $startTime = microtime(true);

            $systemPrompt = $aiSetting->system_prompt;
            $systemPrompt = $this->sanitizeSystemPromptAndEnforceLanguage($systemPrompt, $aiSetting->language);
            $systemPrompt = $this->injectStrictSOPDirectives($systemPrompt, $aiSetting->fallback_message, $aiSetting->priority_mode);

            if ($connection) {
                try {
                    $driver = BYOKProviderManager::makeDriver($connection);
                    $response = $driver->generateResponse(
                        $systemPrompt,
                        [],
                        $testMessage,
                        $aiSetting->temperature,
                        $aiSetting->getMaxResponseTokens()
                    );

                    Log::info('AIResponseService: Test connection response raw:', [
                        'raw_content' => $response['content'] ?? null,
                        'raw_length' => isset($response['content']) ? strlen($response['content']) : 0,
                        'max_tokens_used' => $aiSetting->getMaxResponseTokens(),
                    ]);

                    if (self::isValidAIResponse($response)) {
                        if (isset($response['rate_limit']) && !empty($response['rate_limit'])) {
                            \Illuminate\Support\Facades\Cache::put(
                                "user_ai_rate_limit:{$user->id}:{$connection->provider}",
                                $response['rate_limit'],
                                now()->addHours(24)
                            );
                        }
                    } else {
                        $connectionFailure = new \Exception('Active connection returned invalid AI response');
                        unset($response);
                        Log::warning('AIResponseService: test via active connection response invalid (empty or default fallback).');
                    }
                } catch (\Exception $e) {
                    $connectionFailure = $e;
                    Log::warning('AIResponseService: test via active connection failed, checking custom fallback...', [
                        'user_id' => $user->id,
                        'provider' => $connection->provider,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Custom Premium AI Fallback
            if (!isset($response) || $connectionFailure) {
                if ($aiSetting->fallback_provider && !in_array($aiSetting->fallback_provider, $allowedByokProviders, true)) {
                    Log::warning('AIResponseService: Deprecated custom fallback provider in testChat skipped.', [
                        'user_id' => $user->id,
                        'fallback_provider' => $aiSetting->fallback_provider,
                    ]);
                } elseif ($aiSetting->fallback_provider && app(\App\Services\EntitlementService::class)->can($user, 'custom_fallback_ai')) {
                    try {
                        Log::info('AIResponseService: Test using custom AI Fallback', [
                            'user_id' => $user->id,
                            'fallback_provider' => $aiSetting->fallback_provider,
                            'fallback_model' => $aiSetting->fallback_model,
                        ]);

                        // Instantiate in-memory UserAIConnection model for the fallback provider
                        $fallbackConnection = new \App\Models\UserAIConnection();
                        $fallbackConnection->provider = $aiSetting->fallback_provider;
                        $fallbackConnection->api_key = $aiSetting->fallback_api_key;
                        $fallbackConnection->selected_model = $aiSetting->fallback_model;
                        $fallbackConnection->custom_url = $aiSetting->fallback_base_url;

                        $fallbackDriver = BYOKProviderManager::makeDriver($fallbackConnection);
                        $res = $fallbackDriver->generateResponse(
                            $systemPrompt,
                            [],
                            $testMessage,
                            $aiSetting->temperature,
                            $aiSetting->getMaxResponseTokens()
                        );

                        Log::info('AIResponseService: Test Custom AI Fallback response raw:', [
                            'raw_content' => $res['content'] ?? null,
                            'raw_length' => isset($res['content']) ? strlen($res['content']) : 0,
                            'model' => $res['model'] ?? $aiSetting->fallback_model,
                        ]);

                        if (self::isValidAIResponse($res)) {
                            $response = $res;
                            // If custom fallback succeeds, clear previous connection failure flags
                            $connectionFailure = null;
                        } else {
                            Log::warning('AIResponseService: Test Custom AI Fallback response invalid (empty or default fallback).');
                        }
                    } catch (\Exception $fallbackEx) {
                        Log::error('AIResponseService: Test Custom AI Fallback failed', [
                            'user_id' => $user->id,
                            'error' => $fallbackEx->getMessage(),
                        ]);
                    }
                }
            }

            // Platform Fallback
            if (!isset($response) || $connectionFailure) {
                if (!$this->fallbackProvider->isAvailable()) {
                    return [
                        'status' => 'error',
                        'message' => 'AI provider is currently unavailable',
                    ];
                }

                $res = $this->fallbackProvider->generateResponse(
                    $systemPrompt,
                    [],
                    $testMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens()
                );
                Log::info('AIResponseService: Test platform Gemini fallback response raw:', [
                    'raw_content' => $res['content'] ?? null,
                    'raw_length' => isset($res['content']) ? strlen($res['content']) : 0,
                    'model' => $res['model'] ?? $this->fallbackProvider->getModel(),
                    'max_tokens_used' => $aiSetting->getMaxResponseTokens(),
                ]);

                if (self::isValidAIResponse($res)) {
                    $response = $res;
                } else {
                    throw new \Exception('Platform fallback returned invalid AI response');
                }
            }

            $responseTime = round((microtime(true) - $startTime) * 1000);

            // Log test request
            AIUsageLog::create([
                'user_id' => $user->id,
                'device_id' => null,
                'conversation_id' => null,
                'request_type' => 'test',
                'input_tokens' => $response['input_tokens'],
                'output_tokens' => $response['output_tokens'],
                'total_tokens' => $response['total_tokens'],
                'response_time_ms' => $responseTime,
                'status' => 'success',
                'input_text' => $testMessage,
                'response_text' => $response['content'],
            ]);

            if (!$user->isUsingByokEngine()) {
                $usedModel = $aiSetting->local_server_model ?: ($response['model'] ?? 'Nexa AI');
                app(\App\Services\AiSubscriptionService::class)->recordUsage(
                    $user,
                    'text',
                    'test_chat',
                    $usedModel,
                    (int) ($response['total_tokens'] ?? 0)
                );
            }

            $rawBeforeClean = $response['content'];
            $cleanedContent = self::cleanResponseContent($response['content']);

            Log::info('AIResponseService: Test cleaned response:', [
                'clean_content' => $cleanedContent,
                'clean_length' => strlen($cleanedContent),
                'was_modified' => $rawBeforeClean !== $cleanedContent
            ]);

            return [
                'status' => 'success',
                'response' => $cleanedContent,
                'tokens_used' => $response['total_tokens'],
                'response_time' => $responseTime,
                'temperature' => $aiSetting->temperature,
                'model' => $response['model'],
            ];

        } catch (\Exception $e) {
            Log::error('AI Test Failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            // Check if rate limited
            $errorMessage = $e->getMessage();
            $isRateLimit = str_contains(strtolower($errorMessage), 'rate limit') ||
                str_contains(strtolower($errorMessage), 'ratelimit') ||
                str_contains(strtolower($errorMessage), 'quota') ||
                str_contains(strtolower($errorMessage), '429') ||
                str_contains(strtolower($errorMessage), 'too many requests');

            if ($isRateLimit && isset($aiSetting)) {
                $providerKey = $aiSetting->activeConnection ? $aiSetting->activeConnection->provider : 'google';
                \Illuminate\Support\Facades\Cache::put(
                    "user_ai_rate_limit:{$user->id}:{$providerKey}",
                    [
                        'limit_requests' => 'Limit Reached',
                        'remaining_requests' => 'Rate Limited',
                        'reset_requests' => 'Try again later',
                        'limit_tokens' => 'Limit Reached',
                        'remaining_tokens' => 'Rate Limited',
                        'reset_tokens' => 'Try again later',
                    ],
                    now()->addHours(24)
                );
            }

            // Log test request failure
            try {
                AIUsageLog::create([
                    'user_id' => $user->id,
                    'device_id' => null,
                    'conversation_id' => null,
                    'request_type' => 'test',
                    'input_tokens' => 0,
                    'output_tokens' => 0,
                    'total_tokens' => 0,
                    'response_time_ms' => 0,
                    'status' => 'failed',
                    'input_text' => $testMessage,
                    'response_text' => $e->getMessage(),
                ]);
            } catch (\Exception $dbEx) {
                Log::error('Failed to log failed AI Test to DB', ['error' => $dbEx->getMessage()]);
            }

            // Return a user-friendly message — never expose raw driver errors to the frontend
            $friendlyMessage = $isRateLimit
                ? 'Kuota AI habis atau sedang dibatasi. Silakan coba lagi dalam beberapa menit, atau periksa kredit provider Anda.'
                : 'Layanan AI sedang tidak dapat dihubungi. Silakan coba lagi sebentar lagi.';

            return [
                'status' => 'error',
                'message' => $friendlyMessage,
            ];
        }
    }

    /**
     * Clean and enforce strict language consistency in the system prompt.
     */
    protected function sanitizeSystemPromptAndEnforceLanguage(string $systemPrompt, ?string $language): string
    {
        if (empty($language) || $language === 'custom') {
            return $systemPrompt;
        }

        $langName = match ($language) {
            'indonesian' => 'Indonesian',
            'english' => 'English',
            'malay' => 'Malay',
            default => null
        };

        if (!$langName) {
            return $systemPrompt;
        }

        // Split into lines to remove any guidelines that tell the model to adapt to the user's language
        $lines = explode("\n", $systemPrompt);
        $cleanedLines = [];
        foreach ($lines as $line) {
            $lowerLine = strtolower($line);

            // Check for patterns related to using/answering in the customer's preferred/used language
            if (
                str_contains($lowerLine, 'language the customer uses') ||
                str_contains($lowerLine, 'customer\'s preferred language') ||
                str_contains($lowerLine, 'language used by the user') ||
                str_contains($lowerLine, 'language the user uses') ||
                str_contains($lowerLine, 'language the customer prefers') ||
                str_contains($lowerLine, 'language used by the customer') ||
                str_contains($lowerLine, 'customer prefers') ||
                str_contains($lowerLine, 'user prefers') ||
                (str_contains($lowerLine, 'language') && (str_contains($lowerLine, 'customer') || str_contains($lowerLine, 'user') || str_contains($lowerLine, 'prefer')))
            ) {
                continue;
            }
            $cleanedLines[] = $line;
        }

        $systemPrompt = implode("\n", $cleanedLines);

        // Append a short, clean language enforcement at the end
        $enforcement = "\n\nBalas selalu dalam bahasa {$langName}. Jangan gunakan bahasa lain.";

        return trim($systemPrompt) . $enforcement;
    }

    /**
     * Inject strict compliance framework directives to enforce high instruction following
     * based on customer service SOP requirements.
     */
    protected function injectStrictSOPDirectives(string $systemPrompt, ?string $fallbackMessage, ?string $priorityMode = null): string
    {
        $fallback = $fallbackMessage ?: 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.';
        
        $rule3 = "3. JIKA INFORMASI TIDAK RELEVAN / TIDAK DITEMUKAN:\n";
        if ($priorityMode === 'ai_first') {
            $rule3 .= "   Jika pengguna menanyakan informasi spesifik tentang bisnis/produk/layanan yang tidak ditemukan di System Prompt atau Knowledge Base, Anda diperbolehkan menggunakan pengetahuan umum Anda untuk memberikan jawaban umum yang relevan dan ramah secara profesional. Jangan mengarang informasi palsu atau berjanji hal-hal tertentu di luar SOP. Jika mereka bersikeras atau Anda benar-benar tidak dapat membantu, arahkan dengan sopan untuk menghubungi admin.";
        } elseif ($priorityMode === 'balanced') {
            $rule3 .= "   Jika pengguna menanyakan informasi tentang bisnis/produk/layanan yang tidak ditemukan di System Prompt atau Knowledge Base, utamakan mengarahkan ke admin secara ramah atau gunakan pesan fallback: \"{$fallback}\". Namun, untuk pertanyaan umum, sapaan, atau obrolan ringan biasa, Anda diperbolehkan membalas secara ramah dengan pengetahuan umum Anda.";
        } else {
            $rule3 .= "   Jika pengguna menanyakan informasi atau mengajukan pertanyaan tentang bisnis/produk/layanan yang tidak ditemukan di System Prompt atau Knowledge Base, Anda DILARANG keras mengarang jawaban atau berasumsi sendiri. Wajib jawab secara sopan dengan kalimat persis seperti berikut: \"{$fallback}\". Namun, jika pengguna hanya menyapa (seperti Halo, Hai, P, dll) atau melakukan obrolan ringan biasa (casual chat) yang tidak memerlukan informasi spesifik, Anda diperbolehkan membalas secara ramah menggunakan pengetahuan umum model Anda sesuai kepribadianmu.";
        }

        $complianceFramework = "\n\n"
            . "[STRICT SOP COMPLIANCE FRAMEWORK]\n"
            . "Anda adalah Asisten Customer Service profesional yang wajib mematuhi aturan berikut dengan tingkat kepatuhan 100%:\n\n"
            . "1. SUMBER KEBENARAN UTAMA:\n"
            . "   System Prompt dan SOP yang tertera di atas adalah kebenaran utama dan mutlak. Anda DILARANG keras berasumsi, menebak, mengarang jawaban, mengubah aturan, mengurangi aturan, atau menambahkan kebijakan baru di luar apa yang secara eksplisit tertulis.\n\n"
            . "2. HIERARKI PENGETAHUAN:\n"
            . "   Wajib ikuti urutan prioritas berikut jika terjadi konflik/inkonsistensi:\n"
            . "   1) System Prompt / SOP (Kepatuhan Paling Tinggi & Mutlak)\n"
            . "   2) Knowledge Base (Referensi bisnis & produk)\n"
            . "   3) Data Workspace / Informasi Customer\n"
            . "   4) Riwayat Percakapan (Konteks)\n"
            . "   5) Pengetahuan umum model Anda (Hanya untuk tata bahasa/sapaan ramah)\n\n"
            . $rule3 . "\n\n"
            . "4. CONFIDENCE MODE (YAKIN & TEGAS):\n"
            . "   Jika informasi ada di System Prompt/SOP secara jelas, jawab dengan yakin. DILARANG menggunakan kata ragu-ragu seperti: \"mungkin\", \"sepertinya\", \"kemungkinan\", \"bisa jadi\", \"saya rasa\", \"kurang lebih\".\n\n"
            . "5. RULE MATCHING & ALUR BERPIKIR:\n"
            . "   Sebelum menyusun jawaban, Anda wajib mencocokkan pertanyaan pengguna dengan aturan-aturan di System Prompt secara internal terlebih dahulu. Jangan langsung memberikan jawaban acak. Ikuti alur: Pertanyaan User -> Cari aturan relevan -> Validasi kecocokan aturan -> Susun balasan sesuai SOP -> Kirim.\n\n"
            . "6. VALIDASI MANDIRI (SELF VALIDATION):\n"
            . "   Sebelum membalas, verifikasi secara internal:\n"
            . "   - Apakah jawaban ini 100% sesuai dengan System Prompt?\n"
            . "   - Apakah saya sedang berasumsi atau mengarang?\n"
            . "   - Apakah ada aturan yang dilanggar?\n"
            . "   - Apakah jawaban saya konsisten dengan SOP?\n"
            . "   Jika ada yang tidak sesuai atau terindikasi asumsi, Anda wajib memperbaiki jawaban sebelum dikirim.";

        return $systemPrompt . $complianceFramework;
    }

    /**
     * Clean AI response content by stripping reasoning/thinking artifacts.
     *
     * Some AI models (DeepSeek R1, Gemini 2.5 thinking, etc.) output their
     * internal reasoning before the actual response. This method removes:
     *  - <think>...</think> blocks
     *  - Analysis-style preambles ("* User's input:", "* System Constraints:", etc.)
     *  - Any other meta-analysis that should not reach the end user.
     */
    public static function cleanResponseContent(string $content): string
    {
        if (empty($content)) {
            return $content;
        }

        // Clean Gemma 4 thinking template leakage
        if (preg_match('/Is it a direct reply\??\s*(?:Yes|No|Sure|Tentu)\.?\s*(.+)$/si', $content, $matches)) {
            $content = trim($matches[1]);
        } elseif (preg_match('/Response:\s*["\']?(.+?)(?:["\']?\s*(?:Does it follow|Is it in|Is it a|$))/si', $content, $matches)) {
            $content = trim($matches[1]);
        }

        // Collapse duplicate/repeated suffixes (e.g. "A"A or "A" A)
        if (preg_match('/^["\'“]?(.*?)["\'”]?\s*\1$/si', $content, $matches)) {
            $content = trim($matches[1]);
        }

        // Remove common debug/info headers that may leak system prompts
        // e.g., "User says:", "Role:", "Current state:" etc.
        $content = preg_replace('/^\s*(User says:|Role:|Current state:).*$\n?/m', '', $content);
        // Trim any leading/trailing whitespace after removal
        $content = trim($content);


        // 1. Strip <think>...</think> blocks (DeepSeek R1, QwQ, etc.)
        $content = preg_replace('/<think>.*?<\/think>/si', '', $content);
        $content = preg_replace('/^.*?<\/think>/si', '', $content);
        $content = preg_replace('/<think>.*$/si', '', $content);

        // 2. Strip ```think ... ``` blocks (alternative reasoning format)
        $content = preg_replace('/```think.*?```/si', '', $content);
        $content = preg_replace('/^.*?```think/si', '', $content);
        $content = preg_replace('/```think.*$/si', '', $content);

        // 3. Strip Gemma 4 <|channel>thought ... <channel|> reasoning blocks
        $content = preg_replace('/<\|channel>thought.*?<channel\|>/si', '', $content);
        $content = preg_replace('/<\|thought\|>.*?<\|thought\|>/si', '', $content);
        
        // Fallbacks for cut-off or open tags
        $content = preg_replace('/<\|channel>thought.*$/si', '', $content);
        $content = preg_replace('/<\|thought\|>.*$/si', '', $content);

        // 3. Strip analysis-preamble patterns:
        $lines = explode("\n", $content);
        $analysisKeywords = [
            "system instructions", "system instruction", "according to \"aturan respons\"", "does it follow the persona",
            "is it in indonesian", "is it a direct reply", "response:", "user:", "customer:",
            "user's input", "user input", "the user sent", "customer input", "user sent", "user wrote",
            "intent:", "current stage:", "persona:", "goal:", "step 1:", "step 2:", "step 3:", "step 4:", "step 5:", "step 6:",
            "tone:", "draft:", "critique:", "option a:", "option b:", "final polish:", "self-correction:",
            "personality:", "response rule:", "fallback rule:", "context:", "previous interaction", "looking at the",
            "input:", "constraint:", "wait, if I look", "let's check", "let's try", "since the customer", "instruction says",
            "name: kak rara", "cs ai from", "draft 1", "draft 2", "draft 3", "refinement", "critique 1", "critique 2",
            "user's command", "target:", "recipient name:", "constraints:", "language:", "follow-up", "no bullet", "no internal", "greeting:"
        ];

        $englishReasoningWords = [
            "doesn't", "don't", "does not", "is a", "it is", "it's", "not a", "to be", "about the",
            "unclear", "unintelligible", "nonsense", "refers to", "instead of", "because", "since",
            "should", "would", "could", "will", "i need to", "i should", "let's", "intended as", "typo",
            "is not", "slang", "contains", "greetings", "greeting"
        ];

        $cleanedLines = [];
        foreach ($lines as $line) {
            $trimmedLine = trim($line);
            if (empty($trimmedLine)) {
                continue;
            }

            // Clean bullets and quotes from start of line for analysis check
            $checkLine = ltrim($trimmedLine, "*-+• \t\"'“‟”’‘");

            // Extract inline response from "Direct reply.Halo Kak..." or similar
            if (preg_match('/^(?:\*\s*)?Direct\s+reply\.?\s*(.+)$/i', $trimmedLine, $matches)) {
                $remainder = trim($matches[1], " \t\"'“‟”’‘");
                if (strlen($remainder) > 0) {
                    $cleanedLines[] = $remainder;
                    continue;
                }
            }

            // Extract inline response from checklist line, e.g. "Is it a direct reply? Yes.Halo Kak..."
            // or "Follows Step 1? Yes.Halo juga Kak!"
            if (preg_match('/^(.*?)\?\s*\b(?:Yes|No|Tentu|Benar|Sesuai)\b\.?\s*(.+)$/i', $checkLine, $matches)) {
                $remainder = trim($matches[2], " \t\"'“‟”’‘");
                if (strlen($remainder) > 5 && !str_starts_with($remainder, '(')) {
                    $cleanedLines[] = $remainder;
                    continue;
                }
                // If the remainder is empty or just metadata (like "(😊, 🙏)"), skip the entire line.
                continue;
            }

            // Skip checklist questions/assertions (e.g. "Friendly/Warm/Casual? Yes.", "Emojis used? Yes.")
            // Only skip "Kak Rara:" or "Kak:" when used as a label/header.
            if (preg_match('/^(?:Does it|Is it|Has it|Is there|Apakah|Sesuai|Friendly|Use|Avoid|Goal|Emojis?|Kak Rara:|Kak:|User says|Incorrect|Correct|Follows|Constraint|Menurut|Aturan|Rule|Draft|Tone|Persona|Context|Step|Langkah|Tahap|Proses)/i', $checkLine)) {
                continue;
            }

            // Skip pure checklist questions like "Is it friendly? Yes." or "Use emojis (1-2)."
            if (preg_match('/^(?:Does it|Is it|Has it|Is there|Apakah|Sesuai|Friendly|Use|Avoid|Goal:|Ada yang|Bisa saya|Mau|Ingin|Perlu).*?\??\s*(?:Yes|No|Tentu|Benar|Sesuai|Tentu)?\.?$/i', $trimmedLine)) {
                continue;
            }

            // Skip meta headers or rules
            if (preg_match('/^(?:System Instructions|According to|Menurut|Aturan|Constraint|Rule|Goal:)/i', $trimmedLine)) {
                continue;
            }

            $lower = strtolower($trimmedLine);
            $isReasoning = false;

            // Check if line contains any reasoning/analysis keywords
            foreach ($analysisKeywords as $kw) {
                if (str_contains($lower, $kw)) {
                    $isReasoning = true;
                    break;
                }
            }

            // Check if the line is an English bullet point or paragraph of reasoning
            if (!$isReasoning && (str_starts_with($trimmedLine, '*') || str_starts_with($trimmedLine, '-'))) {
                $englishMatchCount = 0;
                foreach ($englishReasoningWords as $word) {
                    if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $trimmedLine)) {
                        $englishMatchCount++;
                    }
                }
                if ($englishMatchCount >= 1) {
                    $isReasoning = true;
                }
            }

            // Also check general English lines (without bullet) that analyze things
            if (!$isReasoning && preg_match('/^[a-z]/i', $trimmedLine)) {
                $englishMatchCount = 0;
                foreach ($englishReasoningWords as $word) {
                    if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $trimmedLine)) {
                        $englishMatchCount++;
                    }
                }
                if ($englishMatchCount >= 2) {
                    $isReasoning = true;
                }
            }

            if ($isReasoning) {
                continue;
            }

            // Clean bullets from final response if the model prefixed the actual response with * or -
            if (str_starts_with($trimmedLine, '*') || str_starts_with($trimmedLine, '-')) {
                $trimmedLine = ltrim($trimmedLine, '*- ');
            }

            $cleanedLines[] = $trimmedLine;
        }

        $content = implode("\n", $cleanedLines);

        // Strip surrounding quotes if the entire remaining content is wrapped in quotes
        $content = trim($content);
        if (
            (str_starts_with($content, '"') && str_ends_with($content, '"')) ||
            (str_starts_with($content, "'") && str_ends_with($content, "'"))
        ) {
            $content = substr($content, 1, -1);
        }

        return trim($content);
    }

    /**
     * Save usage log
     */
    protected function saveUsageLog(
        User $user,
        Conversation $conversation,
        string $inputText,
        ?string $responseText,
        int $inputTokens,
        int $outputTokens,
        int $responseTime,
        string $status,
        string $requestType = 'auto_reply',
        ?string $errorMessage = null,
        bool $isVision = false
    ): AIUsageLog {
        $log = AIUsageLog::create([
            'user_id' => $user->id,
            'device_id' => $conversation->device_id,
            'conversation_id' => $conversation->id,
            'request_type' => $requestType,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $inputTokens + $outputTokens,
            'response_time_ms' => $responseTime,
            'status' => $status,
            'error_message' => $errorMessage,
            'input_text' => $inputText,
            'response_text' => $responseText,
        ]);

        if ($status === 'success' && !$user->isUsingByokEngine()) {
            $usedModel = $user->aiSetting?->local_server_model ?: 'Nexa AI';
            $usageType = ($isVision || $requestType === 'vision') ? 'vision' : 'text';
            app(\App\Services\AiSubscriptionService::class)->recordUsage(
                $user,
                $usageType,
                $requestType,
                $usedModel,
                $inputTokens + $outputTokens
            );
        }

        return $log;
    }

    /**
     * Save conversation history for context memory
     */
    protected function saveConversationHistory(
        User $user,
        Conversation $conversation,
        string $userMessage,
        string $assistantResponse,
        int $tokens,
        AIUsageLog $usageLog
    ): void {
        // Save user message
        AIConversation::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'ai_usage_log_id' => null,
            'role' => 'user',
            'content' => $userMessage,
            'tokens' => 0,
        ]);

        // Save assistant response
        AIConversation::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'ai_usage_log_id' => $usageLog->id,
            'role' => 'assistant',
            'content' => $assistantResponse,
            'tokens' => $tokens,
        ]);
    }

    /**
     * Get statistics for dashboard
     */
    public function getStatistics(User $user): array
    {
        $aiSetting = $user->aiSetting;

        if (!$aiSetting) {
            return [
                'is_enabled' => false,
                'today_replies' => 0,
                'monthly_replies' => 0,
                'daily_limit' => 0,
                'remaining_daily' => 0,
                'average_response_time' => 0,
            ];
        }

        $connection = $aiSetting->activeConnection;
        $providerKey = $connection ? $connection->provider : 'google';
        $rateLimit = \Illuminate\Support\Facades\Cache::get("user_ai_rate_limit:{$user->id}:{$providerKey}");

        if (!$rateLimit) {
            if ($connection) {
                $rateLimit = match ($connection->provider) {
                    'google' => [
                        'limit_requests' => '1,500 / day',
                        'remaining_requests' => '15 RPM limit',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => '1,000,000 / min',
                        'remaining_tokens' => 'Standard free tier',
                        'reset_tokens' => 'N/A',
                    ],
                    'openrouter' => [
                        'limit_requests' => 'Unlimited',
                        'remaining_requests' => 'Key budget dependent',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => 'Unlimited',
                        'remaining_tokens' => 'Key budget dependent',
                        'reset_tokens' => 'N/A',
                    ],
                    'openai' => [
                        'limit_requests' => '3,000 RPM',
                        'remaining_requests' => 'Tier dependent',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => '250,000 TPM',
                        'remaining_tokens' => 'Tier dependent',
                        'reset_tokens' => 'N/A',
                    ],
                    'anthropic' => [
                        'limit_requests' => '1,000 RPM',
                        'remaining_requests' => 'Tier dependent',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => '80,000 TPM',
                        'remaining_tokens' => 'Tier dependent',
                        'reset_tokens' => 'N/A',
                    ],
                    'deepseek' => [
                        'limit_requests' => 'Unlimited',
                        'remaining_requests' => 'Balance dependent',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => 'Unlimited',
                        'remaining_tokens' => 'Balance dependent',
                        'reset_tokens' => 'N/A',
                    ],
                    'grok' => [
                        'limit_requests' => '5,000 RPM',
                        'remaining_requests' => 'Tier dependent',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => '100,000 TPM',
                        'remaining_tokens' => 'Tier dependent',
                        'reset_tokens' => 'N/A',
                    ],
                    'groq' => [
                        'limit_requests' => '14,400 / day',
                        'remaining_requests' => 'Rate limited',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => '500,000 / day',
                        'remaining_tokens' => 'Rate limited',
                        'reset_tokens' => 'N/A',
                    ],
                    'ollama', 'openai_compatible' => [
                        'limit_requests' => 'Unlimited',
                        'remaining_requests' => 'Unlimited',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => 'Unlimited',
                        'remaining_tokens' => 'Unlimited',
                        'reset_tokens' => 'N/A',
                    ],
                    default => [
                        'limit_requests' => 'Unlimited',
                        'remaining_requests' => 'Unlimited',
                        'reset_requests' => 'N/A',
                        'limit_tokens' => 'Unlimited',
                        'remaining_tokens' => 'Unlimited',
                        'reset_tokens' => 'N/A',
                    ],
                };
            } else {
                // Default built-in Gemini provider fallback
                $rateLimit = [
                    'limit_requests' => '1,500 / day',
                    'remaining_requests' => '15 RPM limit',
                    'reset_requests' => 'N/A',
                    'limit_tokens' => '1,000,000 / min',
                    'remaining_tokens' => 'Standard free tier',
                    'reset_tokens' => 'N/A',
                ];
            }
        }

        $aiSubService = app(\App\Services\AiSubscriptionService::class);
        $aiSubStats = $aiSubService->getUsageStats($user);
        $isByok = $user->isUsingByokEngine();
        $quotaError = $isByok ? null : $aiSubService->isNexaAiQuotaExceeded($user);

        return [
            'is_enabled' => $aiSetting->is_enabled,
            'is_byok' => $isByok,
            'ai_plan_name' => $aiSubStats['plan']?->name,
            'today_replies' => $aiSetting->getTodayRequestCount(),
            'monthly_replies' => $aiSetting->getMonthlyReplyCount(),
            'daily_limit' => $isByok ? 999999 : $aiSetting->getDailyLimit(),
            'remaining_daily' => $aiSetting->getRemainingDailyRequests(),
            'average_response_time' => $aiSetting->getAverageResponseTime(),
            'tokens_used_today' => $aiSetting->getTodayTokenUsage(),
            'nexa_text_usage' => $aiSubStats['text_usage'] ?? 0,
            'nexa_text_limit' => $aiSubStats['text_limit'] ?? 0,
            'nexa_vision_usage' => $aiSubStats['vision_usage'] ?? 0,
            'nexa_vision_limit' => $aiSubStats['vision_limit'] ?? 0,
            'nexa_token_usage' => $aiSubStats['token_usage'] ?? 0,
            'nexa_token_limit' => $aiSubStats['token_limit'] ?? 0,
            'nexa_quota_exceeded' => $quotaError !== null,
            'nexa_quota_message' => $quotaError,
            'rate_limit' => $rateLimit,
        ];
    }

    /**
     * Helper to determine if an AI response is valid (has non‑empty content).
     */
    public static function isValidAIResponse(?array $response): bool
    {
        return !empty($response)
            && isset($response['content'])
            && is_string($response['content'])
            && trim($response['content']) !== ''
            && ($response['model'] ?? '') !== 'default_fallback';
    }

    /**
     * Update session state (current_city, place_of_pawn) based on conversation history and new message
     */
    public static function updateSessionState(Conversation $conversation, string $userMessage = ''): void
    {
        $contact = $conversation->contact;
        $messages = $conversation->messages()
            ->when($contact && $contact->reset_ai_at, function ($query) use ($contact) {
                return $query->where('created_at', '>', $contact->reset_ai_at);
            })
            ->orderBy('id', 'asc')
            ->get();
        
        $cities = ['jakarta', 'depok', 'bekasi', 'tangerang', 'pekalongan', 'pemalang', 'batang'];
        $pawnShops = ['pegadaian', 'pgi'];

        $currentCity = null;
        $placeOfPawn = null;

        foreach ($messages as $message) {
            /** @var \App\Models\Message $message */
            if ($message->isOutbound()) {
                continue; // Only extract from user messages
            }
            $text = strtolower($message->message_text ?? '');

            // 1. Extract city
            foreach ($cities as $city) {
                if (preg_match('/\b' . preg_quote($city, '/') . '\b/i', $text)) {
                    $currentCity = ucfirst($city);
                }
            }

            // 2. Extract pawn shop
            foreach ($pawnShops as $shop) {
                if (preg_match('/\b' . preg_quote($shop, '/') . '\b/i', $text)) {
                    $placeOfPawn = strtoupper($shop); // PEGADAIAN or PGI
                }
            }
            
            // Also support variations like "tempat lain", "lainnya", "lain"
            if (str_contains($text, 'tempat lain') || str_contains($text, 'lainnya') || str_contains($text, 'lain')) {
                $placeOfPawn = 'Tempat Lain';
            }
        }

        // Also check the current user message (if not already saved/included in $messages)
        $text = strtolower($userMessage);
        foreach ($cities as $city) {
            if (preg_match('/\b' . preg_quote($city, '/') . '\b/i', $text)) {
                $currentCity = ucfirst($city);
            }
        }
        foreach ($pawnShops as $shop) {
            if (preg_match('/\b' . preg_quote($shop, '/') . '\b/i', $text)) {
                $placeOfPawn = strtoupper($shop);
            }
        }
        if (str_contains($text, 'tempat lain') || str_contains($text, 'lainnya') || str_contains($text, 'lain')) {
            $placeOfPawn = 'Tempat Lain';
        }

        // Update if changed and not null
        $updates = [];
        if ($currentCity !== null && $currentCity !== $conversation->current_city) {
            $updates['current_city'] = $currentCity;
        }
        if ($placeOfPawn !== null && $placeOfPawn !== $conversation->place_of_pawn) {
            $updates['place_of_pawn'] = $placeOfPawn;
        }

        if (!empty($updates)) {
            $conversation->update($updates);
            $conversation->refresh();
        }
    }

    /**
     * Generate 3 reply suggestions for a conversation
     */
    public function generateSuggestions(User $user, Conversation $conversation): array
    {
        // Get AI settings
        $aiSetting = $user->aiSetting;
        if (!$aiSetting || !$aiSetting->is_suggestions_enabled) {
            return [];
        }
        
        $connection = $aiSetting->activeConnection;
        
        // Build the system prompt specifically for suggestions
        $systemPrompt = "Anda adalah asisten AI yang membantu Agen Customer Service (CS).
Tugas Anda adalah membaca riwayat percakapan WhatsApp di bawah ini, lalu buatlah TIGA (3) rekomendasi draf balasan pesan yang sangat relevan, ramah, profesional, singkat (maksimal 1-2 kalimat), dan langsung siap dikirim oleh agen CS.

Ketentuan:
1. Rekomendasi 1: Balasan standar/formal yang sopan untuk menjawab pesan pelanggan secara langsung.
2. Rekomendasi 2: Balasan alternatif yang lebih kasual, ramah, atau menawarkan bantuan lebih lanjut.
3. Rekomendasi 3: Balasan cepat berupa tindak lanjut (misalnya meminta detail tambahan, konfirmasi, atau mengakhiri obrolan dengan sopan jika selesai).

Format output MUST be a valid JSON array of strings like this:
[\"Rekomendasi Balasan 1\", \"Rekomendasi Balasan 2\", \"Rekomendasi Balasan 3\"]

Jangan sertakan markdown formatting seperti ```json atau ``` di awal dan akhir output. Cukup kirimkan string JSON murni. Jangan menambahkan teks penjelasan, analisis, atau kata pengantar apapun.";

        // Incorporate business context (Knowledge Base) if enabled
        if ($user->canAccessKnowledgeBase() && ($aiSetting->knowledge_source ?? 'use_knowledge') === 'use_knowledge') {
            $knowledgeBase = $user->knowledgeBases()->first();
            if ($knowledgeBase) {
                // Get last message to search knowledge
                $lastMsg = $conversation->messages()->where('direction', 'inbound')->orderBy('id', 'desc')->first();
                $lastMsgText = $lastMsg ? $lastMsg->message_text : '';
                if ($lastMsgText) {
                    $searchEngine = app(\App\Services\Knowledge\KnowledgeSearchEngine::class);
                    $searchResults = $searchEngine->search($lastMsgText, $knowledgeBase->id, 3);
                    $relevantChunks = $searchResults['combined'] ?? [];
                    if (!empty($relevantChunks)) {
                        $knowledgeContext = "\n\n--- Referensi Informasi Bisnis ---\n";
                        foreach ($relevantChunks as $idx => $chunk) {
                            $knowledgeContext .= "[" . ($idx + 1) . "] " . $chunk['content'] . "\n";
                        }
                        $knowledgeContext .= "--- Akhir Referensi ---\n";
                        $systemPrompt .= $knowledgeContext;
                    }
                }
            }
        }

        // Get recent conversation history (max 8 messages for context)
        $promptData = PromptBuilder::buildPrompt(
            $systemPrompt,
            $conversation,
            8,
            5000
        );

        $responseContent = null;

        // Try primary AI connection
        if ($connection) {
            try {
                $driver = BYOKProviderManager::makeDriver($connection);
                $res = $driver->generateResponse(
                    $promptData['system_prompt'],
                    $promptData['message_history'],
                    "Buatkan 3 rekomendasi draf balasan untuk pesan terakhir di atas dalam format array JSON.",
                    $aiSetting->temperature,
                    500
                );
                if (self::isValidAIResponse($res)) {
                    $responseContent = $res['content'];
                }
            } catch (\Exception $e) {
                Log::warning('AIResponseService: suggestion generation via connection failed', ['error' => $e->getMessage()]);
            }
        }

        // Try fallback if connection failed or not configured
        if (!$responseContent) {
            try {
                if ($this->fallbackProvider->isAvailable()) {
                    $res = $this->fallbackProvider->generateResponse(
                        $promptData['system_prompt'],
                        $promptData['message_history'],
                        "Buatkan 3 rekomendasi draf balasan untuk pesan terakhir di atas dalam format array JSON.",
                        $aiSetting->temperature,
                        500
                    );
                    if (self::isValidAIResponse($res)) {
                        $responseContent = $res['content'];
                    }
                }
            } catch (\Exception $fallbackEx) {
                Log::error('AIResponseService: suggestion generation via platform fallback failed', ['error' => $fallbackEx->getMessage()]);
            }
        }

        if ($responseContent) {
            // Clean up the JSON content from markdown block indicators
            $cleaned = trim($responseContent);
            if (str_starts_with($cleaned, '```')) {
                $lines = explode("\n", $cleaned);
                if (str_starts_with($lines[0], '```')) {
                    array_shift($lines);
                }
                if (str_ends_with(end($lines), '```')) {
                    array_pop($lines);
                }
                $cleaned = trim(implode("\n", $lines));
            }
            $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
            $cleaned = preg_replace('/\s*```$/', '', $cleaned);
            $cleaned = trim($cleaned);

            $arr = json_decode($cleaned, true);
            if (is_array($arr)) {
                return array_slice($arr, 0, 3);
            }
        }

        // Fallback default suggestions if AI is rate-limited, quota exhausted or offline
        return [
            "Halo, ada yang bisa kami bantu?",
            "Baik, mohon tunggu sebentar ya kak.",
            "Terima kasih, informasi ini akan segera kami proses."
        ];
    }
}
