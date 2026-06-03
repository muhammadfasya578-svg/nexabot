<?php

namespace App\Jobs;

use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\BroadcastLog;
use App\Services\Broadcast\BroadcastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class SendBroadcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Broadcast $broadcast;
    protected BroadcastRecipient $recipient;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 300;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(Broadcast $broadcast, BroadcastRecipient $recipient)
    {
        $this->broadcast = $broadcast;
        $this->recipient = $recipient;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $broadcastService = new BroadcastService();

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

            $personalizedContent = $broadcastService->personalizeContent($this->broadcast, $contactData);

            // Update recipient status to sending
            $broadcastService->updateRecipientStatus(
                $this->broadcast,
                $this->recipient,
                'sending'
            );

            // Send via WhatsApp API
            $result = $this->sendViaWhatsApp($personalizedContent);

            if ($result['success']) {
                // Update recipient as sent
                $broadcastService->updateRecipientStatus(
                    $this->broadcast,
                    $this->recipient,
                    'delivered',
                    $result['message_id'] ?? null
                );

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

    /**
     * Send message via WhatsApp API.
     */
    protected function sendViaWhatsApp(string $message): array
    {
        try {
            // Integration point with EvolutionApiService or WhatsApp API
            // This should use the device connected to this broadcast
            $device = $this->broadcast->device;
            
            if (!$device || $device->status !== 'connected') {
                return [
                    'success' => false,
                    'error' => 'Device is not connected',
                ];
            }

            // TODO: Integrate with Evolution API or WhatsApp Business API
            // Example implementation:
            // $messageService = new MessageService();
            // $result = $messageService->sendMessage(
            //     $device->phone_number,
            //     $this->recipient->phone_number,
            //     $message,
            //     $this->broadcast->message_type
            // );

            // For now, simulate success
            return [
                'success' => true,
                'message_id' => 'wamid_' . uniqid(),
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
