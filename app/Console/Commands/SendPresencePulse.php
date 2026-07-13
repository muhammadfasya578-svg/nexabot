<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EvolutionApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendPresencePulse extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presence:pulse {session_name} {to} {conversation_id} {duration=120} {presence=composing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send periodic presence updates to WhatsApp contact in background';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $sessionName = $this->argument('session_name');
        $to = $this->argument('to');
        $conversationId = (int) $this->argument('conversation_id');
        $duration = (int) $this->argument('duration');
        $presence = $this->argument('presence');

        $evolutionService = app(EvolutionApiService::class);
        $cacheKey = "presence_pulse_active_{$conversationId}";

        $endTime = time() + $duration;

        while (time() < $endTime) {
            // Check if the pulse is still active/needed
            if (!Cache::get($cacheKey, false)) {
                break;
            }

            try {
                $evolutionService->sendPresenceUpdate($sessionName, $to, $presence);
            } catch (\Exception $e) {
                Log::error("SendPresencePulse Exception: " . $e->getMessage());
            }

            // Sleep for 5 seconds before next pulse
            sleep(5);
        }

        return self::SUCCESS;
    }
}
