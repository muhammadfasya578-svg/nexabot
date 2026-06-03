<?php

namespace App\Services\Automation;

use App\Models\Automation;
use App\Models\AutomationNode;
use App\Models\AutomationConnection;
use App\Models\AutomationExecution;
use App\Models\AutomationLog;
use App\Models\AutomationMockSheet;
use App\Models\WhatsappDevice;
use App\Models\Contact;
use App\Services\EvolutionApiService;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Jobs\ExecuteWorkflowJob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WorkflowRunner
{
    protected EvolutionApiService $waService;
    protected GeminiProvider $geminiProvider;

    public function __construct()
    {
        $this->waService = new EvolutionApiService();
        $this->geminiProvider = new GeminiProvider();
    }

    /**
     * Run the workflow from a starting node.
     */
    public function run(AutomationExecution $execution, string $triggerType, array $context, ?string $resumeNodeId = null)
    {
        $automation = $execution->automation;
        
        // Find the start node
        if ($resumeNodeId) {
            $startNodeId = $resumeNodeId;
        } else {
            // Find trigger node
            $triggerNode = $automation->nodes()->whereIn('node_type', [
                'message_received', 'contact_created', 'broadcast_completed', 'subscription_expiring', 'manual_trigger', 'webhook_trigger'
            ])->first();
            
            if (!$triggerNode) {
                $execution->update([
                    'status' => 'failed',
                    'completed_at' => now(),
                    'execution_time' => 0
                ]);
                return;
            }
            
            // Start queue with nodes connected to trigger node
            $startNodeId = $triggerNode->node_id;
        }

        $queue = [$startNodeId];
        $visited = [];

        while (!empty($queue)) {
            $currentNodeId = array_shift($queue);
            
            // Prevent infinite loops just in case
            if (in_array($currentNodeId, $visited)) {
                continue;
            }
            $visited[] = $currentNodeId;

            $node = $automation->nodes()->where('node_id', $currentNodeId)->first();
            if (!$node) {
                continue;
            }

            // Record execution state
            $log = AutomationLog::create([
                'execution_id' => $execution->id,
                'node_id' => $node->node_id,
                'status' => 'running',
                'input_data' => $context,
                'created_at' => now()
            ]);

            try {
                // Execute the node action
                $result = $this->executeNode($node, $context, $execution, $triggerType);
                
                $log->update([
                    'status' => 'completed',
                    'output_data' => $result['output'] ?? null
                ]);

                // Handle delay pause
                if (($result['action'] ?? null) === 'pause') {
                    $execution->update(['status' => 'running']);
                    return; // Pause execution, delayed job will resume
                }

                // If execution returned custom context updates (e.g. AI generated text, sheet output)
                if (isset($result['context_update'])) {
                    $context = array_merge($context, $result['context_update']);
                }

                // Determine next port/branch to follow
                $nextPort = $result['next_port'] ?? 'output';
                
                // Fetch next connected nodes
                $connections = $automation->connections()
                    ->where('source_node_id', $node->node_id)
                    ->where('source_port', $nextPort)
                    ->get();

                foreach ($connections as $conn) {
                    $queue[] = $conn->target_node_id;
                }

            } catch (\Exception $e) {
                Log::error("Workflow Runner Node Exception: " . $e->getMessage() . " in node " . $node->node_id);
                $log->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage()
                ]);
                $execution->update([
                    'status' => 'failed',
                    'completed_at' => now(),
                    'execution_time' => now()->diffInMilliseconds($execution->started_at)
                ]);
                return;
            }
        }

        // Finalise execution status
        $execution->update([
            'status' => 'completed',
            'completed_at' => now(),
            'execution_time' => now()->diffInMilliseconds($execution->started_at)
        ]);
    }

    /**
     * Execute action of a single node.
     */
    protected function executeNode(AutomationNode $node, array $context, AutomationExecution $execution, string $triggerType): array
    {
        $config = $node->configuration ?? [];
        $user = $node->automation->user;
        $contact = isset($context['contact_id']) ? Contact::find($context['contact_id']) : null;
        $device = isset($context['device_id']) ? WhatsappDevice::find($context['device_id']) : null;

        switch ($node->node_type) {
            // Trigger nodes
            case 'message_received':
            case 'manual_trigger':
            case 'contact_created':
                return [
                    'output' => ['triggered' => true, 'message' => $context['text'] ?? ''],
                    'next_port' => 'output'
                ];

            // Condition nodes
            case 'contains_text':
                $keyword = $config['keyword'] ?? '';
                $messageText = $context['text'] ?? '';
                $match = false;
                
                if (!empty($keyword) && !empty($messageText)) {
                    $match = str_contains(strtolower($messageText), strtolower($keyword));
                }

                return [
                    'output' => ['match' => $match, 'input_text' => $messageText, 'keyword' => $keyword],
                    'next_port' => $match ? 'yes' : 'no'
                ];

            case 'equals':
                $value = $config['value'] ?? '';
                $messageText = $context['text'] ?? '';
                $match = false;

                if (!empty($value) && !empty($messageText)) {
                    $match = trim(strtolower($messageText)) === trim(strtolower($value));
                }

                return [
                    'output' => ['match' => $match, 'input_text' => $messageText, 'target_value' => $value],
                    'next_port' => $match ? 'yes' : 'no'
                ];

            case 'has_tag':
                $tagName = $config['tag'] ?? '';
                $hasTag = false;

                if ($contact && !empty($tagName)) {
                    $hasTag = $contact->tags()->where('name', $tagName)->exists();
                }

                return [
                    'output' => ['has_tag' => $hasTag, 'tag' => $tagName],
                    'next_port' => $hasTag ? 'yes' : 'no'
                ];

            // Delay node
            case 'delay':
                $delaySeconds = intval($config['delay_seconds'] ?? 10);
                
                // Find next node connection
                $nextConn = $node->automation->connections()
                    ->where('source_node_id', $node->node_id)
                    ->where('source_port', 'output')
                    ->first();

                if ($nextConn) {
                    // Dispatch job to resume execution at next node after delay
                    ExecuteWorkflowJob::dispatch(
                        $node->automation,
                        $triggerType,
                        $context,
                        $nextConn->target_node_id,
                        $execution->id
                    )->delay(now()->addSeconds($delaySeconds));

                    return [
                        'action' => 'pause',
                        'output' => ['status' => 'paused', 'delay_seconds' => $delaySeconds]
                    ];
                }

                return [
                    'output' => ['status' => 'skipped_no_connections'],
                    'next_port' => 'output'
                ];

            // Action nodes
            case 'send_message':
                $templateText = $config['message'] ?? '';
                $body = $this->replaceVariables($templateText, $context, $contact);
                
                // Custom target device override
                $targetDevice = $device;
                if (!empty($config['device_id'])) {
                    $targetDevice = WhatsappDevice::find($config['device_id']);
                }

                if (!$targetDevice || !$contact) {
                    throw new \Exception('Device or contact missing for message sending.');
                }

                $res = $this->waService->sendMessage($targetDevice->session_name, $contact->phone_number, $body);
                
                // Save out-bound message in message thread
                if (isset($res['success']) && $res['success']) {
                    $msgService = new \App\Services\MessageService();
                    $outboundMessage = $msgService->sendMessage($targetDevice, $contact, $body);
                    $msgService->markAsSent($outboundMessage, $res['waMessageId'] ?? null);
                } else {
                    throw new \Exception($res['error'] ?? 'WhatsApp API Error sending message.');
                }

                return [
                    'output' => ['status' => 'sent', 'message' => $body, 'device_id' => $targetDevice->id],
                    'next_port' => 'output'
                ];

            case 'add_tag':
                $tagName = $config['tag'] ?? '';
                if ($contact && !empty($tagName)) {
                    // Find or create tag
                    $tag = $user->contacts()->join('contact_tag', 'contacts.id', '=', 'contact_tag.contact_id')
                        ->join('contact_tags', 'contact_tag.contact_tag_id', '=', 'contact_tags.id')
                        ->where('contact_tags.name', $tagName)
                        ->select('contact_tags.*')
                        ->first();
                        
                    if (!$tag) {
                        // Create contact tag model manually
                        $tag = \App\Models\ContactTag::firstOrCreate(['name' => $tagName]);
                    }
                    
                    if (!$contact->tags()->where('contact_tags.id', $tag->id)->exists()) {
                        $contact->tags()->attach($tag->id);
                    }
                }

                return [
                    'output' => ['status' => 'tag_added', 'tag' => $tagName],
                    'next_port' => 'output'
                ];

            case 'remove_tag':
                $tagName = $config['tag'] ?? '';
                if ($contact && !empty($tagName)) {
                    $tag = \App\Models\ContactTag::where('name', $tagName)->first();
                    if ($tag) {
                        $contact->tags()->detach($tag->id);
                    }
                }

                return [
                    'output' => ['status' => 'tag_removed', 'tag' => $tagName],
                    'next_port' => 'output'
                ];

            // AI Nodes
            case 'generate_ai_reply':
                $systemPrompt = $config['system_prompt'] ?? 'You are a helpful WhatsApp bot assistant.';
                $temperature = floatval($config['temperature'] ?? 0.7);
                $maxTokens = intval($config['max_tokens'] ?? 300);
                
                $userInput = $context['text'] ?? '';
                
                if (empty($userInput)) {
                    throw new \Exception('Incoming message content is empty, cannot generate AI response.');
                }

                // Check daily AI limits
                $aiSetting = $user->aiSetting;
                if ($aiSetting && $aiSetting->isDailyLimitReached()) {
                    $aiReply = $aiSetting->fallback_message ?? 'Maaf, batas harian AI kami telah tercapai.';
                } else {
                    $connection = $aiSetting?->activeConnection;
                    if ($connection) {
                        $driver = BYOKProviderManager::makeDriver($connection);
                        $response = $driver->generateResponse(
                            $systemPrompt,
                            [], // no history in workflows currently
                            $userInput,
                            $temperature,
                            $maxTokens
                        );
                    } else {
                        $response = $this->geminiProvider->generateResponse(
                            $systemPrompt,
                            [], // no history
                            $userInput,
                            $temperature,
                            $maxTokens
                        );
                    }
                    $aiReply = $response['content'] ?? '';
                    
                    // Increment usages if log table exists
                    if ($aiSetting) {
                        // Create a usage log record
                        \App\Models\AIUsageLog::create([
                            'user_id' => $user->id,
                            'device_id' => $device?->id,
                            'conversation_id' => null,
                            'request_type' => 'auto_reply',
                            'input_tokens' => $response['input_tokens'] ?? 0,
                            'output_tokens' => $response['output_tokens'] ?? 0,
                            'total_tokens' => $response['total_tokens'] ?? 0,
                            'response_time_ms' => 0,
                            'status' => 'success',
                            'input_text' => $userInput,
                            'response_text' => $aiReply,
                        ]);
                    }
                }

                return [
                    'output' => ['status' => 'ai_completed', 'ai_reply' => $aiReply],
                    'context_update' => ['ai_reply' => $aiReply],
                    'next_port' => 'output'
                ];

            // External integration nodes
            case 'webhook':
                $url = $config['url'] ?? '';
                $method = $config['method'] ?? 'POST';
                $headers = $config['headers'] ?? [];
                
                if (empty($url)) {
                    throw new \Exception('Webhook request URL is missing.');
                }

                // Replace variables in payload
                $payloadTemplate = $config['payload'] ?? '';
                $payload = [];
                if (!empty($payloadTemplate)) {
                    $resolvedPayload = $this->replaceVariables($payloadTemplate, $context, $contact);
                    $payload = json_decode($resolvedPayload, true) ?? ['data' => $resolvedPayload];
                } else {
                    // Send standard context payload
                    $payload = [
                        'contact' => $contact ? $contact->toArray() : null,
                        'message' => $context['text'] ?? '',
                        'timestamp' => now()->toDateTimeString()
                    ];
                }

                $request = Http::timeout(10);
                if (!empty($headers)) {
                    $request = $request->withHeaders($headers);
                }

                if (strtoupper($method) === 'GET') {
                    $res = $request->get($url);
                } else {
                    $res = $request->post($url, $payload);
                }

                if ($res->failed()) {
                    throw new \Exception("Webhook endpoint returned status " . $res->status());
                }

                $responseData = $res->json() ?? ['raw' => $res->body()];

                return [
                    'output' => ['status' => 'success', 'response_code' => $res->status(), 'response_body' => $responseData],
                    'context_update' => ['webhook_response' => $responseData],
                    'next_port' => 'output'
                ];

            case 'sheets_write':
                $sheetName = $config['sheet_name'] ?? 'Mock Leads Spreadsheet';
                
                // Get or create Mock sheet
                $sheet = AutomationMockSheet::firstOrCreate(
                    ['user_id' => $user->id, 'name' => $sheetName],
                    ['data' => []]
                );

                $rows = $sheet->data ?? [];
                
                // Resolve values
                $customText = $config['custom_value'] ?? 'New lead Qualification';
                $resolvedValue = $this->replaceVariables($customText, $context, $contact);

                $newRow = [
                    'id' => count($rows) + 1,
                    'timestamp' => now()->toDateTimeString(),
                    'contact_name' => $contact ? $contact->name : 'Unknown Contact',
                    'phone' => $contact ? $contact->phone_number : 'N/A',
                    'incoming_message' => $context['text'] ?? '',
                    'ai_reply' => $context['ai_reply'] ?? 'N/A',
                    'additional_info' => $resolvedValue
                ];

                $rows[] = $newRow;
                $sheet->update(['data' => $rows]);

                return [
                    'output' => ['status' => 'row_inserted', 'sheet_id' => $sheet->id, 'row_data' => $newRow],
                    'next_port' => 'output'
                ];

            default:
                throw new \Exception("Unsupported node type: " . $node->node_type);
        }
    }

    /**
     * Helper to replace string template placeholders like {{name}} or {{ai_reply}} with values.
     */
    protected function replaceVariables(string $template, array $context, ?Contact $contact): string
    {
        $variables = [
            '{{name}}' => $contact ? $contact->name : 'Client',
            '{{phone}}' => $contact ? $contact->phone_number : '',
            '{{incoming_message}}' => $context['text'] ?? '',
            '{{ai_reply}}' => $context['ai_reply'] ?? '',
        ];

        return str_replace(array_keys($variables), array_values($variables), $template);
    }
}
