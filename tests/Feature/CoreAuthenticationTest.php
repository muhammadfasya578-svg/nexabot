<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Tests\TestCase;

class CoreAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.enforce_verification' => true]);
    }

    /**
     * Test guest is redirected to login.
     */
    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    /**
     * Test normal login successfully.
     */
    public function test_user_can_login_with_valid_credentials()
    {
        $password = 'Secret123!';
        $user = User::factory()->create([
            'email' => 'user@nexabot.com',
            'password' => Hash::make($password),
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'email' => 'user@nexabot.com',
            'password' => $password,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Verify Activity Log
        $this->assertTrue(
            ActivityLog::where('user_id', $user->id)
                ->where('action', 'like', '%Login%')
                ->exists()
        );
    }

    /**
     * Test normal login validation and failure.
     */
    public function test_user_cannot_login_with_invalid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'user@nexabot.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->post('/login', [
            'email' => 'user@nexabot.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Test login rate limiting.
     */
    public function test_login_rate_limiting()
    {
        $email = 'user@nexabot.com';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword',
            ]);
        }

        // 6th attempt should trigger rate limit warning
        $response = $this->post('/login', [
            'email' => $email,
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('error'));
    }

    /**
     * Test registration with password policy.
     */
    public function test_user_cannot_register_with_weak_password()
    {
        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'johndoe@nexabot.com',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('users', ['email' => 'johndoe@nexabot.com']);
    }

    public function test_user_can_register_with_strong_password()
    {
        Event::fake();

        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'johndoe@nexabot.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect('/dashboard');
        
        $this->assertDatabaseHas('users', [
            'email' => 'johndoe@nexabot.com',
            'name' => 'John Doe',
        ]);

        $user = User::where('email', 'johndoe@nexabot.com')->first();
        $this->assertAuthenticatedAs($user);

        // Verify personal workspace is created
        $this->assertDatabaseHas('workspaces', [
            'owner_id' => $user->id,
        ]);

        Event::assertDispatched(Registered::class);
    }

    /**
     * Test email verification middleware redirects unverified users.
     */
    public function test_unverified_user_cannot_access_dashboard()
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertRedirect('/email/verify');
    }

    /**
     * Test email verification notice.
     */
    public function test_email_verification_notice_page_loads()
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/email/verify');
        $response->assertStatus(200);
    }

    /**
     * Test email verification resend.
     */
    public function test_email_verification_resend()
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->post('/email/verification-notification');
        $response->assertSessionHas('success');
    }

    /**
     * Test profile updates (name, phone, email).
     */
    public function test_user_can_update_profile_info()
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@nexabot.com',
            'phone' => '12345',
            'email_verified_at' => now(),
            'onboarding_completed' => true,
        ]);

        $response = $this->actingAs($user)->post('/dashboard/profile/update', [
            'name' => 'New Name',
            'phone' => '081234567890',
            'email' => 'newemail@nexabot.com',
        ]);

        $response->assertRedirect();
        
        $user->refresh();
        $this->assertEquals('New Name', $user->name);
        $this->assertEquals('081234567890', $user->phone);
        $this->assertEquals('newemail@nexabot.com', $user->email);
        $this->assertNull($user->email_verified_at); // reset email verification on change
    }

    /**
     * Test password change in profile.
     */
    public function test_user_can_change_password_with_strong_new_password()
    {
        $password = 'OldSecret123!';
        $user = User::factory()->create([
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'onboarding_completed' => true,
        ]);

        $response = $this->actingAs($user)->post('/dashboard/profile/update', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'current_password' => $password,
            'password' => 'NewStrongPass99!',
            'password_confirmation' => 'NewStrongPass99!',
        ]);

        $response->assertRedirect();
        
        $user->refresh();
        $this->assertTrue(Hash::check('NewStrongPass99!', $user->password));
    }

    /**
     * Test session management and log out of other devices.
     */
    public function test_user_can_logout_other_devices()
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => true,
        ]);

        $this->startSession();
        $currentSessionId = session()->getId();

        // Create mock session records in DB
        DB::table('sessions')->insert([
            [
                'id' => $currentSessionId,
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0)',
                'payload' => 'payload1',
                'last_activity' => time(),
            ],
            [
                'id' => 'session_other',
                'user_id' => $user->id,
                'ip_address' => '192.168.1.1',
                'user_agent' => 'Mozilla/5.0 (iPhone)',
                'payload' => 'payload2',
                'last_activity' => time() - 3600,
            ]
        ]);

        $response = $this->actingAs($user)->post('/dashboard/profile/logout-others');

        $response->assertRedirect();
        
        // The other session should be deleted, and the user's current session should remain
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'session_other']);
    }

    /**
     * Test Google login automatically verifies email.
     */
    public function test_google_login_automatically_verifies_email()
    {
        $googleUser = $this->createMock(\Laravel\Socialite\Two\User::class);
        $googleUser->method('getId')->willReturn('google_123456');
        $googleUser->method('getEmail')->willReturn('googleuser@nexabot.click');
        $googleUser->method('getName')->willReturn('Google User');
        $googleUser->method('getAvatar')->willReturn('https://avatar.url');

        $provider = $this->createMock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->method('user')->willReturn($googleUser);

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($provider);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/dashboard');

        $user = User::where('email', 'googleuser@nexabot.click')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test Google login automatically verifies an existing unverified user.
     */
    public function test_google_login_verifies_existing_unverified_user()
    {
        $user = User::create([
            'name' => 'Existing Unverified User',
            'email' => 'unverified@nexabot.click',
            'password' => Hash::make('Secret123!'),
            'status' => 'active',
            'email_verified_at' => null,
        ]);

        $googleUser = $this->createMock(\Laravel\Socialite\Two\User::class);
        $googleUser->method('getId')->willReturn('google_789');
        $googleUser->method('getEmail')->willReturn('unverified@nexabot.click');
        $googleUser->method('getName')->willReturn('Existing Unverified User');
        $googleUser->method('getAvatar')->willReturn('https://avatar.url');

        $provider = $this->createMock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->method('user')->willReturn($googleUser);

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($provider);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/dashboard');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test weak password registration returns validation messages in Indonesian.
     */
    public function test_register_weak_password_returns_indonesian_validation_messages()
    {
        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'johndoe@nexabot.com',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertSessionHasErrors(['password']);

        $errors = session('errors')->get('password');
        $this->assertTrue(in_array('Password minimal harus 8 karakter.', $errors));
        $this->assertTrue(in_array('Password harus mengandung minimal satu huruf.', $errors));
        $this->assertTrue(in_array('Password harus mengandung minimal satu simbol atau karakter khusus.', $errors));
    }
}
