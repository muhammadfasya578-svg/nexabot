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
                    $executionStatus = ($node->node_type === 'wait_reply') ? 'paused' : 'running';
                    $execution->update(['status' => $executionStatus]);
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
                $keywordInput = $config['keyword'] ?? '';
                $messageText = $context['text'] ?? '';
                $match = false;
                
                if (!empty($keywordInput) && !empty($messageText)) {
                    // Split keywords by comma and trim whitespace
                    $keywords = array_filter(array_map('trim', explode(',', $keywordInput)));
                    
                    // Retrieve package slug for limits enforcement
                    $subscription = $user?->activeSubscription();
                    $packageSlug = $subscription?->package?->slug ?? 'basic';
                    
                    if ($packageSlug === 'basic') {
                        $keywords = array_slice($keywords, 0, 1);
                    } elseif (in_array($packageSlug, ['pro', 'pro-ai'])) {
                        $keywords = array_slice($keywords, 0, 5);
                    }

                    // Check if any keyword matches
                    foreach ($keywords as $kw) {
                        if (!empty($kw) && str_contains(strtolower($messageText), strtolower($kw))) {
                            $match = true;
                            break;
                        }
                    }
                }

                return [
                    'output' => ['match' => $match, 'input_text' => $messageText, 'keyword' => $keywordInput],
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
                    $hasTag = $contact->tags()->where('contact_tags.name', $tagName)->exists();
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
                $mediaUrlTemplate = $config['media_url'] ?? '';
                
                // Custom target device override
                $targetDevice = null;
                if (!empty($config['device_id'])) {
                    $targetDevice = WhatsappDevice::find($config['device_id']);
                }
                
                // Fallback 1: If device doesn't exist, is owned by another user, or is NOT connected, use context device
                if (!$targetDevice || $targetDevice->user_id !== $user->id || $targetDevice->status !== 'connected') {
                    $targetDevice = ($device && $device->status === 'connected') ? $device : null;
                }
                
                // Secondary Fallback: If still null/disconnected, try finding any connected device of the user, or any device they own
                if (!$targetDevice || $targetDevice->status !== 'connected') {
                    $targetDevice = $user->devices()->where('status', 'connected')->first() ?: ($device ?: $user->devices()->first());
                }
                
                $body = $this->replaceVariables($templateText, $context, $contact, $targetDevice);
                $mediaUrl = !empty($mediaUrlTemplate) ? $this->replaceVariables($mediaUrlTemplate, $context, $contact, $targetDevice) : '';

                if (!$targetDevice || !$contact) {
                    throw new \Exception('Device or contact missing for message sending.');
                }

                $recipient = $contact->whatsappRecipient();

                // Send blue checkmark / read receipt if requested and context message exists
                $readReceiptEnabled = !empty($config['read_receipt']);
                if ($readReceiptEnabled && !empty($context['message_id'])) {
                    $incomingMessage = \App\Models\Message::find($context['message_id']);
                    if ($incomingMessage && !empty($incomingMessage->wa_message_id)) {
                        try {
                            $this->waService->sendReadReceipt($targetDevice->session_name, $recipient, $incomingMessage->wa_message_id);
                        } catch (\Exception $e) {
                            \Log::error("Failed to send read receipt in workflow: " . $e->getMessage());
                        }
                    }
                }

                // Send typing status (composing) if requested
                $typingEnabled = !empty($config['typing_indicator']);
                if ($typingEnabled) {
                    try {
                        $this->waService->sendPresenceUpdate($targetDevice->session_name, $recipient, 'composing');
                        // Sleep to simulate realistic typing
                        sleep(2);
                    } catch (\Exception $e) {
                        \Log::error("Failed to send typing indicator in workflow: " . $e->getMessage());
                    }
                }

                $isMedia = !empty($mediaUrl);

                if ($isMedia) {
                    // Detect media type and mime type
                    $path = parse_url($mediaUrl, PHP_URL_PATH) ?: '';
                    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                    
                    if (in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp'])) {
                        $mediaType = 'image';
                        $mimeType = 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension);
                    } elseif (in_array($extension, ['mp4', 'avi', 'mov', '3gp', 'm4v'])) {
                        $mediaType = 'video';
                        $mimeType = 'video/' . ($extension === 'mov' ? 'quicktime' : $extension);
                    } elseif (in_array($extension, ['mp3', 'wav', 'ogg', 'm4a', 'aac'])) {
                        $mediaType = 'audio';
                        $mimeType = 'audio/' . ($extension === 'mp3' ? 'mpeg' : $extension);
                    } else {
                        $mediaType = 'document';
                        $mimeType = 'application/octet-stream';
                    }
                    
                    $fileName = basename($path) ?: 'attachment';
                    
                    $res = $this->waService->sendMedia(
                        $targetDevice->session_name,
                        $recipient,
                        $mediaUrl,
                        $mediaType,
                        $mimeType,
                        $fileName,
                        $body
                    );
                } else {
                    $res = $this->waService->sendMessage($targetDevice->session_name, $recipient, $body);
                }
                
                // Save out-bound message in message thread
                if (isset($res['success']) && $res['success']) {
                    $msgService = new \App\Services\MessageService();
                    $messageType = $isMedia ? $mediaType : 'text';
                    $outboundMessage = $msgService->sendMessage($targetDevice, $contact, $body, $messageType);
                    
                    if (isset($context['ai_reply'])) {
                        $outboundMessage->update(['ai_reply' => true]);
                    }
                    
                    if ($isMedia) {
                        $outboundMessage->update([
                            'file_url' => $mediaUrl,
                            'file_name' => $fileName,
                            'file_mime' => $mimeType,
                        ]);
                        
                        $msgService->attachFile(
                            $outboundMessage,
                            $mediaType,
                            $fileName,
                            $mimeType,
                            0,
                            $mediaUrl
                        );
                    }
                    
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
                    // Find or create tag for this user
                    $tag = \App\Models\ContactTag::where('user_id', $user->id)
                        ->where('name', $tagName)
                        ->first();
                        
                    if (!$tag) {
                        // Create contact tag model manually for this user
                        $tag = \App\Models\ContactTag::create([
                            'user_id' => $user->id,
                            'name' => $tagName,
                            'color' => '#10b981' // default emerald color
                        ]);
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
                    $tag = \App\Models\ContactTag::where('user_id', $user->id)->where('name', $tagName)->first();
                    if ($tag) {
                        $contact->tags()->detach($tag->id);
                    }
                }

                return [
                    'output' => ['status' => 'tag_removed', 'tag' => $tagName],
                    'next_port' => 'output'
                ];

            case 'generate_ai_reply':
                $userInput = $context['text'] ?? '';
                
                if (empty($userInput)) {
                    throw new \Exception('Incoming message content is empty, cannot generate AI response.');
                }

                // Check daily AI limits
                $aiSetting = $user->aiSetting;
                if ($aiSetting && $aiSetting->isDailyLimitReached()) {
                    $aiReply = $aiSetting->fallback_message ?? 'Maaf, batas harian AI kami telah tercapai.';
                } else {
                    $useMainAi = !empty($config['use_main_ai']);

                    // Find or create a Conversation so we can track and send presence updates
                    $deviceObj = $device ?: ($contact && $contact->device_id ? WhatsappDevice::find($contact->device_id) : $user->devices()->where('status', 'connected')->first());
                    if (!$deviceObj) {
                        $deviceObj = $user->devices()->first();
                    }

                    $conversation = null;
                    if ($contact && $deviceObj) {
                        $conversation = \App\Models\Conversation::firstOrCreate(
                            ['device_id' => $deviceObj->id, 'contact_id' => $contact->id],
                            ['user_id' => $user->id]
                        );

                        $recipient = $contact->whatsappRecipient();

                        // 1. Send Read Receipt (if inbound message exists)
                        if (!empty($context['message_id'])) {
                            $incomingMessage = \App\Models\Message::find($context['message_id']);
                            if ($incomingMessage && !empty($incomingMessage->wa_message_id)) {
                                try {
                                    $this->waService->sendReadReceipt($deviceObj->session_name, $recipient, $incomingMessage->wa_message_id);
                                } catch (\Exception $e) {
                                    \Log::error("Failed to send read receipt in workflow generate_ai_reply: " . $e->getMessage());
                                }
                            }
                        }

                        // 2. Start Typing Indicator immediately while AI is processing
                        try {
                            $this->waService->sendPresenceUpdate(
                                $deviceObj->session_name,
                                $recipient,
                                'composing'
                            );

                            // Set cache key to keep pulse active
                            $pulseKey = "presence_pulse_active_{$conversation->id}";
                            \Illuminate\Support\Facades\Cache::put($pulseKey, true, 120);

                            // Spawn background process to pulse composing status every 5 seconds (expires after 120s)
                            $pulseCmd = "php " . base_path('artisan') . " presence:pulse " .
                                escapeshellarg($deviceObj->session_name) . " " .
                                escapeshellarg($recipient) . " " .
                                intval($conversation->id) . " 120 composing > /dev/null 2>&1 &";
                            exec($pulseCmd);
                        } catch (\Exception $e) {
                            \Log::error("Failed to send typing indicator in workflow generate_ai_reply: " . $e->getMessage());
                        }
                    }

                    try {
                        if ($useMainAi) {
                            if (!$contact) {
                                throw new \Exception('Contact is required to generate AI reply using main AI settings.');
                            }
                            if (!$deviceObj) {
                                throw new \Exception('A WhatsApp device is required to generate AI reply using main AI settings.');
                            }
                            if (!$conversation) {
                                throw new \Exception('Conversation could not be initialized.');
                            }

                            try {
                                $aiService = app(\App\Services\AI\AIResponseService::class);
                                $result = $aiService->generateResponse(
                                    $user,
                                    $conversation,
                                    $userInput,
                                    null,
                                    'auto_reply',
                                    $context['message_id'] ?? null
                                );
                                
                                $aiReply = $result['response'] ?? '';
                            } catch (\Exception $e) {
                                Log::error("WorkflowRunner generate_ai_reply main AI error: " . $e->getMessage());
                                $aiReply = $aiSetting?->fallback_message ?? 'Halo! Ada yang bisa kami bantu?';
                            }
                        } else {
                            $systemPrompt = $config['system_prompt'] ?? 'You are a helpful WhatsApp bot assistant.';
                            $temperature = floatval($config['temperature'] ?? 0.7);
                            $maxTokens = intval($config['max_tokens'] ?? 300);

                            $connection = $aiSetting?->activeConnection;
                            $connectionFailure = false;
                            $response = null;

                            // Local AI server has no cloud rate limits — never apply circuit breaker to it.
                            $isLocalAIEngine = in_array(($aiSetting?->ai_engine ?? 'byok'), ['nexabot_ai_server', 'ai_nexa', 'ai_server_saya', 'ai_9router'], true);

                            if ($connection) {
                                $cbKey = "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}";
                                $cbActive = !$isLocalAIEngine && \Illuminate\Support\Facades\Cache::has($cbKey);

                                if ($cbActive) {
                                    $connectionFailure = true;
                                    Log::warning("WorkflowRunner: Skipping primary provider {$connection->provider} due to active 5-minute circuit breaker.", [
                                        'user_id' => $user->id
                                    ]);
                                } else {
                                    try {
                                        $driver = BYOKProviderManager::makeDriver($connection);
                                        $res = $driver->generateResponse(
                                            $systemPrompt,
                                            [], // no history in workflows currently
                                            $userInput,
                                            $temperature,
                                            $maxTokens
                                        );

                                        if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                                            $response = $res;
                                        } else {
                                            $connectionFailure = true;
                                            Log::warning('WorkflowRunner: active connection response invalid (empty or default fallback).');
                                        }
                                    } catch (\Exception $e) {
                                        $connectionFailure = true;
                                        Log::warning('WorkflowRunner: active connection failed, trying custom fallback...', [
                                            'user_id' => $user->id,
                                            'provider' => $connection->provider,
                                            'error' => $e->getMessage(),
                                        ]);

                                        // Only trip the circuit breaker for cloud providers, never for local AI.
                                        $errorMessage = $e->getMessage();
                                        $isRateLimit = !$isLocalAIEngine && (
                                            str_contains(strtolower($errorMessage), 'rate limit') ||
                                            str_contains(strtolower($errorMessage), 'ratelimit') ||
                                            str_contains(strtolower($errorMessage), 'quota') ||
                                            str_contains(strtolower($errorMessage), '429') ||
                                            str_contains(strtolower($errorMessage), 'too many requests')
                                        );

                                        if ($isRateLimit) {
                                            \Illuminate\Support\Facades\Cache::put(
                                                "user_ai_rate_limit_cb:{$user->id}:{$connection->provider}",
                                                true,
                                                now()->addMinutes(5)
                                            );
                                        }
                                    }
                                }
                            }

                            // Custom Premium AI Fallback
                            if ((!$response || $connectionFailure) && $aiSetting) {
                                $subscription = $user->activeSubscription();
                                $packageSlug = $subscription ? $subscription->package->slug : 'basic';
                                $isPremium = in_array($packageSlug, ['pro', 'pro-ai', 'business', 'business-ai', 'smart-admission']);

                                if ($isPremium && $aiSetting->fallback_provider) {
                                    $fallbackCbKey = "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}";
                                    if (\Illuminate\Support\Facades\Cache::has($fallbackCbKey)) {
                                        Log::warning("WorkflowRunner: Skipping custom fallback provider {$aiSetting->fallback_provider} due to active 5-minute circuit breaker.", [
                                            'user_id' => $user->id
                                        ]);
                                    } else {
                                        try {
                                            Log::info('WorkflowRunner: Using custom AI Fallback', [
                                                'user_id' => $user->id,
                                                'fallback_provider' => $aiSetting->fallback_provider,
                                                'fallback_model' => $aiSetting->fallback_model,
                                            ]);

                                            $fallbackConnection = new \App\Models\UserAIConnection();
                                            $fallbackConnection->provider = $aiSetting->fallback_provider;
                                            $fallbackConnection->api_key = $aiSetting->fallback_api_key;
                                            $fallbackConnection->selected_model = $aiSetting->fallback_model;
                                            $fallbackConnection->custom_url = $aiSetting->fallback_base_url;

                                            $fallbackDriver = BYOKProviderManager::makeDriver($fallbackConnection);
                                            $res = $fallbackDriver->generateResponse(
                                                $systemPrompt,
                                                [],
                                                $userInput,
                                                $temperature,
                                                $maxTokens
                                            );

                                            if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                                                $response = $res;
                                                $connectionFailure = false;
                                            } else {
                                                Log::warning('WorkflowRunner: Custom AI Fallback response invalid (empty or default fallback).');
                                            }
                                        } catch (\Exception $fallbackEx) {
                                            Log::error('WorkflowRunner: Custom AI Fallback failed', [
                                                'user_id' => $user->id,
                                                'error' => $fallbackEx->getMessage(),
                                            ]);

                                            $errorMessage = $fallbackEx->getMessage();
                                            $isRateLimit = str_contains(strtolower($errorMessage), 'rate limit') ||
                                                str_contains(strtolower($errorMessage), 'ratelimit') ||
                                                str_contains(strtolower($errorMessage), 'quota') ||
                                                str_contains(strtolower($errorMessage), '429') ||
                                                str_contains(strtolower($errorMessage), 'too many requests');

                                            if ($isRateLimit) {
                                                \Illuminate\Support\Facades\Cache::put(
                                                    "user_ai_rate_limit_cb:{$user->id}:{$aiSetting->fallback_provider}",
                                                    true,
                                                    now()->addMinutes(5)
                                                );
                                            }
                                        }
                                    }
                                }
                            }

                            // Platform Fallback
                            if (!$response || $connectionFailure) {
                                $platformFallback = \App\Services\AI\Providers\GeminiProvider::forPlatformFallback();
                                if ($platformFallback->isAvailable()) {
                                    Log::info('WorkflowRunner: Using platform Gemini fallback', [
                                        'model' => $platformFallback->getModel(),
                                    ]);
                                    try {
                                        $res = $platformFallback->generateResponse(
                                            $systemPrompt,
                                            [],
                                            $userInput,
                                            $temperature,
                                            $maxTokens
                                        );

                                        if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                                            $response = $res;
                                            $connectionFailure = false;
                                        } else {
                                            Log::warning('WorkflowRunner: Platform Gemini fallback response invalid (empty or default fallback).');
                                        }
                                    } catch (\Exception $geminiEx) {
                                        Log::error('WorkflowRunner: Platform Gemini fallback threw exception', [
                                            'user_id' => $user->id,
                                            'error'   => $geminiEx->getMessage(),
                                        ]);
                                    }
                                } else {
                                    Log::warning('WorkflowRunner: Platform Gemini fallback skipped — all keys circuit-broken or unavailable', [
                                        'user_id' => $user->id,
                                    ]);
                                }
                            }

                            $aiReply = $response['content'] ?? (!empty($aiSetting->fallback_message) ? $aiSetting->fallback_message : 'Maaf, sistem sedang sibuk, silakan coba beberapa saat lagi.');
                            
                            // Increment usages if log table exists
                            if ($aiSetting) {
                                // Create a usage log record
                                \App\Models\AIUsageLog::create([
                                    'user_id' => $user->id,
                                    'device_id' => $deviceObj?->id,
                                    'conversation_id' => $conversation ? $conversation->id : null,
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
                    } finally {
                        // Stop background presence pulsing when finished
                        if ($conversation && isset($recipient) && isset($deviceObj)) {
                            \Illuminate\Support\Facades\Cache::forget("presence_pulse_active_{$conversation->id}");
                            try {
                                $this->waService->sendPresenceUpdate(
                                    $deviceObj->session_name,
                                    $recipient,
                                    'paused'
                                );
                            } catch (\Exception $e) {
                                Log::error("Failed to stop typing indicator in workflow generate_ai_reply: " . $e->getMessage());
                            }
                        }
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

            case 'sheets':
            case 'sheets_write':
                $sheetName = $config['sheet_name'] ?? 'Data Pelanggan';
                
                // Get or create Mock sheet (Data Tersimpan)
                $sheet = AutomationMockSheet::firstOrCreate(
                    ['user_id' => $user->id, 'name' => $sheetName],
                    ['data' => []]
                );

                $rows = $sheet->data ?? [];
                
                $newRow = [
                    'id' => count($rows) + 1,
                    'timestamp' => now()->toDateTimeString(),
                    'status' => 'Baru',
                ];

                if (!empty($config['row_data'])) {
                    $rowData = is_string($config['row_data']) ? json_decode($config['row_data'], true) : $config['row_data'];
                    if (is_array($rowData)) {
                        foreach ($rowData as $key => $valTemplate) {
                            $newRow[$key] = $this->replaceVariables($valTemplate, $context, $contact);
                        }
                    }
                } elseif (!empty($config['columns']) && is_array($config['columns'])) {
                    foreach ($config['columns'] as $col) {
                        $key = $col['key'] ?? '';
                        $valTemplate = $col['value'] ?? '';
                        if (!empty($key)) {
                            $newRow[$key] = $this->replaceVariables($valTemplate, $context, $contact);
                        }
                    }
                } else {
                    // Fallback to legacy format
                    $customText = $config['custom_value'] ?? '';
                    $resolvedValue = $this->replaceVariables($customText, $context, $contact);

                    $newRow['Nama'] = $contact ? $contact->name : 'Unknown Contact';
                    $newRow['Nomor WhatsApp'] = $contact ? $contact->phone_number : 'N/A';
                    $newRow['Pesan'] = $context['text'] ?? '';
                    $newRow['AI Reply'] = $context['ai_reply'] ?? 'N/A';
                    if (!empty($resolvedValue)) {
                        $newRow['Informasi Tambahan'] = $resolvedValue;
                    }
                }

                $rows[] = $newRow;
                $sheet->update(['data' => $rows]);

                return [
                    'output' => ['status' => 'row_inserted', 'sheet_id' => $sheet->id, 'row_data' => $newRow],
                    'next_port' => 'output'
                ];

            case 'wait_reply':
                if ($contact) {
                    $deviceIdVal = $device ? $device->id : ($contact->device_id ?? 'default');
                    $waitReplyKey = "automation_wait_reply_{$contact->id}_{$deviceIdVal}";
                    \Illuminate\Support\Facades\Cache::put($waitReplyKey, [
                        'execution_id' => $execution->id,
                        'node_id' => $node->node_id,
                        'automation_id' => $node->automation->id
                    ], now()->addHours(24));
                }

                return [
                    'action' => 'pause',
                    'output' => ['status' => 'waiting_reply']
                ];

            case 'notify_admin':
                $channels = $config['channels'] ?? [];
                $notifyDashboard = ($config['notify_dashboard'] ?? false) || in_array('dashboard', $channels);
                $notifyWhatsapp = ($config['notify_whatsapp'] ?? false) || in_array('whatsapp', $channels);
                $notifyEmail = ($config['notify_email'] ?? false) || in_array('email', $channels);

                // Default to dashboard if no channel is explicitly enabled
                if (!$notifyDashboard && !$notifyWhatsapp && !$notifyEmail && empty($channels)) {
                    $notifyDashboard = true;
                }

                // Ensure a conversation exists for the contact to generate a direct inbox link
                $conversationId = null;
                $inboxUrl = null;
                if ($contact) {
                    $conversation = \App\Models\Conversation::where('contact_id', $contact->id)->first();
                    if (!$conversation) {
                        $deviceId = $contact->device_id ?? $device->id ?? $user->whatsappDevices()->where('status', 'connected')->first()?->id;
                        if ($deviceId) {
                            $conversation = \App\Models\Conversation::create([
                                'user_id' => $user->id,
                                'contact_id' => $contact->id,
                                'device_id' => $deviceId,
                                'status' => 'active',
                                'is_ai_paused' => false,
                            ]);
                        }
                    }
                    if ($conversation) {
                        $conversationId = $conversation->id;
                        $inboxUrl = route('dashboard.inbox.show', $conversationId);
                    }
                }

                $senderDetails = "";
                if ($contact) {
                    $senderDetails = "Detail Pengirim:\n- Nama: " . ($contact->name ?? 'Client') . "\n- No. HP: " . ($contact->phone_number ?? '-');
                }

                $templateText = $config['message'] ?? 'Notifikasi otomatisasi penting.';
                $body = $this->replaceVariables($templateText, $context, $contact);

                // Prepend sender details if not already present in the message
                if (!empty($senderDetails)) {
                    $hasName = $contact->name && str_contains($body, $contact->name);
                    $hasPhone = $contact->phone_number && str_contains($body, $contact->phone_number);
                    if (!($hasName && $hasPhone)) {
                        $body = $senderDetails . "\n\n" . $body;
                    }
                }

                $whatsappBody = $body;
                $emailBody = $body;

                if ($inboxUrl) {
                    $whatsappBody .= "\n\nBalas di Inbox: " . $inboxUrl;
                    $emailBody .= "\n\nBalas di Inbox: " . $inboxUrl;
                }

                $statusData = [];

                if ($notifyDashboard) {
                    \App\Models\Notification::create([
                        'user_id' => $user->id,
                        'type' => 'admin_notification',
                        'title' => 'Notifikasi Otomatisasi',
                        'message' => $body,
                        'data' => [
                            'contact_id' => $contact->id ?? null,
                            'automation_id' => $node->automation->id,
                            'conversation_id' => $conversationId,
                        ]
                    ]);
                    $statusData['dashboard'] = 'created';
                }

                if ($notifyWhatsapp) {
                    $adminPhone = $config['admin_phone'] ?? '';
                    if (empty($adminPhone)) {
                        $adminPhone = $user->devices()->where('status', 'connected')->first()?->phone_number ?? '';
                    }

                    $targetDevice = null;
                    if (!empty($config['device_id'])) {
                        $targetDevice = WhatsappDevice::find($config['device_id']);
                    }
                    if (!$targetDevice || $targetDevice->user_id !== $user->id) {
                        $targetDevice = $device;
                    }
                    if (!$targetDevice) {
                        $targetDevice = $user->devices()->where('status', 'connected')->first() ?: $user->devices()->first();
                    }

                    if ($targetDevice && !empty($adminPhone)) {
                        try {
                            $res = $this->waService->sendMessage($targetDevice->session_name, $adminPhone, $whatsappBody);
                            if (isset($res['success']) && $res['success']) {
                                $statusData['whatsapp'] = 'sent';
                            } else {
                                $statusData['whatsapp'] = 'error: ' . ($res['error'] ?? 'Evolution API Error');
                            }
                        } catch (\Exception $e) {
                            $statusData['whatsapp'] = 'error: ' . $e->getMessage();
                        }
                    } else {
                        $statusData['whatsapp'] = 'skipped (no device or admin phone)';
                    }
                }

                if ($notifyEmail) {
                    $adminEmail = $config['admin_email'] ?? $user->email;
                    if (!empty($adminEmail)) {
                        try {
                            \Illuminate\Support\Facades\Mail::raw($emailBody, function ($message) use ($adminEmail) {
                                $message->to($adminEmail)->subject('Notifikasi Otomatisasi NexaBot');
                            });
                            $statusData['email'] = 'sent';
                        } catch (\Exception $e) {
                            Log::error("Failed to send admin notification email: " . $e->getMessage());
                            $statusData['email'] = 'error: ' . $e->getMessage();
                        }
                    } else {
                        $statusData['email'] = 'skipped (no email)';
                    }
                }

                return [
                    'output' => ['status' => 'notified', 'channels' => $statusData, 'message' => $body],
                    'next_port' => 'output'
                ];

            default:
                throw new \Exception("Unsupported node type: " . $node->node_type);
        }
    }

    protected function extractField(string $text, string $fieldName): string
    {
        $pattern = '/(?:' . preg_quote($fieldName, '/') . ')\s*:\s*([^\n\r]+)/i';
        if (preg_match($pattern, $text, $matches)) {
            return trim($matches[1]);
        }
        return '';
    }

    protected function replaceVariables(string $template, array $context, ?Contact $contact, ?WhatsappDevice $device = null): string
    {
        $tagName = $contact ? ($contact->tags->first()?->name ?? '') : '';
        $messageText = $context['text'] ?? '';
        
        // Resolve device if not explicitly provided
        if (!$device) {
            if (isset($context['device_id'])) {
                $device = WhatsappDevice::find($context['device_id']);
            } elseif ($contact && $contact->device_id) {
                $device = WhatsappDevice::find($contact->device_id);
            }
        }
        $myPhone = $device ? $device->phone_number : '';
        
        // Extract fields using regex
        $extractedNama = $this->extractField($messageText, 'Nama');
        $extractedProduk = $this->extractField($messageText, 'Produk');
        $extractedJumlah = $this->extractField($messageText, 'Jumlah');
        $extractedAlamat = $this->extractField($messageText, 'Alamat');

        // Generate daily order number
        $today = date('Ymd');
        $prefix = "ORD-" . $today . "-";
        $orderCount = 0;
        try {
            $user = $contact ? $contact->user : null;
            if ($user) {
                $sheets = \App\Models\AutomationMockSheet::where('user_id', $user->id)
                    ->where('name', 'Pesanan')
                    ->get();
                foreach ($sheets as $s) {
                    if (is_array($s->data)) {
                        foreach ($s->data as $row) {
                            if (isset($row['Nomor Order']) && str_contains($row['Nomor Order'], $prefix)) {
                                $orderCount++;
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to count orders: " . $e->getMessage());
        }
        $orderNumber = $prefix . str_pad($orderCount + 1, 4, '0', STR_PAD_LEFT);

        $variables = [
            '{{name}}' => $contact ? $contact->name : 'Client',
            '{{phone}}' => $contact ? $contact->phone_number : '',
            '{{tag}}' => $tagName,
            '{{incoming_message}}' => $messageText,
            '{{ai_reply}}' => $context['ai_reply'] ?? '',
            '{{my-phone}}' => $myPhone,
            '{{my_phone}}' => $myPhone,
            
            '@name' => $contact ? $contact->name : 'Client',
            '@phone' => $contact ? $contact->phone_number : '',
            '@tag' => $tagName,
            '@ai_reply' => $context['ai_reply'] ?? '',
            '@incoming_message' => $messageText,
            '@my-phone' => $myPhone,
            '@my_phone' => $myPhone,

            '{{order_number}}' => $orderNumber,
            '{{order_nama}}' => $extractedNama ?: ($contact ? $contact->name : 'Pelanggan'),
            '{{order_produk}}' => $extractedProduk ?: '-',
            '{{order_jumlah}}' => $extractedJumlah ?: '-',
            '{{order_alamat}}' => $extractedAlamat ?: '-',

            '@order_number' => $orderNumber,
            '@order_nama' => $extractedNama ?: ($contact ? $contact->name : 'Pelanggan'),
            '@order_produk' => $extractedProduk ?: '-',
            '@order_jumlah' => $extractedJumlah ?: '-',
            '@order_alamat' => $extractedAlamat ?: '-',
        ];

        return str_replace(array_keys($variables), array_values($variables), $template);
    }
}
