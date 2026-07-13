<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Contact;
use App\Models\Message;
use App\Models\WhatsappDevice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\Paginator;

class ConversationService
{
    /**
     * Get or create a conversation
     */
    public function getOrCreate(WhatsappDevice $device, Contact $contact): Conversation
    {
        return Conversation::firstOrCreate(
            [
                'device_id' => $device->id,
                'contact_id' => $contact->id,
            ],
            [
                'user_id' => $device->user_id,
                'last_message' => null,
                'last_message_at' => null,
                'unread_count' => 0,
            ]
        );
    }

    /**
     * Update conversation with latest message info
     */
    public function updateWithMessage(Conversation $conversation, Message $message): void
    {
        $conversation->update([
            'last_message' => $message->message_text,
            'last_message_at' => $message->created_at,
        ]);

        // Increment unread if inbound message
        if ($message->direction === 'inbound') {
            $conversation->incrementUnread();
        }
    }

    /**
     * Get user conversations with pagination
     */
    public function getUserConversations($userId, $deviceId = null, $filter = 'all', $perPage = 15)
    {
        $query = Conversation::query()
            ->where('user_id', $userId)
            ->with(['contact', 'device']);

        if ($deviceId) {
            $query->where('device_id', $deviceId);
        }

        // Apply filters
        $query = match ($filter) {
            'unread' => $query->where('unread_count', '>', 0),
            'archived' => $query->where('is_archived', true),
            'pinned' => $query->where('is_pinned', true),
            'muted' => $query->where('is_muted', true),
            default => $query->where('is_archived', false),
        };

        return $query->orderBy('is_pinned', 'desc')->orderBy('last_message_at', 'desc')->paginate($perPage);
    }

    /**
     * Search conversations by contact name, phone, WhatsApp ID, or tags.
     */
    public function search($userId, $search, $deviceId = null, $perPage = 15)
    {
        $search = trim((string) $search);

        $query = Conversation::query()
            ->where('user_id', $userId);

        if ($deviceId) {
            $query->where('device_id', $deviceId);
        }

        return $query->whereHas('contact', function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('phone_number', 'like', "%{$search}%")
                ->orWhere('whatsapp_lid', 'like', "%{$search}%")
                ->orWhereHas('tags', function ($tagQuery) use ($search) {
                    $tagQuery->where('name', 'like', "%{$search}%");
                });
        })
            ->with(['contact', 'device'])
            ->orderBy('is_pinned', 'desc')
            ->orderBy('last_message_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Mark conversation as read
     */
    public function markAsRead(Conversation $conversation): void
    {
        $conversation->markAsRead();
    }

    /**
     * Toggle conversation pin status
     */
    public function togglePin(Conversation $conversation): bool
    {
        $conversation->update(['is_pinned' => !$conversation->is_pinned]);
        return $conversation->is_pinned;
    }

    /**
     * Toggle conversation mute status
     */
    public function toggleMute(Conversation $conversation): bool
    {
        $conversation->update(['is_muted' => !$conversation->is_muted]);
        return $conversation->is_muted;
    }

    /**
     * Archive conversation
     */
    public function archive(Conversation $conversation): void
    {
        $conversation->update(['is_archived' => true]);
    }

    /**
     * Unarchive conversation
     */
    public function unarchive(Conversation $conversation): void
    {
        $conversation->update(['is_archived' => false]);
    }

    /**
     * Get conversation statistics for dashboard
     */
    public function getStatistics($userId): array
    {
        $totalConversations = Conversation::where('user_id', $userId)->count();
        $unreadConversations = Conversation::where('user_id', $userId)
            ->where('unread_count', '>', 0)
            ->count();
        $totalMessages = Message::whereHas('conversation', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->count();

        return [
            'total_conversations' => $totalConversations,
            'unread_conversations' => $unreadConversations,
            'total_messages' => $totalMessages,
        ];
    }

    /**
     * Recalculate conversation last message info after deletion
     */
    public function updateAfterMessageDeletion(Conversation $conversation): void
    {
        $lastMsg = Message::where('conversation_id', $conversation->id)
            ->where('message_type', '!=', 'revoke')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($lastMsg) {
            $conversation->update([
                'last_message' => $lastMsg->message_text,
                'last_message_at' => $lastMsg->created_at,
            ]);
        } else {
            $conversation->update([
                'last_message' => null,
                'last_message_at' => null,
            ]);
        }
    }
}
