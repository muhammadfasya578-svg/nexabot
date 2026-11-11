<?php

namespace App\Jobs;

use App\Models\Automation;
use App\Models\AutomationExecution;
use App\Services\Automation\WorkflowRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExecuteWorkflowJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $queue = 'default';

    protected Automation $automation;
    protected string $triggerType;
    protected array $context;
    protected ?string $resumeNodeId;
    protected ?int $executionId;

    /**
     * Create a new job instance.
     */
    public function __construct(
        Automation $automation,
        string $triggerType,
        array $context,
        ?string $resumeNodeId = null,
        ?int $executionId = null
    ) {
        $this->automation = $automation;
        $this->triggerType = $triggerType;
        $this->context = $context;
        $this->resumeNodeId = $resumeNodeId;
        $this->executionId = $executionId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $contactId = $this->context['contact_id'] ?? 'default';
        $lockKey = "workflow_execution_lock_{$this->automation->id}_{$contactId}";
        $lock = \Illuminate\Support\Facades\Cache::lock($lockKey, 15);

        if (!$lock->get()) {
            Log::info("ExecuteWorkflowJob: Workflow is already running for contact {$contactId} and automation {$this->automation->id}, skipping to prevent overlap.");
            return;
        }

        try {
            Log::info("Executing workflow: {$this->automation->name} for trigger: {$this->triggerType}");

            // Set progress flag in cache with 60 seconds safety expiration
            \Illuminate\Support\Facades\Cache::put("workflow_in_progress_{$this->automation->id}_{$contactId}", true, 60);

            // Find or create execution track
            if ($this->executionId) {
                $execution = AutomationExecution::find($this->executionId);
                if ($execution) {
                    $execution->update(['status' => 'running']);
                }
            } else {
                $execution = AutomationExecution::create([
                    'automation_id' => $this->automation->id,
                    'status' => 'running',
                    'started_at' => now(),
                ]);
            }

            if (!$execution) {
                Log::error("Failed to find or create execution context for automation ID: {$this->automation->id}");
                return;
            }

            try {
                $runner = new WorkflowRunner();
                $runner->run($execution, $this->triggerType, $this->context, $this->resumeNodeId);
            } catch (\Exception $e) {
                Log::error("ExecuteWorkflowJob Failed: " . $e->getMessage());
                $execution->update([
                    'status' => 'failed',
                    'completed_at' => now(),
                    'execution_time' => now()->diffInMilliseconds($execution->started_at)
                ]);

                // Safety Net Fallback: If workflow failed and was triggered by a message, dispatch ProcessAIAutoReplyJob as fallback
                if (!empty($this->context['message_id'])) {
                    try {
                        $inboundMsg = \App\Models\Message::find($this->context['message_id']);
                        if ($inboundMsg && $this->automation->user?->aiSetting?->is_enabled) {
                            Log::info("ExecuteWorkflowJob: Workflow failed for message {$inboundMsg->id}. Dispatching ProcessAIAutoReplyJob safety net fallback.");
                            \App\Jobs\ProcessAIAutoReplyJob::dispatch($inboundMsg);
                        }
                    } catch (\Exception $fallbackErr) {
                        Log::error("ExecuteWorkflowJob safety net fallback error: " . $fallbackErr->getMessage());
                    }
                }
            }
        } finally {
            \Illuminate\Support\Facades\Cache::forget("workflow_in_progress_{$this->automation->id}_{$contactId}");
            $lock->release();
        }
    }
}
