<?php

namespace App\Jobs;

use App\Models\Broadcast;
use App\Models\BroadcastSchedule;
use App\Services\Broadcast\BroadcastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessBroadcastScheduleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Broadcast $broadcast;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 600;

    /**
     * Create a new job instance.
     */
    public function __construct(Broadcast $broadcast)
    {
        $this->broadcast = $broadcast;
        $this->onQueue('broadcast');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $schedule = BroadcastSchedule::where('broadcast_id', $this->broadcast->id)
                ->where('status', 'pending')
                ->first();

            if (!$schedule) {
                Log::warning('No pending schedule found for broadcast', [
                    'broadcast_id' => $this->broadcast->id,
                ]);
                return;
            }

            // Check if scheduled time has passed
            if (now()->lessThan($schedule->scheduled_at)) {
                // Reschedule the job for the correct time
                ProcessBroadcastScheduleJob::dispatch($this->broadcast)
                    ->delay($schedule->scheduled_at);
                return;
            }

            // Send the broadcast
            $broadcastService = new BroadcastService();
            $success = $broadcastService->sendNow($this->broadcast);

            if ($success) {
                $schedule->update([
                    'status' => 'executed',
                    'executed_at' => now(),
                ]);

                Log::info('Scheduled broadcast executed successfully', [
                    'broadcast_id' => $this->broadcast->id,
                    'scheduled_at' => $schedule->scheduled_at,
                ]);
            } else {
                $schedule->update([
                    'status' => 'failed',
                    'error_message' => 'Failed to send broadcast',
                ]);

                $this->fail(new Exception('Failed to send broadcast'));
            }
        } catch (Exception $e) {
            Log::error('ProcessBroadcastScheduleJob Error: ' . $e->getMessage(), [
                'broadcast_id' => $this->broadcast->id,
            ]);

            $schedule = BroadcastSchedule::where('broadcast_id', $this->broadcast->id)
                ->where('status', 'pending')
                ->first();

            if ($schedule) {
                $schedule->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            $this->fail($e);
        }
    }
}
