<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\Conversation;
use App\Services\AI\AIResponseService;
use App\Services\EvolutionApiService;
use App\Services\MessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAIAutoReplyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Message $inboundMessage;

    /**
     * Create a new job instance.
     */
    public function __construct(Message $inboundMessage)
    {
        $this->inboundMessage = $inboundMessage;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $conversation = $this->inboundMessage->conversation;
            if (!$conversation) {
                return;
            }

            $user = $conversation->user;
            if (!$user) {
                return;
            }

            $aiSetting = $user->aiSetting;
            if (!$aiSetting || !$aiSetting->is_enabled) {
                return;
            }

            // Check daily limit
            if ($aiSetting->isDailyLimitReached()) {
                Log::warning("AI Daily limit reached for user {$user->id}");
                return;
            }

            $evolutionService = app(EvolutionApiService::class);

            // 1. Send Read Receipt (Ceklis Biru)
            if ($this->inboundMessage->wa_message_id) {
                $evolutionService->sendReadReceipt(
                    $conversation->device->session_name,
                    $conversation->contact->phone_number,
                    $this->inboundMessage->wa_message_id
                );
            }

            // 2. Send Presence Update (Typing...)
            $evolutionService->sendPresenceUpdate(
                $conversation->device->session_name,
                $conversation->contact->phone_number,
                'composing'
            );

            // Optional delay before replying (if configured)
            if ($aiSetting->auto_reply_delay > 0) {
                sleep($aiSetting->auto_reply_delay);
            }

            // Generate AI Response
            Log::info('ProcessAIAutoReplyJob: calling AIResponseService->generateResponse', [
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'message_text' => $this->inboundMessage->message_text,
            ]);

            $aiService = app(AIResponseService::class);
            $result = $aiService->generateResponse($user, $conversation, $this->inboundMessage->message_text);

            Log::info('ProcessAIAutoReplyJob: AIResponseService returned result', [
                'result_status' => $result['status'] ?? null,
                'response_empty' => empty($result['response']),
            ]);

            if ($result['status'] === 'success' || $result['status'] === 'fallback') {
                $replyText = $result['response'];

                if (empty($replyText)) {
                    // Stop typing indicator on empty reply
                    $evolutionService->sendPresenceUpdate(
                        $conversation->device->session_name,
                        $conversation->contact->phone_number,
                        'paused'
                    );
                    return;
                }

                // Send the generated message via WhatsApp
                $sendResult = $evolutionService->sendMessage(
                    $conversation->device->session_name,
                    $conversation->contact->phone_number,
                    $replyText
                );

                // Save outbound reply to local message history
                $messageService = app(MessageService::class);
                $outboundMessage = $messageService->sendMessage(
                    $conversation->device,
                    $conversation->contact,
                    $replyText
                );

                if (isset($sendResult['success']) && $sendResult['success']) {
                    $messageService->markAsSent($outboundMessage, $sendResult['waMessageId'] ?? null);
                } else {
                    Log::error('ProcessAIAutoReplyJob: Evolution API Send Failed', [
                        'error' => $sendResult['error'] ?? 'Unknown error'
                    ]);
                }
            } else {
                // Stop typing indicator if response generation failed
                $evolutionService->sendPresenceUpdate(
                    $conversation->device->session_name,
                    $conversation->contact->phone_number,
                    'paused'
                );
            }
        } catch (\Exception $e) {
            Log::error('ProcessAIAutoReplyJob Exception: ' . $e->getMessage());
        }
    }
}
