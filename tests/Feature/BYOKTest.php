<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\AISetting;
use App\Models\UserAIConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BYOKTest extends TestCase
{
    use RefreshDatabase;

    protected User $subscriber;
    protected User $nonSubscriber;
    protected Package $basicPackage;
    protected Package $proPackage;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Packages
        $this->basicPackage = Package::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'description' => 'Basic package',
            'price' => 100000,
            'features' => json_encode(['whatsapp_limit' => 1]),
        ]);

        $this->proPackage = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Pro package',
            'price' => 250000,
            'features' => json_encode(['whatsapp_limit' => 3]),
        ]);

        // Create Users
        $this->subscriber = User::create([
            'name' => 'Subscriber User',
            'email' => 'subscriber@nexabot.click',
            'google_id' => 'google_sub_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $this->nonSubscriber = User::create([
            'name' => 'Non-Subscriber User',
            'email' => 'nonsubscriber@nexabot.click',
            'google_id' => 'google_nonsub_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Activate Subscription for Subscriber
        Subscription::create([
            'user_id' => $this->subscriber->id,
            'package_id' => $this->basicPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);
    }

    /**
     * Test guest cannot access AI Settings.
     */
    public function test_guest_cannot_access_ai_settings(): void
    {
        $response = $this->get(route('dashboard.ai-settings'));
        $response->assertRedirect('/login');
    }

    /**
     * Test unsubscribed user cannot access AI Settings.
     */
    public function test_unsubscribed_cannot_access_ai_settings(): void
    {
        $response = $this->actingAs($this->nonSubscriber)
            ->get(route('dashboard.ai-settings'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.subscription_expired');
    }

    /**
     * Test subscribed user can load the AI settings page.
     */
    public function test_subscriber_can_access_ai_settings(): void
    {
        $response = $this->actingAs($this->subscriber)
            ->get(route('dashboard.ai-settings'));

        $response->assertStatus(200);
        $response->assertViewHas('modelCatalog');
    }

    /**
     * Test key validation.
     */
    public function test_validate_api_key_endpoint(): void
    {
        $response = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.ai-settings.validate'), [
                'provider' => 'openai',
                'api_key' => 'invalid-key-for-sure',
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['status', 'message']);
        $this->assertEquals('invalid_key', $response->json('status'));
    }

    /**
     * Test save connection package limits.
     */
    public function test_save_connection_basic_package_limits(): void
    {
        $user = $this->subscriber;

        // Save first connection
        $response1 = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.connection'), [
                'provider' => 'google',
                'api_key' => 'google-test-api-key',
            ]);

        $response1->assertStatus(200);
        $response1->assertJsonPath('status', 'success');

        // Try to save second connection (Limit is 1 for Basic)
        $response2 = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.connection'), [
                'provider' => 'openai',
                'api_key' => 'openai-test-api-key',
            ]);

        $response2->assertStatus(403);
        $response2->assertJsonPath('status', 'error');
        $this->assertStringContainsString('maksimal 1 AI Provider', $response2->json('message'));
    }

    /**
     * Test select model.
     */
    public function test_select_model_endpoint(): void
    {
        $user = $this->subscriber;

        // Create connection
        $connection = UserAIConnection::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'api_key_encrypted' => encrypt('test-key'),
            'status' => 'connected',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.select-model'), [
                'provider' => 'google',
                'model' => 'gemini-1.5-flash',
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
        $this->assertEquals('gemini-1.5-flash', $connection->fresh()->selected_model);
    }

    /**
     * Test save assistant configuration.
     */
    public function test_update_config_endpoint(): void
    {
        $user = $this->subscriber;

        $response = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.config'), [
                'bot_name' => 'NexaBot V2',
                'language' => 'indonesian',
                'system_prompt' => 'Custom prompt message',
                'temperature' => 0.5,
                'max_tokens' => 200,
                'auto_reply_delay' => 5,
                'is_enabled' => true,
                'fallback_message' => 'Maaf, silakan hubungi admin.',
                'knowledge_source' => 'use_knowledge',
                'priority_mode' => 'balanced',
                'context_limit' => 50,
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');

        $setting = AISetting::where('user_id', $user->id)->first();
        $this->assertNotNull($setting);
        $this->assertEquals('NexaBot V2', $setting->bot_name);
        $this->assertEquals(0.5, $setting->temperature);
        $this->assertEquals(200, $setting->max_tokens);
        $this->assertEquals(5, $setting->auto_reply_delay);
        $this->assertTrue($setting->is_enabled);
    }
    /**
     * Test fetch models endpoint.
     */
    public function test_fetch_models_endpoint(): void
    {
        $user = $this->subscriber;

        // Create connection
        $connection = UserAIConnection::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'api_key_encrypted' => encrypt('test-key'),
            'status' => 'connected',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.fetch-models'), [
                'provider' => 'google',
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
        $response->assertJsonStructure(['status', 'models']);
    }

    /**
     * Test validation requires API key for cloud providers but not for Ollama.
     */
    public function test_api_key_validation_rules_by_provider(): void
    {
        $user = $this->subscriber;

        // 1. Cloud provider (e.g. OpenAI) - Should fail without API Key on validation
        $responseCloudValidate = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.validate'), [
                'provider' => 'openai',
            ]);
        $responseCloudValidate->assertStatus(422);

        // 2. Ollama provider - Should pass validation with custom URL even without API Key (we mock it or it fails connection instead of 422)
        $responseOllamaValidate = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.validate'), [
                'provider' => 'ollama',
                'custom_url' => 'http://localhost:11434',
            ]);
        // Since localhost:11434 is not running, it will throw connection error (network_error) which is status 200/400 but not 422 validation error
        $this->assertNotEquals(422, $responseOllamaValidate->status());

        // 3. Save new Cloud connection without API Key - Should fail
        $responseCloudSave = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.connection'), [
                'provider' => 'openai',
            ]);
        $responseCloudSave->assertStatus(422);

        // 4. Save Ollama connection without API Key - Should pass
        $responseOllamaSave = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.connection'), [
                'provider' => 'ollama',
                'custom_url' => 'http://localhost:11434',
            ]);
        $responseOllamaSave->assertStatus(200);
        $responseOllamaSave->assertJsonPath('status', 'success');
    }

    /**
     * Test local server validation endpoint.
     */
    public function test_validate_local_server_endpoint(): void
    {
        $user = $this->subscriber;

        // Validation should NOT fail if url is missing, because it defaults to the background IP
        $responseFail = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.validate'), []);
        $responseFail->assertStatus(200);
        $this->assertContains($responseFail->json('status'), ['offline', 'connected']);

        // Validation should fail if url is invalid format
        $responseInvalidFormat = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.validate'), [
                'local_server_url' => 'not-a-url',
            ]);
        $responseInvalidFormat->assertStatus(422);

        // Validation with a valid URL format but offline server should return offline status
        $responseOffline = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.validate'), [
                'local_server_url' => 'http://offline-server-url:11434',
            ]);
        $responseOffline->assertStatus(200);
        $responseOffline->assertJsonPath('status', 'offline');
    }

    /**
     * Test save local server endpoint.
     */
    public function test_save_local_server_endpoint(): void
    {
        $user = $this->subscriber;

        // Validation should fail if engine is missing
        $responseFail = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), []);
        $responseFail->assertStatus(422);

        // Save valid Local Server Settings (should default to http://100.100.10.10:11434 if URL is missing or empty)
        $responseSuccess = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'nexabot_ai_server',
                'local_server_url' => '',
                'local_server_model' => 'llama3:latest',
            ]);

        $responseSuccess->assertStatus(200);
        $responseSuccess->assertJsonPath('status', 'success');

        // Check DB updates
        $setting = AISetting::where('user_id', $user->id)->first();
        $this->assertEquals('nexabot_ai_server', $setting->ai_engine);
        $this->assertEquals('http://100.100.10.10:11434', $setting->local_server_url);
        $this->assertEquals('llama3:latest', $setting->local_server_model);

        // Check activeConnection virtual model accessor
        $activeConnection = $setting->activeConnection;
        $this->assertNotNull($activeConnection);
        $this->assertEquals('openai_compatible', $activeConnection->provider);
        $this->assertEquals('llama3:latest', $activeConnection->selected_model);
        $this->assertEquals('http://100.100.10.10:11434/v1', $activeConnection->custom_url);
    }

    /**
     * Test nexabot_ai_server trial access and expiration conditions.
     */
    public function test_nexabot_ai_server_trial_access_rules(): void
    {
        $user = $this->subscriber;

        // 1. If basic subscription is active and within 30 days (started_at is now() -SetUp sets it to now())
        $this->assertTrue($user->canAccessAIServer());

        $responseSuccess = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'nexabot_ai_server',
                'local_server_url' => '',
                'local_server_model' => 'llama3:latest',
            ]);
        $responseSuccess->assertStatus(200);

        // 2. If basic subscription is active but trial is expired (started_at = 31 days ago)
        $sub = $user->activeSubscription();
        $sub->update([
            'started_at' => now()->subDays(31),
            'created_at' => now()->subDays(31),
        ]);

        // Refresh user and sub
        $user = $user->fresh();
        $this->assertFalse($user->canAccessAIServer());

        $responseFail = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'nexabot_ai_server',
                'local_server_url' => '',
                'local_server_model' => 'llama3:latest',
            ]);
        $responseFail->assertStatus(403);
        $this->assertStringContainsString('masa trial NexaBot AI Server Anda telah berakhir', $responseFail->json('message'));

        // 3. Upgrade package to pro-ai (which includes AI)
        $aiPackage = Package::create([
            'name' => 'Pro AI',
            'slug' => 'pro-ai',
            'description' => 'Pro AI package',
            'price' => 350000,
            'features' => json_encode(['whatsapp_limit' => 3]),
        ]);

        $sub->update([
            'package_id' => $aiPackage->id,
            'started_at' => now()->subDays(31), // Even if started 31 days ago, AI-included packages always have access!
        ]);

        $user = $user->fresh();
        $this->assertTrue($user->canAccessAIServer());

        $responseSuccessUpgrade = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'nexabot_ai_server',
                'local_server_url' => '',
                'local_server_model' => 'llama3:latest',
            ]);
        $responseSuccessUpgrade->assertStatus(200);
    }
}
