<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Subscription;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Show the dashboard overview.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription()->with('package')->first();
        $activeSubscription = $user->activeSubscription();
        $whatsappCount = $user->devices()->where('status', 'connected')->count();

        // Data AI / Knowledge Base stats
        $knowledgeBase = $user->knowledgeBases()->first();
        
        $packageSlug = $activeSubscription?->package?->slug ?? 'default';
        $limitData = config("package_features.{$packageSlug}.data_ai_entries_max", 0);
        
        $limitStorageBytes = match ($packageSlug) {
            'basic' => 500 * 1024,
            'pro', 'smart-admission' => 200 * 1024 * 1024,
            'business' => 999999 * 1024 * 1024 * 1024,
            default => 0,
        };
        
        $totalData = 0;
        $storageUsedBytes = 0;
        $lastUpdatedText = 'Belum ada data';

        if ($knowledgeBase) {
            $totalData = $knowledgeBase->sources()
                ->whereIn('type', ['data_ai', 'manual'])
                ->count();
            
            $sourcesContentLength = $knowledgeBase->sources()
                ->whereIn('type', ['data_ai', 'manual'])
                ->selectRaw('SUM(LENGTH(question) + LENGTH(answer)) as total_length')
                ->first()
                ->total_length ?? 0;
            
            $docsSize = $knowledgeBase->documents()->sum('file_size');
            $storageUsedBytes = ((int)$sourcesContentLength) + $docsSize;
            
            $lastUpdatedEntry = $knowledgeBase->sources()
                ->whereIn('type', ['data_ai', 'manual'])
                ->latest('updated_at')
                ->first();
            if ($lastUpdatedEntry) {
                $lastUpdatedText = 'Terakhir diperbarui ' . $lastUpdatedEntry->updated_at->diffForHumans();
            }
        }

        // Format storage usage
        if ($storageUsedBytes < 1024) {
            $storageUsedText = $storageUsedBytes . ' B';
        } elseif ($storageUsedBytes < 1024 * 1024) {
            $storageUsedText = round($storageUsedBytes / 1024, 1) . ' KB';
        } else {
            $storageUsedText = round($storageUsedBytes / (1024 * 1024), 1) . ' MB';
        }

        // Format storage limit
        if ($limitStorageBytes >= 999999 * 1024 * 1024 * 1024) {
            $limitStorageText = 'Unlimited';
        } elseif ($limitStorageBytes < 1024 * 1024) {
            $limitStorageText = round($limitStorageBytes / 1024, 0) . ' KB';
        } else {
            $limitStorageText = round($limitStorageBytes / (1024 * 1024), 0) . ' MB';
        }

        return view('dashboard.index', compact(
            'user', 
            'subscription', 
            'activeSubscription', 
            'whatsappCount',
            'totalData',
            'limitData',
            'storageUsedText',
            'limitStorageText',
            'lastUpdatedText'
        ));
    }

    /**
     * Show the subscription page.
     */
    public function subscription(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription()->with('package')->first();
        $packages = Package::where('status', 'active')->get();

        return view('dashboard.subscription', compact('user', 'subscription', 'packages'));
    }

    /**
     * WhatsApp Account placeholder.
     */
    public function whatsapp(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'WhatsApp Account Connection',
            'qr-code',
            'Kelola koneksi perangkat WhatsApp Anda ke sistem automasi NexaBot AI.'
        );
    }

    /**
     * AI Settings placeholder.
     */
    public function aiSettings(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'AI Agent Configuration',
            'settings-2',
            'Konfigurasikan model AI, prompt system, dan kepribadian chatbot agen WhatsApp Anda.'
        );
    }

    /**
     * Knowledge Base placeholder.
     */
    public function knowledgeBase(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'Knowledge Base AI',
            'database',
            'Unggah dokumen teks, PDF, atau tautan situs sebagai basis pengetahuan respon AI Anda.'
        );
    }

    /**
     * Broadcast placeholder.
     */
    public function broadcast(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'WhatsApp Broadcast Campaign',
            'send',
            'Kirim pesan siaran massal terjadwal ke daftar kontak WhatsApp Anda.'
        );
    }

    /**
     * Render the placeholder view with locks.
     */
    protected function renderPlaceholder($user, $title, $icon, $description)
    {
        $hasActiveSubscription = $user->hasActiveSubscription();
        return view('dashboard.feature_placeholder', compact(
            'user',
            'title',
            'icon',
            'description',
            'hasActiveSubscription'
        ));
    }

    /**
     * Simulates package activation (mock payment/activation for testing).
     */
    public function activateSubscription(Request $request)
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
        ]);

        $user = $request->user();

        // Expire any existing subscription for clean state
        if ($user->subscription) {
            $user->subscription->delete();
        }

        // Create new active subscription valid for 30 days
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $request->package_id,
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Paket berhasil diaktifkan! Anda sekarang memiliki akses penuh ke Dashboard.');
    }

    /**
     * Mark all notifications for the user as read.
     */
    public function readAllNotifications(Request $request)
    {
        $request->user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'Semua notifikasi ditandai sebagai dibaca.');
    }
}
