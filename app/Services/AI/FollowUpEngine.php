<?php

namespace App\Services\AI;

use App\Models\User;
use App\Models\Contact;
use App\Models\FollowUpCampaign;
use App\Models\Message;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Services\Knowledge\KnowledgeSearchEngine;
use Illuminate\Support\Facades\Log;

class FollowUpEngine
{
    protected GeminiProvider $defaultProvider;

    public function __construct()
    {
        $this->defaultProvider = GeminiProvider::forPlatformFallback();
    }

    /**
     * Generate the follow-up message text
     */
    public function generateFollowUpMessage(
        User $user,
        Contact $contact,
        FollowUpCampaign $campaign,
        int $followUpCount,
        array $previousMessages = []
    ): string {
        $aiSetting = $user->aiSetting;
        $connection = $aiSetting ? $aiSetting->activeConnection : null;
        $botName = $aiSetting->bot_name ?? 'NexaBot AI';
        $entitlements = app(\App\Services\EntitlementService::class);
        $subscription = $user->activeSubscription();
        $packageSlug = $subscription?->package?->slug ?? 'default';
        
        // Base system prompt from AI settings (trimmed for follow-up token efficiency)
        $rawBasePrompt = $aiSetting->system_prompt ?? "Anda adalah asisten virtual WA Customer Service.";
        $basePrompt = mb_strlen($rawBasePrompt) > 600
            ? mb_substr($rawBasePrompt, 0, 600) . '...'
            : $rawBasePrompt;

        // Data AI / Knowledge Base Context (only if allowed by package tier)
        $knowledgeContext = "";
        if ($user->canAccessKnowledgeBase() && ($aiSetting->knowledge_source ?? 'use_knowledge') === 'use_knowledge') {
            $knowledgeBase = $user->knowledgeBases()->first();
            if ($knowledgeBase) {
                try {
                    $searchEngine = app(KnowledgeSearchEngine::class);
                    // Keep knowledge context compact (max 2 chunks) to save tokens
                    $searchResults = $searchEngine->search($campaign->ai_instruction, $knowledgeBase->id, 2);
                    $combinedResults = $searchResults['combined'] ?? [];
                    if (!empty($combinedResults)) {
                        $knowledgeContext = "Info Bisnis:\n";
                        foreach (array_slice($combinedResults, 0, 2) as $idx => $chunk) {
                            $snippet = mb_substr(trim((string) $chunk['content']), 0, 250);
                            $knowledgeContext .= "- " . $snippet . "\n";
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('FollowUpEngine Knowledge Search failed: ' . $e->getMessage());
                }
            }
        }

        // Customer Info
        $customerName = $contact->name ?? 'Pelanggan';

        // Build compact prompt system instructions
        $systemPrompt = "Peran: {$botName}. {$basePrompt}\n\n";
        if (!empty($knowledgeContext)) {
            $systemPrompt .= "{$knowledgeContext}\n";
        }

        $systemPrompt .= "Tugas Follow-Up (#{$followUpCount}/{$campaign->max_follow_up}): {$campaign->ai_instruction}\n";
        $systemPrompt .= "Nama Pelanggan: {$customerName}\n";

        // Adaptive AI (Smart Follow Up) context
        $adaptiveEnabled = $entitlements->can($user, 'followup_adaptive_ai');
        if ($campaign->adaptive_ai && $adaptiveEnabled) {
            $systemPrompt .= "Konteks Adaptif: Kaitkan singkat dengan topik/kebutuhan terakhir pelanggan di riwayat chat.\n";
        }

        if (!empty($previousMessages)) {
            $systemPrompt .= "Sudah pernah dikirim (jangan ulangi):\n";
            foreach (array_slice($previousMessages, -2) as $prevMsg) {
                $systemPrompt .= "- " . mb_substr(trim((string) $prevMsg), 0, 140) . "\n";
            }
        }

        $systemPrompt .= "\nATURAN FORMAT WA (WAJIB):\n";
        $systemPrompt .= "1. Sangat singkat, ramah, natural seperti chat manusia (maksimal 2-3 kalimat pendek, ±150-280 karakter).\n";
        $systemPrompt .= "2. Langsung ke inti tanpa basa-basi panjang. Maksimal 1 emoji.\n";
        $systemPrompt .= "3. DILARANG pakai heading (#), bullet list, label 'Follow up:', atau tanda kutip pembungkus.\n";
        $systemPrompt .= "4. Gunakan maksimal 2 paragraf pendek yang rapi (pisahkan dengan 1 baris kosong bila perlu).";

        // Language consistency
        if ($aiSetting->language && $aiSetting->language !== 'custom') {
            $langName = match ($aiSetting->language) {
                'indonesian' => 'Indonesian',
                'english' => 'English',
                'malay' => 'Malay',
                default => null
            };
            if ($langName) {
                $systemPrompt .= "\nCRITICAL DIRECTIVE: You MUST write the response in {$langName}. Do not use any other language under any circumstances.";
            }
        }

        // Get compact conversation history (last 5 messages, max 1500 chars to save tokens)
        $messages = Message::where('contact_id', $contact->id)
            ->when($contact->reset_ai_at, function ($query) use ($contact) {
                return $query->where('created_at', '>', $contact->reset_ai_at);
            })
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $messageHistory = [];
        $totalLength = 0;
        $maxLengthLimit = 1500;

        foreach ($messages as $msg) {
            $content = $msg->message_text;
            if ($content !== null && trim($content) !== '') {
                $msgLen = strlen($content);
                if ($totalLength + $msgLen > $maxLengthLimit && !empty($messageHistory)) {
                    break;
                }
                $totalLength += $msgLen;
                $messageHistory[] = [
                    'role' => $msg->direction === 'inbound' ? 'user' : 'assistant',
                    'content' => mb_substr(trim($content), 0, 400),
                ];
            }
        }
        $messageHistory = array_reverse($messageHistory);

        // Run LLM call
        $userMessage = "Tulis 1 pesan follow-up ke-{$followUpCount} yang singkat, rapi, dan siap kirim.";

        try {
            $connection = $aiSetting ? $aiSetting->activeConnection : null;
            $connectionFailure = false;
            $response = null;

            // Local AI server has no cloud rate limits — never apply circuit breaker to it.
            $isLocalAIEngine = in_array(($aiSetting?->ai_engine ?? 'byok'), ['nexabot_ai_server', 'ai_nexa', 'ai_server_saya', 'ai_9router'], true);

            if ($isLocalAIEngine) {
                $quotaError = app(\App\Services\AiSubscriptionService::class)->isNexaAiQuotaExceeded($user);
                if ($quotaError) {
                    Log::warning('FollowUpEngine: Nexa AI quota exceeded', [
                        'user_id' => $user->id,
                        'campaign_id' => $campaign->id,
                        'error' => $quotaError,
                    ]);
                    return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
                }
            }

            if ($connection) {
                $cbKey = "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}";
                $cbActive = !$isLocalAIEngine && \Illuminate\Support\Facades\Cache::has($cbKey);

                if ($cbActive) {
                    $connectionFailure = true;
                    Log::warning("FollowUpEngine: Skipping primary provider {$connection->provider} due to active 5-minute circuit breaker.", [
                        'user_id' => $user->id
                    ]);
                } else {
                    try {
                        $driver = BYOKProviderManager::makeDriver($connection);
                        $res = $driver->generateResponse(
                            $systemPrompt,
                            $messageHistory,
                            $userMessage,
                            $aiSetting->temperature ?? 0.7,
                            160
                        );

                        if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                            $response = $res;
                        } else {
                            $connectionFailure = true;
                            Log::warning('FollowUpEngine: active connection response invalid (empty or default fallback).');
                        }
                    } catch (\Exception $e) {
                        $connectionFailure = true;
                        Log::warning('FollowUpEngine: active connection failed, trying custom fallback...', [
                            'user_id' => $user->id,
                            'provider' => $connection->provider,
                            'error' => $e->getMessage(),
                        ]);

                        // Only trip CB for cloud providers, never for local AI.
                        $errorMessage = $e->getMessage();
                        $isRateLimit = !$isLocalAIEngine && (
                            str_contains(strtolower($errorMessage), 'rate limit') ||
                            str_contains(strtolower($errorMessage), 'ratelimit') ||
                            str_contains(strtolower($errorMessage), 'quota') ||
                            str_contains(strtolower($errorMessage), '429') ||
                            str_contains(strtolower($errorMessage), 'too many requests')
                        );

                        if ($isRateLimit) {
                            \Illuminate\Support\Facades\Cache::put(
                                "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}",
                                true,
                                now()->addMinutes(5)
                            );
                        }
                    }
                }
            }

            // Custom Premium AI Fallback
            if (!$response || $connectionFailure) {
                if ($aiSetting && $aiSetting->fallback_provider && app(\App\Services\EntitlementService::class)->can($user, 'custom_fallback_ai')) {
                    $fallbackCbKey = "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}";
                    if (\Illuminate\Support\Facades\Cache::has($fallbackCbKey)) {
                        Log::warning("FollowUpEngine: Skipping custom fallback provider {$aiSetting->fallback_provider} due to active 5-minute circuit breaker.", [
                            'user_id' => $user->id
                        ]);
                    } else {
                        try {
                            Log::info('FollowUpEngine: Using custom AI Fallback', [
                                'user_id' => $user->id,
                                'fallback_provider' => $aiSetting->fallback_provider,
                                'fallback_model' => $aiSetting->fallback_model,
                            ]);

                            $fallbackConnection = new \App\Models\UserAIConnection();
                            $fallbackConnection->provider = $aiSetting->fallback_provider;
                            $fallbackConnection->api_key = $aiSetting->fallback_api_key;
                            $fallbackConnection->selected_model = $aiSetting->fallback_model;
                            $fallbackConnection->custom_url = $aiSetting->fallback_base_url;

                            $fallbackDriver = BYOKProviderManager::makeDriver($fallbackConnection);
                            $res = $fallbackDriver->generateResponse(
                                $systemPrompt,
                                $messageHistory,
                                $userMessage,
                                $aiSetting->temperature ?? 0.7,
                                160
                            );

                            if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                                $response = $res;
                                $connectionFailure = false;
                            } else {
                                Log::warning('FollowUpEngine: Custom AI Fallback response invalid (empty or default fallback).');
                            }
                        } catch (\Exception $fallbackEx) {
                            Log::error('FollowUpEngine: Custom AI Fallback failed', [
                                'user_id' => $user->id,
                                'error' => $fallbackEx->getMessage(),
                            ]);

                            $errorMessage = $fallbackEx->getMessage();
                            $isRateLimit = str_contains(strtolower($errorMessage), 'rate limit') ||
                                str_contains(strtolower($errorMessage), 'ratelimit') ||
                                str_contains(strtolower($errorMessage), 'quota') ||
                                str_contains(strtolower($errorMessage), '429') ||
                                str_contains(strtolower($errorMessage), 'too many requests');

                            if ($isRateLimit) {
                                \Illuminate\Support\Facades\Cache::put(
                                    "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}",
                                    true,
                                    now()->addMinutes(5)
                                );
                            }
                        }
                    }
                }
            }

            // Platform Fallback
            if (!$response || $connectionFailure) {
                if (!$this->defaultProvider->isAvailable()) {
                    Log::warning('FollowUpEngine: Platform Gemini fallback skipped — all keys circuit-broken or unavailable', [
                        'user_id' => $user->id,
                        'campaign_id' => $campaign->id,
                        'contact_id' => $contact->id,
                        'reason' => 'platform_gemini_unavailable_static_fallback',
                    ]);
                    return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
                }

                Log::info('FollowUpEngine: Using platform Gemini fallback', [
                    'model' => $this->defaultProvider->getModel(),
                ]);
                try {
                    $res = $this->defaultProvider->generateResponse(
                        $systemPrompt,
                        $messageHistory,
                        $userMessage,
                        $aiSetting->temperature ?? 0.7,
                        160
                    );

                    if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                        $response = $res;
                        $connectionFailure = false;
                    } else {
                        Log::warning('FollowUpEngine: Platform Gemini fallback response invalid (empty or default fallback).');
                    }
                } catch (\Exception $geminiEx) {
                    Log::error('FollowUpEngine: Platform Gemini fallback threw exception', [
                        'user_id' => $user->id,
                        'campaign_id' => $campaign->id,
                        'contact_id' => $contact->id,
                        'reason' => 'platform_gemini_exception_static_fallback',
                        'error'   => $geminiEx->getMessage(),
                    ]);
                    return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
                }
            }

            if ($isLocalAIEngine && $response) {
                $totalTokens = (int) ($response['total_tokens'] ?? (($response['input_tokens'] ?? 0) + ($response['output_tokens'] ?? 0)));
                $usedModel = $aiSetting?->local_server_model ?: ($response['model'] ?? 'Nexa AI');

                \App\Models\AIUsageLog::create([
                    'user_id' => $user->id,
                    'device_id' => null,
                    'conversation_id' => isset($conversation) ? $conversation->id : null,
                    'request_type' => 'follow_up_ai',
                    'input_tokens' => (int) ($response['input_tokens'] ?? 0),
                    'output_tokens' => (int) ($response['output_tokens'] ?? 0),
                    'total_tokens' => $totalTokens,
                    'response_time_ms' => 0,
                    'status' => 'success',
                    'input_text' => mb_substr($userMessage, 0, 500),
                    'response_text' => mb_substr((string) ($response['content'] ?? ''), 0, 500),
                ]);

                app(\App\Services\AiSubscriptionService::class)->recordUsage(
                    $user,
                    'text',
                    'follow_up_ai',
                    $usedModel,
                    $totalTokens
                );
            }

            $cleaned = trim(\App\Services\AI\AIResponseService::cleanResponseContent($response['content'] ?? ''));
            $cleaned = preg_replace('/^#{1,6}\s*/m', '', $cleaned);
            $cleaned = preg_replace('/\n{3,}/', "\n\n", trim($cleaned, " \t\n\r\0\x0B\"'"));
            if ($cleaned === '') {
                Log::warning('FollowUpEngine: empty content after cleaning, using static fallback', [
                    'user_id' => $user->id,
                    'campaign_id' => $campaign->id,
                    'contact_id' => $contact->id,
                    'reason' => 'empty_ai_response_static_fallback',
                ]);
                return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
            }
            return $cleaned;
        } catch (\Exception $e) {
            Log::error('FollowUpEngine generation failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'campaign_id' => $campaign->id,
                'contact_id' => $contact->id,
                'reason' => 'generation_exception_static_fallback',
            ]);
            return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
        }
    }

    /**
     * Generate follow up preview message for simulator
     */
    public function generatePreviewMessage(User $user, string $instruction): string
    {
        $aiSetting = $user->aiSetting;
        $botName = $aiSetting->bot_name ?? 'NexaBot AI';
        $rawBasePrompt = $aiSetting->system_prompt ?? "Anda adalah asisten virtual WA Customer Service.";
        $basePrompt = mb_strlen($rawBasePrompt) > 400
            ? mb_substr($rawBasePrompt, 0, 400) . '...'
            : $rawBasePrompt;

        $systemPrompt = "Peran: {$botName}. {$basePrompt}\n\n";
        $systemPrompt .= "Tugas Simulasi Follow-Up #1: {$instruction}\n";
        $systemPrompt .= "Nama Pelanggan: Budi Santoso\n\n";
        $systemPrompt .= "ATURAN FORMAT WA (WAJIB):\n";
        $systemPrompt .= "1. Sangat singkat, ramah, natural seperti chat manusia (maksimal 2-3 kalimat pendek, ±150-280 karakter).\n";
        $systemPrompt .= "2. Langsung ke inti tanpa basa-basi panjang. Maksimal 1 emoji.\n";
        $systemPrompt .= "3. DILARANG pakai heading (#), bullet list, label 'Follow up:', atau tanda kutip pembungkus.";

        // Language consistency
        if ($aiSetting->language && $aiSetting->language !== 'custom') {
            $langName = match ($aiSetting->language) {
                'indonesian' => 'Indonesian',
                'english' => 'English',
                'malay' => 'Malay',
                default => null
            };
            if ($langName) {
                $systemPrompt .= "\nCRITICAL DIRECTIVE: You MUST write the response in {$langName}. Do not use any other language under any circumstances.";
            }
        }

        $messageHistory = [
            ['role' => 'user', 'content' => 'Halo, berapa harga Paket Pro nexabot?'],
            ['role' => 'assistant', 'content' => 'Halo Kak Budi! Paket Pro NexaBot seharga Rp99.000/bulan dengan fitur lengkap AI, WA Automation, dan Data AI.'],
            ['role' => 'user', 'content' => 'Apakah bisa dicoba gratis?'],
            ['role' => 'assistant', 'content' => 'Tentu bisa Kak! Silakan daftar akun dan aktifkan paket Basic gratis untuk mencoba fitur WA automation dasar.'],
        ];

        $userMessage = "Buat pesan follow-up pertama yang ramah dan persuasif sesuai instruksi.";

        try {
            $connection = $aiSetting ? $aiSetting->activeConnection : null;
            $connectionFailure = null;
            $response = null;

            // Local AI server has no cloud rate limits — never apply circuit breaker to it.
            $isLocalAIEngine = in_array(($aiSetting?->ai_engine ?? 'byok'), ['nexabot_ai_server', 'ai_nexa', 'ai_server_saya', 'ai_9router'], true);

            if ($isLocalAIEngine) {
                $quotaError = app(\App\Services\AiSubscriptionService::class)->isNexaAiQuotaExceeded($user);
                if ($quotaError) {
                    Log::warning('FollowUpEngine Preview: Nexa AI quota exceeded', [
                        'user_id' => $user->id,
                        'error' => $quotaError,
                    ]);
                    return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
                }
            }

            if ($connection) {
                $cbKey = "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}";
                $cbActive = !$isLocalAIEngine && \Illuminate\Support\Facades\Cache::has($cbKey);

                if ($cbActive) {
                    $connectionFailure = new \Exception("Circuit breaker active");
                    Log::warning("FollowUpEngine Preview: Skipping primary provider {$connection->provider} due to active 5-minute circuit breaker.", [
                        'user_id' => $user->id
                    ]);
                } else {
                    try {
                        $driver = BYOKProviderManager::makeDriver($connection);
                        $res = $driver->generateResponse($systemPrompt, $messageHistory, $userMessage, $aiSetting->temperature ?? 0.7, 300);
                        if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                            $response = $res;
                        } else {
                            $connectionFailure = new \Exception("Invalid response");
                        }
                    } catch (\Exception $e) {
                        $connectionFailure = $e;

                        // Only trip CB for cloud providers, never for local AI.
                        $errorMessage = $e->getMessage();
                        $isRateLimit = !$isLocalAIEngine && (
                            str_contains(strtolower($errorMessage), 'rate limit') ||
                            str_contains(strtolower($errorMessage), 'ratelimit') ||
                            str_contains(strtolower($errorMessage), 'quota') ||
                            str_contains(strtolower($errorMessage), '429') ||
                            str_contains(strtolower($errorMessage), 'too many requests')
                        );

                        if ($isRateLimit) {
                            \Illuminate\Support\Facades\Cache::put(
                                "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}",
                                true,
                                now()->addMinutes(5)
                            );
                        }
                    }
                }
            }

            // Custom Premium AI Fallback
            if (!$response || $connectionFailure) {
                if ($aiSetting && $aiSetting->fallback_provider && app(\App\Services\EntitlementService::class)->can($user, 'custom_fallback_ai')) {
                    $fallbackCbKey = "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}";
                    if (\Illuminate\Support\Facades\Cache::has($fallbackCbKey)) {
                        Log::warning("FollowUpEngine Preview: Skipping custom fallback provider {$aiSetting->fallback_provider} due to active 5-minute circuit breaker.", [
                            'user_id' => $user->id
                        ]);
                    } else {
                        try {
                            Log::info('FollowUpEngine Preview: Using custom AI Fallback', [
                                'user_id' => $user->id,
                                'fallback_provider' => $aiSetting->fallback_provider,
                                'fallback_model' => $aiSetting->fallback_model,
                            ]);

                            $fallbackConnection = new \App\Models\UserAIConnection();
                            $fallbackConnection->provider = $aiSetting->fallback_provider;
                            $fallbackConnection->api_key = $aiSetting->fallback_api_key;
                            $fallbackConnection->selected_model = $aiSetting->fallback_model;
                            $fallbackConnection->custom_url = $aiSetting->fallback_base_url;

                            $fallbackDriver = BYOKProviderManager::makeDriver($fallbackConnection);
                            $res = $fallbackDriver->generateResponse($systemPrompt, $messageHistory, $userMessage, $aiSetting->temperature ?? 0.7, 300);
                            if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                                $response = $res;
                                $connectionFailure = null;
                            }
                        } catch (\Exception $fallbackEx) {
                            Log::error('FollowUpEngine Preview: Custom AI Fallback failed', ['error' => $fallbackEx->getMessage()]);

                            $errorMessage = $fallbackEx->getMessage();
                            $isRateLimit = str_contains(strtolower($errorMessage), 'rate limit') ||
                                str_contains(strtolower($errorMessage), 'ratelimit') ||
                                str_contains(strtolower($errorMessage), 'quota') ||
                                str_contains(strtolower($errorMessage), '429') ||
                                str_contains(strtolower($errorMessage), 'too many requests');

                            if ($isRateLimit) {
                                \Illuminate\Support\Facades\Cache::put(
                                    "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}",
                                    true,
                                    now()->addMinutes(5)
                                );
                            }
                        }
                    }
                }
            }

            // Platform Fallback
            if (!$response || $connectionFailure) {
                if (!$this->defaultProvider->isAvailable()) {
                    Log::warning('FollowUpEngine Preview: Platform Gemini fallback skipped — all keys circuit-broken or unavailable', [
                        'user_id' => $user->id,
                    ]);
                    return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
                }

                try {
                    $res = $this->defaultProvider->generateResponse($systemPrompt, $messageHistory, $userMessage, $aiSetting->temperature ?? 0.7, 300);
                    if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                        $response = $res;
                        $connectionFailure = null;
                    }
                } catch (\Exception $geminiEx) {
                    Log::error('FollowUpEngine Preview: Platform Gemini fallback threw exception', ['error' => $geminiEx->getMessage()]);
                    return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
                }
            }

            if ($isLocalAIEngine && $response) {
                $totalTokens = (int) ($response['total_tokens'] ?? (($response['input_tokens'] ?? 0) + ($response['output_tokens'] ?? 0)));
                $usedModel = $aiSetting?->local_server_model ?: ($response['model'] ?? 'Nexa AI');

                \App\Models\AIUsageLog::create([
                    'user_id' => $user->id,
                    'device_id' => null,
                    'conversation_id' => isset($conversation) ? $conversation->id : null,
                    'request_type' => 'follow_up_ai',
                    'input_tokens' => (int) ($response['input_tokens'] ?? 0),
                    'output_tokens' => (int) ($response['output_tokens'] ?? 0),
                    'total_tokens' => $totalTokens,
                    'response_time_ms' => 0,
                    'status' => 'success',
                    'input_text' => mb_substr($userMessage, 0, 500),
                    'response_text' => mb_substr((string) ($response['content'] ?? ''), 0, 500),
                ]);

                app(\App\Services\AiSubscriptionService::class)->recordUsage(
                    $user,
                    'text',
                    'follow_up_ai',
                    $usedModel,
                    $totalTokens
                );
            }

            $cleaned = trim(\App\Services\AI\AIResponseService::cleanResponseContent($response['content'] ?? ''));
            $cleaned = preg_replace('/^#{1,6}\s*/m', '', $cleaned);
            $cleaned = preg_replace('/\n{3,}/', "\n\n", trim($cleaned, " \t\n\r\0\x0B\"'"));
            if ($cleaned === '') {
                return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
            }
            return $cleaned;
        } catch (\Exception $e) {
            return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
        }
    }
}
