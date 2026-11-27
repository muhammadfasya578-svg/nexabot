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

    /**
     * Job timeout in seconds.
     */
    public int $timeout = 120;

    /**
     * Maximum retry attempts.
     */
    public int $tries = 3;

    protected Message $inboundMessage;

    public function __construct(Message $inboundMessage)
    {
        $this->inboundMessage = $inboundMessage;
        $this->onQueue('high');
    }

    public function handle(): void
    {
        $conversation = $this->inboundMessage->conversation;
        if (!$conversation) {
            Log::warning('ProcessAIAutoReplyJob: skipped — conversation not found', [
                'message_id' => $this->inboundMessage->id,
            ]);
            return;
        }

        // 1. Non-blocking lock check per conversation: process jobs sequentially without holding workers hostage
        $jobLockKey = "ai_reply_job_lock_{$conversation->id}";
        $jobLock = \Illuminate\Support\Facades\Cache::lock($jobLockKey, 60);

        if (!$jobLock->get()) {
            Log::info("ProcessAIAutoReplyJob: Conversation {$conversation->id} is actively locked by another job. Releasing back to queue with 3s delay.");
            $this->release(3);
            return;
        }

        try {
            if ($conversation->is_ai_paused) {
                Log::info("AI Auto Reply is paused for conversation {$conversation->id}");
                return;
            }

            $user = $conversation->user;
            if (!$user) {
                Log::warning('ProcessAIAutoReplyJob: skipped — conversation owner user not found', [
                    'conversation_id' => $conversation->id,
                    'message_id' => $this->inboundMessage->id,
                ]);
                return;
            }

            $aiSetting = $user->aiSetting;
            if (!$aiSetting || !$aiSetting->is_enabled) {
                Log::info('ProcessAIAutoReplyJob: skipped — AI auto reply disabled or aiSetting missing', [
                    'user_id' => $user->id,
                    'conversation_id' => $conversation->id,
                    'ai_setting_exists' => !is_null($aiSetting),
                    'is_enabled' => $aiSetting?->is_enabled ?? false,
                ]);
                return;
            }

            if ($aiSetting->isDailyLimitReached()) {
                Log::warning("AI Daily limit reached for user {$user->id}");
                return;
            }

            $evolutionService = app(EvolutionApiService::class);
            $recipient = $conversation->contact->whatsappRecipient();

            // 1. Send Read Receipt
            if ($this->inboundMessage->wa_message_id) {
                $evolutionService->sendReadReceipt(
                    $conversation->device->session_name,
                    $recipient,
                    $this->inboundMessage->wa_message_id
                );
            }

            // Start Typing Indicator immediately while AI is processing
            $evolutionService->sendPresenceUpdate(
                $conversation->device->session_name,
                $recipient,
                'composing'
            );

            // Set cache key to keep pulse active
            $pulseKey = "presence_pulse_active_{$conversation->id}";
            \Illuminate\Support\Facades\Cache::put($pulseKey, true, 120);

            // Spawn background process to pulse composing status every 5 seconds (expires after 120s)
            $pulseCmd = "php " . base_path('artisan') . " presence:pulse " .
                escapeshellarg($conversation->device->session_name) . " " .
                escapeshellarg($recipient) . " " .
                intval($conversation->id) . " 120 composing > /dev/null 2>&1 &";
            exec($pulseCmd);

            $preprocessor = app(IncomingMessagePreprocessor::class);
            $messageType = (string) ($this->inboundMessage->message_type ?? $this->inboundMessage->type ?? 'text');
            $messageText = $preprocessor->preprocess(
                trim($this->inboundMessage->message_text ?? ''),
                $messageType,
                [],
                $this->inboundMessage
            );

                // Handle Document Text Extraction
                if (str_contains($messageText, IncomingMessagePreprocessor::DOCUMENT_PLACEHOLDER)) {
                    $fileUrl = $this->inboundMessage->file_url;
                    if (!empty($fileUrl)) {
                        $localPath = null;
                        if (str_contains($fileUrl, '/storage/')) {
                            $relativePath = explode('/storage/', $fileUrl)[1] ?? '';
                            if (!empty($relativePath)) {
                                $storagePath = storage_path('app/public/' . $relativePath);
                                if (file_exists($storagePath)) {
                                    $localPath = $storagePath;
                                }
                            }
                        }

                        if ($localPath) {
                            $extension = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
                            $extractedText = \App\Services\DocumentParser::parseFile($localPath, $extension);
                            if (!empty(trim($extractedText))) {
                                $fileName = $this->inboundMessage->file_name ?? basename($localPath);
                                $messageText = IncomingMessagePreprocessor::DOCUMENT_PLACEHOLDER . ": {$fileName}\n\n--- Isi Dokumen ---\n" . trim($extractedText) . "\n--- Akhir Isi Dokumen ---";
                                Log::info('ProcessAIAutoReplyJob: successfully extracted text from document', [
                                    'message_id' => $this->inboundMessage->id,
                                    'file_name' => $fileName,
                                    'text_length' => strlen($extractedText),
                                ]);
                            } else {
                                Log::warning('ProcessAIAutoReplyJob: document text extraction returned empty content', [
                                    'message_id' => $this->inboundMessage->id,
                                    'local_path' => $localPath,
                                ]);
                            }
                        }
                    }
                }

                $imageUrlToSend = null;
                $isImage = in_array($messageType, ['image', 'image_message', 'imageMessage', 'photo', 'picture', 'picture_message'])
                    || str_starts_with(strtolower((string) ($this->inboundMessage->file_mime ?? '')), 'image/')
                    || (!empty($this->inboundMessage->file_url) && preg_match('/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i', (string) $this->inboundMessage->file_url));

                if ($isImage && !empty($this->inboundMessage->file_url)) {
                    $imageUrlToSend = $this->inboundMessage->file_url;
                }

                if (str_contains($messageText, IncomingMessagePreprocessor::VISUAL_PLACEHOLDER)) {
                    Log::info('ProcessAIAutoReplyJob: visual media detected, using placeholder text for AI', [
                        'user_id' => $user->id,
                        'conversation_id' => $conversation->id,
                        'image_url' => $imageUrlToSend,
                    ]);
                }

                Log::info('ProcessAIAutoReplyJob: calling AIResponseService->generateResponse', [
                    'user_id' => $user->id,
                    'conversation_id' => $conversation->id,
                    'message_text' => $messageText,
                    'has_image' => !empty($imageUrlToSend),
                ]);

                // 6. Panggil AI
                $aiService = app(AIResponseService::class);
                $result = $aiService->generateResponse(
                    $user,
                    $conversation,
                    $messageText,
                    $imageUrlToSend,
                    'auto_reply',
                    $this->inboundMessage->id
                );

                Log::info('ProcessAIAutoReplyJob: AIResponseService returned result', [
                    'result_status' => $result['status'] ?? null,
                    'response_empty' => empty($result['response']),
                ]);

                // 7. Kirim balasan
                if ($result['status'] === 'success' || $result['status'] === 'fallback') {
                    $replyText = $result['response'];

                    if (empty($replyText)) {
                        Log::warning('ProcessAIAutoReplyJob: skipped — AI returned empty replyText', [
                            'user_id' => $user->id,
                            'conversation_id' => $conversation->id,
                            'status' => $result['status'] ?? null,
                        ]);
                        $evolutionService->sendPresenceUpdate(
                            $conversation->device->session_name,
                            $recipient,
                            'paused'
                        );
                        return;
                    }

                    // Send read receipt just before showing typing
                    if ($this->inboundMessage->wa_message_id) {
                        $evolutionService->sendReadReceipt(
                            $conversation->device->session_name,
                            $recipient,
                            $this->inboundMessage->wa_message_id
                        );
                    }

                    // Send Typing Indicator
                    $evolutionService->sendPresenceUpdate(
                        $conversation->device->session_name,
                        $recipient,
                        'composing'
                    );

                    // Optional config delay (only if explicitly set > 0)
                    $configDelay = (int) ($aiSetting->auto_reply_delay ?? 0);
                    if ($configDelay > 0) {
                        sleep($configDelay);
                    }

                    $this->sendReply($conversation, $evolutionService, $replyText, $result['media'] ?? null);
                } else {
                    Log::warning('ProcessAIAutoReplyJob: skipped — AIResponseService returned non-reply status', [
                        'user_id' => $user->id,
                        'conversation_id' => $conversation->id,
                        'status' => $result['status'] ?? null,
                        'message' => $result['message'] ?? null,
                    ]);
                    $evolutionService->sendPresenceUpdate(
                        $conversation->device->session_name,
                        $recipient,
                        'paused'
                    );
                }
            } catch (\Exception $e) {
                Log::error('ProcessAIAutoReplyJob Exception: ' . $e->getMessage(), [
                    'user_id' => $user->id ?? $conversation->user_id ?? null,
                    'conversation_id' => $conversation->id ?? null,
                    'message_id' => $this->inboundMessage->id ?? null,
                    'ai_engine' => $aiSetting->ai_engine ?? null,
                ]);
            } finally {
                if (isset($conversation)) {
                    \Illuminate\Support\Facades\Cache::forget("presence_pulse_active_{$conversation->id}");
                }
                if (isset($jobLock)) {
                    optional($jobLock)->release();
                }
            }
        }

    protected function sendReply(Conversation $conversation, EvolutionApiService $evolutionService, string $replyText, ?array $media = null): void
    {
        $sendResult = $evolutionService->sendMessage(
            $conversation->device->session_name,
            $conversation->contact->whatsappRecipient(),
            $replyText
        );

        $messageService = app(MessageService::class);
        $outboundMessage = $messageService->sendMessage(
            $conversation->device,
            $conversation->contact,
            $replyText
        );
        $outboundMessage->update(['ai_reply' => true]);

        // Log AI reply activity
        \App\Models\ContactActivity::create([
            'contact_id' => $conversation->contact->id,
            'user_id' => $conversation->user_id,
            'activity_type' => 'message_ai',
            'description' => 'AI membalas customer: "' . \Str::limit($replyText, 60) . '"',
        ]);

        if (isset($sendResult['success']) && $sendResult['success']) {
            $messageService->markAsSent($outboundMessage, $sendResult['waMessageId'] ?? null);
        } else {
            Log::error('ProcessAIAutoReplyJob: Evolution API Send Failed', [
                'error' => $sendResult['error'] ?? 'Unknown error',
            ]);
        }

        // Send media if present and has a valid file or url
        if ($media) {
            $mediaUrl = null;
            if (!empty($media['media_file'])) {
                /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                $path = $disk->url($media['media_file']);
                $mediaUrl = str_starts_with($path, 'http') ? $path : url($path);
            } elseif (!empty($media['media_url'])) {
                $mediaUrl = $media['media_url'];
            }

            if ($mediaUrl) {
                $apiType = match ($media['media_type']) {
                    'image' => 'image',
                    'video' => 'video',
                    'audio' => 'audio',
                    default => 'document'
                };

                $caption = $media['media_caption'] ?: null;
                $fileName = basename(parse_url($mediaUrl, PHP_URL_PATH));
                if (empty($fileName)) {
                    $fileName = 'file';
                }

                Log::info('ProcessAIAutoReplyJob: Sending media response', [
                    'media_url' => $mediaUrl,
                    'api_type' => $apiType,
                    'caption' => $caption,
                ]);

                // Send the media message via Evolution API
                $mediaSendResult = $evolutionService->sendMedia(
                    $conversation->device->session_name,
                    $conversation->contact->whatsappRecipient(),
                    $mediaUrl,
                    $apiType,
                    null, // mimeType
                    $fileName,
                    $caption
                );

                // Save media to outbound message logs
                $mediaOutbound = $messageService->sendMessage(
                    $conversation->device,
                    $conversation->contact,
                    $caption ?: "[Media: {$apiType}]",
                    $apiType
                );
                $mediaOutbound->update(['ai_reply' => true]);

                if (isset($mediaSendResult['success']) && $mediaSendResult['success']) {
                    $messageService->markAsSent($mediaOutbound, $mediaSendResult['waMessageId'] ?? null);
                } else {
                    Log::error('ProcessAIAutoReplyJob: Evolution API Send Media Failed', [
                        'error' => $mediaSendResult['error'] ?? 'Unknown error',
                    ]);
                }
            }
        }

        $evolutionService->sendPresenceUpdate(
            $conversation->device->session_name,
            $conversation->contact->whatsappRecipient(),
            'paused'
        );
    }
}
