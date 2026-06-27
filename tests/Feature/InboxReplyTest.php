<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\WhatsappDevice;
use App\Services\EvolutionApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class InboxReplyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Prevent real external HTTP calls
        Http::preventStrayRequests();
    }

    public function test_message_relationship_to_quoted_message()
    {
        $user = User::factory()->create();
        
        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'test-session',
            'phone_number' => '628123456780',
            'status' => 'connected'
        ]);

        $contact = Contact::create([
            'user_id' => $user->id,
            'phone_number' => '628123456789',
            'name' => 'John Doe'
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'device_id' => $device->id
        ]);

        $original = Message::create([
            'user_id' => $user->id,
            'whatsapp_device_id' => $device->id,
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_text' => 'Original customer query',
            'wa_message_id' => 'wa_msg_123'
        ]);

        $reply = Message::create([
            'user_id' => $user->id,
            'whatsapp_device_id' => $device->id,
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'My reply',
            'reply_to_message_id' => $original->id
        ]);

        $this->assertNotNull($reply->replyTo);
        $this->assertEquals($original->id, $reply->replyTo->id);
        $this->assertEquals('Original customer query', $reply->replyTo->message_text);
    }

    public function test_send_message_with_reply_to_parameter()
    {
        // Create Package
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        // Create User
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@nexabot.click',
            'google_id' => 'google_john_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Create active subscription
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);
        
        // Mock EvolutionApiService
        $mockService = Mockery::mock(EvolutionApiService::class);
        $mockService->shouldReceive('syncDeviceStatus')->andReturn(['connected' => true]);
        $mockService->shouldReceive('sendMessage')
            ->once()
            ->with(
                'test-session',
                '628123456789',
                'Hello this is a reply',
                [
                    'id' => 'wa_msg_original_111',
                    'fromMe' => false,
                    'text' => 'Original customer query'
                ]
            )
            ->andReturn([
                'success' => true,
                'waMessageId' => 'wa_msg_reply_222'
            ]);

        $this->app->instance(EvolutionApiService::class, $mockService);

        // Setup models
        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'test-session',
            'phone_number' => '628123456780',
            'status' => 'connected'
        ]);

        $contact = Contact::create([
            'user_id' => $user->id,
            'phone_number' => '628123456789',
            'name' => 'John Doe'
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'device_id' => $device->id
        ]);

        $original = Message::create([
            'user_id' => $user->id,
            'whatsapp_device_id' => $device->id,
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_text' => 'Original customer query',
            'wa_message_id' => 'wa_msg_original_111'
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('dashboard.inbox.send', $conversation), [
                'message' => 'Hello this is a reply',
                'reply_to_message_id' => $original->id
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify message saved in database is linked to original message
        $replyMessage = Message::where('direction', 'outbound')
            ->where('message_text', 'Hello this is a reply')
            ->first();

        $this->assertNotNull($replyMessage);
        $this->assertEquals($original->id, $replyMessage->reply_to_message_id);
    }
}
