<?php

namespace App\Services\Broadcast;

use App\Models\Broadcast;
use App\Models\Contact;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

class BroadcastService
{
    /**
     * Create a new broadcast.
     */
    public function create(int $userId, int $subscriptionId, array $data): Broadcast
    {
        return Broadcast::create([
            'user_id' => $userId,
            'subscription_id' => $subscriptionId,
            'title' => $data['title'],
            'content' => $data['content'],
            'type' => $data['type'] ?? 'text',
            'status' => 'draft',
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'contact_filter' => $data['contact_filter'] ?? null,
        ]);
    }

    /**
     * Schedule broadcast for sending.
     */
    public function schedule(Broadcast $broadcast, array $contactIds): bool
    {
        try {
            $broadcast->update([
                'status' => 'scheduled',
                'contacts_count' => count($contactIds),
            ]);

            // TODO: Queue broadcast jobs
            // foreach ($contactIds as $contactId) {
            //     SendBroadcastJob::dispatch($broadcast, $contactId);
            // }

            return true;
        } catch (Exception $e) {
            Log::error('Broadcast Schedule Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send broadcast immediately.
     */
    public function send(Broadcast $broadcast, array $contactIds): bool
    {
        try {
            $broadcast->update(['status' => 'sent', 'sent_at' => now()]);

            // TODO: Send to contacts
            // This should integrate with WhatsApp Engine

            return true;
        } catch (Exception $e) {
            Log::error('Broadcast Send Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get broadcast statistics.
     */
    public function getStats(Broadcast $broadcast): array
    {
        $logs = $broadcast->logs();

        return [
            'total' => $broadcast->contacts_count,
            'sent' => $logs->where('status', 'sent')->count(),
            'delivered' => $logs->where('status', 'delivered')->count(),
            'read' => $logs->where('status', 'read')->count(),
            'failed' => $logs->where('status', 'failed')->count(),
            'success_rate' => $broadcast->contacts_count > 0 
                ? round(($logs->where('status', '!=', 'failed')->count() / $broadcast->contacts_count) * 100, 2)
                : 0,
        ];
    }
}
