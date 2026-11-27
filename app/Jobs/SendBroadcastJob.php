<?php

namespace App\Jobs;

use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\BroadcastLog;
use App\Models\BroadcastSetting;
use App\Services\Broadcast\BroadcastService;
use App\Services\EvolutionApiService;
use App\Services\MessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

class SendBroadcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Broadcast $broadcast;
    protected BroadcastRecipient $recipient;
    protected ?string $overrideMessageContent;
    protected int $messageSequence;
    protected int $totalSequences;
    protected ?string $overrideMediaUrl;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 120;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        Broadcast $broadcast,
        BroadcastRecipient $recipient,
        ?string $overrideMessageContent = null,
        int $messageSequence = 1,
        int $totalSequences = 1,
        ?string $overrideMediaUrl = null
    ) {
        $this->broadcast = $broadcast;
        $this->recipient = $recipient;
        $this->overrideMessageContent = $overrideMessageContent;
        $this->messageSequence = $messageSequence;
        $this->totalSequences = $totalSequences;
        $this->overrideMediaUrl = $overrideMediaUrl;
        $this->onQueue('broadcast');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $broadcastService = new BroadcastService();
            $owner = $this->broadcast->user;

            if ($this->broadcast->device_id && $broadcastService->isDeviceDailyLimitReached((int) $this->broadcast->device_id, $owner)) {
                $secondsUntilTomorrow = max(60, (int) now()->diffInSeconds(now()->addDay()->startOfDay()) + 60);
                Log::warning('SendBroadcastJob: daily device limit reached, releasing to tomorrow', [
                    'broadcast_id' => $this->broadcast->id,
                    'recipient_id' => $this->recipient->id,
                    'device_id' => $this->broadcast->device_id,
                    'release_seconds' => $secondsUntilTomorrow,
                ]);
                $this->release($secondsUntilTomorrow);
                return;
            }

            // Personalize message content
            $contact = $this->recipient->contact;
            $contactData = [];
            
            if ($contact) {
                $contactData = [
                    'name' => $contact->name,
                    'phone' => $contact->phone_number,
                    'tag' => $contact->tags()->pluck('name')->first(),
                ];
            }

            $personalizedContent = $broadcastService->personalizeContent(
                $this->broadcast,
                $contactData,
                $this->overrideMessageContent
            );

            // Update recipient status to sending on first message in sequence
            if ($this->messageSequence === 1) {
                $broadcastService->updateRecipientStatus(
                    $this->broadcast,
                    $this->recipient,
                    'sending'
                );
            }

            // Send via WhatsApp API with per-device lock & actual post-send spacing
            // so parallel queue workers never send back-to-back without full delay.
            $deviceId = (int) ($this->recipient->whatsapp_device_id ?? $this->broadcast->device_id ?? 0);
            $setting = BroadcastSetting::forOwner($owner);
            $interDelay = max(BroadcastSetting::MIN_SEND_DELAY, $setting->effectiveDelaySeconds(), (int) ($this->broadcast->message_delay ?? 0));
            $intraDelay = $setting->effectiveIntraMessageDelaySeconds();
            $requiredDelay = $this->messageSequence > 1 ? $intraDelay : $interDelay;

            $result = null;
            if ($deviceId > 0) {
                Cache::lock("broadcast_device_send_{$deviceId}", 90)->block(60, function () use (
                    $deviceId,
                    $requiredDelay,
                    $personalizedContent,
                    &$result
                ) {
                    $lastSentAt = Cache::get("broadcast_device_last_sent_{$deviceId}");
                    if ($lastSentAt !== null) {
                        $elapsed = microtime(true) - (float) $lastSentAt;
                        $waitSeconds = (int) ceil($requiredDelay - $elapsed);
                        if ($waitSeconds > 0) {
                            sleep(min($waitSeconds, 45));
                        }
                    }

                    $result = $this->sendViaWhatsApp($personalizedContent);
                    Cache::put("broadcast_device_last_sent_{$deviceId}", microtime(true), now()->addMinutes(10));
                });
            } else {
                $result = $this->sendViaWhatsApp($personalizedContent);
            }

            if ($result['success']) {
                // Mark recipient as delivered only when the final sequential message succeeds
                if ($this->messageSequence >= $this->totalSequences) {
                    $broadcastService->updateRecipientStatus(
                        $this->broadcast,
                        $this->recipient,
                        'delivered',
                        $result['message_id'] ?? null
                    );
                }

                // Log success
                BroadcastLog::create([
                    'broadcast_id' => $this->broadcast->id,
                    'contact_id' => $this->recipient->contact_id,
                    'device_id' => $this->broadcast->device_id,
                    'status' => 'delivered',
                    'message_id' => $result['message_id'] ?? null,
                    'personalized_content' => $personalizedContent,
                    'sent_at' => now(),
                    'delivered_at' => now(),
                ]);

                Log::info('Broadcast sent successfully', [
                    'broadcast_id' => $this->broadcast->id,
                    'recipient_id' => $this->recipient->id,
                    'phone' => $this->recipient->phone_number,
                ]);
            } else {
                throw new Exception($result['error'] ?? 'Unknown error');
            }
        } catch (Exception $e) {
            Log::error('SendBroadcastJob Error: ' . $e->getMessage(), [
                'broadcast_id' => $this->broadcast->id,
                'recipient_id' => $this->recipient->id,
                'attempt' => $this->attempts(),
            ]);

            if ($this->attempts() >= $this->tries) {
                $broadcastService = new BroadcastService();
                $broadcastService->updateRecipientStatus(
                    $this->broadcast,
                    $this->recipient,
                    'failed',
                    null,
                    $e->getMessage()
                );

                // Log failure
                BroadcastLog::create([
                    'broadcast_id' => $this->broadcast->id,
                    'contact_id' => $this->recipient->contact_id,
                    'device_id' => $this->broadcast->device_id,
                    'status' => 'failed',
                    'response' => $e->getMessage(),
                ]);

                $this->fail($e);
            } else {
                $this->release(60); // Retry after 60 seconds
            }
        }
    }

    protected function sendViaWhatsApp(string $message): array
    {
        try {
            $device = $this->broadcast->device;
            
            if (!$device || $device->status !== 'connected') {
                return [
                    'success' => false,
                    'error' => 'Device is not connected',
                ];
            }

            // Real integration with Evolution API
            $evolutionService = app(EvolutionApiService::class);
            $mediaUrl = $this->messageSequence === 1
                ? $this->broadcast->media_url
                : $this->overrideMediaUrl;
            $recipient = $this->recipient->contact?->whatsappRecipient() ?: $this->recipient->phone_number;

            if (!empty($mediaUrl)) {
                // Detect media type and mime type
                $path = parse_url($mediaUrl, PHP_URL_PATH) ?: '';
                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                
                $extensionMimes = [
                    'pdf' => 'application/pdf',
                    'doc' => 'application/msword',
                    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'xls' => 'application/vnd.ms-excel',
                    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'ppt' => 'application/vnd.ms-powerpoint',
                    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    'zip' => 'application/zip',
                    'rar' => 'application/x-rar-compressed',
                    'txt' => 'text/plain',
                    'csv' => 'text/csv',
                    'rtf' => 'application/rtf',
                    'png' => 'image/png',
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'gif' => 'image/gif',
                    'webp' => 'image/webp',
                    'bmp' => 'image/bmp',
                    'mp4' => 'video/mp4',
                    'avi' => 'video/x-msvideo',
                    'mov' => 'video/quicktime',
                    '3gp' => 'video/3gpp',
                    'm4v' => 'video/x-m4v',
                    'mp3' => 'audio/mpeg',
                    'wav' => 'audio/wav',
                    'ogg' => 'audio/ogg',
                    'm4a' => 'audio/mp4',
                    'aac' => 'audio/aac',
                ];

                $mediaType = 'document';
                $mimeType = $extensionMimes[$extension] ?? 'application/octet-stream';

                if (in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp'])) {
                    $mediaType = 'image';
                } elseif (in_array($extension, ['mp4', 'avi', 'mov', '3gp', 'm4v'])) {
                    $mediaType = 'video';
                } elseif (in_array($extension, ['mp3', 'wav', 'ogg', 'm4a', 'aac'])) {
                    $mediaType = 'audio';
                }
                
                $fileName = basename($path) ?: 'attachment';

                $sendResult = $evolutionService->sendMedia(
                    $device->session_name,
                    $recipient,
                    $mediaUrl,
                    $mediaType,
                    $mimeType,
                    $fileName,
                    $message
                );
            } else {
                $sendResult = $evolutionService->sendMessage(
                    $device->session_name,
                    $recipient,
                    $message
                );
            }

            if (isset($sendResult['success']) && $sendResult['success']) {
                // Record the outbound message in local message history so it shows up in Inbox
                try {
                    $contact = $this->recipient->contact;
                    if ($contact) {
                        $messageService = app(MessageService::class);
                        $messageType = !empty($mediaUrl) ? $mediaType : ($this->broadcast->message_type ?? 'text');
                        $outboundMessage = $messageService->sendMessage(
                            $device,
                            $contact,
                            $message,
                            $messageType
                        );

                        if (!empty($mediaUrl)) {
                            $outboundMessage->update([
                                'file_url' => $mediaUrl,
                                'file_name' => $fileName,
                                'file_mime' => $mimeType,
                            ]);
                            
                            $messageService->attachFile(
                                $outboundMessage,
                                $mediaType,
                                $fileName,
                                $mimeType,
                                0,
                                $mediaUrl
                            );
                        }

                        $messageService->markAsSent($outboundMessage, $sendResult['waMessageId'] ?? null);
                    }
                } catch (Exception $e) {
                    Log::error('SendBroadcastJob: Failed to log message to Inbox: ' . $e->getMessage());
                }

                return [
                    'success' => true,
                    'message_id' => $sendResult['waMessageId'] ?? ('wamid_' . uniqid()),
                ];
            }

            return [
                'success' => false,
                'error' => $sendResult['error'] ?? 'WhatsApp API Error',
            ];
        } catch (Exception $e) {
            Log::error('WhatsApp Send Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::critical('SendBroadcastJob permanently failed', [
            'broadcast_id' => $this->broadcast->id,
            'recipient_id' => $this->recipient->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
