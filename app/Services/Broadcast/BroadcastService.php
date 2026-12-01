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
            'message_delay' => max(
                \App\Models\BroadcastSetting::MIN_SEND_DELAY,
                (int) ($data['message_delay'] ?? $data['send_delay_seconds'] ?? \App\Models\BroadcastSetting::DEFAULT_SEND_DELAY)
            ),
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

            $owner = $broadcast->user;
            $setting = \App\Models\BroadcastSetting::forOwner($owner);
            $interDelay = max(\App\Models\BroadcastSetting::MIN_SEND_DELAY, $setting->effectiveDelaySeconds(), (int) ($broadcast->message_delay ?? 0));
            $intraDelay = $setting->effectiveIntraMessageDelaySeconds();
            $jitterEnabled = (bool) $setting->jitter_enabled;
            $sequentialMessages = $broadcast->getSequentialMessages();
            $sequentialMediaUrls = $broadcast->getSequentialMediaUrls();
            $totalSequences = count($sequentialMessages);

            $totalRecipients = 0;
            $totalMessagesDispatched = 0;
            $deviceCounts = [];
            $cumulativeDelayByDevice = [];

            // Stream recipients in memory-safe chunks of 250
            $broadcast->recipients()
                ->where('status', 'pending')
                ->chunkById(250, function ($recipients) use (
                    $broadcast,
                    $interDelay,
                    $intraDelay,
                    $jitterEnabled,
                    $sequentialMessages,
                    $sequentialMediaUrls,
                    $totalSequences,
                    &$totalRecipients,
                    &$totalMessagesDispatched,
                    &$deviceCounts,
                    &$cumulativeDelayByDevice
                ) {
                    $recipientIds = $recipients->pluck('id')->all();

                    // Bulk update status to queued in 1 query per chunk
                    BroadcastRecipient::whereIn('id', $recipientIds)->update(['status' => 'queued']);

                    foreach ($recipients as $recipient) {
                        $deviceId = (int) ($recipient->whatsapp_device_id ?? $broadcast->device_id ?? 0);

                        foreach ($sequentialMessages as $seqIdx => $msgBody) {
                            $msgIdx = $deviceCounts[$deviceId] ?? 0;

                            if ($msgIdx === 0) {
                                $delay = 0;
                                $cumulativeDelayByDevice[$deviceId] = 0;
                            } else {
                                $stepDelay = ($seqIdx > 0) ? $intraDelay : $interDelay;
                                $jitter = $jitterEnabled ? random_int(0, (int) ceil($stepDelay * 0.30)) : 0;
                                $cumulativeDelayByDevice[$deviceId] += $stepDelay + $jitter;
                                $delay = $cumulativeDelayByDevice[$deviceId];
                            }

                            SendBroadcastJob::dispatch(
                                $broadcast,
                                $recipient,
                                $msgBody,
                                $seqIdx + 1,
                                $totalSequences,
                                $sequentialMediaUrls[$seqIdx] ?? null
                            )->delay(now()->addSeconds($delay));

                            $deviceCounts[$deviceId] = $msgIdx + 1;
                            $totalMessagesDispatched++;
                        }

                        $totalRecipients++;
                    }
                });

            $maxDelaySeconds = !empty($cumulativeDelayByDevice) ? max($cumulativeDelayByDevice) : 0;

            Log::info('Broadcast queued for sending', [
                'broadcast_id' => $broadcast->id,
                'user_id' => $broadcast->user_id,
                'recipients_count' => $totalRecipients,
                'messages_per_recipient' => $totalSequences,
                'total_messages' => $totalMessagesDispatched,
                'delay_seconds' => $interDelay,
                'intra_message_delay_seconds' => $intraDelay,
                'jitter_enabled' => $jitterEnabled,
                'device_count' => count($deviceCounts),
                'estimated_finish_at' => now()->addSeconds($maxDelaySeconds)->toIso8601String(),
            ]);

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

            Log::info('Broadcast scheduled', [
                'broadcast_id' => $broadcast->id,
                'user_id' => $broadcast->user_id,
                'recipients_count' => $broadcast->total_recipients,
                'scheduled_at' => $broadcast->scheduled_at,
            ]);

            return true;
        } catch (Exception $e) {
            Log::error('Schedule For Later Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Personalize message content with variables.
     */
    public function personalizeContent(Broadcast $broadcast, array $contactData, ?string $overrideContent = null): string
    {
        $content = $overrideContent ?? (string) $broadcast->message_content;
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
        if (is_array($broadcast->variables)) {
            foreach ($broadcast->variables as $variable) {
                if (!is_string($variable) || $variable === '') {
                    continue;
                }
                $content = str_replace('{{' . $variable . '}}', (string) ($contactData[$variable] ?? ''), $content);
                $content = str_replace('@' . $variable, (string) ($contactData[$variable] ?? ''), $content);
            }
        }

        return $content;
    }

    /**
     * Get broadcast statistics.
     */
    public function getStats(Broadcast $broadcast): array
    {
        $pendingRecipients = $broadcast->recipients()->where('status', 'pending')->count();
        $queuedRecipients = $broadcast->recipients()->where('status', 'queued')->count();
        $sendingRecipients = $broadcast->recipients()->where('status', 'sending')->count();
        $deliveredRecipients = $broadcast->recipients()->where('status', 'delivered')->count();
        $failedRecipients = $broadcast->recipients()->where('status', 'failed')->count();

        $messagesPerRecipient = max(1, (int) ($broadcast->messages_per_recipient ?? 1));
        $totalMessages = $broadcast->total_recipients * $messagesPerRecipient;

        $deliveredLogs = $broadcast->logs()->where('status', 'delivered')->count();
        $failedLogs = $broadcast->logs()->where('status', 'failed')->count();

        $deliveredMessages = $deliveredLogs > 0 ? $deliveredLogs : ($deliveredRecipients * $messagesPerRecipient);
        $failedMessages = $failedLogs > 0 ? $failedLogs : ($failedRecipients * $messagesPerRecipient);
        $pendingMessages = $pendingRecipients * $messagesPerRecipient;
        $queuedMessages = max(0, $totalMessages - $pendingMessages - $deliveredMessages - $failedMessages);

        return [
            'total' => $broadcast->total_recipients,
            'pending' => $pendingRecipients,
            'queued' => $queuedRecipients + $sendingRecipients,
            'sent' => $sendingRecipients,
            'delivered' => $broadcast->delivered_count,
            'failed' => $broadcast->failed_count,
            'success_count' => $broadcast->success_count,
            'success_rate' => $broadcast->successRate(),
            'failure_rate' => $broadcast->failureRate(),
            'delivery_rate' => $broadcast->deliveryRate(),
            'messages_per_recipient' => $messagesPerRecipient,
            'total_messages' => $totalMessages,
            'pending_messages' => $pendingMessages,
            'queued_messages' => $queuedMessages,
            'delivered_messages' => $deliveredMessages,
            'failed_messages' => $failedMessages,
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

            Log::info('Broadcast completed (sent)', [
                'broadcast_id' => $broadcast->id,
                'user_id' => $broadcast->user_id,
                'delivered_count' => $deliveredCount,
                'failed_count' => $failedCount,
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
            ->whereIn('status', ['queued', 'sending', 'sent'])
            ->whereBetween('created_at', [$start, $end])
            ->sum('total_recipients');
    }

    /**
     * Count broadcast messages sent or queued today for a specific WhatsApp device (app timezone).
     */
    public function getDeviceDailyUsage(int $deviceId): int
    {
        $start = now()->startOfDay();
        $end = now()->endOfDay();

        $deliveredLogs = \App\Models\BroadcastLog::where('device_id', $deviceId)
            ->where('status', 'delivered')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $deliveredRecipients = BroadcastRecipient::join('broadcasts', 'broadcast_recipients.broadcast_id', '=', 'broadcasts.id')
            ->where('broadcasts.device_id', $deviceId)
            ->whereIn('broadcast_recipients.status', ['sent', 'delivered'])
            ->whereBetween('broadcast_recipients.updated_at', [$start, $end])
            ->count();

        $queuedRows = BroadcastRecipient::join('broadcasts', 'broadcast_recipients.broadcast_id', '=', 'broadcasts.id')
            ->where('broadcasts.device_id', $deviceId)
            ->whereIn('broadcast_recipients.status', ['queued', 'sending'])
            ->whereBetween('broadcast_recipients.updated_at', [$start, $end])
            ->select('broadcasts.variables')
            ->get();

        $queuedMessages = 0;
        foreach ($queuedRows as $row) {
            $vars = is_array($row->variables) ? $row->variables : (json_decode((string) $row->variables, true) ?: []);
            $extraCount = is_array($vars['extra_messages'] ?? null) ? count($vars['extra_messages']) : 0;
            $queuedMessages += 1 + $extraCount;
        }

        return max($deliveredLogs, $deliveredRecipients) + $queuedMessages;
    }

    /**
     * Check whether a device has reached its configured daily broadcast limit.
     */
    public function isDeviceDailyLimitReached(int $deviceId, ?\App\Models\User $owner = null): bool
    {
        $setting = \App\Models\BroadcastSetting::forOwner($owner);
        $limit = max(1, (int) $setting->daily_limit_per_device);

        return $this->getDeviceDailyUsage($deviceId) >= $limit;
    }

    /**
     * Check if user can send broadcast based on package limits.
     */
    public function canSendBroadcast(int $userId, int $totalRecipients): bool
    {
        $user = \App\Models\User::find($userId);
        if (!$user) {
            return false;
        }

        $entitlements = app(\App\Services\EntitlementService::class);
        if (!$entitlements->can($user, 'broadcast_enabled')) {
            return false;
        }

        $maxRecipients = $entitlements->limit($user, 'broadcast_recipients_max', 0);
        if ($maxRecipients >= 999999) {
            return true;
        }
        if ($maxRecipients <= 0) {
            return false;
        }

        $monthlyUsage = $this->getMonthlyUsage($userId);
        return ($monthlyUsage + $totalRecipients) <= $maxRecipients;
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

        $recipients = $broadcast->recipients()->get();
        foreach ($recipients as $recipient) {
            BroadcastRecipient::create([
                'broadcast_id' => $newBroadcast->id,
                'contact_id' => $recipient->contact_id,
                'phone_number' => $recipient->phone_number,
                'whatsapp_device_id' => $recipient->whatsapp_device_id,
                'status' => 'pending',
            ]);
        }

        $newBroadcast->update(['total_recipients' => $recipients->count()]);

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
