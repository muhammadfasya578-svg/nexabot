<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Message $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('conversation.' . $this->message->conversation_id),
            new PrivateChannel('App.Models.User.' . $this->message->user_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }

    public function broadcastWith(): array
    {
        $this->message->load(['attachments', 'replyTo', 'user', 'conversation']);

        return [
            'message' => [
                'id' => $this->message->id,
                'direction' => $this->message->direction,
                'message_text' => $this->message->message_text,
                'message_type' => $this->message->message_type,
                'status' => $this->message->status,
                'ai_reply' => (bool) $this->message->ai_reply,
                'created_at' => $this->message->created_at->format('H:i'),
                'is_revoked' => $this->message->message_type === 'revoke',
                'agent_name' => $this->message->user?->name ?? 'Agen',
                'attachments' => $this->message->attachments->map(fn($a) => [
                    'file_url' => $a->file_url,
                    'file_name' => $a->file_name,
                    'mime_type' => $a->mime_type,
                    'file_size' => $a->getFormattedFileSize(),
                    'is_image' => $a->isImage(),
                    'is_audio' => $a->isAudio(),
                ]),
                'reply_to_message_id' => $this->message->reply_to_message_id,
                'reply_to_message' => $this->message->replyTo ? [
                    'id' => $this->message->replyTo->id,
                    'text' => $this->message->replyTo->message_text,
                    'is_outbound' => $this->message->replyTo->isOutbound(),
                ] : null,
            ],
            'conversation' => [
                'id' => $this->message->conversation_id,
                'last_message' => \Illuminate\Support\Str::limit($this->message->message_text, 50) ?? '',
                'last_message_at' => $this->message->created_at->toIso8601String(),
                'last_message_human' => $this->message->created_at->diffForHumans() ?? '-',
                'unread_count' => $this->message->conversation?->unread_count ?? 0,
            ]
        ];
    }
}
