<?php

namespace App\Http\Controllers;

use App\Models\WhatsappDevice;
use App\Services\EvolutionApiService;
use Illuminate\Http\Request;
use Exception;

class DeviceController extends Controller
{
    protected EvolutionApiService $evolutionService;

    public function __construct(EvolutionApiService $evolutionService)
    {
        $this->evolutionService = $evolutionService;
    }

    /**
     * Display a list of WhatsApp devices.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $devices = $user->devices()->orderBy('created_at', 'desc')->get();

        foreach ($devices as $device) {
            $this->evolutionService->syncDeviceStatus($device);
        }

        $devices = $user->devices()->orderBy('created_at', 'desc')->get();
        
        $activeSubscription = $user->activeSubscription();
        $deviceLimit = $user->whatsappDeviceLimit();
        $deviceCount = $devices->where('status', 'connected')->count();

        return view('dashboard.devices.index', compact('user', 'devices', 'activeSubscription', 'deviceLimit', 'deviceCount'));
    }

    /**
     * Initiate a new WhatsApp connection session.
     */
    public function connect(Request $request)
    {
        $user = $request->user();

        // 1. Subscription active validation
        if (!$user->hasActiveSubscription()) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'WhatsApp Devices',
                'icon' => 'message-square',
                'description' => 'Hubungkan perangkat WhatsApp Anda ke NexaBot untuk mulai mengirim dan menerima pesan.',
                'hasActiveSubscription' => false,
            ]);
        }

        // 2. Limit validation based on package tier
        if ($user->hasReachedWhatsappDeviceLimit()) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'WhatsApp Devices',
                'icon' => 'message-square',
                'description' => 'Batas perangkat tercapai untuk paket Anda. Upgrade paket untuk menambah perangkat.',
                'hasActiveSubscription' => true,
            ]);
        }

        $sessionSuffix = sprintf('%03d', $user->devices()->count() + 1);
        $sessionName = "session_user_{$user->id}_{$sessionSuffix}_" . time();

        try {
            // 3. Create Instance in Evolution API
            $this->evolutionService->createInstance($sessionName);

            // 4. Create record in DB
            $activeSub = $user->activeSubscription();
            $device = WhatsappDevice::create([
                'user_id' => $user->id,
                'subscription_id' => $activeSub ? $activeSub->id : null,
                'session_name' => $sessionName,
                'status' => 'connecting',
            ]);

            return redirect()->route('dashboard.devices.connect', $device->id);
        } catch (Exception $e) {
            return redirect()->route('dashboard.devices.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Show the QR code scanning connect page.
     */
    public function connectPage(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        // Security Check
        if ($device->user_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $qrCode = $this->evolutionService->getQrCode($device->session_name);

            // Ensure we always have a usable QR image string (fallback to external generator)
            if (empty($qrCode)) {
                $qrCode = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($device->session_name);
            }

            return view('dashboard.devices.connect', compact('user', 'device', 'qrCode'));
        } catch (Exception $e) {
            return redirect()->route('dashboard.devices.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * AJAX endpoint to fetch live QR code and state for the device.
     */
    public function qrStatusAjax(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        if ($device->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $qrPayload = $this->evolutionService->getQrPayload($device->session_name);
            $state = $this->evolutionService->syncDeviceStatus($device);

            return response()->json([
                'qrType' => $qrPayload['type'],
                'qrValue' => $qrPayload['value'],
                'state' => $state['state'] ?? ($state['connected'] ? 'connected' : 'connecting'),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'qrType' => 'image',
                'qrValue' => null,
                'state' => 'error'
            ]);
        }
    }

    /**
     * AJAX endpoint to request pairing code using phone number.
     */
    public function requestPairingCodeAjax(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        if ($device->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $rawPhone = (string) $request->input('phone', '');
        $phone = $this->evolutionService->normalizePairingPhone($rawPhone);
        if ($phone === '' || strlen($phone) < 8 || strlen($phone) > 15) {
            return response()->json([
                'success' => false,
                'error' => 'Nomor WhatsApp tidak valid. Masukkan nomor yang benar (8-15 digit), contoh: 81234567890.'
            ], 422);
        }

        try {
            $status = $this->evolutionService->syncDeviceStatus($device);
            if (!empty($status['connected'])) {
                return response()->json([
                    'success' => true,
                    'connected' => true,
                    'redirect' => route('dashboard.devices.index'),
                ]);
            }

            $code = $this->evolutionService->requestPairingCode($device->session_name, $phone);
            if ($device->status !== 'connecting') {
                $device->update(['status' => 'connecting']);
            }

            return response()->json([
                'success' => true,
                'code' => $code,
                'phone' => $phone,
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * AJAX Polling endpoint to check connection state.
     */
    public function checkStatusAjax(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        if ($device->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $result = $this->evolutionService->syncDeviceStatus($device);
        $expectedPhone = $request->query('phone');

        if ($result['connected']) {
            if (!empty($expectedPhone) && !empty($result['phone']) && !$this->evolutionService->phonesMatch($expectedPhone, $result['phone'])) {
                return response()->json([
                    'connected' => false,
                    'mismatch' => true,
                    'error' => 'Nomor WhatsApp yang tersambung tidak sesuai dengan nomor verifikasi.',
                    'state' => $result['state'] ?? 'connecting'
                ]);
            }

            return response()->json([
                'connected' => true,
                'redirect' => route('dashboard.devices.index')
            ]);
        }

        return response()->json([
            'connected' => false,
            'state' => $result['state'] ?? 'connecting'
        ]);
    }

    /**
     * Show device details.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        // Security Check
        if ($device->user_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        return view('dashboard.devices.show', compact('user', 'device'));
    }

    /**
     * Disconnect device connection session.
     */
    public function disconnect(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        // Security Check
        if ($device->user_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        $success = $this->evolutionService->disconnect($device->session_name);

        if ($success) {
            $device->update([
                'status' => 'disconnected',
            ]);

            return redirect()->route('dashboard.devices.index')
                ->with('success', 'Perangkat WhatsApp berhasil diputus koneksinya.');
        }

        return redirect()->route('dashboard.devices.index')
            ->with('error', 'Gagal memutuskan koneksi perangkat dari server.');
    }

    /**
     * Reconnect an existing WhatsApp device.
     */
    public function reconnect(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        // Security Check
        if ($device->user_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        // 1. Subscription active validation
        if (!$user->hasActiveSubscription()) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'WhatsApp Devices',
                'icon' => 'message-square',
                'description' => 'Hubungkan perangkat WhatsApp Anda ke NexaBot untuk mulai mengirim dan menerima pesan.',
                'hasActiveSubscription' => false,
            ]);
        }

        // 2. Limit validation based on package tier
        $connectedCount = $user->devices()->where('status', 'connected')->count();
        if ($device->status !== 'connected' && $connectedCount >= $user->whatsappDeviceLimit()) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'WhatsApp Devices',
                'icon' => 'message-square',
                'description' => 'Batas perangkat tercapai untuk paket Anda. Upgrade paket untuk menambah perangkat.',
                'hasActiveSubscription' => true,
            ]);
        }

        try {
            // Re-create/ensure instance exists in Evolution API
            $this->evolutionService->createInstance($device->session_name);

            // Update status back to connecting
            $device->update([
                'status' => 'connecting',
            ]);

            return redirect()->route('dashboard.devices.connect', $device->id);
        } catch (Exception $e) {
            return redirect()->route('dashboard.devices.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Delete the instance and local DB device entry.
     */
    public function delete(Request $request, $id)
    {
        $user = $request->user();
        $device = WhatsappDevice::findOrFail($id);

        // Security Check
        if ($device->user_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        // Call Evolution delete instance
        $this->evolutionService->deleteInstance($device->session_name);

        // Delete from DB
        $device->delete();

        return redirect()->route('dashboard.devices.index')
            ->with('success', 'Perangkat WhatsApp berhasil dihapus.');
    }
}
