<?php

namespace App\Console\Commands;

use App\Models\ContactReminder;
use App\Models\Notification;
use Illuminate\Console\Command;

class ProcessLeadReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'nexabot:process-lead-reminders';

    /**
     * The console command description.
     */
    protected $description = 'Process lead reminders and send dashboard notifications';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        // Find due reminders that haven't been notified yet
        $dueReminders = ContactReminder::where('is_notified', false)
            ->where('reminder_at', '<=', now())
            ->with('contact')
            ->get();

        $count = 0;
        foreach ($dueReminders as $reminder) {
            $contact = $reminder->contact;
            if (!$contact) {
                $reminder->update(['is_notified' => true]);
                continue;
            }

            $contactName = $contact->name ?: $contact->phone_number;
            $noteText = $reminder->note ? ': ' . \Str::limit($reminder->note, 60) : '';

            // Create dashboard notification
            Notification::create([
                'user_id' => $reminder->user_id,
                'type'    => 'lead_reminder',
                'title'   => '⏰ Reminder Lead: ' . $contactName,
                'message' => 'Sudah waktunya tindak lanjuti lead ' . $contactName . $noteText,
                'data'    => [
                    'contact_id'   => $contact->id,
                    'reminder_id'  => $reminder->id,
                    'reminder_at'  => $reminder->reminder_at->toISOString(),
                ],
            ]);

            // Mark reminder as notified
            $reminder->update(['is_notified' => true]);
            $count++;
        }

        if ($count > 0) {
            $this->info("Processed {$count} lead reminder(s) successfully.");
        } else {
            $this->info('No due lead reminders found.');
        }

        // Process quiet leads for AI Follow-up Recommendation
        $this->processQuietLeads();
    }

    /**
     * Scan active leads/contacts that have gone quiet and recommend follow up status.
     */
    protected function processQuietLeads(): void
    {
        // Find users with AI Lead Assistant enabled
        $settings = \App\Models\AILeadAssistantSetting::where('enabled', true)
            ->where('rec_lead_status', true)
            ->get();

        $count = 0;
        foreach ($settings as $setting) {
            $user = $setting->user;
            if (!$user) {
                continue;
            }

            // Find user's active follow up campaigns to get the delay value & unit
            $campaign = \App\Models\FollowUpCampaign::where('user_id', $user->id)
                ->where('is_active', true)
                ->first();

            if (!$campaign) {
                // If there are no active follow-up campaigns, we do not recommend follow-up!
                continue;
            }

            $delayValue = $campaign->delay_value;
            $delayUnit = $campaign->delay_unit;

            // Basic plan has a fixed delay of 24 hours
            $subscription = $user->activeSubscription();
            $packageSlug = $subscription?->package?->slug ?? 'default';
            if ($packageSlug === 'basic') {
                $delayValue = 24;
                $delayUnit = 'hours';
            }

            // Calculate threshold time based on follow-up campaign settings
            $threshold = now();
            if ($delayUnit === 'minutes') {
                $threshold = $threshold->subMinutes($delayValue);
            } elseif ($delayUnit === 'hours') {
                $threshold = $threshold->subHours($delayValue);
            } else {
                $threshold = $threshold->subDays($delayValue);
            }

            $delayLabel = "{$delayValue} " . ($delayUnit === 'minutes' ? 'menit' : ($delayUnit === 'hours' ? 'jam' : 'hari'));

            // Find statuses to skip for quiet leads (final or already follow up statuses)
            $skipStatusIds = \App\Models\LeadStatus::where('user_id', $user->id)
                ->where(function($q) {
                    $q->where('name', 'like', '%follow%')
                      ->orWhere('name', 'like', '%tindak lanjut%')
                      ->orWhere('name', 'like', '%closing%')
                      ->orWhere('name', 'like', '%lost%')
                      ->orWhere('name', 'like', '%batal%')
                      ->orWhere('name', 'like', '%tidak jadi%')
                      ->orWhere('name', 'like', '%selesai%')
                      ->orWhere('name', 'like', '%diterima%')
                      ->orWhere('name', 'like', '%tidak datang%');
                })
                ->pluck('id')
                ->toArray();

            // Get contacts belonging to this user
            $contacts = \App\Models\Contact::where('user_id', $user->id)
                ->where('is_blocked', false)
                ->whereNotNull('device_id')
                ->where(function($q) use ($skipStatusIds) {
                    $q->whereNotIn('lead_status_id', $skipStatusIds)
                      ->orWhereNull('lead_status_id');
                })
                ->whereNotIn('lead_status', ['follow_up', 'closing', 'lost']) // legacy fallback
                ->where(function ($query) use ($threshold) {
                    $query->where('last_interaction', '<=', $threshold)
                          ->orWhereNull('last_interaction');
                })
                ->where('ai_recommendation_status', '!=', 'pending') // don't overwrite pending recommendations
                ->get();

            // Find custom status matching "Follow Up" to recommend
            $followUpStatus = \App\Models\LeadStatus::where('user_id', $user->id)
                ->where(function($q) {
                    $q->where('name', 'like', '%follow%')
                      ->orWhere('name', 'like', '%tindak lanjut%');
                })
                ->first();

            $statusToRecommend = $followUpStatus ? $followUpStatus->name : 'Follow Up';

            foreach ($contacts as $contact) {
                // Ensure there is at least one message in the thread
                $lastMessage = \App\Models\Message::where('contact_id', $contact->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$lastMessage) {
                    continue;
                }

                // If last message was inbound, then the customer replied! Skip recommending follow up
                if ($lastMessage->direction === 'inbound') {
                    continue;
                }

                // If we got here, they have been quiet for more than X days/hours and our last message went unanswered!
                $contact->update([
                    'ai_recommended_status' => $statusToRecommend,
                    'ai_confidence' => 90,
                    'ai_recommendation_reason' => "Tidak ada balasan dari customer selama {$delayLabel}.",
                    'ai_recommendation_status' => 'pending'
                ]);

                \Illuminate\Support\Facades\Log::info("AI Lead Assistant recommended {$statusToRecommend} status for contact {$contact->id} (quiet for {$delayLabel})");
                $count++;
            }
        }

        if ($count > 0) {
            $this->info("Generated {$count} AI follow-up recommendation(s).");
        }
    }
}
