<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FollowUpCampaign;
use App\Models\FollowUpCustomer;
use App\Models\FollowUpLog;
use App\Models\Contact;
use App\Models\Message;
use App\Services\AI\FollowUpEngine;
use App\Services\EntitlementService;
use App\Services\MessageService;
use App\Services\EvolutionApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProcessFollowUps extends Command
{
    protected $signature = 'nexabot:process-follow-ups';
    protected $description = 'Process all active AI Follow Up campaigns and send messages';

    protected FollowUpEngine $engine;
    protected MessageService $messageService;
    protected EvolutionApiService $evolutionService;
    protected array $userEntitlementsCache = [];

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

    protected function resolveUserEntitlements(\App\Models\User $user): array
    {
        if (isset($this->userEntitlementsCache[$user->id])) {
            return $this->userEntitlementsCache[$user->id];
        }

        $entitlements = app(EntitlementService::class);
        $packageSlug = $entitlements->plan($user)?->slug ?? 'default';
        $isProOrHigher = $entitlements->can($user, 'broadcast_enabled');
        $adaptiveAllowed = $entitlements->can($user, 'followup_adaptive_ai');

        return $this->userEntitlementsCache[$user->id] = [
            'package_slug' => $packageSlug,
            'enabled' => $entitlements->can($user, 'followup_enabled'),
            'campaigns_max' => $entitlements->limit($user, 'followup_campaigns_max', 0),
            'steps_max' => $entitlements->limit($user, 'followup_steps_max', 1),
            'delay_fixed' => !$isProOrHigher,
            'max_cycles' => $adaptiveAllowed ? 999999 : ($isProOrHigher ? 3 : 1),
        ];
    }

    public function handle()
    {
        $this->userEntitlementsCache = [];
        $this->info('Starting AI Follow Up processing...');

        // 1. Check if any active customers have replied
        $this->checkCustomerReplies();

        // 2. Enroll eligible contacts into campaigns
        $this->enrollContacts();

        // 3. Process scheduled/waiting follow ups
        $this->sendScheduledFollowUps();

        $this->info('AI Follow Up processing complete.');
        return 0;
    }

    /**
     * Check if any active follow-up customers have replied to update their status immediately
     */
    protected function checkCustomerReplies()
    {
        $this->info("Checking for new customer replies...");
        
        $activeCustomers = FollowUpCustomer::whereIn('status', ['waiting', 'scheduled'])->get();
        
        foreach ($activeCustomers as $item) {
            $contact = $item->contact;
            if (!$contact) continue;
            
            $sinceTime = $item->last_follow_up_at ?: $item->updated_at;
            $lastInbound = Message::where('contact_id', $contact->id)
                ->where('direction', 'inbound')
                ->where('created_at', '>', $sinceTime)
                ->exists();

            if ($lastInbound) {
                $item->update([
                    'status' => 'replied',
                    'next_follow_up_at' => null,
                ]);
                $this->info("  => Contact '{$contact->name}' (#{$contact->id}) replied. Status updated to 'replied'.");
            }
        }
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

            // Enforce plan limit for campaigns count (EntitlementService)
            $ent = $this->resolveUserEntitlements($user);
            $packageSlug = $ent['package_slug'];
            $campaignLimit = $ent['campaigns_max'];

            if (!$ent['enabled'] || $campaignLimit <= 0) {
                Log::warning('ProcessFollowUps: skipping campaign enrollment, follow-up disabled or limit 0', [
                    'campaign_id' => $campaign->id,
                    'user_id' => $user->id,
                    'follow_up_customer_id' => null,
                    'reason' => 'package_followup_disabled',
                ]);
                $this->warn("Campaign #{$campaign->id} disabled for package '{$packageSlug}'. Skipping.");
                continue;
            }

            if ($campaignLimit < 999999) {
                $userCampaigns = FollowUpCampaign::where('user_id', $user->id)
                    ->where('is_active', true)
                    ->orderBy('created_at', 'asc')
                    ->pluck('id')
                    ->toArray();

                $pos = array_search($campaign->id, $userCampaigns);
                if ($pos === false || $pos >= $campaignLimit) {
                    Log::warning('ProcessFollowUps: skipping campaign enrollment, campaign limit exceeded', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => null,
                        'reason' => 'campaign_limit_exceeded',
                    ]);
                    $this->warn("Campaign #{$campaign->id} exceeds subscription limit ({$campaignLimit}) for package '{$packageSlug}'. Skipping.");
                    continue;
                }
            }

            // Calculate threshold time
            $delayValue = $campaign->delay_value;
            $delayUnit = $campaign->delay_unit;

            // Basic plan has a fixed delay of 24 hours
            if ($ent['delay_fixed']) {
                $delayValue = 24;
                $delayUnit = 'hours';
            }

            $enrolledCount = 0;
            $restartedCount = 0;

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

                // Prevent duplicate enrollment or restart cycle if conditions match
                $alreadyEnrolled = FollowUpCustomer::where('campaign_id', $campaign->id)
                    ->where('contact_id', $contact->id)
                    ->first();

                if ($alreadyEnrolled) {
                    $canRestart = false;
                    if (($campaign->follow_up_mode ?? 'once') === 'continuous' && $alreadyEnrolled->status === 'replied') {
                        $maxCycles = $campaign->max_cycles ?? 1;
                        $packageMaxCycles = $ent['max_cycles'];
                        if ($packageMaxCycles < 999999 && $maxCycles > $packageMaxCycles) {
                            $maxCycles = $packageMaxCycles;
                        }

                        if ($maxCycles >= 999999 || $alreadyEnrolled->cycle_count < $maxCycles) {
                            $canRestart = true;
                        }
                    }

                    if ($canRestart) {
                        $newCycle = $alreadyEnrolled->cycle_count + 1;
                        $this->info("    => Restarting follow-up cycle for Contact #{$contact->id} (Cycle: {$newCycle}/{$maxCycles})");

                        $alreadyEnrolled->update([
                            'cycle_count' => $newCycle,
                            'follow_up_count' => $campaign->reset_on_reply ? 0 : $alreadyEnrolled->follow_up_count,
                            'last_follow_up_at' => null,
                            'next_follow_up_at' => now(),
                            'status' => 'scheduled',
                        ]);
                        $restartedCount++;
                        continue;
                    }

                    $this->line("    -> Already Enrolled: Current status is '{$alreadyEnrolled->status}'.");
                    continue;
                }

                // Enroll customer
                FollowUpCustomer::create([
                    'user_id' => $user->id,
                    'campaign_id' => $campaign->id,
                    'contact_id' => $contact->id,
                    'follow_up_count' => 0,
                    'cycle_count' => 0,
                    'last_follow_up_at' => null,
                    'next_follow_up_at' => now(), // schedule immediately for processing
                    'status' => 'scheduled',
                ]);

                // Find custom status matching "Follow Up"
                $followUpStatus = \App\Models\LeadStatus::where('user_id', $user->id)
                    ->where(function($q) {
                        $q->where('name', 'like', '%follow%')
                          ->orWhere('name', 'like', '%tindak lanjut%');
                    })
                    ->first();

                $updateData = [];
                if ($followUpStatus) {
                    $updateData['lead_status_id'] = $followUpStatus->id;
                    $updateData['lead_status'] = $followUpStatus->name;
                } else {
                    $updateData['lead_status'] = 'Follow Up';
                }

                $contact->update($updateData);

                $statusName = $followUpStatus ? $followUpStatus->name : 'Follow Up';
                \App\Models\ContactActivity::create([
                    'contact_id'    => $contact->id,
                    'user_id'       => $user->id,
                    'activity_type' => 'status_change',
                    'description'   => "Lead dipindahkan ke **{$statusName}** secara otomatis (Masuk Campaign)",
                ]);

                $enrolledCount++;
                $this->info("    => SUCCESS: Enrolled Contact #{$contact->id} ({$contact->phone_number}) into Campaign '{$campaign->name}'");
            }

            if ($enrolledCount > 0 || $restartedCount > 0) {
                Log::info('ProcessFollowUps: campaign enrollment summary', [
                    'campaign_id' => $campaign->id,
                    'user_id' => $user->id,
                    'follow_up_customer_id' => null,
                    'reason' => 'enrollment_batch_complete',
                    'enrolled_count' => $enrolledCount,
                    'restarted_count' => $restartedCount,
                ]);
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

        foreach ($pending as $pendingItem) {
            $lock = Cache::lock('followup-customer:' . $pendingItem->id, 120);
            if (!$lock->get()) {
                Log::info('ProcessFollowUps: skipped customer due to active lock', [
                    'campaign_id' => $pendingItem->campaign_id,
                    'user_id' => $pendingItem->user_id,
                    'follow_up_customer_id' => $pendingItem->id,
                    'reason' => 'customer_lock_busy',
                ]);
                continue;
            }

            try {
                $item = $pendingItem->fresh();
                if (!$item || !in_array($item->status, ['waiting', 'scheduled'], true) || !$item->next_follow_up_at || $item->next_follow_up_at->gt(now())) {
                    Log::info('ProcessFollowUps: skipped customer after lock re-fetch', [
                        'campaign_id' => $item?->campaign_id ?? $pendingItem->campaign_id,
                        'user_id' => $item?->user_id ?? $pendingItem->user_id,
                        'follow_up_customer_id' => $pendingItem->id,
                        'reason' => 'already_processed_or_rescheduled',
                    ]);
                    continue;
                }

                $campaign = $item->campaign;
                $contact = $item->contact;
                $user = $item->user;

                $this->line("  Processing follow-up queue item #{$item->id} for Contact: " . ($contact?->name ?? 'N/A') . " (Campaign: '" . ($campaign?->name ?? 'N/A') . "')");

                if (!$campaign || !$contact || !$user) {
                    $this->warn("    -> Missing campaign, contact, or user entity. Stopping follow-up.");
                    Log::warning('ProcessFollowUps: missing entity, stopping customer', [
                        'campaign_id' => $item->campaign_id,
                        'user_id' => $item->user_id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => 'missing_entity',
                    ]);
                    $item->update([
                        'status' => 'stopped',
                        'next_follow_up_at' => null,
                    ]);
                    continue;
                }

                // Gating: Package check via EntitlementService (cached per user per run)
                $ent = $this->resolveUserEntitlements($user);
                $packageSlug = $ent['package_slug'];
                if (!$ent['enabled']) {
                    $this->warn("    -> Follow-up feature disabled for package '{$packageSlug}'. Stopping follow-up.");
                    Log::warning('ProcessFollowUps: package follow-up disabled, stopping customer', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => 'package_followup_disabled',
                    ]);
                    $item->update([
                        'status' => 'stopped',
                        'next_follow_up_at' => null,
                    ]);
                    continue;
                }

                // Gating: check if campaign exceeds package limit (treat 999999 as unlimited)
                $campaignLimit = $ent['campaigns_max'];
                if ($campaignLimit <= 0) {
                    Log::warning('ProcessFollowUps: campaign limit is 0, skipping execution', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => 'campaign_limit_exceeded',
                    ]);
                    continue;
                }

                if ($campaignLimit < 999999) {
                    $userCampaigns = FollowUpCampaign::where('user_id', $user->id)
                        ->where('is_active', true)
                        ->orderBy('created_at', 'asc')
                        ->pluck('id')
                        ->toArray();

                    $pos = array_search($campaign->id, $userCampaigns);
                    if ($pos === false || $pos >= $campaignLimit) {
                        $this->warn("    -> Campaign #{$campaign->id} exceeds subscription limit ({$campaignLimit}) for package '{$packageSlug}'. Skipping execution.");
                        Log::warning('ProcessFollowUps: campaign exceeds subscription limit', [
                            'campaign_id' => $campaign->id,
                            'user_id' => $user->id,
                            'follow_up_customer_id' => $item->id,
                            'reason' => 'campaign_limit_exceeded',
                        ]);
                        continue;
                    }
                }

                if (!$campaign->is_active) {
                    $this->warn("    -> Campaign is paused/inactive. Skipping.");
                    Log::info('ProcessFollowUps: campaign paused/inactive', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => 'campaign_paused',
                    ]);
                    continue;
                }

                // Stop Conditions Check
                $sinceTime = $item->last_follow_up_at ?: $item->updated_at;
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

                // 3. Max follow ups limit check (treat 999999 as unlimited)
                $maxFollowUpLimit = $campaign->max_follow_up;
                $planMax = $ent['steps_max'];
                if ($planMax < 999999 && $maxFollowUpLimit > $planMax) {
                    $maxFollowUpLimit = $planMax;
                }

                if ($maxFollowUpLimit < 999999 && $item->follow_up_count >= $maxFollowUpLimit) {
                    $maxCycles = $campaign->max_cycles ?? 1;
                    $packageMaxCycles = $ent['max_cycles'];
                    if ($packageMaxCycles < 999999 && $maxCycles > $packageMaxCycles) {
                        $maxCycles = $packageMaxCycles;
                    }

                    Log::info('ProcessFollowUps: follow-up step limit reached', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => 'step_limit_reached',
                    ]);

                    if (($campaign->follow_up_mode ?? 'once') === 'continuous' && ($maxCycles >= 999999 || $item->cycle_count < $maxCycles)) {
                        $this->line("    -> Reached max follow-ups for this cycle ({$item->follow_up_count}/{$maxFollowUpLimit}). Waiting for reply to restart next cycle ({$item->cycle_count}/{$maxCycles}).");
                        $item->update([
                            'status' => 'waiting',
                            'next_follow_up_at' => now()->addMinutes(30),
                        ]);
                    } else {
                        $this->line("    -> Already reached maximum follow-up count ({$item->follow_up_count}/{$maxFollowUpLimit}) and no cycles remaining. Completing.");
                        $item->update([
                            'status' => 'completed',
                            'next_follow_up_at' => null,
                        ]);
                    }
                    continue;
                }

                // All clear! Let's generate and send the follow up message.
                $nextCount = $item->follow_up_count + 1;

                $previousMessages = FollowUpLog::where('follow_up_customer_id', $item->id)
                    ->orderBy('sent_at', 'asc')
                    ->pluck('message_text')
                    ->toArray();

                $this->line("    -> Generating message from AI Engine (Step {$nextCount}/{$maxFollowUpLimit})...");
                $messageText = $this->engine->generateFollowUpMessage($user, $contact, $campaign, $nextCount, $previousMessages);

                if (empty($messageText)) {
                    $this->error("    -> Failed to generate follow-up message text.");
                    Log::warning('ProcessFollowUps: empty generated message', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => 'empty_generated_message',
                    ]);
                    continue;
                }

                // Get device
                $device = $contact->device;
                if (!$device || $device->status !== 'connected') {
                    $this->error("    -> WhatsApp Device is not connected/online. Skipping.");
                    Log::warning('ProcessFollowUps: device missing or not connected', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => !$device ? 'device_not_found' : 'device_not_connected',
                    ]);
                    continue;
                }

                // Send via MessageService
                $message = $this->messageService->sendMessage($device, $contact, $messageText);

                // Send to WhatsApp API
                $sent = false;
                try {
                    $recipient = $contact->whatsappRecipient() ?: $contact->phone_number;
                    $result = $this->evolutionService->sendMessage(
                        $device->session_name,
                        $recipient,
                        $messageText
                    );

                    if (isset($result['success']) && $result['success']) {
                        $this->messageService->markAsSent($message, $result['waMessageId'] ?? null);
                        $sent = true;
                        $this->info("    => Message successfully sent via Evolution API.");
                    } else {
                        $this->error('    => Evolution API return error: ' . ($result['error'] ?? 'Unknown error'));
                        Log::warning('ProcessFollowUps: Evolution API send failed', [
                            'campaign_id' => $campaign->id,
                            'user_id' => $user->id,
                            'follow_up_customer_id' => $item->id,
                            'reason' => 'evolution_api_send_failed',
                        ]);
                    }
                } catch (\Exception $e) {
                    $this->error('    => Evolution API Exception: ' . $e->getMessage());
                    Log::warning('ProcessFollowUps: Evolution API exception', [
                        'campaign_id' => $campaign->id,
                        'user_id' => $user->id,
                        'follow_up_customer_id' => $item->id,
                        'reason' => 'evolution_api_exception',
                    ]);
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

                if ($sent) {
                    \App\Models\ContactActivity::create([
                        'contact_id'    => $contact->id,
                        'user_id'       => $user->id,
                        'activity_type' => 'followup_sent',
                        'description'   => "Follow Up terkirim via Campaign **{$campaign->name}**",
                    ]);
                }

                // Update item details
                $delayValue = $campaign->delay_value;
                $delayUnit = $campaign->delay_unit;
                if ($ent['delay_fixed']) {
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

                $hasMoreCycles = false;
                if (($campaign->follow_up_mode ?? 'once') === 'continuous') {
                    $maxCycles = $campaign->max_cycles ?? 1;
                    $packageMaxCycles = $ent['max_cycles'];
                    if ($packageMaxCycles < 999999 && $maxCycles > $packageMaxCycles) {
                        $maxCycles = $packageMaxCycles;
                    }
                    if ($maxCycles >= 999999 || $item->cycle_count < $maxCycles) {
                        $hasMoreCycles = true;
                    }
                }

                if ($maxFollowUpLimit < 999999 && $nextCount >= $maxFollowUpLimit) {
                    if ($hasMoreCycles) {
                        $newStatus = 'waiting';
                        $nextTime = now()->addMinutes(30);
                    } else {
                        $newStatus = 'completed';
                        $nextTime = null;
                    }
                } else {
                    $newStatus = 'waiting';
                }

                $item->update([
                    'follow_up_count' => $nextCount,
                    'last_follow_up_at' => now(),
                    'next_follow_up_at' => $nextTime,
                    'status' => $newStatus,
                ]);

                $this->info("    => Saved log and updated status to '{$newStatus}'.");

                // Add delay to prevent API rate limits (especially for free tier keys)
                sleep(3);
            } finally {
                $lock->release();
            }
        }
    }
}

