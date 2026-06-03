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

            // Optional delay before replying (if configured)
            if ($aiSetting->auto_reply_delay > 0) {
                sleep($aiSetting->auto_reply_delay);
            }

            // Generate AI Response
            $aiService = app(AIResponseService::class);
            $result = $aiService->generateResponse($user, $conversation, $this->inboundMessage->message_text);

            if ($result['status'] === 'success' || $result['status'] === 'fallback') {
                $replyText = $result['response'];

                if (empty($replyText)) {
                    return;
                }

                // Send the generated message via WhatsApp
                $evolutionService = app(EvolutionApiService::class);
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
            }
        } catch (\Exception $e) {
            Log::error('ProcessAIAutoReplyJob Exception: ' . $e->getMessage());
        }
    }
}
