<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\WhatsappDevice;
use App\Models\Conversation;
use App\Models\Contact;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\AISetting;
use App\Models\UserAIConnection;
use App\Jobs\ProcessAIAutoReplyJob;
use App\Services\EvolutionApiService;
use App\Services\MessageService;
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
            'onboarding_completed' => true,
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
            'phone_number' => '6281234567890',
            'session_name' => 'session_test_123',
            'status' => 'connected',
        ]);
        cache()->put("mock_conn_state_session_test_123", 2, 120);

        // Dynamically add schema fields if running in sqlite memory
        if (!\Illuminate\Support\Facades\Schema::hasColumn('ai_settings', 'ai_engine')) {
            \Illuminate\Support\Facades\Schema::table('ai_settings', function ($table) {
                $table->string('ai_engine')->default('byok')->nullable();
                $table->string('local_server_url')->default(config('ai.local_server.default_url'))->nullable();
                $table->string('local_server_model')->nullable();
            });
        }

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

    public function test_process_ai_auto_reply_uses_lid_recipient_when_contact_has_private_id_only(): void
    {
        $this->mock(\App\Services\AI\AIResponseService::class, function ($mock) {
            $mock->shouldReceive('generateResponse')
                ->once()
                ->andReturn([
                    'status' => 'success',
                    'response' => 'Halo Kak, ada yang bisa kami bantu?',
                ]);
        });

        $this->mock(EvolutionApiService::class, function ($mock) {
            $mock->shouldReceive('sendPresenceUpdate')
                ->times(3)
                ->with('session_test_123', '63261043122385@lid', \Mockery::type('string'))
                ->andReturn(['success' => true]);

            $mock->shouldReceive('sendMessage')
                ->once()
                ->with('session_test_123', '63261043122385@lid', 'Halo Kak, ada yang bisa kami bantu?')
                ->andReturn([
                    'success' => true,
                    'waMessageId' => 'mock_wa_msg_lid',
                ]);
        });

        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Private Customer',
            'phone_number' => '63261043122385',
            'whatsapp_lid' => '63261043122385',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        $inboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_text' => 'P',
            'status' => 'delivered',
        ]);

        (new ProcessAIAutoReplyJob($inboundMessage))->handle();

        $this->assertDatabaseHas('messages', [
            'direction' => 'outbound',
            'message_text' => 'Halo Kak, ada yang bisa kami bantu?',
            'status' => 'sent',
        ]);
    }

    public function test_image_attachment_with_text_type_is_sent_to_ai_as_placeholder(): void
    {
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Image Attachment',
            'phone_number' => '628777777777',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        $this->mock(\App\Services\AI\AIResponseService::class, function ($mock) {
            $mock->shouldReceive('generateResponse')
                ->once()
                ->withArgs(function ($user, $conversation, $messageText, $imageUrl) {
                    return $messageText === '[Customer mengirim gambar] Halo' && $imageUrl === 'https://example.com/image-attachment.jpg';
                })
                ->andReturn([
                    'status' => 'success',
                    'response' => 'Balasan AI dari placeholder gambar',
                ]);
        });

        $this->mock(EvolutionApiService::class, function ($mock) {
            $mock->shouldReceive('sendReadReceipt')->atLeast(1);
            $mock->shouldReceive('sendPresenceUpdate')->atLeast(2);
            $mock->shouldReceive('sendMessage')->once()->andReturn([
                'success' => true,
                'waMessageId' => 'mock_wa_msg_image_attachment',
            ]);
        });

        $outboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'Balasan AI dari placeholder gambar',
            'message_type' => 'text',
            'status' => 'sent',
        ]);

        $this->mock(MessageService::class, function ($mock) use ($outboundMessage) {
            $mock->shouldReceive('sendMessage')->once()->andReturn($outboundMessage);
            $mock->shouldReceive('markAsSent')->once();
        });

        $inboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_type' => 'text',
            'message_text' => 'Halo',
            'file_url' => 'https://example.com/image-attachment.jpg',
            'file_mime' => 'image/jpeg',
            'wa_message_id' => 'msg_image_attachment_123',
            'status' => 'delivered',
        ]);

        MessageAttachment::create([
            'message_id' => $inboundMessage->id,
            'attachment_type' => 'image',
            'file_name' => 'image-attachment.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1234,
            'file_url' => 'https://example.com/image-attachment.jpg',
            'thumbnail_url' => null,
            'metadata' => [],
        ]);

        $job = new ProcessAIAutoReplyJob($inboundMessage);
        $job->handle();

        $this->assertDatabaseHas('messages', [
            'direction' => 'outbound',
            'message_text' => 'Balasan AI dari placeholder gambar',
            'status' => 'sent',
        ]);
    }

    public function test_webhook_dispatches_ai_job_for_image_messages(): void
    {
        Queue::fake();

        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '628999999998',
            'senderName' => 'Customer Image Only',
            'text' => 'upload image',
            'messageType' => 'image',
            'attachments' => [
                [
                    'attachment_type' => 'image',
                    'file_url' => 'https://example.com/image.jpg',
                    'mime_type' => 'image/jpeg',
                    'file_name' => 'image.jpg',
                ]
            ],
        ]);

        $response->assertStatus(200);
        Queue::assertPushed(ProcessAIAutoReplyJob::class);
    }

    public function test_image_message_is_sent_to_ai_as_placeholder_text(): void
    {
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Image',
            'phone_number' => '628888888888',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        $this->mock(\App\Services\AI\AIResponseService::class, function ($mock) {
            $mock->shouldReceive('generateResponse')
                ->once()
                ->withArgs(function ($user, $conversation, $messageText, $imageUrl) {
                    return $messageText === '[Customer mengirim gambar] gambar' && $imageUrl === 'https://example.com/image.jpg';
                })
                ->andReturn([
                    'status' => 'success',
                    'response' => 'AI placeholder reply',
                ]);
        });

        $this->mock(EvolutionApiService::class, function ($mock) {
            $mock->shouldReceive('sendReadReceipt')->atLeast(1);
            $mock->shouldReceive('sendPresenceUpdate')->atLeast(2);
            $mock->shouldReceive('sendMessage')->once()->andReturn([
                'success' => true,
                'waMessageId' => 'mock_wa_msg_image',
            ]);
        });

        $outboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'AI placeholder reply',
            'message_type' => 'text',
            'status' => 'sent',
        ]);

        $this->mock(MessageService::class, function ($mock) use ($outboundMessage) {
            $mock->shouldReceive('sendMessage')->once()->andReturn($outboundMessage);
            $mock->shouldReceive('markAsSent')->once();
        });

        $inboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_type' => 'image',
            'message_text' => 'gambar',
            'file_url' => 'https://example.com/image.jpg',
            'wa_message_id' => 'msg_image_123',
            'status' => 'delivered',
        ]);

        $job = new ProcessAIAutoReplyJob($inboundMessage);
        $job->handle();

        $this->assertDatabaseHas('messages', [
            'direction' => 'outbound',
            'message_text' => 'AI placeholder reply',
            'status' => 'sent',
        ]);
    }

    public function test_document_message_is_sent_to_ai_as_placeholder_text(): void
    {
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Document',
            'phone_number' => '628888888889',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        $this->mock(\App\Services\AI\AIResponseService::class, function ($mock) {
            $mock->shouldReceive('generateResponse')
                ->once()
                ->withArgs(function ($user, $conversation, $messageText, $imageUrl) {
                    return $messageText === '[Customer mengirim dokumen]' && $imageUrl === null;
                })
                ->andReturn([
                    'status' => 'success',
                    'response' => 'AI document reply',
                ]);
        });

        $this->mock(EvolutionApiService::class, function ($mock) {
            $mock->shouldReceive('sendReadReceipt')->atLeast(1);
            $mock->shouldReceive('sendPresenceUpdate')->atLeast(2);
            $mock->shouldReceive('sendMessage')->once()->andReturn([
                'success' => true,
                'waMessageId' => 'mock_wa_msg_doc',
            ]);
        });

        $outboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'AI document reply',
            'message_type' => 'text',
            'status' => 'sent',
        ]);

        $this->mock(MessageService::class, function ($mock) use ($outboundMessage) {
            $mock->shouldReceive('sendMessage')->once()->andReturn($outboundMessage);
            $mock->shouldReceive('markAsSent')->once();
        });

        $inboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_type' => 'document',
            'message_text' => '[Customer mengirim dokumen]',
            'file_url' => 'https://example.com/document.pdf',
            'wa_message_id' => 'msg_doc_123',
            'status' => 'delivered',
        ]);

        $job = new ProcessAIAutoReplyJob($inboundMessage);
        $job->handle();

        $this->assertDatabaseHas('messages', [
            'direction' => 'outbound',
            'message_text' => 'AI document reply',
            'status' => 'sent',
        ]);
    }

    public function test_webhook_saves_outbound_human_messages_with_from_me_true(): void
    {
        Queue::fake();

        $payloads = [
            ['fromMe' => true],
            ['isFromMe' => true],
            ['from_me' => true],
            ['is_from_me' => true],
            ['key' => ['fromMe' => true]],
            ['data' => ['key' => ['fromMe' => true]]],
            ['data' => ['message' => ['key' => ['fromMe' => true]]]],
            ['message' => ['key' => ['fromMe' => true]]],
            ['data' => ['fromMe' => true]],
            ['data' => ['message' => ['fromMe' => true]]],
        ];

        foreach ($payloads as $fromMePayload) {
            $requestData = array_merge([
                'sessionId' => 'session_test_123',
                'senderPhone' => '6281234567890@s.whatsapp.net',
                'remoteJid' => '628999999999@s.whatsapp.net',
                'senderName' => 'Internal CS',
                'text' => 'Hello from human CS!',
                'messageType' => 'text',
                'messageId' => 'from_me_' . md5(json_encode($fromMePayload)),
            ], $fromMePayload);

            $response = $this->postJson(route('api.whatsapp.webhook'), $requestData);

            $response->assertStatus(200);
            $response->assertJsonPath('success', true);
            $response->assertJsonPath('saved', true);
            $response->assertJsonPath('direction', 'outbound');
        }

        $this->assertDatabaseCount('messages', count($payloads));
        $this->assertDatabaseHas('messages', [
            'direction' => 'outbound',
            'message_text' => 'Hello from human CS!',
        ]);
        $this->assertDatabaseHas('contacts', [
            'phone_number' => '628999999999',
        ]);
        Queue::assertNotPushed(ProcessAIAutoReplyJob::class);
    }

    public function test_webhook_saves_nested_outbound_human_message_without_sender_phone(): void
    {
        Queue::fake();

        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'instance' => 'session_test_123',
            'data' => [
                'key' => [
                    'remoteJid' => '6289605309300@s.whatsapp.net',
                    'fromMe' => true,
                    'id' => 'nested_from_me_123',
                ],
                'message' => [
                    'conversation' => 'Siap kak, kami proses ya.',
                ],
                'messageType' => 'conversation',
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('saved', true);
        $response->assertJsonPath('direction', 'outbound');

        $this->assertDatabaseHas('contacts', [
            'phone_number' => '6289605309300',
        ]);
        $this->assertDatabaseHas('messages', [
            'wa_message_id' => 'nested_from_me_123',
            'direction' => 'outbound',
            'message_text' => 'Siap kak, kami proses ya.',
            'status' => 'sent',
        ]);
        Queue::assertNotPushed(ProcessAIAutoReplyJob::class);
    }

    public function test_webhook_skips_ai_reply_when_active_broadcast_is_running(): void
    {
        Queue::fake();

        // Create an active broadcast
        \App\Models\Broadcast::create([
            'user_id' => $this->user->id,
            'campaign_name' => 'Running Broadcast Campaign',
            'message_content' => 'Hello this is broadcast message',
            'status' => 'sending', // active status
            'device_id' => $this->device->id,
        ]);

        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '628999999999',
            'senderName' => 'Customer User',
            'text' => 'Hello Bot!',
            'messageType' => 'text',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify that ProcessAIAutoReplyJob was NOT dispatched
        Queue::assertNotPushed(ProcessAIAutoReplyJob::class);
    }

    public function test_webhook_skips_ai_reply_when_workflow_matches(): void
    {
        Queue::fake();

        // Create automation
        $automation = \App\Models\Automation::create([
            'user_id' => $this->user->id,
            'name' => 'Keyword Automation Test',
            'status' => 'active',
        ]);

        // Create trigger
        \App\Models\AutomationTrigger::create([
            'automation_id' => $automation->id,
            'node_id' => 'node_trigger',
            'trigger_type' => 'message_received',
            'configuration' => [],
        ]);

        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '628999999999',
            'senderName' => 'Customer User',
            'text' => 'Hello Bot!',
            'messageType' => 'text',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify that ProcessAIAutoReplyJob was NOT dispatched
        Queue::assertNotPushed(ProcessAIAutoReplyJob::class);
    }

    public function test_webhook_skips_ai_reply_when_workflow_matches_even_if_local_ai_selected(): void
    {
        Queue::fake();

        // Configure AI setting to use local server
        $aiSetting = AISetting::where('user_id', $this->user->id)->first();
        $aiSetting->update([
            'ai_engine' => 'nexabot_ai_server',
            'local_server_url' => config('ai.local_server.default_url'),
            'local_server_model' => 'qwen2.5:0.5b',
        ]);

        // Create automation
        $automation = \App\Models\Automation::create([
            'user_id' => $this->user->id,
            'name' => 'Keyword Automation Test',
            'status' => 'active',
        ]);

        // Create trigger
        \App\Models\AutomationTrigger::create([
            'automation_id' => $automation->id,
            'node_id' => 'node_trigger',
            'trigger_type' => 'message_received',
            'configuration' => [],
        ]);

        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '628999999999',
            'senderName' => 'Customer User',
            'text' => 'Hello Bot!',
            'messageType' => 'text',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify that ProcessAIAutoReplyJob was NOT dispatched
        Queue::assertNotPushed(ProcessAIAutoReplyJob::class);
    }


    public function test_webhook_handles_whatsapp_lid_correctly(): void
    {
        Queue::fake();

        // 1. Send webhook with a WhatsApp LID
        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '63261043122385@lid',
            'whatsappLid' => '63261043122385',
            'senderName' => 'LID Customer',
            'text' => 'Hello from LID!',
            'messageType' => 'text',
        ]);

        $response->assertStatus(200);

        // Verify contact is created with LID stored in whatsapp_lid and clean ID in phone_number
        $contact = Contact::where('user_id', $this->user->id)
            ->where('whatsapp_lid', '63261043122385')
            ->first();

        $this->assertNotNull($contact);
        $this->assertEquals('63261043122385', $contact->phone_number);
        $this->assertEquals('63261043122385', $contact->whatsapp_lid);
        $this->assertEquals('WhatsApp User (Private ID)', $contact->display_phone);
    }

    public function test_webhook_heals_contact_when_real_phone_received(): void
    {
        Queue::fake();

        // Create contact pre-emptively with only LID in phone_number (simulating old data or unresolved LID)
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'phone_number' => '63261043122385',
            'whatsapp_lid' => '63261043122385',
            'name' => 'LID Customer',
            'status' => 'active',
        ]);

        // Webhook receives message with real phone number mapped to the same LID
        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '6289605309300@s.whatsapp.net',
            'whatsappLid' => '63261043122385',
            'senderName' => 'Healed Customer',
            'text' => 'Hello, I have a real number now!',
            'messageType' => 'text',
        ]);

        $response->assertStatus(200);

        // Verify that the existing contact has been healed to the real phone number
        $contact->refresh();
        $this->assertEquals('6289605309300', $contact->phone_number);
        $this->assertEquals('63261043122385', $contact->whatsapp_lid);
        $this->assertEquals('6289605309300', $contact->display_phone);
    }

    public function test_user_can_toggle_ai_pause_status(): void
    {
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Test Customer',
            'phone_number' => '628999999999',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'is_ai_paused' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('dashboard.inbox.toggle-ai-pause', $conversation));

        $response->assertRedirect();
        $this->assertTrue($conversation->fresh()->is_ai_paused);

        // Toggle back
        $response = $this->actingAs($this->user)
            ->post(route('dashboard.inbox.toggle-ai-pause', $conversation));

        $response->assertRedirect();
        $this->assertFalse($conversation->fresh()->is_ai_paused);
    }

    public function test_ai_job_skipped_when_ai_is_paused(): void
    {
        Queue::fake();

        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Test Customer',
            'phone_number' => '628999999999',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'is_ai_paused' => true,
        ]);

        $inboundMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_text' => 'Halo bot',
            'status' => 'delivered',
        ]);

        // Mock AIResponseService response to make sure it's NOT called
        $this->mock(\App\Services\AI\AIResponseService::class, function ($mock) {
            $mock->shouldNotReceive('generateResponse');
        });

        // Execute the job synchronously
        $job = new ProcessAIAutoReplyJob($inboundMessage);
        $job->handle();

        // Verify that no outbound AI message was created
        $this->assertDatabaseMissing('messages', [
            'direction' => 'outbound',
            'conversation_id' => $conversation->id,
        ]);
    }

    /**
     * Test that a revoke webhook event deletes the message from DB and updates conversation last_message
     */
    public function test_revoke_webhook_deletes_message_from_db(): void
    {
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Delete Test',
            'phone_number' => '628111111111',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Pesan yang akan dihapus',
        ]);

        // Seed two messages: the one to be deleted + an older one
        $olderMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'wa_message_id' => 'old_wa_msg_001',
            'direction' => 'inbound',
            'message_text' => 'Pesan lama',
            'message_type' => 'text',
            'status' => 'delivered',
        ]);

        $deletedMessage = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'wa_message_id' => 'wa_msg_to_be_deleted_abc123',
            'direction' => 'inbound',
            'message_text' => 'Pesan yang akan dihapus',
            'message_type' => 'text',
            'status' => 'delivered',
        ]);

        // Send revoke webhook
        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '628111111111',
            'senderName' => 'Customer Delete Test',
            'messageId' => 'revoke_protocol_msg_id',
            'text' => '',
            'messageType' => 'revoke',
            'fromMe' => false,
            'revokedMessageId' => 'wa_msg_to_be_deleted_abc123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('action', 'message_deleted');

        // Message must still exist in DB but marked as revoked (soft-delete for UI indicator)
        $this->assertDatabaseHas('messages', [
            'wa_message_id' => 'wa_msg_to_be_deleted_abc123',
            'message_type'  => 'revoke',
            'message_text'  => '',
        ]);

        // Conversation last_message must now reflect the older message (not the revoked one)
        $conversation->refresh();
        $this->assertEquals('Pesan lama', $conversation->last_message);
    }

    /**
     * Test that a revoke webhook for an unknown message ID returns gracefully
     */
    public function test_revoke_webhook_for_unknown_message_returns_gracefully(): void
    {
        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_123',
            'senderPhone' => '628111111111',
            'senderName' => 'Unknown Sender',
            'messageId' => 'some_revoke_msg',
            'text' => '',
            'messageType' => 'revoke',
            'fromMe' => false,
            'revokedMessageId' => 'nonexistent_wa_message_id_xyz',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('action', 'message_not_found');
    }

    /**
     * Test that webhook triggers are strictly isolated per device.
     */
    public function test_webhook_multi_device_isolation(): void
    {
        // 1. Create a second device for the user
        $deviceB = WhatsappDevice::create([
            'user_id' => $this->user->id,
            'name' => 'Device B',
            'phone_number' => '6289999999999',
            'session_name' => 'session_test_456',
            'status' => 'connected',
        ]);
        cache()->put("mock_conn_state_session_test_456", 2, 120);

        // 2. Create keyword automation for Device A (original device)
        $automationA = \App\Models\Automation::create([
            'user_id' => $this->user->id,
            'name' => 'Device A Automation',
            'status' => 'active',
        ]);

        // Create trigger and set device_id in configuration to Device A
        \App\Models\AutomationTrigger::create([
            'automation_id' => $automationA->id,
            'node_id' => 'node_trigger_a',
            'trigger_type' => 'message_received',
            'configuration' => [
                'device_id' => $this->device->id,
            ],
        ]);

        // 3. Trigger webhook with "halo" on Device B (should NOT trigger Device A's automation)
        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_test_456',
            'senderPhone' => '628777777777',
            'senderName' => 'Customer B',
            'text' => 'halo',
            'messageType' => 'text',
        ]);

        $response->assertStatus(200);
        // triggered_workflows is only set if a matching automation workflow runs
        $this->assertEquals(0, $response->json('triggered_workflows'));
    }

    public function test_mark_as_sent_handles_duplicate_message_by_deleting_duplicate_and_updating_original(): void
    {
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Race Condition Customer',
            'phone_number' => '628999999123',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        // 1. Pending outbound message created by ProcessAIAutoReplyJob or CS controller
        $pendingOutbound = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'Outbound message text',
            'status' => 'pending',
        ]);

        // 2. Webhook received outbound message confirmation and created a new message record with the wa_message_id
        $webhookDuplicate = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'Outbound message text',
            'wa_message_id' => 'wa_msg_id_race_123',
            'status' => 'sent',
        ]);

        // Call markAsSent on the pending message. This should resolve the duplicate by deleting it and updating the original message.
        $messageService = new MessageService();
        $messageService->markAsSent($pendingOutbound, 'wa_msg_id_race_123');

        // Assert duplicate was deleted
        $this->assertDatabaseMissing('messages', [
            'id' => $webhookDuplicate->id,
        ]);

        // Assert original was updated successfully
        $pendingOutbound->refresh();
        $this->assertEquals('sent', $pendingOutbound->status);
        $this->assertEquals('wa_msg_id_race_123', $pendingOutbound->wa_message_id);
    }

    public function test_receive_message_updates_pending_outbound_instead_of_creating_duplicate(): void
    {
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Race Condition Customer 2',
            'phone_number' => '628999999124',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $contact->id,
        ]);

        // 1. Pending outbound message
        $pendingOutbound = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'Outbound text 2',
            'status' => 'pending',
        ]);

        $messageService = new MessageService();

        // 2. Webhook comes in and processes outbound message. It should update the existing pending message instead of inserting a new one.
        $message = $messageService->receiveMessage(
            $this->device,
            $contact,
            'Outbound text 2',
            'text',
            'wa_msg_id_race_456',
            'outbound'
        );

        // Verify it returned the pending message updated
        $this->assertEquals($pendingOutbound->id, $message->id);
        $this->assertEquals('sent', $message->status);
        $this->assertEquals('wa_msg_id_race_456', $message->wa_message_id);

        // Verify database has only 1 message record (no duplicate was inserted)
        $this->assertEquals(1, Message::where('conversation_id', $conversation->id)->count());
    }
}

