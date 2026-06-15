<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Show the login page.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->intended('/dashboard');
        }
        return view('auth.login');
    }

    /**
     * Redirect to Google OAuth provider.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the Google OAuth callback.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            \Log::error('Google Login Error: ' . $e->getMessage(), [
                'exception' => $e,
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return redirect()->route('login')->with('error', 'Gagal masuk menggunakan akun Google. Silakan coba lagi.');
        }

        // Search for user by email
        $user = User::where('email', $googleUser->getEmail())->first();

        if (!$user) {
            // Create a new user if it does not exist
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'status' => 'active',
                'password' => null, // Password is null since they login with Google
            ]);
        } else {
            // Update Google-related fields if they are different or missing
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
        }

        // Check if user status is suspended
        if ($user->status === 'suspended') {
            return redirect()->route('login')->with('error', 'Akun Anda ditangguhkan. Silakan hubungi admin.');
        }

        // Log the user in
        Auth::login($user, true);

        return redirect()->intended('/dashboard');
    }

    /**
     * Staging bypass login method for automated testing.
     */
    public function localBypass()
    {
        if (env('APP_DEBUG') === true || app()->environment('local', 'staging')) {
            $user = User::firstOrCreate(
                ['email' => 'testuser@nexabot.click'],
                [
                    'name' => 'Muhammad Fasya (Staging Test)',
                    'google_id' => '1234567890',
                    'avatar' => 'https://avatars.githubusercontent.com/u/10101010?v=4',
                    'status' => 'active'
                ]
            );
            Auth::login($user, true);
            return redirect()->route('dashboard.subscription');
        }
        abort(404);
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
