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
            // Build prompt with context
            $systemPrompt = PromptBuilder::addContactContext(
                $aiSetting->system_prompt,
                $conversation
            );

            // Validate prompt length
            if (!PromptBuilder::validatePromptLength($systemPrompt, 2000)) {
                $systemPrompt = PromptBuilder::truncatePrompt($systemPrompt, 2000);
            }

            // Get conversation history
            $promptData = PromptBuilder::buildPrompt(
                $systemPrompt,
                $conversation,
                10 // last 10 messages for context
            );

            // Generate response via active BYOK connection if available, otherwise default fallback
            $connection = $aiSetting->activeConnection;
            if ($connection) {
                $driver = BYOKProviderManager::makeDriver($connection);
                $response = $driver->generateResponse(
                    $promptData['system_prompt'],
                    $promptData['message_history'],
                    $userMessage,
                    $aiSetting->temperature,
                    $aiSetting->max_tokens ?: $aiSetting->getMaxResponseTokens()
                );
            } else {
                $response = $this->provider->generateResponse(
                    $promptData['system_prompt'],
                    $promptData['message_history'],
                    $userMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens()
                );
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

            if ($connection) {
                $driver = BYOKProviderManager::makeDriver($connection);
                $response = $driver->generateResponse(
                    $aiSetting->system_prompt,
                    [], // no history for test
                    $testMessage,
                    $aiSetting->temperature,
                    $aiSetting->getMaxResponseTokens()
                );
            } else {
                // Check if default provider is available
                if (!$this->provider->isAvailable()) {
                    return [
                        'status' => 'error',
                        'message' => 'AI provider is currently unavailable',
                    ];
                }

                $response = $this->provider->generateResponse(
                    $aiSetting->system_prompt,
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

        return [
            'is_enabled' => $aiSetting->is_enabled,
            'today_replies' => $aiSetting->getTodayRequestCount(),
            'monthly_replies' => $aiSetting->getMonthlyReplyCount(),
            'daily_limit' => $aiSetting->getDailyLimit(),
            'remaining_daily' => $aiSetting->getRemainingDailyRequests(),
            'average_response_time' => $aiSetting->getAverageResponseTime(),
            'tokens_used_today' => $aiSetting->getTodayTokenUsage(),
        ];
    }
}
