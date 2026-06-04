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
        $this->info("Found " . $campaigns->count() . " active follow-up campaign(s).");

        foreach ($campaigns as $campaign) {
            $user = $campaign->user;
            if (!$user) {
                $this->warn("Campaign #{$campaign->id} has no owner/user. Skipping.");
                continue;
            }

            $this->line("--------------------------------------------------");
            $this->info("Processing Campaign: '{$campaign->name}' (ID: {$campaign->id}) owned by User: '{$user->name}' (ID: {$user->id})");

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
                $this->warn("Campaign #{$campaign->id} exceeds subscription limit ({$campaignLimit}) for package '{$packageSlug}'. Skipping.");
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

            $this->line("Time delay threshold check: contacts must be inactive since: " . $threshold->toDateTimeString() . " ({$delayValue} {$delayUnit} ago)");

            // Fetch ALL contacts of this user to diagnose
            $allContacts = Contact::where('user_id', $user->id)->get();
            $this->line("Found " . $allContacts->count() . " total contacts for User '{$user->name}' (ID: {$user->id})");

            foreach ($allContacts as $contact) {
                $this->line("  Checking Contact: {$contact->name} ({$contact->phone_number}) [ID: {$contact->id}]");

                // Check blocked
                if ($contact->is_blocked) {
                    $this->line("    -> Skipped: Contact is blocked.");
                    continue;
                }

                // Check device_id
                if (empty($contact->device_id)) {
                    $this->line("    -> Skipped: Contact has no associated WhatsApp device (device_id is null/empty).");
                    continue;
                }

                // Check last interaction threshold
                if ($contact->last_interaction && $contact->last_interaction->gt($threshold)) {
                    $this->line("    -> Skipped: Last interaction was " . $contact->last_interaction->toDateTimeString() . ", which is newer than the delay threshold.");
                    continue;
                }

                // Ensure there is at least one message in the thread
                $lastMessage = Message::where('contact_id', $contact->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$lastMessage) {
                    $this->line("    -> Skipped: No messages found in the database for this contact.");
                    continue;
                }

                // If last message was inbound, then the customer replied! Skip enrolling
                if ($lastMessage->direction === 'inbound') {
                    $this->line("    -> Skipped: Last message in thread was sent by the customer (inbound).");
                    continue;
                }

                // Condition-based gating
                if ($campaign->run_condition === 'no_buy') {
                    $hasBuyerTag = $contact->tags()->where(function($q) {
                        $q->where('name', 'like', '%buy%')
                          ->orWhere('name', 'like', '%customer%')
                          ->orWhere('name', 'like', '%pelanggan%');
                    })->exists();
                    if ($hasBuyerTag) {
                        $this->line("    -> Skipped: Contact has a buyer/customer tag (run condition: no_buy).");
                        continue;
                    }
                }

                // Prevent duplicate enrollment
                $alreadyEnrolled = FollowUpCustomer::where('campaign_id', $campaign->id)
                    ->where('contact_id', $contact->id)
                    ->first();

                if ($alreadyEnrolled) {
                    $this->line("    -> Already Enrolled: Current status is '{$alreadyEnrolled->status}'.");
                    continue;
                }

                // Enroll customer
                FollowUpCustomer::create([
                    'user_id' => $user->id,
                    'campaign_id' => $campaign->id,
                    'contact_id' => $contact->id,
                    'follow_up_count' => 0,
                    'last_follow_up_at' => null,
                    'next_follow_up_at' => now(), // schedule immediately for processing
                    'status' => 'scheduled',
                ]);

                $this->info("    => SUCCESS: Enrolled Contact #{$contact->id} ({$contact->phone_number}) into Campaign '{$campaign->name}'");
            }
        }
    }

    /**
     * Process pending follow-up messages
     */
    protected function sendScheduledFollowUps()
    {
        $this->line("--------------------------------------------------");
        $this->info("Scanning queue for scheduled follow-ups...");

        $pending = FollowUpCustomer::whereIn('status', ['waiting', 'scheduled'])
            ->where('next_follow_up_at', '<=', now())
            ->get();

        $this->info("Found " . $pending->count() . " pending follow-up(s) ready to send.");

        foreach ($pending as $item) {
            $campaign = $item->campaign;
            $contact = $item->contact;
            $user = $item->user;

            $this->line("  Processing follow-up queue item #{$item->id} for Contact: {$contact->name} (Campaign: '{$campaign->name}')");

            if (!$campaign || !$contact || !$user) {
                $this->warn("    -> Missing campaign, contact, or user entity. Stopping follow-up.");
                $item->update([
                    'status' => 'stopped',
                    'next_follow_up_at' => null,
                ]);
                continue;
            }

            // Gating: Package check if follow ups enabled
            $subscription = $user->activeSubscription();
            $packageSlug = $subscription?->package?->slug ?? 'default';
            $enabled = config("package_features.{$packageSlug}.follow_up_enabled", false);
            if (!$enabled) {
                $this->warn("    -> Follow-up feature disabled for package '{$packageSlug}'. Stopping follow-up.");
                $item->update([
                    'status' => 'stopped',
                    'next_follow_up_at' => null,
                ]);
                continue;
            }

            if (!$campaign->is_active) {
                $this->warn("    -> Campaign is paused/inactive. Skipping.");
                continue;
            }

            // Stop Conditions Check
            // 1. Customer replied? Let's check if there is an inbound message since the last follow up
            $sinceTime = $item->last_follow_up_at ?: $item->created_at;
            $lastInbound = Message::where('contact_id', $contact->id)
                ->where('direction', 'inbound')
                ->where('created_at', '>', $sinceTime)
                ->exists();

            if ($lastInbound) {
                $item->update([
                    'status' => 'replied',
                    'next_follow_up_at' => null,
                ]);
                $this->info("    => Customer replied! Status updated to 'replied'.");
                continue;
            }

            // 2. Blocked or Tagged as customer
            if ($contact->is_blocked) {
                $this->warn("    -> Contact is blocked. Stopping follow-up.");
                $item->update([
                    'status' => 'stopped',
                    'next_follow_up_at' => null,
                ]);
                continue;
            }

            $hasBuyerTag = $contact->tags()->where(function($q) {
                $q->where('name', 'like', '%buy%')
                  ->orWhere('name', 'like', '%customer%')
                  ->orWhere('name', 'like', '%pelanggan%');
            })->exists();

            if ($hasBuyerTag) {
                $item->update([
                    'status' => 'converted',
                    'next_follow_up_at' => null,
                ]);
                $this->info("    => Customer converted (has buyer tag). Status updated to 'converted'.");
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
                $this->line("    -> Already reached maximum follow-up count ({$item->follow_up_count}/{$maxFollowUpLimit}). Completing.");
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
            $this->line("    -> Generating message from AI Engine (Step {$nextCount}/{$maxFollowUpLimit})...");
            $messageText = $this->engine->generateFollowUpMessage($user, $contact, $campaign, $nextCount, $previousMessages);

            if (empty($messageText)) {
                $this->error("    -> Failed to generate follow-up message text.");
                continue;
            }

            $this->line("    -> Message generated: \"{$messageText}\"");

            // Get device
            $device = $contact->device;
            if (!$device || $device->status !== 'connected') {
                $this->error("    -> WhatsApp Device '{$device->session_name}' is not connected/online. Skipping.");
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
                    $this->info("    => Message successfully sent via Evolution API.");
                } else {
                    $this->error('    => Evolution API return error: ' . ($result['error'] ?? 'Unknown error'));
                }
            } catch (\Exception $e) {
                $this->error('    => Evolution API Exception: ' . $e->getMessage());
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

            $this->info("    => Saved log and updated status to '{$newStatus}'.");
        }
    }
}

