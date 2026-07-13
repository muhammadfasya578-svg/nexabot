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
use App\Services\AI\AIResponseService;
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

    public function test_inbox_device_filtering()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'john@nexabot.click',
            'google_id' => 'google_john_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);
        
        $device1 = WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-1',
            'phone_number' => '628123456781',
            'status' => 'connected'
        ]);

        $device2 = WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-2',
            'phone_number' => '628123456782',
            'status' => 'connected'
        ]);

        $contact1 = Contact::create([
            'user_id' => $user->id,
            'phone_number' => '628123456789',
            'name' => 'Alice Smith'
        ]);

        $contact2 = Contact::create([
            'user_id' => $user->id,
            'phone_number' => '628123456790',
            'name' => 'Bob Jones'
        ]);

        $conversation1 = Conversation::create([
            'user_id' => $user->id,
            'contact_id' => $contact1->id,
            'device_id' => $device1->id,
            'last_message_at' => now()
        ]);

        $conversation2 = Conversation::create([
            'user_id' => $user->id,
            'contact_id' => $contact2->id,
            'device_id' => $device2->id,
            'last_message_at' => now()
        ]);

        // 1. Fetch conversations filtering by device1
        $response1 = $this->actingAs($user)
            ->get(route('dashboard.inbox', ['device' => $device1->id]));

        $response1->assertStatus(200);
        $response1->assertSee($contact1->name);
        $response1->assertDontSee($contact2->name);

        // 2. Fetch conversations filtering by device2
        $response2 = $this->actingAs($user)
            ->get(route('dashboard.inbox', ['device' => $device2->id]));

        $response2->assertStatus(200);
        $response2->assertSee($contact2->name);
        $response2->assertDontSee($contact1->name);

        // 3. Poll conversations filtering by device1
        $pollResponse = $this->actingAs($user)
            ->getJson(route('dashboard.inbox.poll', ['device' => $device1->id]));

        $pollResponse->assertStatus(200);
        $pollResponse->assertJsonFragment(['contact_name' => $contact1->name]);
        $pollResponse->assertJsonMissing(['contact_name' => $contact2->name]);
    }

    public function test_suggest_replies_endpoint_returns_suggestions()
    {
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $user = User::create([
            'name' => 'CS Agent',
            'email' => 'cs@nexabot.click',
            'google_id' => 'cs-google-123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'test-session',
            'phone_number' => '628123456780',
            'status' => 'connected'
        ]);

        $contact = Contact::create([
            'user_id' => $user->id,
            'phone_number' => '628123456789',
            'name' => 'Customer'
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'device_id' => $device->id
        ]);

        // Mock AIResponseService
        $mockService = Mockery::mock(AIResponseService::class);
        $mockService->shouldReceive('generateSuggestions')
            ->once()
            ->with(Mockery::on(fn($u) => $u->id === $user->id), Mockery::on(fn($c) => $c->id === $conversation->id))
            ->andReturn(['Option 1', 'Option 2', 'Option 3']);

        $this->app->instance(AIResponseService::class, $mockService);

        $response = $this->actingAs($user)
            ->getJson(route('dashboard.inbox.suggest-replies', $conversation));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'suggestions' => ['Option 1', 'Option 2', 'Option 3']
        ]);
    }
}
