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
        $subscription = $user->activeSubscription();
        $packageSlug = $subscription?->package?->slug ?? 'default';
        
        // Base system prompt from AI settings
        $basePrompt = $aiSetting->system_prompt ?? "Anda adalah asisten virtual WA Customer Service.";

        // Data AI / Knowledge Base Context (only if allowed by package tier)
        $knowledgeContext = "";
        if ($user->canAccessKnowledgeBase() && ($aiSetting->knowledge_source ?? 'use_knowledge') === 'use_knowledge') {
            $knowledgeBase = $user->knowledgeBases()->first();
            if ($knowledgeBase) {
                try {
                    $searchEngine = app(KnowledgeSearchEngine::class);
                    // Search knowledge based on campaign instructions
                    $maxChunks = ($connection && $connection->provider === 'groq') ? 2 : 5;
                    $searchResults = $searchEngine->search($campaign->ai_instruction, $knowledgeBase->id, $maxChunks);
                    $combinedResults = $searchResults['combined'] ?? [];
                    if (!empty($combinedResults)) {
                        $knowledgeContext = "Informasi Tambahan Bisnis (Data AI):\n";
                        foreach ($combinedResults as $idx => $chunk) {
                            $knowledgeContext .= "[" . ($idx + 1) . "] Content: " . $chunk['content'] . "\n";
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('FollowUpEngine Knowledge Search failed: ' . $e->getMessage());
                }
            }
        }

        // Customer Info
        $customerName = $contact->name ?? 'Pelanggan';
        $customerPhone = $contact->phone_number;

        // Build prompt system instructions
        $systemPrompt = "Nama Bot Anda: {$botName}\n\n";
        $systemPrompt .= "Instruksi Sistem Umum Anda:\n{$basePrompt}\n\n";
        
        if (!empty($knowledgeContext)) {
            $systemPrompt .= "{$knowledgeContext}\n\n";
        }

        $systemPrompt .= "--- INSTRUKSI DETAIL FOLLOW UP ---\n";
        $systemPrompt .= "Tujuan Campaign Follow Up: {$campaign->ai_instruction}\n";
        $systemPrompt .= "Ini adalah pesan follow-up ke-{$followUpCount} dari maksimal {$campaign->max_follow_up}.\n";

        // Adaptive AI (Smart Follow Up) context
        $adaptiveEnabled = config("package_features.{$packageSlug}.follow_up_adaptive_ai", false);
        if ($campaign->adaptive_ai && $adaptiveEnabled) {
            $systemPrompt .= "\nCRITICAL DIRECTIVE (AI Follow Up Adaptif):\n";
            $systemPrompt .= "Anda HARUS membaca dan menganalisis riwayat percakapan terakhir dengan pelanggan ini. Sesuaikan pesan follow up agar sangat relevan dengan konteks obrolan terakhir mereka.\n";
            $systemPrompt .= "- Jika pelanggan bertanya tentang harga/diskon, fokuskan follow up pada penawaran, harga, atau promo khusus penjualan.\n";
            $systemPrompt .= "- Jika pelanggan bertanya tentang PPDB/pendaftaran, fokuskan follow up pada informasi pendaftaran, berkas, atau bantuan pengisian formulir.\n";
            $systemPrompt .= "- Jika pelanggan menanyakan produk spesifik, sebutkan produk tersebut dan berikan info relevan atau tawarkan bantuan tambahan terkait produk tersebut.\n";
            $systemPrompt .= "Buat pesan yang mengalir natural seolah-olah Anda mengingat obrolan terakhir mereka.\n\n";
        }
        
        if (!empty($previousMessages)) {
            $systemPrompt .= "Pesan follow-up yang sudah Anda kirim sebelumnya (JANGAN diulangi/buat variasi baru):\n";
            foreach ($previousMessages as $idx => $prevMsg) {
                $systemPrompt .= "- Follow up #" . ($idx + 1) . ": {$prevMsg}\n";
            }
            $systemPrompt .= "\n";
        }

        $systemPrompt .= "--- DATA PELANGGAN ---\n";
        $systemPrompt .= "Nama Pelanggan: {$customerName}\n";
        $systemPrompt .= "Nomor WA Pelanggan: {$customerPhone}\n\n";

        $systemPrompt .= "--- PETUNJUK FORMAT OUTPUT ---\n";
        $systemPrompt .= "1. Tulis pesan follow up yang natural, personal, dan persuasif sesuai tujuan campaign.\n";
        $systemPrompt .= "2. Jangan terlalu memaksa (soft-selling).\n";
        $systemPrompt .= "3. Gunakan sapaan yang sopan (Kak/Bapak/Ibu/sesuai konteks).\n";
        $systemPrompt .= "4. JANGAN menyertakan label seperti 'Follow up #', 'Bot:', atau teks pembuka seperti 'Ini pesan follow up:'.\n";
        $systemPrompt .= "5. Tulis HANYA isi pesan WhatsApp yang siap dikirim langsung.\n";

        // Enforce plan limits on prompt instruction
        if ($packageSlug === 'basic') {
            $systemPrompt .= "6. Batasan Penting: Tulis pesan yang sangat singkat dan padat (maksimal 300 karakter).\n";
        }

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

        // Get conversation history (last 10 messages, respecting reset_ai_at)
        $messages = Message::where('contact_id', $contact->id)
            ->when($contact->reset_ai_at, function ($query) use ($contact) {
                return $query->where('created_at', '>', $contact->reset_ai_at);
            })
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $messageHistory = [];
        $totalLength = 0;
        $maxLengthLimit = ($connection && $connection->provider === 'groq') ? 2000 : 5000;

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
                    'content' => $content,
                ];
            }
        }
        $messageHistory = array_reverse($messageHistory);

        // Run LLM call
        $userMessage = "Buat pesan follow-up ke-{$followUpCount} yang ramah dan persuasif sesuai instruksi.";

        try {
            $connection = $aiSetting ? $aiSetting->activeConnection : null;
            $connectionFailure = false;
            $response = null;

            // Local AI server has no cloud rate limits — never apply circuit breaker to it.
            $isLocalAIEngine = in_array(($aiSetting?->ai_engine ?? 'byok'), ['nexabot_ai_server', 'ai_nexa', 'ai_server_saya', 'ai_9router'], true);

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
                            300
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
                $sub = $user->activeSubscription();
                $pkg = $sub?->package?->slug ?? 'basic';
                if ($aiSetting && $aiSetting->fallback_provider && in_array($pkg, ['pro', 'pro-ai', 'business', 'business-ai', 'smart-admission'])) {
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
                                300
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
                        300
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
                        'error'   => $geminiEx->getMessage(),
                    ]);
                    return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
                }
            }

            $cleaned = trim(\App\Services\AI\AIResponseService::cleanResponseContent($response['content'] ?? ''));
            if ($cleaned === '') {
                Log::warning('FollowUpEngine: empty content after cleaning, using static fallback', ['user_id' => $user->id]);
                return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
            }
            return $cleaned;
        } catch (\Exception $e) {
            Log::error('FollowUpEngine generation failed: ' . $e->getMessage());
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
        $basePrompt = $aiSetting->system_prompt ?? "Anda adalah asisten virtual WA Customer Service.";

        $systemPrompt = "Nama Bot Anda: {$botName}\n\n";
        $systemPrompt .= "Instruksi Sistem Umum Anda:\n{$basePrompt}\n\n";
        $systemPrompt .= "--- INSTRUKSI DETAIL FOLLOW UP ---\n";
        $systemPrompt .= "Tujuan Campaign Follow Up: {$instruction}\n";
        $systemPrompt .= "Ini adalah SIMULASI preview follow-up ke-1.\n\n";
        $systemPrompt .= "--- DATA PELANGGAN ---\n";
        $systemPrompt .= "Nama Pelanggan: Budi Santoso\n";
        $systemPrompt .= "Nomor WA Pelanggan: 6281234567890\n\n";
        $systemPrompt .= "--- PETUNJUK FORMAT OUTPUT ---\n";
        $systemPrompt .= "1. Tulis pesan follow up yang natural, personal, dan persuasif sesuai tujuan campaign.\n";
        $systemPrompt .= "2. Jangan terlalu memaksa (soft-selling).\n";
        $systemPrompt .= "3. JANGAN menyertakan label seperti 'Follow up #', 'Bot:', atau teks pembuka.\n";
        $systemPrompt .= "4. Tulis HANYA isi pesan WhatsApp.\n";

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
                $sub = $user->activeSubscription();
                $pkg = $sub?->package?->slug ?? 'basic';
                if ($aiSetting && $aiSetting->fallback_provider && in_array($pkg, ['pro', 'pro-ai', 'business', 'business-ai', 'smart-admission'])) {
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

            $cleaned = trim(\App\Services\AI\AIResponseService::cleanResponseContent($response['content'] ?? ''));
            if ($cleaned === '') {
                return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
            }
            return $cleaned;
        } catch (\Exception $e) {
            return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
        }
    }
}
