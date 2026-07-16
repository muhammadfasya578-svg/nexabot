<?php

namespace App\Http\Controllers;

use App\Models\AISetting;
use App\Models\AITemplate;
use App\Models\UserAIConnection;
use App\Models\UserTemplateUsage;
use App\Models\AIUsageLog;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Services\AI\AIResponseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AISettingController extends Controller
{
    protected AIResponseService $aiService;

    public function __construct(AIResponseService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Show AI settings page
     */
    public function index()
    {
        $user = Auth::user();

        $this->ensureSchemaMigrated();

        // Check AI subscription
        if (!$user->hasActiveAISubscription()) {
            return redirect()->route('dashboard.subscription')
                ->with('warning', 'Silakan aktifkan Paket AI Subscription untuk menggunakan fitur AI Settings.');
        }

        // Get or create AI settings
        $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);

        Log::info('AISettings Loaded Debug:', [
            'user_id' => $user->id,
            'ai_setting' => $aiSetting->toArray(),
            'active_connection_id' => $aiSetting->active_connection_id,
            'has_active_connection' => $aiSetting->activeConnection()->exists(),
        ]);

        // Get user connections
        $connections = $user->aiConnections()->get()->keyBy('provider');

        // Get statistics
        $stats = $this->aiService->getStatistics($user);

        // Get package info
        $subscription = $user->activeSubscription();
        $package = $subscription?->package;
        // Get package info — prefer platform subscription slug, fallback to 'ai-subscription'
        $packageSlug = $subscription?->package?->slug ?? 'ai-subscription';

        // Get package rules
        $providerLimit = 1; // Limit to 1 AI connection for all packages as requested

        $modelLimitLabel = 'Unlimited Models';

        // Model Catalog
        $modelCatalog = BYOKProviderManager::getModelCatalog();

        // Package features from config
        $packageFeatures = config('package_features.' . $packageSlug, config('package_features.default'));
        $promptMaxLength = $packageFeatures['prompt_max_length'];
        $templateAccess = $packageFeatures['template_access']; // 'basic', 'pro', 'business'

        $levels = AITemplate::PACKAGE_LEVELS;
        $userLevel = $levels[$templateAccess] ?? 1;

        // Load all active templates
        $allTemplates = AITemplate::allActive()->get()->map(function ($t) use ($userLevel, $promptMaxLength, $levels) {
            $tplLevel = $levels[$t->package_type] ?? 1;
            $promptLength = strlen($t->system_prompt);
            
            // Accessible if user level is >= template level AND the template's prompt length fits in the user's prompt limit
            $t->is_accessible = ($userLevel >= $tplLevel) && ($promptMaxLength === 200000 || $promptLength <= $promptMaxLength);
            $t->prompt_length = $promptLength;
            return $t;
        });

        $canAccessAIServer = $user->canAccessAIServer();
        $isAIServerTrial = !in_array($packageSlug, ['pro-ai', 'business-ai', 'professional', 'business', 'enterprise']);
        $aiServerTrialDaysLeft = 0;
        if ($isAIServerTrial && $subscription) {
            $startedAt = $subscription->started_at ?? $subscription->created_at;
            if ($startedAt) {
                $aiServerTrialDaysLeft = (int) max(0, 30 - $startedAt->diffInDays(now()));
            }
        }

        return view('dashboard.ai-settings.index', compact(
            'aiSetting',
            'connections',
            'stats',
            'package',
            'packageSlug',
            'packageFeatures',
            'promptMaxLength',
            'providerLimit',
            'modelLimitLabel',
            'modelCatalog',
            'allTemplates',
            'canAccessAIServer',
            'isAIServerTrial',
            'aiServerTrialDaysLeft'
        ) + [
            'platformFallbackLabel' => AIResponseService::platformFallbackLabel(),
            'platformFallbackModel' => config('ai.fallback.model', config('services.gemini.model', 'gemini-2.0-flash')),
        ]);
    }

    /**
     * Get statistics JSON for the frontend
     */
    public function getStatistics()
    {
        $user = Auth::user();
        $stats = $this->aiService->getStatistics($user);
        return response()->json($stats);
    }

    /**
     * Validate key without saving
     */
    public function validateKey(Request $request)
    {
        $request->validate([
            'provider' => 'required|string',
            'api_key' => 'nullable|string|required_if:provider,google,openrouter,openai,anthropic,groq,grok,deepseek',
            'custom_url' => 'nullable|string|required_if:provider,ollama,openai_compatible',
            'is_fallback' => 'nullable|boolean',
        ]);

        try {
            $isFallback = $request->input('is_fallback', false);
            $apiKey = $request->api_key;
            if ($apiKey === '••••••••••••••••') {
                if ($isFallback) {
                    $aiSetting = \Illuminate\Support\Facades\Auth::user()->aiSetting;
                    $apiKey = $aiSetting ? $aiSetting->fallback_api_key : null;
                } else {
                    $connection = \Illuminate\Support\Facades\Auth::user()->aiConnections()->where('provider', $request->provider)->first();
                    $apiKey = $connection ? $connection->api_key : null;
                }
            }

            // Instantiate model instance in memory
            $conn = new UserAIConnection([
                'provider' => $request->provider,
                'custom_url' => $request->custom_url,
            ]);
            if ($apiKey) {
                $conn->api_key = $apiKey;
            }

            $driver = BYOKProviderManager::makeDriver($conn);
            $status = $driver->validateConnection();
            $models = [];

            if ($status === 'connected') {
                $models = $driver->listModels();
            }

            return response()->json([
                'status' => $status,
                'models' => $models,
                'message' => match ($status) {
                    'connected' => 'Connected successfully',
                    'invalid_key' => 'Invalid API key or access denied',
                    'quota_exceeded' => 'Quota Exceeded or rate limited',
                    'network_error' => 'Network error connecting to provider',
                    default => 'Unknown validation status',
                }
            ]);
        } catch (\Exception $e) {
            Log::error('BYOK validation error: ' . $e->getMessage());
            return response()->json([
                'status' => 'network_error',
                'message' => 'Failed to connect: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Save AI Provider connection
     */
    public function saveConnection(Request $request)
    {
        $user = Auth::user();
        $subscription = $user->activeSubscription();
        $packageSlug = $subscription ? $subscription->package->slug : 'basic';

        $request->validate([
            'provider' => 'required|string|in:openrouter,google,openai,anthropic,deepseek,groq,grok,ollama,openai_compatible',
            'api_key' => 'nullable|string',
            'custom_url' => 'nullable|string',
        ]);

        $connection = $user->aiConnections()->firstOrNew(['provider' => $request->provider]);

        if (in_array($request->provider, ['ollama', 'openai_compatible'], true) && empty($request->custom_url)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Base endpoint URL is required for custom and local providers.'
            ], 422);
        }

        $isCloud = in_array($request->provider, ['google', 'openrouter', 'openai', 'anthropic', 'groq', 'grok', 'deepseek'], true);
        if ($isCloud && !$connection->exists && empty($request->api_key)) {
            if ($request->provider !== 'google') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'API Key is required for cloud providers.'
                ], 422);
            }
        }

        $activeConnections = $user->aiConnections()->get();
        $providerLimit = 1; // Limit to 1 AI connection for all packages as requested

        // Check if adding this provider exceeds package limit
        $alreadyConnected = $activeConnections->contains('provider', $request->provider);
        if (!$alreadyConnected && $activeConnections->count() >= $providerLimit) {
            return response()->json([
                'status' => 'error',
                'message' => "Upgrade package Anda! Paket saat ini membatasi maksimal {$providerLimit} AI Provider."
            ], 403);
        }

        try {
            if ($request->api_key && $request->api_key !== '••••••••••••••••') {
                $connection->api_key = $request->api_key;
            } elseif (!$connection->exists) {
                if ($request->provider === 'google') {
                    $connection->api_key = env('GEMINI_API_KEY') ?: 'AIzaSyAdYyCSrfx62fY-ehyUf_XLdRaVjDCLfsc';
                } else {
                    $connection->api_key = '';
                }
            }
            $connection->custom_url = $request->custom_url;
            $connection->base_url = $this->resolveProviderBaseUrl($request->provider, $request->custom_url);
            $connection->status = 'connected';
            $connection->save();

            // Set as active connection if no active connection exists yet
            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);
            if (empty($aiSetting->active_connection_id)) {
                $aiSetting->active_connection_id = $connection->id;
                $aiSetting->save();
            }

            $driver = BYOKProviderManager::makeDriver($connection);
            $models = $driver->listModels();

            return response()->json([
                'status' => 'success',
                'message' => 'Provider connected successfully',
                'connection' => $connection,
                'models' => $models
            ]);
        } catch (\Exception $e) {
            Log::error('BYOK save error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save connection: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete an AI Provider connection
     */
    public function deleteConnection(Request $request)
    {
        $request->validate([
            'provider' => 'required|string',
        ]);

        $user = Auth::user();
        $connection = $user->aiConnections()->where('provider', $request->provider)->first();

        if (!$connection) {
            return response()->json([
                'status' => 'error',
                'message' => 'Connection not found.'
            ], 404);
        }

        try {
            $aiSetting = $user->aiSetting;
            if ($aiSetting && $aiSetting->active_connection_id == $connection->id) {
                $aiSetting->active_connection_id = null;
                $aiSetting->save();
            }

            $connection->delete();

            // Set next available connection as active if exists
            if ($aiSetting) {
                $nextConn = $user->aiConnections()->first();
                if ($nextConn) {
                    $aiSetting->active_connection_id = $nextConn->id;
                    $aiSetting->save();
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Provider disconnected successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('BYOK delete error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete connection: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Fetch available models for the connection dynamically
     */
    public function fetchModels(Request $request)
    {
        $request->validate([
            'provider' => 'required|string',
        ]);

        $user = Auth::user();
        $connection = $user->aiConnections()->where('provider', $request->provider)->first();

        if (!$connection) {
            return response()->json([
                'status' => 'error',
                'message' => 'Connection not configured.'
            ], 404);
        }

        try {
            $driver = BYOKProviderManager::makeDriver($connection);
            $models = $driver->listModels();

            return response()->json([
                'status' => 'success',
                'models' => $models
            ]);
        } catch (\Exception $e) {
            Log::error('BYOK fetch models error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch models: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Select active model for a provider connection
     */
    public function selectModel(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'provider' => 'required|string',
            'model' => 'required|string',
        ]);

        $connection = $user->aiConnections()->where('provider', $request->provider)->first();

        if (!$connection) {
            return response()->json([
                'status' => 'error',
                'message' => 'Provider connection not found'
            ], 404);
        }

        try {
            $connection->selected_model = $request->model;
            $connection->save();

            // Make it the active connection in AI settings
            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);
            $aiSetting->active_connection_id = $connection->id;
            $aiSetting->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Model selected and connection activated',
                'connection' => $connection
            ]);
        } catch (\Exception $e) {
            Log::error('Model selection error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to select model: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update assistant configuration
     */
    public function updateConfig(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasActiveAISubscription()) {
            return response()->json(['status' => 'error', 'message' => 'Fitur ini memerlukan AI Add-on Subscription yang aktif.'], 403);
        }
        $packageSlug = 'ai-subscription';
        $features = config('package_features.' . $packageSlug, config('package_features.default'));
        $promptMax = $features['prompt_max_length'];

        $validated = $request->validate([
            'bot_name' => 'required|string|max:255',
            'language' => 'required|in:indonesian,english,malay,custom',
            'system_prompt' => 'required|string|max:' . $promptMax,
            'temperature' => 'required|numeric|min:0|max:1',
            'max_tokens' => 'required|integer|min:50|max:2500',
            'auto_reply_delay' => 'required|integer|min:0|max:60',
            'min_confidence' => 'nullable|integer|min:0|max:100',
            'fallback_message' => 'required|string|max:1000',
            'is_enabled' => 'boolean',
            'is_suggestions_enabled' => 'boolean',
            'knowledge_source' => 'required|string|in:use_knowledge,ignore_knowledge',
            'priority_mode' => 'required|string|in:knowledge_first,balanced,ai_first',
            'context_limit' => 'required|integer|in:0,10,50',
        ]);

        $validated['min_confidence'] = $validated['min_confidence'] ?? 75;

        // Cap confidence to a sensible maximum (95%) and inform the user
        if ($validated['min_confidence'] > 95) {
            $validated['min_confidence'] = 95;
            session()->flash('warning', 'Nilai Confidence terlalu tinggi; otomatis dipotong menjadi 95% agar AI dapat menghasilkan rekomendasi.');
        }

        try {
            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);

            Log::info('AISetting Saving Debug - User ID: ' . $user->id, [
                'input_priority_mode' => $validated['priority_mode'],
                'input_knowledge_source' => $validated['knowledge_source'],
                'can_access_kb' => $user->canAccessKnowledgeBase(),
                'active_sub_slug' => $packageSlug
            ]);

            // Force disable knowledge base settings if user cannot access knowledge base
            if (!$user->canAccessKnowledgeBase()) {
                $validated['knowledge_source'] = 'ignore_knowledge';
                $validated['priority_mode'] = 'ai_first';
                
                Log::warning('AISetting Saving Debug - Forced to ai_first due to package restriction.');
            }

            $aiSetting->fill($validated);

            // Handle booleans since checkbox/json might need explicit conversion
            $aiSetting->is_enabled = $request->boolean('is_enabled');
            $aiSetting->is_suggestions_enabled = $request->boolean('is_suggestions_enabled');
            $aiSetting->save();

            \App\Services\AuditLogger::log('Mengubah AI Settings', 'ai', [
                'bot_name' => $validated['bot_name'],
                'priority_mode' => $validated['priority_mode'],
                'knowledge_source' => $validated['knowledge_source'],
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Assistant configuration saved successfully',
                'data' => $aiSetting
            ]);
        } catch (\Exception $e) {
            Log::error('Save config error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Apply a template to the user's AI settings.
     */
    public function applyTemplate(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'template_id' => 'required|integer|exists:ai_templates,id',
        ]);

        $template = AITemplate::where('id', $request->template_id)
            ->where('is_active', true)
            ->firstOrFail();

        // Check package access
        if (!$user->hasActiveAISubscription()) {
            return response()->json(['status' => 'error', 'message' => 'Fitur ini memerlukan AI Add-on Subscription yang aktif.'], 403);
        }
        $packageSlug = 'ai-subscription';
        $features = config('package_features.' . $packageSlug, config('package_features.default'));
        $templateAccess = $features['template_access'];

        $levels = ['all' => 0, 'basic' => 1, 'pro' => 2, 'business' => 3];
        $userLevel = $levels[$templateAccess] ?? 1;
        $tplLevel = $levels[$template->package_type] ?? 1;

        if ($userLevel < $tplLevel) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template ini tidak tersedia untuk paket Anda. Silakan upgrade paket.',
            ], 403);
        }

        $promptMaxLength = $features['prompt_max_length'] ?? 200000;
        $promptLength = strlen($template->system_prompt);
        if ($promptMaxLength !== 200000 && $promptLength > $promptMaxLength) {
            return response()->json([
                'status' => 'error',
                'message' => 'Panjang prompt template ini (' . $promptLength . ' huruf) melebihi batas paket Anda (' . $promptMaxLength . ' huruf).',
            ], 403);
        }

        try {
            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);
            $aiSetting->system_prompt = $template->system_prompt;
            $aiSetting->active_template_id = $template->id;
            $aiSetting->save();

            // Log usage for analytics
            UserTemplateUsage::create([
                'user_id' => $user->id,
                'template_id' => $template->id,
                'applied_at' => now(),
            ]);

            \App\Services\AuditLogger::log('Menerapkan Template AI: ' . $template->name, 'ai', [
                'template_id' => $template->id,
                'template_name' => $template->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Template "' . $template->name . '" berhasil diterapkan.',
                'system_prompt' => $template->system_prompt,
                'template_id' => $template->id,
                'template_name' => $template->name,
            ]);
        } catch (\Exception $e) {
            Log::error('Apply template error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menerapkan template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test assistant in chat simulator (No WhatsApp needed)
     */
    /**
     * Helper to determine if an AI response is valid (has non‑empty content).
     */
    private function isValidAIResponse(?array $response): bool
    {
        return !empty($response)
            && isset($response['content'])
            && is_string($response['content'])
            && trim($response['content']) !== ''
            && ($response['model'] ?? '') !== 'default_fallback';
    }

    public function testChat(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'message' => 'required|string',
        ]);

        $aiSetting = $user->aiSetting;
        if (!$aiSetting) {
            return response()->json([
                'status' => 'error',
                'message' => 'AI settings not found.'
            ], 400);
        }

        $connection = $aiSetting->activeConnection;

        Log::info('testChat Debug Start:', [
            'user_id' => $user->id,
            'message' => $request->message,
            'ai_setting_enabled' => $aiSetting->is_enabled,
            'active_connection_id' => $aiSetting->active_connection_id,
            'connection_provider' => $connection?->provider,
            'connection_model' => $connection?->model_name,
        ]);

        $startTime = microtime(true);

        try {
            $systemPrompt = $request->input('system_prompt') ?: $aiSetting->system_prompt;
            $priorityMode = $request->input('priority_mode') ?: $aiSetting->priority_mode;
            $knowledgeSource = $request->input('knowledge_source') ?: $aiSetting->knowledge_source;

            // Search Knowledge Base if enabled
            if (($knowledgeSource ?? 'use_knowledge') === 'use_knowledge') {
                $knowledgeBase = $user->knowledgeBases()->first();
                $relevantChunks = [];
                if ($knowledgeBase) {
                    $searchEngine = app(\App\Services\Knowledge\KnowledgeSearchEngine::class);
                    $searchResults = $searchEngine->search($request->message, $knowledgeBase->id, 5);
                    $relevantChunks = $searchResults['combined'] ?? [];
                }

                $knowledgeContext = "";
                if (!empty($relevantChunks)) {
                    $knowledgeContext = "Available Knowledge Base Information:\n";
                    foreach ($relevantChunks as $idx => $chunk) {
                        $knowledgeContext .= "[" . ($idx + 1) . "] Content: " . $chunk['content'] . " (Source: " . $chunk['source'] . ")\n";
                    }
                } else {
                    $knowledgeContext = "Available Knowledge Base Information:\n[No matching information found in Knowledge Base for this query.]\n";
                }

                $priorityInstruction = match ($priorityMode ?? 'balanced') {
                    'knowledge_first' => "\n\nCRITICAL: You MUST answer the user's question using ONLY the provided Knowledge Base Context. However, if the user greets you (e.g. Hello, Hi, etc.), reply with a friendly greeting according to your personality. If the answer to a question cannot be found in the context, you MUST reply EXACTLY with the fallback message: \"" . ($aiSetting->fallback_message ?? 'Maaf, saya tidak menemukan informasi tersebut.') . "\". Do not make up any details or answer from your general knowledge.",
                    'ai_first' => "\n\nCRITICAL: You are an AI assistant with general knowledge. Use the provided Knowledge Base Context to answer any specific questions about our business, products, services, or policies. For any other general questions, greeting, or casual chat, you are free to answer using your general knowledge and system prompt instructions.",
                    default => "\n\nCRITICAL: Answer the user's question using the provided Knowledge Base Context. If the information is not in the context, you may use your general knowledge to answer or guide the customer politely, but always prioritize the Knowledge Base facts for business-related questions. Merge this information naturally with your persona and system prompt instructions."
                };

                $systemPrompt = "Knowledge Base Context:\n" . $knowledgeContext . "\n\n" . $systemPrompt . $priorityInstruction;
            }

            // Append language instruction if configured and not 'custom'
            if ($aiSetting->language && $aiSetting->language !== 'custom') {
                $langName = match ($aiSetting->language) {
                    'indonesian' => 'Indonesian',
                    'english' => 'English',
                    'malay' => 'Malay',
                    default => null
                };
                if ($langName) {
                    $systemPrompt .= "\n\nCRITICAL: You MUST write your response in {$langName}. Do not use any other language.";
                }
            }

            Log::info('testChat System Prompt constructed:', ['systemPrompt' => $systemPrompt]);

            $response = null;
            $connectionFailure = null;
            $modelUsed = $connection?->model_name ?? 'unknown';

            // 1. Try active connection
            if ($connection) {
                try {
                    $driver = BYOKProviderManager::makeDriver($connection);
                    $response = $driver->generateResponse(
                        $systemPrompt,
                        [], // empty history for chat test simulator
                        $request->message,
                        $aiSetting->temperature,
                        $aiSetting->max_tokens
                    );
                    $modelUsed = $response['model'] ?? $connection->model_name;
                } catch (\Exception $e) {
                    $connectionFailure = $e;
                    Log::warning('testChat: active connection failed, checking custom fallback...', [
                        'user_id' => $user->id,
                        'provider' => $connection->provider,
                        'error' => $e->getMessage(),
                    ]);

                    // Cache rate limit if detected
                    $errorMessage = $e->getMessage();
                    $isRateLimit = str_contains(strtolower($errorMessage), 'rate limit') ||
                        str_contains(strtolower($errorMessage), 'ratelimit') ||
                        str_contains(strtolower($errorMessage), 'quota') ||
                        str_contains(strtolower($errorMessage), '429') ||
                        str_contains(strtolower($errorMessage), 'too many requests');

                    if ($isRateLimit) {
                        \Illuminate\Support\Facades\Cache::put(
                            "user_ai_rate_limit:{$user->id}:{$connection->provider}",
                            [
                                'limit_requests' => 'Limit Reached',
                                'remaining_requests' => 'Rate Limited',
                                'reset_requests' => 'Try again later',
                                'limit_tokens' => 'Limit Reached',
                                'remaining_tokens' => 'Rate Limited',
                                'reset_tokens' => 'Try again later',
                            ],
                            now()->addHours(24)
                        );
                    }
                }
            }

            // 2. Custom Premium AI Fallback (anti-down)
            if (!\App\Services\AI\AIResponseService::isValidAIResponse($response)) {
                if ($aiSetting->fallback_provider) {
                    try {
                        Log::info('testChat: Using custom AI Fallback (anti-down)', [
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
                        $response = $fallbackDriver->generateResponse(
                            $systemPrompt,
                            [],
                            $request->message,
                            $aiSetting->temperature,
                            $aiSetting->max_tokens
                        );
                        $connectionFailure = null;
                        $modelUsed = $response['model'] ?? $aiSetting->fallback_model;
                    } catch (\Exception $fallbackEx) {
                        Log::error('testChat: Custom AI Fallback failed', [
                            'user_id' => $user->id,
                            'error' => $fallbackEx->getMessage(),
                        ]);
                    }
                }
            }

            // 3. Platform Fallback
            if (!\App\Services\AI\AIResponseService::isValidAIResponse($response)) {
                $fallbackProvider = \App\Services\AI\Providers\GeminiProvider::forPlatformFallback();
                if ($fallbackProvider->isAvailable()) {
                    Log::info('testChat: Using platform Gemini fallback', [
                        'model' => $fallbackProvider->getModel(),
                    ]);
                    try {
                        $response = $fallbackProvider->generateResponse(
                            $systemPrompt,
                            [],
                            $request->message,
                            $aiSetting->temperature,
                            $aiSetting->max_tokens
                        );
                        $connectionFailure = null;
                        $modelUsed = $response['model'] ?? $fallbackProvider->getModel();
                    } catch (\Exception $geminiEx) {
                        Log::error('testChat: Platform Gemini fallback failed', [
                            'user_id' => $user->id,
                            'error' => $geminiEx->getMessage(),
                        ]);
                    }
                } else {
                    Log::warning('testChat: Platform Gemini fallback skipped — all keys circuit-broken or unavailable', [
                        'user_id' => $user->id,
                    ]);
                }
            }

            // 4. Default Fallback Message – only when all providers truly failed
            if (!\App\Services\AI\AIResponseService::isValidAIResponse($response)) {
                $response = [
                    'content' => $aiSetting->fallback_message ?? 'Maaf, sistem sedang sibuk, silakan coba beberapa saat lagi.',
                    'input_tokens' => 0,
                    'output_tokens' => 0,
                    'total_tokens' => 0,
                    'model' => 'default_fallback',
                ];
                $modelUsed = 'default_fallback';
            }

            if (isset($response['content'])) {
                $response['content'] = \App\Services\AI\AIResponseService::cleanResponseContent($response['content']);
            }

            Log::info('testChat AI Response Resolved:', [
                'model' => $modelUsed,
                'raw_content' => $response['content'] ?? null,
                'cleaned_content' => isset($response['content']) ? \App\Services\AI\AIResponseService::cleanResponseContent($response['content']) : null,
            ]);

            if (isset($response['content'])) {
                $response['content'] = \App\Services\AI\AIResponseService::cleanResponseContent($response['content']);
            }

            $responseTime = round((microtime(true) - $startTime) * 1000);

            // Log the usage
            AIUsageLog::create([
                'user_id' => $user->id,
                'device_id' => null,
                'conversation_id' => null,
                'request_type' => 'test',
                'input_tokens' => $response['input_tokens'] ?? 0,
                'output_tokens' => $response['output_tokens'] ?? 0,
                'total_tokens' => $response['total_tokens'] ?? 0,
                'response_time_ms' => $responseTime,
                'status' => 'success',
                'input_text' => $request->message,
                'response_text' => $response['content'],
            ]);

            // After successful test message, check if all 5 checklist steps are now complete
            // to redirect the user to the celebration page automatically
            $celebrationRedirect = null;
            if ($user->onboarding_completed && !$user->checklist_completed) {
                $whatsappCount = $user->devices()->where('status', 'connected')->count();
                $knowledgeBase = $user->knowledgeBases()->first();
                $totalData = $knowledgeBase ? $knowledgeBase->sources()->whereIn('type', ['data_ai', 'manual'])->count() : 0;
                $hasAiSetup = !empty($user->aiSetting?->active_connection_id);
                $hasFollowUp = \App\Models\FollowUpCampaign::where('user_id', $user->id)->count() > 0;

                // hasTestMessage is now true since we just logged it above
                if ($whatsappCount > 0 && $totalData > 0 && $hasAiSetup && $hasFollowUp) {
                    $celebrationRedirect = route('dashboard.onboarding.celebration');
                }
            }

            return response()->json([
                'status' => 'success',
                'response' => $response['content'],
                'tokens_used' => $response['total_tokens'],
                'response_time' => $responseTime,
                'model' => $response['model'],
                'celebration_redirect' => $celebrationRedirect,
            ]);
        } catch (\Exception $e) {
            Log::error('BYOK test chat failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            // Check if rate limited
            $errorMessage = $e->getMessage();
            $isRateLimit = str_contains(strtolower($errorMessage), 'rate limit') ||
                str_contains(strtolower($errorMessage), 'ratelimit') ||
                str_contains(strtolower($errorMessage), 'quota') ||
                str_contains(strtolower($errorMessage), '429') ||
                str_contains(strtolower($errorMessage), 'too many requests');

            if ($isRateLimit && isset($aiSetting)) {
                $providerKey = $aiSetting->activeConnection ? $aiSetting->activeConnection->provider : 'google';
                \Illuminate\Support\Facades\Cache::put(
                    "user_ai_rate_limit:{$user->id}:{$providerKey}",
                    [
                        'limit_requests' => 'Limit Reached',
                        'remaining_requests' => 'Rate Limited',
                        'reset_requests' => 'Try again later',
                        'limit_tokens' => 'Limit Reached',
                        'remaining_tokens' => 'Rate Limited',
                        'reset_tokens' => 'Try again later',
                    ],
                    now()->addHours(24)
                );
            }

            $responseTime = round((microtime(true) - $startTime) * 1000);
            AIUsageLog::create([
                'user_id' => $user->id,
                'device_id' => null,
                'conversation_id' => null,
                'request_type' => 'test',
                'input_tokens' => 0,
                'output_tokens' => 0,
                'total_tokens' => 0,
                'response_time_ms' => $responseTime,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'input_text' => $request->message,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'AI Provider Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle AI enabled/disabled
     */
    public function toggle(Request $request)
    {
        $user = Auth::user();
        $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);

        $aiSetting->is_enabled = !$aiSetting->is_enabled;
        $aiSetting->save();

        \App\Services\AuditLogger::log(
            $aiSetting->is_enabled ? 'Mengaktifkan AI Auto-Reply' : 'Menonaktifkan AI Auto-Reply',
            'ai'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Status AI ' . ($aiSetting->is_enabled ? 'diaktifkan' : 'dinonaktifkan'),
            'is_enabled' => $aiSetting->is_enabled,
        ]);
    }

    /**
     * Save AI Fallback connection settings
     */
    public function saveFallback(Request $request)
    {
        $user = Auth::user();

        // Check if user has AI subscription
        if (!$user->hasActiveAISubscription()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur AI Fallback hanya tersedia untuk pengguna dengan AI Add-on Subscription yang aktif.'
            ], 403);
        }
        $packageSlug = 'ai-subscription';

        $validated = $request->validate([
            'fallback_provider' => 'nullable|string|in:google,openrouter,openai,anthropic,groq,grok,deepseek,ollama,openai_compatible',
            'fallback_model' => 'nullable|string|max:255',
            'fallback_api_key' => 'nullable|string|max:1000',
            'fallback_base_url' => 'nullable|string|max:255',
        ]);

        try {
            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);

            // If it's a masked key and already exists, don't overwrite it
            if ($request->fallback_api_key === '••••••••••••••••') {
                unset($validated['fallback_api_key']);
            }

            // Resolve base URL for cloud providers if not manual
            if (isset($validated['fallback_provider']) && !in_array($validated['fallback_provider'], ['ollama', 'openai_compatible'], true)) {
                $validated['fallback_base_url'] = $this->resolveProviderBaseUrl($validated['fallback_provider']);
            }

            $aiSetting->update($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'AI Fallback configuration saved successfully',
                'data' => [
                    'fallback_provider' => $aiSetting->fallback_provider,
                    'fallback_model' => $aiSetting->fallback_model,
                    'fallback_base_url' => $aiSetting->fallback_base_url,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Save fallback config error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save fallback configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create default AI settings for user
     */
    protected function createDefaultSettings(object $user): AISetting
    {
        return AISetting::create([
            'user_id' => $user->id,
            'bot_name' => 'NexaBot Assistant',
            'language' => 'indonesian',
            'system_prompt' => 'You are a professional customer service assistant. Always answer politely and keep responses concise.',
            'temperature' => 0.7,
            'max_tokens' => 800,
            'response_length' => 'medium',
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.',
            'is_enabled' => false,
            'is_suggestions_enabled' => true,
            'auto_reply_delay' => 0,
            'knowledge_source' => 'use_knowledge',
            'priority_mode' => 'balanced',
            'context_limit' => 50,
        ]);
    }

    private function resolveProviderBaseUrl(string $provider, ?string $customUrl = null): ?string
    {
        return match ($provider) {
            'google' => 'https://generativelanguage.googleapis.com',
            'openrouter' => 'https://openrouter.ai/api/v1',
            'openai' => 'https://api.openai.com/v1',
            'anthropic' => 'https://api.anthropic.com',
            'grok' => 'https://api.x.ai/v1',
            'groq' => 'https://api.groq.com/openai/v1',
            'deepseek' => 'https://api.deepseek.com',
            'ollama', 'openai_compatible' => $customUrl ? rtrim($customUrl, '/') : null,
            default => null,
        };
    }

    /**
     * Validate Local AI Server connection and retrieve models.
     */
    public function validateLocalServer(Request $request)
    {
        $this->ensureSchemaMigrated();
        $request->validate([
            'local_server_url' => 'nullable|url',
        ]);

        $url = $request->input('local_server_url') ?: 'http://100.100.10.10:11434';
        $serverService = app(\App\Services\AI\AiServerService::class);

        try {
            $isOnline = $serverService->checkStatus($url);
            if (!$isOnline) {
                return response()->json([
                    'status' => 'offline',
                    'message' => 'Cannot reach the Local AI Server. Make sure it is running and CORS is enabled.',
                    'models' => [],
                ]);
            }

            $models = $serverService->getInstalledModels($url);

            return response()->json([
                'status' => 'connected',
                'models' => $models,
                'message' => 'Connected successfully to Local AI Server.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'offline',
                'message' => 'Connection failed: ' . $e->getMessage(),
                'models' => [],
            ]);
        }
    }

    /**
     * Save the local AI server configuration and engine selection.
     */
    public function saveLocalServer(Request $request)
    {
        $this->ensureSchemaMigrated();
        $request->validate([
            'ai_engine' => 'required|in:byok,nexabot_ai_server',
            'local_server_url' => 'nullable|url',
            'local_server_model' => 'required_if:ai_engine,nexabot_ai_server|nullable|string',
        ]);

        try {
            $user = Auth::user();
            
            if ($request->input('ai_engine') === 'nexabot_ai_server' && !$user->canAccessAIServer()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Fitur NexaBot AI Server hanya tersedia untuk pengguna dengan AI Add-on Subscription yang aktif.'
                ], 403);
            }

            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);

            $aiSetting->ai_engine = $request->input('ai_engine');
            
            if ($aiSetting->ai_engine === 'nexabot_ai_server') {
                $aiSetting->local_server_url = $request->input('local_server_url') ?: 'http://100.100.10.10:11434';
                $aiSetting->local_server_model = $request->input('local_server_model');
            }

            $aiSetting->save();

            \App\Services\AuditLogger::log('Mengubah AI Engine', 'ai', [
                'ai_engine' => $aiSetting->ai_engine,
                'local_server_url' => $aiSetting->local_server_url,
                'local_server_model' => $aiSetting->local_server_model,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'AI Engine selection saved successfully.',
                'data' => $aiSetting,
            ]);
        } catch (\Exception $e) {
            Log::error('Save AI engine config error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save configuration: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        }
    }

    /**
     * Ensure the AI Settings schema is fully migrated dynamically.
     */
    private function ensureSchemaMigrated(): void
    {
        // Auto-migrate column 'context_limit' if not exists
        if (!\Illuminate\Support\Facades\Schema::hasColumn('ai_settings', 'context_limit')) {
            try {
                \Illuminate\Support\Facades\Schema::table('ai_settings', function ($table) {
                    $table->integer('context_limit')->default(50)->nullable();
                });
                \Illuminate\Support\Facades\Log::info('Migration: Added context_limit to ai_settings table successfully.');
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Migration failed for context_limit: ' . $e->getMessage());
            }
        }

        // Auto-migrate column 'ai_engine', 'local_server_url', 'local_server_model' if not exists
        if (!\Illuminate\Support\Facades\Schema::hasColumn('ai_settings', 'ai_engine')) {
            try {
                \Illuminate\Support\Facades\Schema::table('ai_settings', function ($table) {
                    $table->string('ai_engine')->default('byok')->nullable();
                    $table->string('local_server_url')->default('http://100.100.10.10:11434')->nullable();
                    $table->string('local_server_model')->nullable();
                });
                \Illuminate\Support\Facades\Log::info('Migration: Added ai_engine columns to ai_settings table successfully.');
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Migration failed for ai_engine columns: ' . $e->getMessage());
            }
        }

        // Auto-update any existing localhost/null server urls to the new default IP
        try {
            \App\Models\AISetting::where('local_server_url', 'http://localhost:11434')
                ->orWhereNull('local_server_url')
                ->update(['local_server_url' => 'http://100.100.10.10:11434']);
        } catch (\Exception $e) {
            // Ignore if column/table doesn't exist
        }
    }
}
