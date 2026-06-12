<?php

namespace App\Services\AI;

use App\Models\Conversation;

class PromptBuilder
{
    public const DEFAULT_CONTEXT_MESSAGE_LIMIT = 50;

    /**
     * Build complete prompt with context
     */
    public static function buildPrompt(
        string $systemPrompt,
        Conversation $conversation,
        int $contextMessages = self::DEFAULT_CONTEXT_MESSAGE_LIMIT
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
        $contact = $conversation->contact;
        // Fetch in descending order (newest first) to prioritize recent messages
        $dbMessages = $conversation->messages()
            ->with('contact')
            ->when($contact && $contact->reset_ai_at, function ($query) use ($contact) {
                return $query->where('created_at', '>', $contact->reset_ai_at);
            })
            ->reorder('id', 'desc')
            ->limit($limit)
            ->get();

        $user = $contact?->user;
        $aiSetting = $user?->aiSetting;
        $fallbackMessage = $aiSetting?->fallback_message;

        $allMessages = [];
        $totalLength = 0;
        $maxLengthLimit = 5000; // Limit history context to 5000 characters to prevent Groq rate limits

        foreach ($dbMessages as $msg) {
            $content = $msg->message_text;
            if ($content !== null && trim($content) !== '') {
                // Skip fallback/error responses so the AI doesn't learn/repeat them in chat history
                if ($msg->isOutbound()) {
                    if ($fallbackMessage && trim($content) === trim($fallbackMessage)) {
                        continue;
                    }
                    if (str_contains($content, 'hubungi admin') || str_contains($content, 'teruskan ke admin')) {
                        continue;
                    }
                }

                $msgLen = strlen($content);
                if ($totalLength + $msgLen > $maxLengthLimit && !empty($allMessages)) {
                    break; // Stop adding older messages to prevent token bloat
                }
                $totalLength += $msgLen;

                $isImage = in_array($msg->message_type, ['image', 'image_message', 'imageMessage', 'photo', 'picture', 'picture_message'])
                    || str_starts_with(strtolower((string) ($msg->file_mime ?? '')), 'image/')
                    || (!empty($msg->file_url) && preg_match('/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i', (string) $msg->file_url));

                $item = [
                    'role' => $msg->isOutbound() ? 'assistant' : 'user',
                    'content' => $content,
                ];
                if ($isImage && !empty($msg->file_url)) {
                    $item['image_url'] = $msg->file_url;
                }
                $allMessages[] = $item;
            }
        }

        // Reverse to chronological order (oldest to newest)
        return array_reverse($allMessages);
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
