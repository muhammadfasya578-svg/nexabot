<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeature
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $subscription = $user->activeSubscription();
        
        // Decoupled AI feature check
        if (in_array($feature, ['knowledge_base', 'ai_reply', 'ai_follow_up', 'ai_lead_assistant'])) {
            if (!$user->hasActiveAISubscription()) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['error' => 'Fitur ini memerlukan AI Add-on Subscription yang aktif.'], 403);
                }
                return redirect()->route('dashboard.subscription')
                    ->with('error', 'Fitur ini memerlukan AI Add-on Subscription yang aktif.');
            }
            return $next($request);
        }

        if (!$subscription) {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Anda memerlukan paket aktif untuk mengakses fitur ini.');
        }

        // Check if feature is available in package
        if (!$this->hasFeature($subscription->package->slug, $feature)) {
            // Map feature keys to placeholder view metadata
            $map = [
                'broadcast' => [
                    'title' => 'WhatsApp Broadcast Campaign',
                    'icon' => 'send',
                    'description' => 'Kirim pesan siaran massal terjadwal ke daftar kontak WhatsApp Anda.'
                ],
                'automation' => [
                    'title' => 'Automation',
                    'icon' => 'git-branch',
                    'description' => 'Buat dan jalankan workflow otomasi untuk follow-up, lead management, dan integrasi bisnis.'
                ],
                'knowledge_base' => [
                    'title' => 'Knowledge Base',
                    'icon' => 'database',
                    'description' => 'Bangun basis pengetahuan untuk menjawab pertanyaan pelanggan secara otomatis.'
                ],
            ];

            $meta = $map[$feature] ?? [
                'title' => ucfirst($feature),
                'icon' => 'alert-triangle',
                'description' => 'Fitur ini memerlukan paket berlangganan yang sesuai.'
            ];

            return response()->view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => $meta['title'],
                'icon' => $meta['icon'],
                'description' => $meta['description'],
                'hasActiveSubscription' => false,
            ]);
        }

        return $next($request);
    }

    /**
     * Check if package has specific feature.
     */
    private function hasFeature(string $packageSlug, string $feature): bool
    {
        $features = [
            'starter' => [
                'broadcast',
                'automation',
            ],
            'professional' => [
                'broadcast',
                'automation',
                'team_members',
            ],
            'business' => [
                'broadcast',
                'automation',
                'api_access',
                'analytics',
                'team_members',
            ],
            'enterprise' => [
                'broadcast',
                'automation',
                'api_access',
                'analytics',
                'team_members',
            ],
            'basic' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_unlimited',
                'automation',
                'knowledge_base',
                'broadcast',
            ],
            'pro' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_1000',
                'knowledge_base',
                'broadcast',
                'automation',
            ],
            'pro-ai' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_1000',
                'knowledge_base',
                'broadcast',
                'automation',
            ],
            'smart-admission' => [
                'ai_reply',
                'device_limit_3',
                'daily_reply_1000',
                'knowledge_base',
                'broadcast',
                'automation',
            ],
            'business-ai' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_unlimited',
                'knowledge_base',
                'broadcast',
                'automation',
                'api_access',
                'analytics',
                'team_members',
            ],
        ];

        return isset($features[$packageSlug]) && in_array($feature, $features[$packageSlug]);
    }
}
