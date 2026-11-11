<?php

namespace App\Services\Broadcast;

use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\BroadcastSchedule;
use App\Models\BroadcastLog;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\WhatsappDevice;
use App\Jobs\SendBroadcastJob;
use App\Jobs\ProcessBroadcastScheduleJob;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Database\Eloquent\Builder;

class BroadcastService
{
    /**
     * Create a new broadcast.
     */
    public function create(int $userId, array $data): Broadcast
    {
        $subscription = auth()->user()->activeSubscription();
        
        $broadcast = Broadcast::create([
            'user_id' => $userId,
            'subscription_id' => $subscription?->id,
            'device_id' => $data['device_id'],
            'campaign_name' => $data['campaign_name'],
            'message_type' => $data['message_type'] ?? 'text',
            'message_content' => $data['message_content'] ?? '',
            'status' => 'draft',
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'recipient_selection_type' => $data['recipient_selection_type'] ?? 'individual',
            'contact_filter' => $data['contact_filter'] ?? null,
            'message_delay' => $data['message_delay'] ?? 3,
            'variables' => $data['variables'] ?? null,
            'media_url' => $data['media_url'] ?? null,
        ]);

        return $broadcast;
    }

    /**
     * Add recipients to broadcast.
     */
    public function addRecipients(Broadcast $broadcast, array $recipients): int
    {
        $recipientsData = [];
        
        foreach ($recipients as $recipient) {
            $contact = null;
            $phoneNumber = null;

            if (isset($recipient['contact_id'])) {
                $contact = Contact::find($recipient['contact_id']);
                $phoneNumber = $contact?->phone_number;
            } else {
                $phoneNumber = $recipient['phone_number'] ?? null;
            }

            if ($phoneNumber) {
                $recipientsData[] = [
                    'broadcast_id' => $broadcast->id,
                    'contact_id' => $contact?->id,
                    'phone_number' => $phoneNumber,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if (!empty($recipientsData)) {
            BroadcastRecipient::insert($recipientsData);
        }

        $totalRecipients = $broadcast->recipients()->count();
        $broadcast->update(['total_recipients' => $totalRecipients]);

        return count($recipientsData);
    }

    /**
     * Get recipients by selection type.
     */
    public function getRecipientsByType(Broadcast $broadcast): array
    {
        $type = $broadcast->recipient_selection_type;
        $filter = $broadcast->contact_filter ?? [];

        $query = Contact::where('user_id', $broadcast->user_id);

        switch ($type) {
            case 'tags':
                if (isset($filter['tags']) && !empty($filter['tags'])) {
                    $query->whereHas('tags', function (Builder $q) use ($filter) {
                        $q->whereIn('id', $filter['tags']);
                    });
                }
                break;

            case 'filtered':
                if (isset($filter['types']) && !empty($filter['types'])) {
                    $query->whereIn('type', $filter['types']);
                }
                break;

            case 'all':
                // Get all contacts for the user
                break;

            case 'imported':
                if (isset($filter['phone_numbers']) && !empty($filter['phone_numbers'])) {
                    $query->whereIn('phone_number', $filter['phone_numbers']);
                }
                break;

            case 'individual':
            default:
                if (isset($filter['contact_ids']) && !empty($filter['contact_ids'])) {
                    $query->whereIn('id', $filter['contact_ids']);
                }
                break;
        }

        $contacts = $query->get();
        
        return $contacts->map(fn($contact) => [
            'contact_id' => $contact->id,
            'phone_number' => $contact->phone_number,
            'name' => $contact->name,
        ])->toArray();
    }

    /**
     * Queue broadcast for sending.
     */
    public function queueBroadcast(Broadcast $broadcast, bool $sendNow = false): bool
    {
        try {
            if ($sendNow) {
                return $this->sendNow($broadcast);
            } else {
                return $this->scheduleForLater($broadcast);
            }
        } catch (Exception $e) {
            Log::error('Broadcast Queue Error: ' . $e->getMessage(), [
                'broadcast_id' => $broadcast->id,
                'user_id' => $broadcast->user_id,
            ]);
            
            $broadcast->update(['status' => 'failed']);
            return false;
        }
    }

    /**
     * Send broadcast immediately.
     */
    public function sendNow(Broadcast $broadcast): bool
    {
        try {
            $broadcast->update(['status' => 'queued']);

            $globalIndex = 0;
            $messageDelay = (int) ($broadcast->message_delay ?? 3);

            // Stream recipients in memory-safe chunks of 250
            $broadcast->recipients()
                ->where('status', 'pending')
                ->chunkById(250, function ($recipients) use ($broadcast, &$globalIndex, $messageDelay) {
                    $recipientIds = $recipients->pluck('id')->all();

                    // Bulk update status to queued in 1 query per chunk
                    BroadcastRecipient::whereIn('id', $recipientIds)->update(['status' => 'queued']);

                    foreach ($recipients as $recipient) {
                        $delay = $globalIndex * $messageDelay;
                        SendBroadcastJob::dispatch($broadcast, $recipient)
                            ->delay(now()->addSeconds($delay));
                        $globalIndex++;
                    }
                });

            return true;
        } catch (Exception $e) {
            Log::error('Send Now Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Schedule broadcast for later.
     */
    public function scheduleForLater(Broadcast $broadcast): bool
    {
        try {
            if (!$broadcast->scheduled_at) {
                throw new Exception('Scheduled time is required');
            }

            BroadcastSchedule::create([
                'broadcast_id' => $broadcast->id,
                'scheduled_at' => $broadcast->scheduled_at,
                'timezone' => $broadcast->contact_filter['timezone'] ?? 'UTC',
                'status' => 'pending',
            ]);

            $broadcast->update(['status' => 'scheduled']);

            // Queue the scheduler job
            ProcessBroadcastScheduleJob::dispatch($broadcast)
                ->delay($broadcast->scheduled_at);

            return true;
        } catch (Exception $e) {
            Log::error('Schedule For Later Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Personalize message content with variables.
     */
    public function personalizeContent(Broadcast $broadcast, array $contactData): string
    {
        $content = $broadcast->message_content;
        $myPhone = $broadcast->device?->phone_number ?? '';

        // Replace default placeholder styles: @name, @phone, @tag, @my-phone
        $defaultReplacements = [
            '@name' => $contactData['name'] ?? '',
            '@phone' => $contactData['phone'] ?? '',
            '@tag' => $contactData['tag'] ?? '',
            '@my-phone' => $myPhone,
            '@my_phone' => $myPhone,
            '{{my-phone}}' => $myPhone,
            '{{my_phone}}' => $myPhone,
            '{{name}}' => $contactData['name'] ?? '',
            '{{phone}}' => $contactData['phone'] ?? '',
            '{{tag}}' => $contactData['tag'] ?? '',
        ];

        foreach ($defaultReplacements as $placeholder => $value) {
            $content = str_replace($placeholder, $value, $content);
        }

        // Also support custom variables format if configured
        if ($broadcast->variables) {
            foreach ($broadcast->variables as $variable) {
                $content = str_replace('{{' . $variable . '}}', $contactData[$variable] ?? '', $content);
                $content = str_replace('@' . $variable, $contactData[$variable] ?? '', $content);
            }
        }

        return $content;
    }

    /**
     * Get broadcast statistics.
     */
    public function getStats(Broadcast $broadcast): array
    {
        $recipients = $broadcast->recipients();
        $logs = $broadcast->logs();

        return [
            'total' => $broadcast->total_recipients,
            'pending' => $recipients->where('status', 'pending')->count(),
            'queued' => $recipients->where('status', 'queued')->count(),
            'sent' => $recipients->where('status', 'sending')->count(),
            'delivered' => $broadcast->delivered_count,
            'failed' => $broadcast->failed_count,
            'success_count' => $broadcast->success_count,
            'success_rate' => $broadcast->successRate(),
            'failure_rate' => $broadcast->failureRate(),
            'delivery_rate' => $broadcast->deliveryRate(),
        ];
    }

    /**
     * Update recipient status.
     */
    public function updateRecipientStatus(
        Broadcast $broadcast,
        BroadcastRecipient $recipient,
        string $status,
        ?string $messageId = null,
        ?string $failureReason = null
    ): void {
        $recipient->update([
            'status' => $status,
            'message_id' => $messageId,
            'failed_reason' => $failureReason,
            'sent_at' => ($status === 'sending') ? now() : $recipient->sent_at,
            'delivered_at' => ($status === 'delivered') ? now() : $recipient->delivered_at,
        ]);

        // Update broadcast counters
        $this->updateBroadcastCounters($broadcast);
    }

    /**
     * Update broadcast counters.
     */
    public function updateBroadcastCounters(Broadcast $broadcast): void
    {
        $successCount = $broadcast->recipients()->whereIn('status', ['sent', 'delivered'])->count();
        $failedCount = $broadcast->recipients()->where('status', 'failed')->count();
        $deliveredCount = $broadcast->recipients()->where('status', 'delivered')->count();

        $broadcast->update([
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'delivered_count' => $deliveredCount,
        ]);

        // Check if broadcast is complete
        $pendingCount = $broadcast->recipients()->whereIn('status', ['pending', 'queued', 'sending'])->count();
        if ($pendingCount === 0) {
            $broadcast->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        }
    }

    /**
     * Get monthly broadcast usage for a user.
     */
    public function getMonthlyUsage(int $userId, int $year = null, int $month = null): int
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;

        $start = now()->createFromDate($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        return Broadcast::where('user_id', $userId)
            ->whereBetween('created_at', [$start, $end])
            ->sum('total_recipients');
    }

    /**
     * Check if user can send broadcast based on package limits.
     */
    public function canSendBroadcast(int $userId, int $totalRecipients): bool
    {
        $user = \App\Models\User::find($userId);
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return false;
        }

        $package = $subscription->package;

        // Basic package has 10 recipients per month limit
        if ($package->slug === 'basic') {
            $monthlyUsage = $this->getMonthlyUsage($userId);
            return ($monthlyUsage + $totalRecipients) <= 10;
        }

        // Pro package has 1000 recipients per month limit
        if ($package->slug === 'pro' || $package->slug === 'pro-ai' || $package->slug === 'smart-admission') {
            $monthlyUsage = $this->getMonthlyUsage($userId);
            return ($monthlyUsage + $totalRecipients) <= 1000;
        }

        // Business package has unlimited broadcasts
        return true;
    }

    /**
     * Cancel broadcast.
     */
    public function cancel(Broadcast $broadcast): bool
    {
        try {
            $broadcast->update(['status' => 'cancelled']);

            $broadcast->recipients()
                ->whereIn('status', ['pending', 'queued'])
                ->update(['status' => 'cancelled']);

            BroadcastSchedule::where('broadcast_id', $broadcast->id)
                ->where('status', 'pending')
                ->update(['status' => 'failed', 'error_message' => 'Cancelled by user']);

            return true;
        } catch (Exception $e) {
            Log::error('Cancel Broadcast Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Duplicate broadcast.
     */
    public function duplicate(Broadcast $broadcast): Broadcast
    {
        $newBroadcast = $broadcast->replicate();
        $newBroadcast->campaign_name = $broadcast->campaign_name . ' (Copy)';
        $newBroadcast->status = 'draft';
        $newBroadcast->sent_at = null;
        $newBroadcast->success_count = 0;
        $newBroadcast->failed_count = 0;
        $newBroadcast->delivered_count = 0;
        $newBroadcast->created_at = now();
        $newBroadcast->updated_at = now();
        $newBroadcast->save();

        return $newBroadcast;
    }

    /**
     * Delete broadcast.
     */
    public function delete(Broadcast $broadcast): bool
    {
        try {
            $broadcast->recipients()->delete();
            $broadcast->schedules()->delete();
            $broadcast->logs()->delete();
            $broadcast->delete();

            return true;
        } catch (Exception $e) {
            Log::error('Delete Broadcast Error: ' . $e->getMessage());
            return false;
        }
    }
}
