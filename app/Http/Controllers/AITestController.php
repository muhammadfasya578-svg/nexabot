<?php

namespace App\Http\Controllers;

use App\Services\AI\AIResponseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AITestController extends Controller
{
    protected AIResponseService $aiService;

    public function __construct(AIResponseService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Show test panel
     */
    public function index()
    {
        $user = Auth::user();

        // Check subscription
        if (!$user->hasActiveSubscription()) {
            return redirect()->route('dashboard.pricing')
                ->with('warning', 'Aktifkan subscription untuk menggunakan AI Test');
        }

        $aiSetting = $user->aiSetting;

        if (!$aiSetting) {
            return redirect()->route('dashboard.ai-settings')
                ->with('info', 'Silakan atur pengaturan AI terlebih dahulu');
        }

        return view('dashboard.ai-settings.test', compact('aiSetting'));
    }

    /**
     * Test AI response
     */
    public function test(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        // Check if AI is enabled
        $aiSetting = $user->aiSetting;
        if (!$aiSetting || !$aiSetting->is_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'AI is not enabled. Please enable it in AI Settings first.',
            ], 400);
        }

        // Test the AI
        $result = $this->aiService->testResponse($user, $validated['message']);

        return response()->json($result);
    }

    /**
     * Get test history
     */
    public function getHistory()
    {
        $user = Auth::user();

        $logs = $user->aiUsageLogs()
            ->where('request_type', 'test')
            ->latest()
            ->limit(20)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'input_text' => $log->input_text,
                    'response_text' => $log->response_text,
                    'tokens' => $log->total_tokens,
                    'response_time' => $log->getFormattedResponseTime(),
                    'status' => $log->status,
                    'created_at' => $log->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json($logs);
    }

    /**
     * Clear test history
     */
    public function clearHistory()
    {
        $user = Auth::user();

        $user->aiUsageLogs()
            ->where('request_type', 'test')
            ->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Test history cleared',
        ]);
    }
}
