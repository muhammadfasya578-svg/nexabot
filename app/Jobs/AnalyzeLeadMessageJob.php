<?php

namespace App\Jobs;

use App\Models\Contact;
use App\Models\Message;
use App\Models\AILeadAssistantSetting;
use App\Services\AILeadAssistantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AnalyzeLeadMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Contact $contact;
    protected Message $message;
    protected AILeadAssistantSetting $settings;

    /**
     * Create a new job instance.
     */
    public function __construct(Contact $contact, Message $message, AILeadAssistantSetting $settings)
    {
        $this->contact = $contact;
        $this->message = $message;
        $this->settings = $settings;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        app(AILeadAssistantService::class)->analyzeMessage($this->contact, $this->message, $this->settings);
    }
}
