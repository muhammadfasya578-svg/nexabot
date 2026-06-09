<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\Conversation;
use App\Services\AI\AIResponseService;
use App\Services\EvolutionApiService;
use App\Services\IncomingMessagePreprocessor;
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

    public function __construct(Message $inboundMessage)
    {
        $this->inboundMessage = $inboundMessage;
    }

    public function handle(): void
    {
        try {
            $conversation = $this->inboundMessage->conversation;
            if (!$conversation)
                return;

            $user = $conversation->user;
            if (!$user)
                return;

            $aiSetting = $user->aiSetting;
            if (!$aiSetting || !$aiSetting->is_enabled)
                return;

            if ($aiSetting->isDailyLimitReached()) {
                Log::warning("AI Daily limit reached for user {$user->id}");
                return;
            }

            $evolutionService = app(EvolutionApiService::class);

            // 1. Send Read Receipt
            if ($this->inboundMessage->wa_message_id) {
                $evolutionService->sendReadReceipt(
                    $conversation->device->session_name,
                    $conversation->contact->phone_number,
                    $this->inboundMessage->wa_message_id
                );
            }

            // 2. Send Typing Indicator
            $evolutionService->sendPresenceUpdate(
                $conversation->device->session_name,
                $conversation->contact->phone_number,
                'composing'
            );

            // 3. Optional delay
            if ($aiSetting->auto_reply_delay > 0) {
                sleep($aiSetting->auto_reply_delay);
            }

            $preprocessor = app(IncomingMessagePreprocessor::class);
            $messageType = (string) ($this->inboundMessage->message_type ?? $this->inboundMessage->type ?? 'text');
            $messageText = $preprocessor->preprocess(
                trim($this->inboundMessage->message_text ?? ''),
                $messageType,
                [],
                $this->inboundMessage
            );
            $imageUrlToSend = null;

            if ($messageText === IncomingMessagePreprocessor::VISUAL_PLACEHOLDER) {
                Log::info('ProcessAIAutoReplyJob: visual media detected, using placeholder text for AI', [
                    'user_id' => $user->id,
                    'conversation_id' => $conversation->id,
                ]);
            }

            Log::info('ProcessAIAutoReplyJob: calling AIResponseService->generateResponse', [
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'message_text' => $messageText,
                'has_image' => false,
            ]);

            // 6. Panggil AI
            $aiService = app(AIResponseService::class);
            $result = $aiService->generateResponse(
                $user,
                $conversation,
                $messageText,
                $imageUrlToSend
            );

            Log::info('ProcessAIAutoReplyJob: AIResponseService returned result', [
                'result_status' => $result['status'] ?? null,
                'response_empty' => empty($result['response']),
            ]);

            // 7. Kirim balasan
            if ($result['status'] === 'success' || $result['status'] === 'fallback') {
                $replyText = $result['response'];

                if (empty($replyText)) {
                    $evolutionService->sendPresenceUpdate(
                        $conversation->device->session_name,
                        $conversation->contact->phone_number,
                        'paused'
                    );
                    return;
                }

                $this->sendReply($conversation, $evolutionService, $replyText);
            } else {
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

    protected function sendReply(Conversation $conversation, EvolutionApiService $evolutionService, string $replyText): void
    {
        $sendResult = $evolutionService->sendMessage(
            $conversation->device->session_name,
            $conversation->contact->phone_number,
            $replyText
        );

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
                'error' => $sendResult['error'] ?? 'Unknown error',
            ]);
        }

        $evolutionService->sendPresenceUpdate(
            $conversation->device->session_name,
            $conversation->contact->phone_number,
            'paused'
        );
    }
}