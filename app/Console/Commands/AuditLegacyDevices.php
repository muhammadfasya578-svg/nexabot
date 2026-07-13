<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Conversation;
use App\Models\WhatsappDevice;
use App\Models\Message;

class AuditLegacyDevices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'audit:legacy-devices';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audits and maps legacy conversation and message data (with null device_id) to their appropriate origin WhatsApp devices.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting legacy device mapping audit...');

        // 1. Audit Conversations with null device_id
        $nullConversations = Conversation::whereNull('device_id')->get();
        $this->info("Found {$nullConversations->count()} conversations with missing device_id.");

        $mappedCount = 0;
        foreach ($nullConversations as $conversation) {
            // Find user's first device
            $device = WhatsappDevice::where('user_id', $conversation->user_id)->first();
            if ($device) {
                $conversation->update(['device_id' => $device->id]);
                $mappedCount++;
            }
        }
        $this->info("Successfully mapped {$mappedCount} conversations to user devices.");

        // 2. Audit Messages with null whatsapp_device_id
        $nullMessages = Message::whereNull('whatsapp_device_id')->get();
        $this->info("Found {$nullMessages->count()} messages with missing whatsapp_device_id.");

        $mappedMessagesCount = 0;
        foreach ($nullMessages as $message) {
            // Get conversation's device
            $conversation = $message->conversation;
            if ($conversation && $conversation->device_id) {
                $message->update(['whatsapp_device_id' => $conversation->device_id]);
                $mappedMessagesCount++;
            } else {
                // Try to get user's first device
                $device = WhatsappDevice::where('user_id', $message->user_id)->first();
                if ($device) {
                    $message->update(['whatsapp_device_id' => $device->id]);
                    $mappedMessagesCount++;
                }
            }
        }
        $this->info("Successfully mapped {$mappedMessagesCount} messages to devices.");

        $this->info('Legacy device mapping audit completed!');
    }
}
