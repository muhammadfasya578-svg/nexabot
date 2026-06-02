<?php

namespace App\Http\Controllers;

use App\Models\AISetting;
use App\Services\AI\AIResponseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            return redirect()->route('dashboard.pricing')
                ->with('warning', 'Aktifkan subscription untuk menggunakan AI Settings');
        }

        // Get or create AI settings
        $aiSetting = $user->aiSetting ?? $this->createDefaultSettings($user);

        // Get statistics
        $stats = $this->aiService->getStatistics($user);

        // Get package info
        $subscription = $user->activeSubscription();
        $package = $subscription->package;

        return view('dashboard.ai-settings.index', compact('aiSetting', 'stats', 'package'));
    }

    /**
     * Update AI settings
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'bot_name' => 'required|string|max:255',
            'language' => 'required|in:indonesian,english,malay,custom',
            'system_prompt' => 'required|string|max:2000',
            'temperature' => 'required|numeric|min:0|max:1',
            'response_length' => 'required|in:short,medium,long',
            'fallback_message' => 'required|string|max:1000',
            'is_enabled' => 'boolean',
        ]);

        $aiSetting = $user->aiSetting ?? new AISetting(['user_id' => $user->id]);
        $aiSetting->fill($validated);
        $aiSetting->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan AI berhasil disimpan',
            'data' => $aiSetting,
        ]);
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
     * Get current settings (for AJAX)
     */
    public function getSettings()
    {
        $user = Auth::user();
        $aiSetting = $user->aiSetting;

        if (!$aiSetting) {
            return response()->json([
                'error' => 'Settings not found',
            ], 404);
        }

        return response()->json($aiSetting);
    }

    /**
     * Get statistics
     */
    public function getStatistics()
    {
        $user = Auth::user();
        $stats = $this->aiService->getStatistics($user);

        return response()->json($stats);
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
            'response_length' => 'medium',
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.',
            'is_enabled' => false,
        ]);
    }
}
