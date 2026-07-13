<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use App\Models\Subscription;
use App\Models\Invoice;
use App\Models\WhatsappDevice;
use App\Models\KnowledgeBase;
use App\Models\AIUsageLog;
use App\Models\Message;
use App\Models\Workspace;
use App\Models\ActivityLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ClientDashboardController extends Controller
{
    /**
     * Get the current client for the authenticated user.
     */
    protected function getClient(Request $request): Client
    {
        $client = $request->get('client');
        if (!$client) {
            $client = Client::where('email', Auth::user()->email)->firstOrFail();
        }
        return $client;
    }

    /**
     * Dashboard Overview.
     */
    public function index(Request $request)
    {
        $client = $this->getClient($request);
        $user = Auth::user();

        // 1. Subscription Info
        $subscription = $client->subscription()->with(['package', 'plan'])->first();
        if (!$subscription) {
            // Check if user has an active subscription directly
            $subscription = Subscription::with(['package', 'plan'])->where('user_id', $user->id)->latest()->first();
        }

        // 2. Count WhatsApp Devices
        $deviceCount = WhatsappDevice::where('user_id', $user->id)->count();

        // 3. Count Workspace Users (Team Members)
        $workspace = Workspace::where('owner_id', $user->id)->first();
        $userCount = 1 + ($workspace ? $workspace->members()->count() : 0);

        // 4. Knowledge Base Usage
        $kbCount = KnowledgeBase::where('user_id', $user->id)->count();

        // 5. AI Request Usage
        $aiCount = AIUsageLog::where('user_id', $user->id)->count();

        // 6. Monthly Message Usage
        $monthlyUsage = Message::where('user_id', $user->id)
            ->where('direction', 'outbound')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        // 7. Storage Usage calculation from message attachments
        $storageBytes = \App\Models\MessageAttachment::whereHas('message', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->sum('file_size') ?? 0;
        $storageUsageMb = round($storageBytes / (1024 * 1024), 2);

        // 8. Recent Invoices
        $invoices = $client->invoices()->latest()->take(5)->get();

        // 9. Quick stats percentages
        $maxDevices = 1;
        $maxUsers = 1;
        $maxKb = 1;
        $maxAi = 100;
        $maxStorage = 50;

        if ($subscription && $subscription->plan) {
            $maxDevices = $subscription->plan->max_whatsapp_device ?? 1;
            $maxUsers = $subscription->plan->max_user ?? 1;
            $maxKb = $subscription->plan->max_knowledge_base ?? 1;
            $maxAi = $subscription->plan->max_ai_request ?? 100;
            $maxStorage = $subscription->plan->max_storage ?? 50;
        } elseif ($subscription && $subscription->package) {
            $slug = $subscription->package->slug;
            $maxDevices = match ($slug) {
                'basic' => 1,
                'pro', 'pro-ai' => 2,
                'business', 'business-ai' => 5,
                default => 1,
            };
            $maxUsers = match ($slug) {
                'basic' => 1,
                'pro', 'pro-ai' => 3,
                'business', 'business-ai' => 10,
                default => 1,
            };
            $maxKb = match ($slug) {
                'basic' => 1,
                'pro', 'pro-ai' => 5,
                'business', 'business-ai' => 20,
                default => 1,
            };
            $maxAi = match ($slug) {
                'basic' => 100,
                'pro', 'pro-ai' => 1000,
                'business', 'business-ai' => 5000,
                default => 100,
            };
            $maxStorage = match ($slug) {
                'basic' => 10,
                'pro', 'pro-ai' => 50,
                'business', 'business-ai' => 200,
                default => 50,
            };
        }

        return view('client.dashboard.index', compact(
            'client',
            'subscription',
            'deviceCount',
            'userCount',
            'kbCount',
            'aiCount',
            'monthlyUsage',
            'storageUsageMb',
            'invoices',
            'maxDevices',
            'maxUsers',
            'maxKb',
            'maxAi',
            'maxStorage'
        ));
    }

    /**
     * Subscription detail page.
     */
    public function subscription(Request $request)
    {
        $client = $this->getClient($request);
        $user = Auth::user();
        $subscription = $client->subscription()->with(['package', 'plan'])->first();
        if (!$subscription) {
            $subscription = Subscription::with(['package', 'plan'])->where('user_id', $user->id)->latest()->first();
        }

        return view('client.dashboard.subscription', compact('client', 'subscription'));
    }

    /**
     * Toggle Subscription Auto-Renew status.
     */
    public function toggleAutoRenew(Request $request)
    {
        $client = $this->getClient($request);
        /** @var \App\Models\Subscription|null $subscription */
        $subscription = Subscription::find($client->subscription_id);

        if ($subscription) {
            $subscription->auto_renew = !$subscription->auto_renew;
            $subscription->save();

            // Log activity
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'Toggle Client Subscription Auto Renew',
                'model_type' => Client::class,
                'model_id' => $client->id,
                'changes' => ['auto_renew' => $subscription->auto_renew],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => true,
                'auto_renew' => $subscription->auto_renew,
                'message' => 'Status perpanjangan otomatis berhasil diperbarui.'
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Langganan tidak aktif.'], 400);
    }

    /**
     * Billing / Invoice list.
     */
    public function billing(Request $request)
    {
        $client = $this->getClient($request);
        $invoices = $client->invoices()->latest()->paginate(10);
        $totalPaid = $client->invoices()->where('status', 'Paid')->sum('total');
        $totalUnpaid = $client->invoices()->whereIn('status', ['Unpaid', 'Overdue'])->sum('total');

        return view('client.dashboard.billing', compact('client', 'invoices', 'totalPaid', 'totalUnpaid'));
    }

    /**
     * Download or Print Invoice.
     */
    public function downloadInvoice(Request $request, Invoice $invoice)
    {
        $client = $this->getClient($request);

        // Security check
        if ($invoice->client_id !== $client->id) {
            abort(403, 'Akses ditolak. Anda tidak berhak melihat invoice ini.');
        }

        // Return client invoice detail preview printable view
        return view('client.dashboard.invoice-print', compact('client', 'invoice'));
    }

    /**
     * Profile setting view.
     */
    public function profile(Request $request)
    {
        $client = $this->getClient($request);
        return view('client.dashboard.profile', compact('client'));
    }

    /**
     * Update Profile company info.
     */
    public function updateProfile(Request $request)
    {
        $client = $this->getClient($request);

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'website' => 'nullable|url|max:255',
            'address' => 'nullable|string|max:500',
            'timezone' => 'required|string|max:100',
            'company_logo' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
        ]);

        $oldData = $client->toArray();

        // Handle logo upload
        if ($request->hasFile('company_logo')) {
            if ($client->company_logo) {
                Storage::disk('public')->delete($client->company_logo);
            }
            $path = $request->file('company_logo')->store('logos', 'public');
            $validated['company_logo'] = $path;
        }

        $client->update($validated);

        // Record Activity Log
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Update Client Profile',
            'model_type' => Client::class,
            'model_id' => $client->id,
            'changes' => [
                'old' => array_intersect_key($oldData, $validated),
                'new' => array_intersect_key($client->toArray(), $validated),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', 'Profil perusahaan berhasil diperbarui.');
    }

    /**
     * Notifications / Announcements list.
     */
    public function notifications(Request $request)
    {
        $client = $this->getClient($request);
        $user = Auth::user();

        // Fetch announcements & notices
        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->paginate(15);

        return view('client.dashboard.notifications', compact('client', 'notifications'));
    }

    /**
     * Support ticket page (placeholder).
     */
    public function support(Request $request)
    {
        $client = $this->getClient($request);
        return view('client.dashboard.support', compact('client'));
    }

    /**
     * Settings language & timezone & dark mode page.
     */
    public function settings(Request $request)
    {
        $client = $this->getClient($request);
        return view('client.dashboard.settings', compact('client'));
    }

    /**
     * Save settings.
     */
    public function updateSettings(Request $request)
    {
        $client = $this->getClient($request);

        $validated = $request->validate([
            'language' => 'required|in:id,en',
            'timezone' => 'required|string|max:100',
            'dark_mode' => 'required|in:light,dark',
        ]);

        $client->update([
            'language' => $validated['language'],
            'timezone' => $validated['timezone'],
        ]);

        // Save dark mode preference in session or cookie
        session(['client_theme' => $validated['dark_mode']]);

        return redirect()->back()->with('success', 'Pengaturan berhasil diperbarui.');
    }
}
