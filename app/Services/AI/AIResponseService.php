<?php

namespace App\Services\AI;

use App\Models\AISetting;
use App\Models\AIConversation;
use App\Models\AIUsageLog;
use App\Models\Conversation;
use App\Models\User;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\BYOKProviderManager;
use Illuminate\Support\Facades\Log;

class AIResponseService
{
    protected GeminiProvider $provider;
    protected PromptBuilder $promptBuilder;

    public function __construct()
    {
        $this->provider = new GeminiProvider();
        $this->promptBuilder = new PromptBuilder();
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

            // Search Knowledge Base if enabled, supported by subscription package, and not in 'ai_first' mode
            $hasKnowledge = false;
            $knowledgeContext = "";
            if ($user->canAccessKnowledgeBase() && ($aiSetting->knowledge_source ?? 'use_knowledge') === 'use_knowledge' && ($aiSetting->priority_mode ?? 'balanced') !== 'ai_first') {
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
                    'knowledge_first' => "\n\nCRITICAL: You MUST answer the user's question using ONLY the provided Knowledge Base Context. If the answer cannot be found in the context, you MUST reply EXACTLY with the fallback message: \"" . ($aiSetting->fallback_message ?? 'Maaf, saya tidak menemukan informasi tersebut.') . "\". Do not make up any details or answer from your general knowledge.",
                    'ai_first' => "\n\nCRITICAL: You are an AI assistant with general knowledge. Use the provided Knowledge Base Context to answer any specific questions about our business, products, services, or policies. For any other general questions, greeting, or casual chat, you are free to answer using your general knowledge and system prompt instructions.",
                    default => "\n\nCRITICAL: Answer the user's question using the provided Knowledge Base Context. If the information is not in the context, you may use your general knowledge to answer or guide the customer politely, but always prioritize the Knowledge Base facts for business-related questions. Merge this information naturally with your persona and system prompt instructions."
                };
                
                if ($langName) {
                    $priorityInstruction .= " REMEMBER: Your final answer MUST be written strictly in {$langName} language.";
                }

                $baseSystemPrompt = "Knowledge Base Context:\n" . $knowledgeContext . "\n\n" . $baseSystemPrompt . $priorityInstruction;
            }

            // Build prompt with context
            $systemPrompt = PromptBuilder::addContactContext(
                $baseSystemPrompt,
                $conversation
            );

            // Re-enforce language directive at the very end of the system prompt to override everything
            if ($aiSetting->language && $aiSetting->language !== 'custom') {
                $langName = match ($aiSetting->language) {
                    'indonesian' => 'Indonesian',
                    'english' => 'English',
                    'malay' => 'Malay',
                    default => null
                };
                if ($langName) {
                    $systemPrompt .= "\n\nFINAL CRITICAL DIRECTIVE: You MUST write your response in {$langName}. Do not use any other language under any circumstances.";
                }
            }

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
                10 // last 10 messages for context
            );

            // Generate response via active BYOK connection if available, otherwise default fallback
            $connection = $aiSetting->activeConnection;
            Log::info('AIResponseService generateResponse call details:', [
                'has_connection' => !empty($connection),
                'connection_provider' => $connection?->provider,
                'connection_model' => $connection?->model_name,
            ]);

            if ($connection) {
                $driver = BYOKProviderManager::makeDriver($connection);
                $response = $driver->generateResponse(
                    $promptData['system_prompt'],
                    $promptData['message_history'],
                    $userMessage,
                    $aiSetting->temperature,
                    $aiSetting->max_tokens ?: $aiSetting->getMaxResponseTokens()
                );

                Log::info('AIResponseService: Connection response:', ['content_empty' => empty($response['content'])]);

                if (isset($response['rate_limit']) && !empty($response['rate_limit'])) {
                    \Illuminate\Support\Facades\Cache::put(
                        "user_ai_rate_limit:{$user->id}:{$connection->provider}",
                        $response['rate_limit'],
                        now()->addHours(24)
                    );
                }
            } else {
                Log::info('AIResponseService: Using default Gemini fallback');
                $response = $this->provider->generateResponse(
                    $promptData['system_prompt'],
                    $promptData['message_history'],
                    $userMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens()
                );
                Log::info('AIResponseService: Default Gemini fallback response:', ['content_empty' => empty($response['content'])]);
            }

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

        try {
            $startTime = microtime(true);

            $systemPrompt = $aiSetting->system_prompt;
            $systemPrompt = $this->sanitizeSystemPromptAndEnforceLanguage($systemPrompt, $aiSetting->language);

            if ($connection) {
                $driver = BYOKProviderManager::makeDriver($connection);
                $response = $driver->generateResponse(
                    $systemPrompt,
                    [], // no history for test
                    $testMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens()
                );

                if (isset($response['rate_limit']) && !empty($response['rate_limit'])) {
                    \Illuminate\Support\Facades\Cache::put(
                        "user_ai_rate_limit:{$user->id}:{$connection->provider}",
                        $response['rate_limit'],
                        now()->addHours(24)
                    );
                }
            } else {
                // Check if default provider is available
                if (!$this->provider->isAvailable()) {
                    return [
                        'status' => 'error',
                        'message' => 'AI provider is currently unavailable',
                    ];
                }

                $response = $this->provider->generateResponse(
                    $systemPrompt,
                    [], // no history for test
                    $testMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens()
                );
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

            return [
                'status' => 'success',
                'response' => $response['content'],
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

        // Append an absolute, overriding directive at the very end of the prompt
        $enforcement = "\n\n" . 
            "[CRITICAL LANGUAGE DIRECTIVE]\n" .
            "You MUST reply EXCLUSIVELY in the {$langName} language. " .
            "This is a strict system requirement. Even if the customer greets or writes to you in a different language, " .
            "or if the conversation history is in a different language, you MUST ignore their language and respond " .
            "ONLY in {$langName}. Do not write a single word in any language other than {$langName}.";

        return trim($systemPrompt) . $enforcement;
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
