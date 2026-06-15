<?php

namespace App\Services\AI;

use App\Models\Conversation;

class PromptBuilder
{
    public const DEFAULT_CONTEXT_MESSAGE_LIMIT = 50;

    public static function buildPrompt(
        string $systemPrompt,
        Conversation $conversation,
        int $contextMessages = self::DEFAULT_CONTEXT_MESSAGE_LIMIT,
        int $maxLengthLimit = 5000,
        ?int $excludeMessageId = null
    ): array {
        // Get last N messages from conversation for context
        $messageHistory = self::getConversationContext($conversation, $contextMessages, $maxLengthLimit, $excludeMessageId);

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
        int $limit = 10,
        int $maxLengthLimit = 5000,
        ?int $excludeMessageId = null
    ): array {
        if ($limit === 0) {
            $maxLengthLimit = 100000; // Set a very high ceiling for Unlimited mode
        }

        $contact = $conversation->contact;
        // Fetch in descending order (newest first) to prioritize recent messages
        /** @var \Illuminate\Database\Eloquent\Collection|\App\Models\Message[] $dbMessages */
        $dbMessages = $conversation->messages()
            ->with('contact')
            ->when($contact && $contact->reset_ai_at, function ($query) use ($contact) {
                return $query->where('created_at', '>', $contact->reset_ai_at);
            })
            ->when($excludeMessageId, function ($query) use ($excludeMessageId) {
                return $query->where('id', '!=', $excludeMessageId);
            })
            ->reorder('id', 'desc')
            ->when($limit > 0, function ($query) use ($limit) {
                return $query->limit($limit);
            })
            ->get();

        $user = $contact?->user;
        $aiSetting = $user?->aiSetting;
        $fallbackMessage = $aiSetting?->fallback_message;

        $allMessages = [];
        $totalLength = 0;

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
        if (!empty($conversation->current_city)) {
            $contactInfo .= "Current City: " . $conversation->current_city . "\n";
        }
        if (!empty($conversation->place_of_pawn)) {
            $contactInfo .= "Place of Pawn: " . $conversation->place_of_pawn . "\n";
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

    /**
     * Merge consecutive messages of the same role in a message array.
     * Keeps 'system' messages intact, but merges adjacent 'user' or 'assistant' messages.
     */
    public static function mergeConsecutiveRoles(array $messages): array
    {
        $merged = [];
        foreach ($messages as $msg) {
            $role = $msg['role'] ?? 'user';
            
            // Skip merging system roles, just append them
            if ($role === 'system') {
                $merged[] = $msg;
                continue;
            }
            
            if (empty($merged)) {
                $merged[] = $msg;
                continue;
            }
            
            $lastIndex = count($merged) - 1;
            $lastRole = $merged[$lastIndex]['role'] ?? '';
            
            if ($lastRole === $role) {
                // If content is an array (structured content with images), merge it
                if (is_array($merged[$lastIndex]['content']) || is_array($msg['content'])) {
                    $lastContent = is_array($merged[$lastIndex]['content']) ? $merged[$lastIndex]['content'] : [['type' => 'text', 'text' => $merged[$lastIndex]['content']]];
                    $newContent = is_array($msg['content']) ? $msg['content'] : [['type' => 'text', 'text' => $msg['content']]];
                    
                    // Combine texts if possible, or append parts
                    $merged[$lastIndex]['content'] = array_merge($lastContent, $newContent);
                } else {
                    $merged[$lastIndex]['content'] .= "\n" . $msg['content'];
                }
                
                // Propagate image_url if present, but STRICTLY only for 'user' roles
                // OpenAI/Azure do not allow image_urls in assistant history.
                if (!empty($msg['image_url']) && $role === 'user') {
                    $merged[$lastIndex]['image_url'] = $msg['image_url'];
                }
            } else {
                // Ensure new assistant messages don't start with an image_url
                if ($role === 'assistant' && isset($msg['image_url'])) {
                    unset($msg['image_url']);
                }
                $merged[] = $msg;
            }
        }
        return $merged;
    }
}
