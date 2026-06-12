<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Notification;

class ActiveSubscription
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasActiveSubscription()) {
            if ($user) {
                // Trigger expired check to send email/notification if not sent yet
                $this->triggerExpiredNotification($user);
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Subscription expired.'], 403);
            }

            return response()->view('dashboard.subscription_expired', [
                'user' => $user,
            ]);
        }

        return $next($request);
    }

    /**
     * Send email and save notification for expired subscription.
     */
    protected function triggerExpiredNotification($user): void
    {
        try {
            $activeSub = $user->subscription()->with('package')->first();
            if ($activeSub && $activeSub->expired_at) {
                $expiringDaysLeft = (int) ceil(now()->diffInHours($activeSub->expired_at, false) / 24);

                if ($expiringDaysLeft <= 0 || $activeSub->status !== 'active') {
                    $cacheKey = "user_{$user->id}_sub_expired_sent_{$activeSub->id}";
                    if (!Cache::has($cacheKey)) {
                        Mail::to($user->email)->send(
                            new SubscriptionExpiringMail($user, $activeSub, 0)
                        );

                        // Save expired notification in database
                        $msg = $activeSub->package->price == 0 
                            ? "Masa aktif paket gratis {$activeSub->package->name} Anda telah berakhir. Silakan aktifkan kembali paket Anda agar layanan chatbot tetap aktif."
                            : "Masa aktif paket {$activeSub->package->name} Anda telah berakhir. Silakan lakukan perpanjangan agar layanan chatbot tidak terhenti.";

                        Notification::create([
                            'user_id' => $user->id,
                            'type' => 'subscription_expired',
                            'title' => 'Paket Telah Berakhir',
                            'message' => $msg,
                            'data' => [
                                'subscription_id' => $activeSub->id,
                                'days_left' => 0
                            ]
                        ]);

                        Cache::put($cacheKey, true, now()->addDays(7));
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to trigger expired notification: " . $e->getMessage());
        }
    }
}
