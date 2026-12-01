<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClientRequest;
use App\Http\Requests\Admin\UpdateClientRequest;
use App\Models\Client;
use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\WhatsappDevice;
use App\Models\KnowledgeBase;
use App\Models\AISetting;
use App\Models\ActivityLog;
use App\Models\Workspace;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClientManagementController extends Controller
{
    /**
     * Display a listing of the clients.
     */
    public function index(Request $request)
    {
        $this->syncUsersToClients();

        $query = Client::with('subscription.package');

        // Search
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('package')) {
            $packageSlug = $request->input('package');
            $query->whereHas('subscription.package', function ($q) use ($packageSlug) {
                $q->where('slug', $packageSlug);
            });
        }

        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }

        if ($request->filled('province')) {
            $query->where('province', $request->input('province'));
        }

        if ($request->filled('date')) {
            $date = $request->input('date');
            $query->whereDate('created_at', $date);
        }

        $clients = $query->latest()->paginate(10)->withQueryString();

        // Sync real-time subscription & status from User / Subscription tables by email
        $emails = $clients->getCollection()->pluck('email')->filter()->unique()->values();
        $usersByEmail = User::whereIn('email', $emails)
            ->with(['subscriptions' => fn ($q) => $q->with('package')->orderByDesc('id')])
            ->get()
            ->keyBy(fn ($u) => strtolower((string) $u->email));

        $clients->getCollection()->transform(function ($client) use ($usersByEmail) {
            $matchedUser = $usersByEmail->get(strtolower((string) $client->email));
            if ($matchedUser) {
                $liveSub = $matchedUser->subscriptions->firstWhere('status', 'active')
                    ?? $matchedUser->subscriptions->first();
                if ($liveSub) {
                    $client->setRelation('subscription', $liveSub);
                }
                if (!empty($matchedUser->status)) {
                    $client->status = $matchedUser->status;
                }
            }
            return $client;
        });

        // Get filter options
        $packages = Package::all();
        $cities = Client::select('city')->distinct()->whereNotNull('city')->where('city', '!=', '')->pluck('city');
        $provinces = Client::select('province')->distinct()->whereNotNull('province')->where('province', '!=', '')->pluck('province');

        return view('admin.clients.index', compact('clients', 'packages', 'cities', 'provinces'));
    }

    /**
     * Show the form for creating a new client.
     */
    public function create()
    {
        $packages = Package::where('status', 'active')->get();
        return view('admin.clients.create', compact('packages'));
    }

    /**
     * Store a newly created client in storage.
     */
    public function store(StoreClientRequest $request)
    {
        $validated = $request->validated();

        // Handle logo upload
        if ($request->hasFile('company_logo')) {
            $path = $request->file('company_logo')->store('logos', 'public');
            $validated['company_logo'] = $path;
        }

        // Create a basic active subscription if a package is selected
        if ($request->filled('package_id')) {
            $package = Package::find($request->input('package_id'));
            
            // Check if there is already a user for this client's email, or create a stub user
            $user = User::where('email', $validated['email'])->first();
            if (!$user) {
                $user = User::create([
                    'name' => $validated['owner_name'],
                    'email' => $validated['email'],
                    'password' => Hash::make(Str::random(32)),
                    'email_verified_at' => now(),
                    'onboarding_completed' => true,
                ]);

                try {
                    Password::broker()->sendResetLink(['email' => $user->email]);
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim link reset password client baru: ' . $e->getMessage());
                }
            }

            // Create active subscription
            $subscription = Subscription::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'started_at' => now(),
                'expired_at' => now()->addDays($package->duration_days ?? 30),
                'status' => 'active',
            ]);

            $validated['subscription_id'] = $subscription->id;
        }

        $client = Client::create($validated);
        $adminId = Auth::guard('admin')->id();

        // Record Activity Log
        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Create Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
            'changes' => ['company_name' => $client->company_name, 'owner' => $client->owner_name],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        AuditLogger::logSystem('Buat Client: ' . $client->company_name, 'admin_client', [
            'client_id' => $client->id,
            'email' => $client->email,
            'package_id' => $request->input('package_id'),
        ], $adminId);

        return redirect()->route('admin.clients')->with('success', "Client {$client->company_name} berhasil ditambahkan.");
    }

    /**
     * Display the specified client.
     */
    public function show(Client $client)
    {
        $user = null;
        $hasDuplicateEmailUsers = false;
        $duplicateEmailUsersCount = 0;

        if (!empty($client->user_id)) {
            $user = User::find($client->user_id);
        }

        if (!$user) {
            $matchingUsers = User::whereRaw('LOWER(email) = ?', [strtolower($client->email)])->get();
            $duplicateEmailUsersCount = $matchingUsers->count();
            $hasDuplicateEmailUsers = $duplicateEmailUsersCount > 1;
            $user = $matchingUsers->first();
        }

        $subscription = null;
        $transactions = collect();
        $devices = collect();
        $knowledgeBases = collect();
        $aiSetting = null;
        $users = collect();
        $activities = collect();

        if ($user) {
            if (!empty($user->status)) {
                $client->status = $user->status;
            }

            // Subscription (prioritize active subscription, matching index)
            $subscription = Subscription::with('package')
                ->where('user_id', $user->id)
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->first();
            
            // Billing / Transactions
            $transactions = Transaction::where('user_id', $user->id)->latest()->get();
            
            // Whatsapp Devices
            $devices = WhatsappDevice::where('user_id', $user->id)->latest()->get();
            
            // Knowledge Bases
            $knowledgeBases = KnowledgeBase::where('user_id', $user->id)->latest()->get();
            
            // AI Setting
            $aiSetting = AISetting::where('user_id', $user->id)->first();
            
            // Users (Team members / active user)
            $users = User::where('id', $user->id)->get(); // For simplicity, can be expanded to workspace members
            
            // Activity Log
            $activities = ActivityLog::where('user_id', $user->id)
                ->orWhere(function ($q) use ($client) {
                    $q->where('model_type', Client::class)->where('model_id', $client->id);
                })
                ->latest()
                ->take(30)
                ->get();
        } else {
            // Get local client activity log
            $activities = ActivityLog::where('model_type', Client::class)
                ->where('model_id', $client->id)
                ->latest()
                ->get();
        }

        return view('admin.clients.show', compact(
            'client',
            'user',
            'subscription',
            'transactions',
            'devices',
            'knowledgeBases',
            'aiSetting',
            'users',
            'activities',
            'hasDuplicateEmailUsers',
            'duplicateEmailUsersCount'
        ));
    }

    /**
     * Show the form for editing the specified client.
     */
    public function edit(Client $client)
    {
        $user = $this->resolveClientUser($client);
        if ($user && !empty($user->status)) {
            $client->status = $user->status;
        }

        $packages = Package::where('status', 'active')->get();
        return view('admin.clients.edit', compact('client', 'packages'));
    }

    /**
     * Update the specified client in storage.
     */
    public function update(UpdateClientRequest $request, Client $client)
    {
        $validated = $request->validated();
        $oldData = $client->toArray();

        // Handle logo upload
        if ($request->hasFile('company_logo')) {
            // Delete old logo if exists
            if ($client->company_logo) {
                Storage::disk('public')->delete($client->company_logo);
            }
            $path = $request->file('company_logo')->store('logos', 'public');
            $validated['company_logo'] = $path;
        }

        $client->update($validated);
        if (array_key_exists('status', $validated)) {
            $this->syncLinkedUserStatus($client, $validated['status']);
        }

        $adminId = Auth::guard('admin')->id();

        // Record Activity Log
        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Edit Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
            'changes' => [
                'old' => array_intersect_key($oldData, $validated),
                'new' => array_intersect_key($client->toArray(), $validated),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        AuditLogger::logSystem('Edit Client: ' . $client->company_name, 'admin_client', [
            'client_id' => $client->id,
            'old' => array_intersect_key($oldData, $validated),
            'new' => array_intersect_key($client->toArray(), $validated),
        ], $adminId);

        return redirect()->route('admin.clients')->with('success', "Client {$client->company_name} berhasil diubah.");
    }

    /**
     * Suspend the client.
     */
    public function suspend(Request $request, Client $client)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $oldStatus = $client->status;
        $client->update(['status' => Client::STATUS_SUSPENDED]);
        $this->syncLinkedUserStatus($client, Client::STATUS_SUSPENDED);
        $adminId = Auth::guard('admin')->id();

        // Record Activity Log
        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Suspend Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
            'changes' => ['reason' => $request->input('reason')],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        AuditLogger::logSystem('Suspend Client: ' . $client->company_name, 'admin_client', [
            'client_id' => $client->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => Client::STATUS_SUSPENDED, 'reason' => $request->input('reason')],
        ], $adminId);

        return redirect()->back()->with('success', "Client {$client->company_name} berhasil ditangguhkan.");
    }

    /**
     * Activate the client.
     */
    public function activate(Request $request, Client $client)
    {
        $oldStatus = $client->status;
        $client->update(['status' => Client::STATUS_ACTIVE]);
        $this->syncLinkedUserStatus($client, Client::STATUS_ACTIVE);
        $adminId = Auth::guard('admin')->id();

        // Record Activity Log
        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Activate Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
            'changes' => ['status' => Client::STATUS_ACTIVE],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        AuditLogger::logSystem('Activate Client: ' . $client->company_name, 'admin_client', [
            'client_id' => $client->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => Client::STATUS_ACTIVE],
        ], $adminId);

        return redirect()->back()->with('success', "Client {$client->company_name} berhasil diaktifkan.");
    }

    /**
     * Remove the specified client from storage (Soft Delete).
     */
    public function destroy(Request $request, Client $client)
    {
        $clientId = $client->id;
        $clientName = $client->company_name;
        $clientEmail = $client->email;
        $client->delete();
        $adminId = Auth::guard('admin')->id();

        // Record Activity Log
        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Delete Client',
            'model_type' => Client::class,
            'model_id' => $clientId,
            'changes' => ['deleted' => true],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        AuditLogger::logSystem('Hapus Client: ' . $clientName, 'admin_client', [
            'client_id' => $clientId,
            'email' => $clientEmail,
        ], $adminId);

        return redirect()->route('admin.clients')->with('success', "Client {$clientName} berhasil dihapus (Soft Delete).");
    }

    /**
     * Export clients as CSV/Excel/PDF.
     */
    public function export(Request $request)
    {
        $format = $request->input('format', 'csv');
        $clients = Client::with('subscription.package')->latest()->get();

        if ($format === 'pdf') {
            // Return printer-friendly PDF preview layout
            return view('admin.clients.pdf-preview', compact('clients'));
        }

        // CSV and Excel (Excel-compatible CSV) exports
        $filename = 'clients-export-' . date('Ymd-His') . ($format === 'excel' ? '.csv' : '.csv');
        
        $callback = function () use ($clients) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 BOM for Excel compatibility
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Headers
            fputcsv($file, [
                'ID',
                'Nama Perusahaan',
                'Owner',
                'Email',
                'Nomor HP',
                'Website',
                'Industri',
                'Kota',
                'Provinsi',
                'Negara',
                'Status',
                'Paket',
                'Tanggal Daftar'
            ]);

            foreach ($clients as $client) {
                fputcsv($file, [
                    $client->id,
                    $client->company_name,
                    $client->owner_name,
                    $client->email,
                    $client->phone,
                    $client->website,
                    $client->industry,
                    $client->city,
                    $client->province,
                    $client->country,
                    $client->status,
                    $client->subscription->package->name ?? 'None',
                    $client->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Import clients from CSV.
     */
    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt|max:4096',
        ]);

        $file = $request->file('import_file');
        $path = $file->getRealPath();

        $successCount = 0;
        $errorCount = 0;

        if (($handle = fopen($path, 'r')) !== false) {
            // Check UTF-8 BOM
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            // Headers
            $headers = fgetcsv($handle, 1000, ',');
            
            // Expected headers map or index
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                if (count($data) < 5) {
                    continue; // Skip malformed rows
                }

                try {
                    // Mapping columns:
                    // 0: Company Name, 1: Owner, 2: Email, 3: Phone, 4: Website, 5: Industry, 6: City, 7: Province, 8: Country, 9: Status
                    $email = trim($data[2]);

                    // Avoid duplicate email imports
                    if (Client::where('email', $email)->exists()) {
                        $errorCount++;
                        continue;
                    }

                    $client = Client::create([
                        'company_name' => trim($data[0]),
                        'owner_name' => trim($data[1] ?? 'Owner'),
                        'email' => $email,
                        'phone' => trim($data[3] ?? '-'),
                        'website' => trim($data[4] ?? null),
                        'industry' => trim($data[5] ?? null),
                        'city' => trim($data[6] ?? null),
                        'province' => trim($data[7] ?? null),
                        'country' => trim($data[8] ?? 'Indonesia'),
                        'status' => trim($data[9] ?? 'trial'),
                    ]);

                    $successCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                }
            }
            fclose($handle);
        }

        AuditLogger::logSystem('Import Client CSV', 'admin_client', [
            'success_count' => $successCount,
            'error_count' => $errorCount,
        ], Auth::guard('admin')->id());

        return redirect()->back()->with('success', "Import berhasil. {$successCount} client diimpor, {$errorCount} gagal.");
    }

    /**
     * Ensure every non-admin registered user has a corresponding Client record
     * so Client Management stays in sync with the users table in real time.
     */
    private function syncUsersToClients(): void
    {
        $existingEmails = Client::withTrashed()
            ->pluck('email')
            ->map(fn ($email) => strtolower((string) $email))
            ->flip();

        $missingUsers = User::whereDoesntHave('roles', fn ($q) => $q->whereIn('name', User::ADMIN_ROLES))
            ->with(['subscriptions' => fn ($q) => $q->orderByDesc('id')])
            ->get()
            ->filter(fn (User $user) => ! empty($user->email) && ! $existingEmails->has(strtolower($user->email)));

        if ($missingUsers->isEmpty()) {
            return;
        }

        $workspacesByOwner = Workspace::whereIn('owner_id', $missingUsers->pluck('id'))
            ->orderBy('id')
            ->get()
            ->keyBy('owner_id');

        foreach ($missingUsers as $user) {
            $workspace = $workspacesByOwner->get($user->id);
            $liveSub = $user->subscriptions->firstWhere('status', 'active')
                ?? $user->subscriptions->first();

            $status = ! empty($user->status)
                ? $user->status
                : ($liveSub && $liveSub->status === 'active' ? Client::STATUS_ACTIVE : Client::STATUS_TRIAL);

            $client = new Client([
                'company_name' => $workspace?->name ?: ($user->name ?: $user->email),
                'owner_name' => $user->name ?: $user->email,
                'email' => $user->email,
                'phone' => $user->phone ?: '-',
                'industry' => $user->business_type,
                'subscription_id' => $liveSub?->id,
                'status' => $status,
            ]);
            $client->created_at = $user->created_at ?? now();
            $client->updated_at = $user->updated_at ?? now();
            $client->save();
        }
    }

    /**
     * Resolve the linked User record for a Client.
     */
    private function resolveClientUser(Client $client): ?User
    {
        if (!empty($client->user_id)) {
            $user = User::find($client->user_id);
            if ($user) {
                return $user;
            }
        }

        if (empty($client->email)) {
            return null;
        }

        return User::whereRaw('LOWER(email) = ?', [strtolower($client->email)])->first();
    }

    /**
     * Keep linked User status in sync with Client status changes.
     */
    private function syncLinkedUserStatus(Client $client, string $status): void
    {
        $user = $this->resolveClientUser($client);
        if ($user) {
            $user->update(['status' => $status]);
        }
    }
}
