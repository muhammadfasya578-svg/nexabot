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
        string $requestType = 'auto_reply'
    ): array {
        $startTime = microtime(true);

        // Get AI settings
        $aiSetting = $user->aiSetting;
        if (!$aiSetting || !$aiSetting->is_enabled) {
            throw new \Exception('AI is not enabled for this user');
        }

        // Check daily limit
        if ($aiSetting->isDailyLimitReached()) {
            throw new \Exception('Daily AI limit reached. Limit: ' . $aiSetting->getDailyLimit());
        }

        try {
            $baseSystemPrompt = $aiSetting->system_prompt;

            // Sanitize the base system prompt to remove any conflicting language directives (like "always respond in user's language")
            $baseSystemPrompt = $this->sanitizeSystemPromptAndEnforceLanguage($baseSystemPrompt, $aiSetting->language);

            $isVisualPlaceholder = str_contains($userMessage, IncomingMessagePreprocessor::VISUAL_PLACEHOLDER);
            if ($isVisualPlaceholder) {
                $imageUrl = null;
            }

            // Search Knowledge Base if enabled, supported by subscription package, and not in 'ai_first' mode
            $hasKnowledge = false;
            $knowledgeContext = "";
            if (
                !$isVisualPlaceholder
                && $user->canAccessKnowledgeBase()
                && ($aiSetting->knowledge_source ?? 'use_knowledge') === 'use_knowledge'
                && ($aiSetting->priority_mode ?? 'balanced') !== 'ai_first'
            ) {
                $knowledgeBase = $user->knowledgeBases()->first();
                if ($knowledgeBase) {
                    $searchEngine = app(\App\Services\Knowledge\KnowledgeSearchEngine::class);
                    $searchResults = $searchEngine->search($userMessage, $knowledgeBase->id, 5);
                    $relevantChunks = $searchResults['combined'] ?? [];
                    if (!empty($relevantChunks)) {
                        $hasKnowledge = true;
                        $knowledgeContext = "Available Knowledge Base Information:\n";
                        foreach ($relevantChunks as $idx => $chunk) {
                            $knowledgeContext .= "[" . ($idx + 1) . "] Content: " . $chunk['content'] . " (Source: " . $chunk['source'] . ")\n";
                        }
                    }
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

                $priorityInstruction = match ($aiSetting->priority_mode ?? 'balanced') {
                    'knowledge_first' => "Gunakan informasi di bawah sebagai satu-satunya sumber jawaban. Jika informasi tidak ditemukan, balas dengan pesan: \"" . ($aiSetting->fallback_message ?? 'Maaf, saya tidak menemukan informasi tersebut.') . "\".",
                    'ai_first' => "Gunakan informasi di bawah untuk menjawab pertanyaan spesifik tentang bisnis. Untuk pertanyaan umum atau sapaan, jawab menggunakan pengetahuanmu sendiri.",
                    default => "Gunakan informasi di bawah sebagai referensi utama. Jika tidak ada di sana, jawab dengan sopan menggunakan pengetahuan umummu.",
                };

                if ($langName) {
                    $priorityInstruction .= " Selalu balas dalam bahasa {$langName}.";
                }

                // Structure: user persona FIRST, then KB data below — so the model knows its role before reading data
                $baseSystemPrompt = $baseSystemPrompt
                    . "\n\n--- Informasi Bisnis (Referensi) ---\n"
                    . $knowledgeContext
                    . "--- Akhir Informasi Bisnis ---\n\n"
                    . $priorityInstruction;
            }

            $shouldTreatAsVisualPlaceholder = $isVisualPlaceholder;

            // Build prompt with context
            $systemPrompt = PromptBuilder::addContactContext(
                $baseSystemPrompt,
                $conversation
            );
            if ($shouldTreatAsVisualPlaceholder) {
                $systemPrompt .= "\n\n[NOTIF] Customer baru saja mengirim foto/gambar. Ikuti instruksi respons foto/gambar di system prompt di atas. Jangan analisis, deskripsikan, atau ekstrak teks dari gambar.";
            } elseif ($imageUrl) {
                $systemPrompt .= "\n\n[IMAGE] Customer mengirim gambar. Analisis gambar tersebut dan berikan respons yang relevan.";
            }

            // Re-enforce language directive at the very end of the system prompt to override everything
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

            // Anti-reasoning directive: prevent the model from showing analysis/thinking steps in its reply.
            // Some models (reasoning models, or models confused by complex prompts) output internal
            // analysis before the actual answer. This stops that behavior.
            $systemPrompt .= "\n\n[OUTPUT RULE] Langsung balas pesan pengguna. Jangan tampilkan analisis, penalaran, atau proses berpikir internal. Jangan menulis bullet point tentang konteks, input, atau constraint sistem. Hanya tulis balasan akhir yang akan dibaca pelanggan.";

            // Validate prompt length
            if (!PromptBuilder::validatePromptLength($systemPrompt, 50000)) {
                $systemPrompt = PromptBuilder::truncatePrompt($systemPrompt, 50000);
            }

            Log::info('AIResponseService constructed system prompt:', [
                'system_prompt' => $systemPrompt,
                'length' => strlen($systemPrompt),
            ]);

            // Get conversation history
            $promptData = PromptBuilder::buildPrompt(
                $systemPrompt,
                $conversation,
                PromptBuilder::DEFAULT_CONTEXT_MESSAGE_LIMIT
            );

            // Generate response via active BYOK connection if available, otherwise default fallback
            $connection = $aiSetting->activeConnection;
            Log::info('AIResponseService generateResponse call details:', [
                'has_connection' => !empty($connection),
                'connection_provider' => $connection?->provider,
                'connection_model' => $connection?->model_name,
            ]);

            $usedFallbackProvider = false;
            $connectionFailure = null;

            if ($connection) {
                try {
                    $driver = BYOKProviderManager::makeDriver($connection);
                    $response = $driver->generateResponse(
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
                        'raw_content' => $response['content'] ?? null,
                        'raw_length' => isset($response['content']) ? strlen($response['content']) : 0,
                        'max_tokens_used' => $aiSetting->max_tokens ?: $aiSetting->getMaxResponseTokens()
                    ]);

                    if (isset($response['rate_limit']) && !empty($response['rate_limit'])) {
                        \Illuminate\Support\Facades\Cache::put(
                            "user_ai_rate_limit:{$user->id}:{$connection->provider}",
                            $response['rate_limit'],
                            now()->addHours(24)
                        );
                    }
                } catch (\Exception $e) {
                    $connectionFailure = $e;
                    Log::warning('AIResponseService: active connection failed, trying Gemini fallback', [
                        'user_id' => $user->id,
                        'provider' => $connection->provider,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (!isset($response) || $connectionFailure) {
                Log::info('AIResponseService: Using platform Gemini fallback', [
                    'model' => $this->fallbackProvider->getModel(),
                ]);
                if (!$this->fallbackProvider->isAvailable()) {
                    throw new \Exception('AI provider is currently unavailable');
                }

                $response = $this->fallbackProvider->generateResponse(
                    $promptData['system_prompt'],
                    $promptData['message_history'],
                    $userMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens(),
                    $imageUrl
                );
                $usedFallbackProvider = true;

                Log::info('AIResponseService: Platform Gemini fallback response raw:', [
                    'raw_content' => $response['content'] ?? null,
                    'raw_length' => isset($response['content']) ? strlen($response['content']) : 0,
                    'model' => $response['model'] ?? $this->fallbackProvider->getModel(),
                    'max_tokens_used' => $aiSetting->getMaxResponseTokens(),
                ]);
            }

            // Post-process: strip reasoning/thinking artifacts from the response
            $rawBeforeClean = $response['content'];
            $response['content'] = $this->cleanResponseContent($response['content']);

            Log::info('AIResponseService: Cleaned response:', [
                'clean_content' => $response['content'],
                'clean_length' => strlen($response['content']),
                'was_modified' => $rawBeforeClean !== $response['content']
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
                $requestType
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
                'response' => $aiSetting->fallback_message,
                'tokens_used' => 0,
                'response_time_ms' => $responseTime,
                'error' => $e->getMessage(),
            ];
        }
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

        $connection = $aiSetting->activeConnection;
        $connectionFailure = null;

        try {
            $startTime = microtime(true);

            $systemPrompt = $aiSetting->system_prompt;
            $systemPrompt = $this->sanitizeSystemPromptAndEnforceLanguage($systemPrompt, $aiSetting->language);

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

                    if (isset($response['rate_limit']) && !empty($response['rate_limit'])) {
                        \Illuminate\Support\Facades\Cache::put(
                            "user_ai_rate_limit:{$user->id}:{$connection->provider}",
                            $response['rate_limit'],
                            now()->addHours(24)
                        );
                    }
                } catch (\Exception $e) {
                    $connectionFailure = $e;
                    Log::warning('AIResponseService: test via active connection failed, trying platform fallback', [
                        'user_id' => $user->id,
                        'provider' => $connection->provider,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (!isset($response) || $connectionFailure) {
                if (!$this->fallbackProvider->isAvailable()) {
                    return [
                        'status' => 'error',
                        'message' => 'AI provider is currently unavailable',
                    ];
                }

                $response = $this->fallbackProvider->generateResponse(
                    $systemPrompt,
                    [],
                    $testMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens()
                );
                Log::info('AIResponseService: Test platform Gemini fallback response raw:', [
                    'raw_content' => $response['content'] ?? null,
                    'raw_length' => isset($response['content']) ? strlen($response['content']) : 0,
                    'model' => $response['model'] ?? $this->fallbackProvider->getModel(),
                    'max_tokens_used' => $aiSetting->getMaxResponseTokens(),
                ]);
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

            $rawBeforeClean = $response['content'];
            $cleanedContent = $this->cleanResponseContent($response['content']);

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

            return [
                'status' => 'error',
                'message' => $e->getMessage(),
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
     * Clean AI response content by stripping reasoning/thinking artifacts.
     *
     * Some AI models (DeepSeek R1, Gemini 2.5 thinking, etc.) output their
     * internal reasoning before the actual response. This method removes:
     *  - <think>...</think> blocks
     *  - Analysis-style preambles ("* User's input:", "* System Constraints:", etc.)
     *  - Any other meta-analysis that should not reach the end user.
     */
    protected function cleanResponseContent(string $content): string
    {
        if (empty($content)) {
            return $content;
        }

        // 1. Strip <think>...</think> blocks (DeepSeek R1, QwQ, etc.)
        $content = preg_replace('/<think>.*?<\/think>/si', '', $content);

        // 2. Strip ```think ... ``` blocks (alternative reasoning format)
        $content = preg_replace('/```think.*?```/si', '', $content);

        // 3. Strip analysis-preamble patterns:
        //    Some models output "* User's input: ...", "* Knowledge Base:", etc.
        //    before actually answering. We detect this by checking if the response
        //    starts with a block of bullet-point lines that describe the context
        //    rather than talking TO the user. We remove all leading bullet lines
        //    that describe "input", "context", "constraint", "system" etc.
        $lines = explode("\n", $content);
        $analysisKeywords = [
            "user's input",
            "user input",
            "knowledge base",
            "system constraint",
            "system instruction",
            "language directive",
            "context:",
            "previous interaction",
            "the user wrote",
            "looking at the",
            "input:",
            "constraint:",
        ];
        $inAnalysisBlock = true;
        $cleanedLines = [];
        foreach ($lines as $line) {
            if ($inAnalysisBlock) {
                $lower = strtolower(trim($line));
                $isAnalysis = false;
                // A bullet/numbered analysis line
                if (preg_match('/^[\*\-\d\.\s]{0,4}/', $lower)) {
                    foreach ($analysisKeywords as $kw) {
                        if (str_contains($lower, $kw)) {
                            $isAnalysis = true;
                            break;
                        }
                    }
                }
                // Empty lines inside the analysis block — skip them too
                if ($isAnalysis || (empty(trim($line)) && empty($cleanedLines))) {
                    continue;
                }
                $inAnalysisBlock = false;
            }
            $cleanedLines[] = $line;
        }
        $content = implode("\n", $cleanedLines);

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
        ?string $errorMessage = null
    ): AIUsageLog {
        return AIUsageLog::create([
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

        return [
            'is_enabled' => $aiSetting->is_enabled,
            'today_replies' => $aiSetting->getTodayRequestCount(),
            'monthly_replies' => $aiSetting->getMonthlyReplyCount(),
            'daily_limit' => $aiSetting->getDailyLimit(),
            'remaining_daily' => $aiSetting->getRemainingDailyRequests(),
            'average_response_time' => $aiSetting->getAverageResponseTime(),
            'tokens_used_today' => $aiSetting->getTodayTokenUsage(),
            'rate_limit' => $rateLimit,
        ];
    }
}
