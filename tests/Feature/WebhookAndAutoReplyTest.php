<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\WhatsappDevice;
use App\Models\Conversation;
use App\Models\Contact;
use App\Models\Message;
use App\Models\AISetting;
use App\Models\UserAIConnection;
use App\Jobs\ProcessAIAutoReplyJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebhookAndAutoReplyTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Package $businessPackage;
    protected WhatsappDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        // Create package
        $this->businessPackage = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        // Create User
        $this->user = User::create([
            'name' => 'John Doe',
            'email' => 'john@nexabot.click',
            'google_id' => 'google_john_123',
            'status' => 'active',
        ]);

        // Activate Business Subscription
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->businessPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        // Create Device
        $this->device = WhatsappDevice::create([
            'user_id' => $this->user->id,
            'name' => 'My Test Phone',
            'phone' => '6281234567890',
            'session_name' => 'session_test_123',
            'status' => 'connected',
        ]);

        // Create AI settings
        AISetting::create([
            'user_id' => $this->user->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'is_enabled' => true,
        ]);
    }

    /**
     * Test webhook saves inbound message and dispatches ProcessAIAutoReplyJob.
     */
    public function test_webhook_receives_message_and_dispatches_auto_reply_job(): void
    {
        Queue::fake();

        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '628999999999',
            'senderName' => 'Customer User',
            'text' => 'Hello Bot!',
            'messageType' => 'text',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('ai_triggered', true);

        // Verify message is saved in DB
        $this->assertDatabaseHas('messages', [
            'direction' => 'inbound',
            'message_text' => 'Hello Bot!',
        ]);

        // Verify job was dispatched
        Queue::assertPushed(ProcessAIAutoReplyJob::class);
    }

    /**
     * Test InboxController::sendMessage sends message via EvolutionApiService.
     */
    public function test_inbox_send_message_calls_evolution_api(): void
    {
        // Create Contact & Conversation
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Customer User',
            'phone_number' => '628999999999',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('dashboard.inbox.send', $conversation), [
                'message' => 'Hello Customer!',
            ]);

        $response->assertRedirect();

        // Verify message was stored as outbound
        $message = Message::where('direction', 'outbound')
            ->where('message_text', 'Hello Customer!')
            ->first();

        $this->assertNotNull($message);
        $this->assertEquals('sent', $message->status);
        $this->assertStringStartsWith('mock_wa_msg_', $message->wa_message_id);
    }

    /**
     * Test ProcessAIAutoReplyJob generates response and sends it.
     */
    public function test_process_ai_auto_reply_job_generates_and_sends_reply(): void
    {
        // Mock AIResponseService response
        $this->mock(\App\Services\AI\AIResponseService::class, function ($mock) {
            $mock->shouldReceive('generateResponse')
                ->once()
                ->andReturn([
                    'status' => 'success',
                    'response' => 'Halo! Saya NexaBot AI. Ada yang bisa saya bantu?',
                    'total_tokens' => 15,
                ]);
        });

        // Create Contact & Conversation
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Customer User',
            'phone_number' => '628999999999',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        // Create inbound message
        $inboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_text' => 'Halo bot',
            'status' => 'delivered',
        ]);

        // Execute the job synchronously
        $job = new ProcessAIAutoReplyJob($inboundMessage);
        $job->handle();

        // Verify that the reply is saved in DB as outbound message
        $this->assertDatabaseHas('messages', [
            'direction' => 'outbound',
            'message_text' => 'Halo! Saya NexaBot AI. Ada yang bisa saya bantu?',
            'status' => 'sent',
        ]);
    }
}
