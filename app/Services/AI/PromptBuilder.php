<?php

namespace App\Services\AI;

use App\Models\Conversation;
use App\Models\AIConversation;

class PromptBuilder
{
    /**
     * Build complete prompt with context
     */
    public static function buildPrompt(
        string $systemPrompt,
        Conversation $conversation,
        int $contextMessages = 10
    ): array {
        // Get last N messages from conversation for context
        $messageHistory = self::getConversationContext($conversation, $contextMessages);

        return [
            'system_prompt' => $systemPrompt,
            'message_history' => $messageHistory,
        ];
    }

    /**
     * Get conversation context (last N messages)
     */
    protected static function getConversationContext(
        Conversation $conversation,
        int $limit = 10
    ): array {
        $messages = [];

        // Get message history from the conversation
        $dbMessages = $conversation->messages()
            ->with('contact')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse();

        foreach ($dbMessages as $message) {
            $messages[] = [
                'role' => $message->isOutbound() ? 'assistant' : 'user',
                'content' => $message->body,
            ];
        }

        // Also include any stored AI conversation context
        $aiMessages = AIConversation::where('conversation_id', $conversation->id)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse();

        // Merge with message history, prioritizing recent messages
        $allMessages = [];
        foreach ($dbMessages as $msg) {
            $allMessages[] = [
                'role' => $msg->isOutbound() ? 'assistant' : 'user',
                'content' => $msg->body,
            ];
        }

        return $allMessages;
    }

    /**
     * Add context about the contact to the prompt
     */
    public static function addContactContext(
        string $systemPrompt,
        Conversation $conversation
    ): string {
        $contact = $conversation->contact;

        $contactInfo = "Customer Information:\n";
        $contactInfo .= "Name: " . ($contact->name ?? 'Unknown') . "\n";
        $contactInfo .= "Phone: " . $contact->phone_number . "\n";
        if ($contact->total_messages > 0) {
            $contactInfo .= "Previous Interactions: " . $contact->total_messages . " messages\n";
        }

        return $systemPrompt . "\n\n" . $contactInfo;
    }

    /**
     * Build fallback message when AI fails
     */
    public static function buildFallbackMessage(string $fallbackText, \Throwable $error = null): string
    {
        $message = $fallbackText;

        // Log error if provided
        if ($error) {
            \Log::warning('AI Generation Failed', [
                'error' => $error->getMessage(),
                'fallback_used' => $message,
            ]);
        }

        return $message;
    }

    /**
     * Validate prompt length
     */
    public static function validatePromptLength(string $prompt, int $maxLength = 2000): bool
    {
        return strlen($prompt) <= $maxLength;
    }

    /**
     * Truncate prompt if too long
     */
    public static function truncatePrompt(string $prompt, int $maxLength = 2000): string
    {
        if (strlen($prompt) <= $maxLength) {
            return $prompt;
        }

        return substr($prompt, 0, $maxLength - 3) . '...';
    }
}
