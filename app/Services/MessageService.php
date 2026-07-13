<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Contact;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\WhatsappDevice;

class MessageService
{
    /**
     * Create an outbound message
     */
    public function sendMessage(
        WhatsappDevice $device,
        Contact $contact,
        string $messageText,
        string $messageType = 'text',
        ?array $metadata = null
    ): Message {
        // Get or create conversation
        $conversation = Conversation::firstOrCreate(
            ['device_id' => $device->id, 'contact_id' => $contact->id],
            ['user_id' => $device->user_id]
        );

        // Create message
        $message = Message::create([
            'user_id' => $device->user_id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => $messageText,
            'message_type' => $messageType,
            'status' => 'pending',
        ]);

        // Update conversation
        (new ConversationService())->updateWithMessage($conversation, $message);

        // Update contact last interaction
        $contact->update([
            'last_interaction' => now(),
            'total_messages' => $contact->total_messages + 1,
        ]);

        return $message;
    }

    /**
     * Store an incoming message
     */
    public function receiveMessage(
        WhatsappDevice $device,
        Contact $contact,
        string $messageText,
        string $messageType = 'text',
        string $waMessageId = null,
        string $direction = 'inbound'
    ): Message {
        $direction = $direction === 'outbound' ? 'outbound' : 'inbound';

        // Get or create conversation
        $conversation = Conversation::firstOrCreate(
            ['device_id' => $device->id, 'contact_id' => $contact->id],
            ['user_id' => $device->user_id]
        );

        if ($direction === 'outbound' && $waMessageId) {
            $pendingMessage = Message::where('conversation_id', $conversation->id)
                ->where('direction', 'outbound')
                ->where('status', 'pending')
                ->whereNull('wa_message_id')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($pendingMessage) {
                \Illuminate\Support\Facades\Log::info("MessageService: receiveMessage updating pending outbound message {$pendingMessage->id} with wa_message_id {$waMessageId}");
                $pendingMessage->update([
                    'wa_message_id' => $waMessageId,
                    'status' => 'sent',
                ]);

                // Update conversation
                (new ConversationService())->updateWithMessage($conversation, $pendingMessage);

                // Update contact last interaction
                $contact->update([
                    'last_interaction' => now(),
                    'total_messages' => $contact->total_messages + 1,
                ]);

                return $pendingMessage;
            }
        }

        // Create message
        $message = Message::create([
            'user_id' => $device->user_id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $device->id,
            'contact_id' => $contact->id,
            'wa_message_id' => $waMessageId,
            'direction' => $direction,
            'message_text' => $messageText,
            'message_type' => $messageType,
            'status' => $direction === 'outbound' ? 'sent' : 'delivered',
        ]);

        // Update conversation
        (new ConversationService())->updateWithMessage($conversation, $message);

        // Update contact last interaction
        $contact->update([
            'last_interaction' => now(),
            'total_messages' => $contact->total_messages + 1,
        ]);

        if ($direction === 'inbound') {
            // Log first chat activity if no prior activities exist for this contact
            $hasFirstChat = \App\Models\ContactActivity::where('contact_id', $contact->id)
                ->where('activity_type', 'first_chat')
                ->exists();
            if (!$hasFirstChat) {
                \App\Models\ContactActivity::create([
                    'contact_id' => $contact->id,
                    'user_id'    => $device->user_id,
                    'activity_type' => 'first_chat',
                    'description' => 'Customer pertama kali chat',
                ]);
            }
        }

        return $message;
    }

    /**
     * Add attachment to message
     */
    public function attachFile(
        Message $message,
        string $attachmentType,
        string $fileName,
        string $mimeType,
        int $fileSize,
        string $fileUrl,
        string $thumbnailUrl = null,
        array $metadata = null
    ): MessageAttachment {
        return MessageAttachment::create([
            'message_id' => $message->id,
            'attachment_type' => $attachmentType,
            'file_name' => $fileName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'file_url' => $fileUrl,
            'thumbnail_url' => $thumbnailUrl,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Mark message as read
     */
    public function markAsRead(Message $message): void
    {
        $message->markAsRead();
    }

    /**
     * Mark message as delivered
     */
    public function markAsDelivered(Message $message): void
    {
        $message->markAsDelivered();
        $message->update(['status' => 'delivered']);
    }

    /**
     * Mark message as sent
     */
    public function markAsSent(Message $message, string $waMessageId = null): void
    {
        if ($waMessageId) {
            if ($message->wa_message_id === $waMessageId) {
                $message->update(['status' => 'sent']);
                return;
            }

            $existing = Message::where('wa_message_id', $waMessageId)
                ->where('id', '!=', $message->id)
                ->first();

            if ($existing) {
                \Illuminate\Support\Facades\Log::info("MessageService: markAsSent duplicate detected. Deleting duplicate message ID {$existing->id} and updating original message ID {$message->id}");
                $existing->delete();
            }
        }

        $message->update([
            'status' => 'sent',
            'wa_message_id' => $waMessageId,
        ]);
    }

    /**
     * Get conversation messages
     */
    public function getMessages(Conversation $conversation, $perPage = 20)
    {
        return Message::where('conversation_id', $conversation->id)
            ->with('attachments')
            ->orderBy('created_at', 'asc')
            ->paginate($perPage);
    }

    /**
     * Get message thread (messages with attachments)
     */
    public function getMessageThread(Conversation $conversation)
    {
        return Message::where('conversation_id', $conversation->id)
            ->with('attachments')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Search messages in conversation
     */
    public function searchMessages(Conversation $conversation, string $query)
    {
        return Message::where('conversation_id', $conversation->id)
            ->where('message_text', 'like', "%{$query}%")
            ->with('attachments')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Delete message
     */
    public function deleteMessage(Message $message): void
    {
        $message->attachments()->delete();
        $message->delete();
    }

    /**
     * Get message statistics
     */
    public function getStatistics($userId): array
    {
        $totalMessages = Message::whereHas('conversation', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->count();

        $todayMessages = Message::whereHas('conversation', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->whereDate('created_at', today())->count();

        $thisWeekMessages = Message::whereHas('conversation', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();

        return [
            'total' => $totalMessages,
            'today' => $todayMessages,
            'this_week' => $thisWeekMessages,
        ];
    }

    /**
     * Create an internal note (for CS team)
     */
    public function createNote(
        Conversation $conversation,
        string $messageText,
        int $userId
    ): Message {
        // Create note message
        $message = Message::create([
            'user_id' => $userId,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $conversation->device_id,
            'contact_id' => $conversation->contact_id,
            'direction' => 'outbound',
            'message_text' => $messageText,
            'message_type' => 'note',
            'status' => 'sent',
        ]);

        // Update conversation
        (new ConversationService())->updateWithMessage($conversation, $message);

        return $message;
    }
}
