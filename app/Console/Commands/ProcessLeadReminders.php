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
    }
}
