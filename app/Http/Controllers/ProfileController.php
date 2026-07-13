<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProfileController extends Controller
{
    /**
     * Show the user profile and active sessions.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Get active sessions for the user
        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderBy('last_activity', 'desc')
            ->get()
            ->map(function ($session) {
                // Parse user agent to get basic browser/platform names
                $userAgent = $session->user_agent ?? 'Unknown';
                $browser = 'Unknown Browser';
                $platform = 'Unknown OS';

                // Simple regex detection for presentation
                if (preg_match('/MSIE/i', $userAgent) && !preg_match('/Opera/i', $userAgent)) {
                    $browser = 'Internet Explorer';
                } elseif (preg_match('/Firefox/i', $userAgent)) {
                    $browser = 'Firefox';
                } elseif (preg_match('/Chrome/i', $userAgent)) {
                    $browser = 'Google Chrome';
                } elseif (preg_match('/Safari/i', $userAgent)) {
                    $browser = 'Safari';
                } elseif (preg_match('/Opera/i', $userAgent)) {
                    $browser = 'Opera';
                } elseif (preg_match('/Netscape/i', $userAgent)) {
                    $browser = 'Netscape';
                }

                if (preg_match('/linux/i', $userAgent)) {
                    $platform = 'Linux';
                } elseif (preg_match('/macintosh|mac os x/i', $userAgent)) {
                    $platform = 'macOS';
                } elseif (preg_match('/windows|win32/i', $userAgent)) {
                    $platform = 'Windows';
                } elseif (preg_match('/iphone|ipad/i', $userAgent)) {
                    $platform = 'iOS Device';
                } elseif (preg_match('/android/i', $userAgent)) {
                    $platform = 'Android Device';
                }

                return (object) [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address,
                    'browser' => $browser,
                    'platform' => $platform,
                    'user_agent' => $userAgent,
                    'last_active' => Carbon::createFromTimestamp($session->last_activity),
                    'is_current' => $session->id === session()->getId(),
                ];
            });

        return view('dashboard.profile', compact('user', 'sessions'));
    }

    /**
     * Update the user profile details and password.
     */
    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $originalData = $user->only(['name', 'email', 'phone', 'avatar']);
        $emailChanged = false;

        // Verify password if user wants to change it
        if ($request->filled('password')) {
            if (!$user->password || !Hash::check($request->current_password, $user->password)) {
                return redirect()->back()->withErrors(['current_password' => 'Password saat ini yang Anda masukkan salah.']);
            }
            $user->password = Hash::make($request->password);
            ActivityLogger::log('Mengubah password', $user);
        }

        $user->name = $request->name;
        $user->phone = $request->phone;

        // If email changes, reset verification status
        if ($request->email !== $user->email) {
            $user->email = $request->email;
            $user->email_verified_at = null;
            $emailChanged = true;
        }

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $filename = basename($path);
            $user->avatar = $filename;
        }

        $user->save();

        // Log the change details
        $changes = array_diff_assoc($user->only(['name', 'email', 'phone', 'avatar']), $originalData);
        ActivityLogger::log('Memperbarui profil', $user, $changes);

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
            ActivityLogger::log('Mengirim email verifikasi baru karena perubahan email', $user);
            return redirect()->route('verification.notice')->with('success', 'Profil berhasil disimpan. Silakan verifikasi email baru Anda.');
        }

        return redirect()->back()->with('success', 'Profil Anda berhasil diperbarui!');
    }

    /**
     * Logout other active sessions/devices.
     */
    public function logoutOtherDevices(Request $request)
    {
        DB::table('sessions')
            ->where('user_id', Auth::id())
            ->where('id', '!=', session()->getId())
            ->delete();

        ActivityLogger::log('Logout dari semua perangkat lain', Auth::user());

        return redirect()->back()->with('success', 'Berhasil logout dari semua perangkat lain.');
    }
}
