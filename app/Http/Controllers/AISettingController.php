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

        // Check subscription
        if (!$user->hasActiveSubscription()) {
            return redirect()->route('dashboard.subscription')
                ->with('warning', 'Aktifkan subscription untuk menggunakan AI Settings');
        }

        // Get or create AI settings
        $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);

        // Get user connections
        $connections = $user->aiConnections()->get()->keyBy('provider');

        // Get statistics
        $stats = $this->aiService->getStatistics($user);

        // Get package info
        $subscription = $user->activeSubscription();
        $package = $subscription->package;
        $packageSlug = $package->slug;

        // Get package rules
        $providerLimit = match ($packageSlug) {
            'basic' => 1,
            'pro' => 3,
            'business', 'smart-admission' => 999999, // unlimited
            default => 0,
        };

        $modelLimitLabel = match ($packageSlug) {
            'basic' => '1 Model',
            'pro' => 'Multiple Models',
            'business', 'smart-admission' => 'Unlimited Models',
            default => 'No Access',
        };

        // Model Catalog
        $modelCatalog = BYOKProviderManager::getModelCatalog();

        // Package features from config
        $packageFeatures = config('package_features.' . $packageSlug, config('package_features.default'));
        $promptMaxLength = $packageFeatures['prompt_max_length'];
        $templateAccess  = $packageFeatures['template_access']; // 'basic', 'pro', 'business'

        // Load all active templates; front-end gates "Use" by package level
        $allTemplates = AITemplate::allActive()->get()->map(function ($t) use ($templateAccess) {
            $levels = ['all' => 0, 'basic' => 1, 'pro' => 2, 'business' => 3];
            $userLevel = $levels[$templateAccess] ?? 1;
            $tplLevel  = $levels[$t->package_type] ?? 1;
            $t->is_accessible = $userLevel >= $tplLevel;
            return $t;
        });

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
            'allTemplates'
        ));
    }

    /**
     * Validate key without saving
     */
    public function validateKey(Request $request)
    {
        $request->validate([
            'provider' => 'required|string',
            'api_key' => 'nullable|string|required_if:provider,google,openrouter,openai,anthropic,grok,deepseek',
            'custom_url' => 'nullable|string|required_if:provider,ollama,openai_compatible',
        ]);

        try {
            // Instantiate model instance in memory
            $conn = new UserAIConnection([
                'provider' => $request->provider,
                'custom_url' => $request->custom_url,
            ]);
            if ($request->api_key) {
                $conn->api_key = $request->api_key;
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
            'provider' => 'required|string|in:openrouter,google,openai,anthropic,deepseek,grok,ollama,openai_compatible',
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

        $isCloud = in_array($request->provider, ['google', 'openrouter', 'openai', 'anthropic', 'grok', 'deepseek'], true);
        if ($isCloud && !$connection->exists && empty($request->api_key)) {
            return response()->json([
                'status' => 'error',
                'message' => 'API Key is required for cloud providers.'
            ], 422);
        }

        $activeConnections = $user->aiConnections()->get();
        $providerLimit = match ($packageSlug) {
            'basic' => 1,
            'pro' => 3,
            'business', 'smart-admission' => 999999,
            default => 0,
        };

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
                $connection->api_key = '';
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

        // Basic package rule: 1 model only (meaning they can't change to models other than standard ones if restricted, 
        // but we'll let them choose and save the connection).
        // Let's enforce that if package is basic, they can select, but let's log it or just let them select.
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
        $subscription = $user->activeSubscription();
        $packageSlug  = $subscription?->package?->slug ?? 'default';
        $features     = config('package_features.' . $packageSlug, config('package_features.default'));
        $promptMax    = $features['prompt_max_length'];

        $validated = $request->validate([
            'bot_name'         => 'required|string|max:255',
            'language'         => 'required|in:indonesian,english,malay,custom',
            'system_prompt'    => 'required|string|max:' . $promptMax,
            'temperature'      => 'required|numeric|min:0|max:1',
            'max_tokens'       => 'required|integer|min:50|max:2000',
            'auto_reply_delay' => 'required|integer|min:0|max:60',
            'fallback_message' => 'required|string|max:1000',
            'is_enabled'       => 'boolean',
        ]);

        try {
            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);
            $aiSetting->fill($validated);
            
            // Handle is_enabled since checkbox doesn't send false if unchecked
            $aiSetting->is_enabled = $request->boolean('is_enabled');
            $aiSetting->save();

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
        $subscription = $user->activeSubscription();
        $packageSlug  = $subscription?->package?->slug ?? 'default';
        $features     = config('package_features.' . $packageSlug, config('package_features.default'));
        $templateAccess = $features['template_access'];

        $levels = ['all' => 0, 'basic' => 1, 'pro' => 2, 'business' => 3];
        $userLevel = $levels[$templateAccess] ?? 1;
        $tplLevel  = $levels[$template->package_type] ?? 1;

        if ($userLevel < $tplLevel) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Template ini tidak tersedia untuk paket Anda. Silakan upgrade paket.',
            ], 403);
        }

        try {
            $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);
            $aiSetting->system_prompt     = $template->system_prompt;
            $aiSetting->active_template_id = $template->id;
            $aiSetting->save();

            // Log usage for analytics
            UserTemplateUsage::create([
                'user_id'    => $user->id,
                'template_id' => $template->id,
                'applied_at' => now(),
            ]);

            return response()->json([
                'status'        => 'success',
                'message'       => 'Template "' . $template->name . '" berhasil diterapkan.',
                'system_prompt' => $template->system_prompt,
                'template_id'   => $template->id,
                'template_name' => $template->name,
            ]);
        } catch (\Exception $e) {
            Log::error('Apply template error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menerapkan template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test assistant in chat simulator (No WhatsApp needed)
     */
    public function testChat(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'message' => 'required|string',
        ]);

        $aiSetting = $user->aiSetting;
        if (!$aiSetting || !$aiSetting->active_connection_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please connect and activate an AI provider first.'
            ], 400);
        }

        $connection = $aiSetting->activeConnection;
        if (!$connection) {
            return response()->json([
                'status' => 'error',
                'message' => 'Active provider connection not found.'
            ], 404);
        }

        $startTime = microtime(true);

        try {
            $driver = BYOKProviderManager::makeDriver($connection);
            $response = $driver->generateResponse(
                $aiSetting->system_prompt,
                [], // empty history for chat test simulator
                $request->message,
                $aiSetting->temperature,
                $aiSetting->max_tokens
            );

            $responseTime = round((microtime(true) - $startTime) * 1000);

            // Log the usage
            AIUsageLog::create([
                'user_id' => $user->id,
                'device_id' => null,
                'conversation_id' => null,
                'request_type' => 'test',
                'input_tokens' => $response['input_tokens'],
                'output_tokens' => $response['output_tokens'],
                'total_tokens' => $response['total_tokens'],
                'response_time_ms' => $responseTime,
                'status' => 'success',
                'input_text' => $request->message,
                'response_text' => $response['content'],
            ]);

            return response()->json([
                'status' => 'success',
                'response' => $response['content'],
                'tokens_used' => $response['total_tokens'],
                'response_time' => $responseTime,
                'model' => $response['model'],
            ]);
        } catch (\Exception $e) {
            Log::error('BYOK test chat failed: ' . $e->getMessage());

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

        return response()->json([
            'status' => 'success',
            'message' => 'Status AI ' . ($aiSetting->is_enabled ? 'diaktifkan' : 'dinonaktifkan'),
            'is_enabled' => $aiSetting->is_enabled,
        ]);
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
            'max_tokens' => 300,
            'response_length' => 'medium',
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.',
            'is_enabled' => false,
            'auto_reply_delay' => 0,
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
            'deepseek' => 'https://api.deepseek.com',
            'ollama', 'openai_compatible' => $customUrl ? rtrim($customUrl, '/') : null,
            default => null,
        };
    }
}
