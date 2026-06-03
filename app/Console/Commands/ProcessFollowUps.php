<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FollowUpCampaign;
use App\Models\FollowUpCustomer;
use App\Models\FollowUpLog;
use App\Models\Contact;
use App\Models\Message;
use App\Services\AI\FollowUpEngine;
use App\Services\MessageService;
use App\Services\EvolutionApiService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProcessFollowUps extends Command
{
    protected $signature = 'nexabot:process-follow-ups';
    protected $description = 'Process all active AI Follow Up campaigns and send messages';

    protected FollowUpEngine $engine;
    protected MessageService $messageService;
    protected EvolutionApiService $evolutionService;

    public function __construct(
        FollowUpEngine $engine,
        MessageService $messageService,
        EvolutionApiService $evolutionService
    ) {
        parent::__construct();
        $this->engine = $engine;
        $this->messageService = $messageService;
        $this->evolutionService = $evolutionService;
    }

    public function handle()
    {
        $this->info('Starting AI Follow Up processing...');

        // 1. Enroll eligible contacts into campaigns
        $this->enrollContacts();

        // 2. Process scheduled/waiting follow ups
        $this->sendScheduledFollowUps();

        $this->info('AI Follow Up processing complete.');
        return 0;
    }

    /**
     * Scan active campaigns and enroll contacts that have gone quiet
     */
    protected function enrollContacts()
    {
        $campaigns = FollowUpCampaign::where('is_active', true)->get();

        foreach ($campaigns as $campaign) {
            $user = $campaign->user;
            if (!$user) continue;

            // Enforce plan limit for campaigns count
            $subscription = $user->activeSubscription();
            $packageSlug = $subscription?->package?->slug ?? 'default';
            $campaignLimit = config("package_features.{$packageSlug}.follow_up_campaigns_max", 0);

            // Get user's active campaigns ordered by creation
            $userCampaigns = FollowUpCampaign::where('user_id', $user->id)
                ->where('is_active', true)
                ->orderBy('created_at', 'asc')
                ->pluck('id')
                ->toArray();

            // If campaign is outside limit, skip it
            if (array_search($campaign->id, $userCampaigns) >= $campaignLimit) {
                continue;
            }

            // Calculate threshold time
            $delayValue = $campaign->delay_value;
            $delayUnit = $campaign->delay_unit;
            
            // Basic plan has a fixed delay of 24 hours
            if ($packageSlug === 'basic') {
                $delayValue = 24;
                $delayUnit = 'hours';
            }

            $threshold = now();
            if ($delayUnit === 'minutes') {
                $threshold = $threshold->subMinutes($delayValue);
            } elseif ($delayUnit === 'hours') {
                $threshold = $threshold->subHours($delayValue);
            } else {
                $threshold = $threshold->subDays($delayValue);
            }

            // Get contacts belonging to this tenant with active devices
            $contacts = Contact::where('user_id', $user->id)
                ->where('is_blocked', false)
                ->whereNotNull('device_id')
                ->where(function($query) use ($threshold) {
                    $query->where('last_interaction', '<=', $threshold)
                          ->orWhereNull('last_interaction');
                })
                ->get();

            foreach ($contacts as $contact) {
                // Ensure there is at least one message in the thread
                $lastMessage = Message::where('contact_id', $contact->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$lastMessage) continue;

                // Stop conditions / Gating check
                // 1. If last message was inbound, then the customer replied! Skip enrolling or stop them if they replied.
                if ($lastMessage->direction === 'inbound') {
                    continue;
                }

                // 2. Condition-based gating
                if ($campaign->run_condition === 'no_buy') {
                    // Check if tagged as customer or buyer
                    $hasBuyerTag = $contact->tags()->where(function($q) {
                        $q->where('name', 'like', '%buy%')
                          ->orWhere('name', 'like', '%customer%')
                          ->orWhere('name', 'like', '%pelanggan%');
                    })->exists();
                    if ($hasBuyerTag) continue;
                }

                // 3. Prevent duplicate enrollment
                $alreadyEnrolled = FollowUpCustomer::where('campaign_id', $campaign->id)
                    ->where('contact_id', $contact->id)
                    ->exists();

                if ($alreadyEnrolled) continue;

                // Enroll customer
                FollowUpCustomer::create([
                    'user_id' => $user->id,
                    'campaign_id' => $campaign->id,
                    'contact_id' => $contact->id,
                    'follow_up_count' => 0,
                    'last_follow_up_at' => null,
                    'next_follow_up_at' => now(), // schedule immediately for check
                    'status' => 'scheduled',
                ]);

                $this->info("Enrolled Contact #{$contact->id} ({$contact->phone_number}) into Campaign #{$campaign->id}");
            }
        }
    }

    /**
     * Process pending follow-up messages
     */
    protected function sendScheduledFollowUps()
    {
        $pending = FollowUpCustomer::whereIn('status', ['waiting', 'scheduled'])
            ->where('next_follow_up_at', '<=', now())
            ->get();

        foreach ($pending as $item) {
            $campaign = $item->campaign;
            $contact = $item->contact;
            $user = $item->user;

            if (!$campaign || !$contact || !$user) {
                $item->update(['status' => 'stopped']);
                continue;
            }

            // Gating: Package check if follow ups enabled
            $subscription = $user->activeSubscription();
            $packageSlug = $subscription?->package?->slug ?? 'default';
            $enabled = config("package_features.{$packageSlug}.follow_up_enabled", false);
            if (!$enabled || !$campaign->is_active) {
                $item->update(['status' => 'stopped']);
                continue;
            }

            // Stop Conditions Check
            // 1. Customer replied? Let's check if there is an inbound message since the last follow up
            $lastInbound = Message::where('contact_id', $contact->id)
                ->where('direction', 'inbound')
                ->where(function($query) use ($item) {
                    if ($item->last_follow_up_at) {
                        $query->where('created_at', '>', $item->last_follow_up_at);
                    }
                })
                ->exists();

            if ($lastInbound) {
                $item->update(['status' => 'replied']);
                $this->info("Customer #{$contact->id} replied. Stopped follow up.");
                continue;
            }

            // 2. Blocked or Tagged as customer
            if ($contact->is_blocked) {
                $item->update(['status' => 'stopped']);
                continue;
            }

            $hasBuyerTag = $contact->tags()->where(function($q) {
                $q->where('name', 'like', '%buy%')
                  ->orWhere('name', 'like', '%customer%')
                  ->orWhere('name', 'like', '%pelanggan%');
            })->exists();

            if ($hasBuyerTag) {
                $item->update(['status' => 'converted']);
                $this->info("Customer #{$contact->id} converted. Stopped follow up.");
                continue;
            }

            // 3. Max follow ups limit check
            $maxFollowUpLimit = $campaign->max_follow_up;
            // Enforce plan limits
            $planMax = config("package_features.{$packageSlug}.follow_up_steps_max", 1);
            if ($maxFollowUpLimit > $planMax) {
                $maxFollowUpLimit = $planMax;
            }

            if ($item->follow_up_count >= $maxFollowUpLimit) {
                $item->update(['status' => 'completed']);
                continue;
            }

            // All clear! Let's generate and send the follow up message.
            $nextCount = $item->follow_up_count + 1;
            
            // Retrieve previous messages sent under this campaign
            $previousMessages = FollowUpLog::where('follow_up_customer_id', $item->id)
                ->orderBy('sent_at', 'asc')
                ->pluck('message_text')
                ->toArray();

            // Generate message
            $messageText = $this->engine->generateFollowUpMessage($user, $contact, $campaign, $nextCount, $previousMessages);

            if (empty($messageText)) {
                $this->error("Failed to generate follow up message for customer #{$contact->id}");
                continue;
            }

            // Get device
            $device = $contact->device;
            if (!$device || $device->status !== 'connected') {
                $this->error("Device for contact #{$contact->id} is not connected");
                continue;
            }

            // Send via MessageService
            $message = $this->messageService->sendMessage($device, $contact, $messageText);

            // Send to WhatsApp API
            $sent = false;
            try {
                $result = $this->evolutionService->sendMessage(
                    $device->session_name,
                    $contact->phone_number,
                    $messageText
                );

                if (isset($result['success']) && $result['success']) {
                    $this->messageService->markAsSent($message, $result['waMessageId'] ?? null);
                    $sent = true;
                } else {
                    Log::error('FollowUp send via Evolution failed: ' . ($result['error'] ?? 'Unknown error'));
                }
            } catch (\Exception $e) {
                Log::error('FollowUp send via Evolution Exception: ' . $e->getMessage());
            }

            // Create Log
            FollowUpLog::create([
                'user_id' => $user->id,
                'campaign_id' => $campaign->id,
                'follow_up_customer_id' => $item->id,
                'contact_id' => $contact->id,
                'message_text' => $messageText,
                'sent_at' => now(),
                'status' => $sent ? 'success' : 'failed',
            ]);

            // Update item details
            $delayValue = $campaign->delay_value;
            $delayUnit = $campaign->delay_unit;
            if ($packageSlug === 'basic') {
                $delayValue = 24;
                $delayUnit = 'hours';
            }

            $nextTime = now();
            if ($delayUnit === 'minutes') {
                $nextTime = $nextTime->addMinutes($delayValue);
            } elseif ($delayUnit === 'hours') {
                $nextTime = $nextTime->addHours($delayValue);
            } else {
                $nextTime = $nextTime->addDays($delayValue);
            }

            $newStatus = ($nextCount >= $maxFollowUpLimit) ? 'completed' : 'waiting';

            $item->update([
                'follow_up_count' => $nextCount,
                'last_follow_up_at' => now(),
                'next_follow_up_at' => ($newStatus === 'completed') ? null : $nextTime,
                'status' => $newStatus,
            ]);

            $this->info("Sent follow-up #{$nextCount} to {$contact->phone_number}");
        }
    }
}
