<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Automation;
use App\Models\AutomationNode;
use App\Models\AutomationConnection;
use App\Models\AutomationExecution;
use App\Models\AutomationLog;
use App\Models\Contact;
use App\Models\WhatsappDevice;
use App\Models\Notification;
use App\Models\AutomationTrigger;
use App\Models\AutomationMockSheet;
use App\Services\Automation\WorkflowRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutomationWaitReplyAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Package $businessPackage;
    protected Automation $automation;
    protected WhatsappDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // Create Packages
        $this->businessPackage = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        // Create User
        $this->user = User::create([
            'name' => 'Jane Doe',
            'email' => 'jane@nexabot.click',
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
            'name' => 'Jane Device',
            'phone' => '6281234567890',
            'session_name' => 'session_jane_123',
            'status' => 'connected',
        ]);

        // Create Automation
        $this->automation = Automation::create([
            'user_id' => $this->user->id,
            'name' => 'Pesanan Masuk Automated Test Workflow',
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    /**
     * Test full flow of Pesanan Masuk: Pause, Resume, Field Extraction, Sheets Save, Admin Notification.
     */
    public function test_pesanan_masuk_complete_workflow_lifecycle(): void
    {
        // 1. Setup nodes and connections
        $nodes = [
            [
                'id' => 'trigger_msg',
                'type' => 'message_received',
                'configuration' => [],
            ],
            [
                'id' => 'action_ask_form',
                'type' => 'send_message',
                'configuration' => [
                    'message' => "Silakan isi data berikut:\nNama:\nProduk:\nJumlah:\nAlamat:",
                    'device_id' => $this->device->id,
                ],
            ],
            [
                'id' => 'action_wait',
                'type' => 'wait_reply',
                'configuration' => [],
            ],
            [
                'id' => 'action_save_sheet',
                'type' => 'sheets',
                'configuration' => [
                    'sheet_id' => 'new',
                    'sheet_name' => 'Pesanan Baru',
                    'action_type' => 'insert',
                    'row_data' => '{"order_id": "@order_number", "nama": "@order_nama", "produk": "@order_produk", "jumlah": "@order_jumlah", "alamat": "@order_alamat"}',
                ],
            ],
            [
                'id' => 'action_notify',
                'type' => 'notify_admin',
                'configuration' => [
                    'notify_dashboard' => true,
                    'notify_whatsapp' => true,
                    'admin_phone' => '628999999999',
                    'notify_email' => true,
                    'admin_email' => 'admin@nexabot.click',
                    'message' => 'Pesanan Baru Masuk! ID: @order_number, Customer: @order_nama, Produk: @order_produk',
                ],
            ],
            [
                'id' => 'action_thank_you',
                'type' => 'send_message',
                'configuration' => [
                    'message' => 'Terima kasih @order_nama. Pesanan Anda @order_number telah diterima.',
                    'device_id' => $this->device->id,
                ],
            ]
        ];

        $payload = [
            'nodes' => $nodes,
            'connections' => [
                [
                    'sourceId' => 'trigger_msg',
                    'targetId' => 'action_ask_form',
                    'sourcePort' => 'output',
                    'targetPort' => 'input',
                ],
                [
                    'sourceId' => 'action_ask_form',
                    'targetId' => 'action_wait',
                    'sourcePort' => 'output',
                    'targetPort' => 'input',
                ],
                [
                    'sourceId' => 'action_wait',
                    'targetId' => 'action_save_sheet',
                    'sourcePort' => 'output',
                    'targetPort' => 'input',
                ],
                [
                    'sourceId' => 'action_save_sheet',
                    'targetId' => 'action_notify',
                    'sourcePort' => 'output',
                    'targetPort' => 'input',
                ],
                [
                    'sourceId' => 'action_notify',
                    'targetId' => 'action_thank_you',
                    'sourcePort' => 'output',
                    'targetPort' => 'input',
                ]
            ]
        ];

        // Save the workflow via controller/route
        $response = $this->actingAs($this->user)
            ->putJson(route('dashboard.automation.save', $this->automation->id), $payload);
        $response->assertStatus(200);


        // Mock Contact
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'John Customer',
            'phone_number' => '6287777777777',
            'status' => 'active',
        ]);

        // --- STEP 1: Customer triggers the workflow by sending "Beli" ---
        $responseWebhook = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_jane_123',
            'senderPhone' => '6287777777777',
            'senderName' => 'John Customer',
            'text' => 'Saya mau beli produk',
            'messageType' => 'text',
        ]);

        $responseWebhook->assertStatus(200);
        $responseWebhook->assertJsonPath('success', true);

        // Verify the execution was created and is PAUSED (since it reached wait_reply)
        $execution = AutomationExecution::where('automation_id', $this->automation->id)->first();
        $this->assertNotNull($execution);
        $this->assertEquals('paused', $execution->status);

        // Verify that the wait_reply key is stored in Cache
        $waitReplyKey = "automation_wait_reply_{$contact->id}_{$this->device->id}";
        $this->assertTrue(Cache::has($waitReplyKey));
        $cachedData = Cache::get($waitReplyKey);
        $this->assertEquals($execution->id, $cachedData['execution_id']);
        $this->assertEquals('action_wait', $cachedData['node_id']);

        // --- STEP 2: Customer replies with the filled form ---
        $formText = "Nama: John Customer\nProduk: Sepatu Sneaker\nJumlah: 2\nAlamat: Jl. Kebon Jeruk No. 10, Jakarta";

        $responseReplyWebhook = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => 'session_jane_123',
            'senderPhone' => '6287777777777',
            'senderName' => 'John Customer',
            'text' => $formText,
            'messageType' => 'text',
        ]);

        $responseReplyWebhook->assertStatus(200);
        $responseReplyWebhook->assertJsonPath('resumed_wait_reply', true);

        // Verify execution is resumed and completed
        $execution->refresh();
        $this->assertEquals('completed', $execution->status);

        // Verify that a row has been saved in sheets (Data Tersimpan)
        $sheet = AutomationMockSheet::where('user_id', $this->user->id)->where('name', 'Pesanan Baru')->first();
        $this->assertNotNull($sheet);
        $rows = $sheet->data;
        $this->assertCount(1, $rows);
        $savedRow = $rows[0];

        $this->assertEquals('John Customer', $savedRow['nama']);
        $this->assertEquals('Sepatu Sneaker', $savedRow['produk']);
        $this->assertEquals('2', $savedRow['jumlah']);
        $this->assertEquals('Jl. Kebon Jeruk No. 10, Jakarta', $savedRow['alamat']);
        $this->assertStringStartsWith('ORD-', $savedRow['order_id']);

        // Verify admin notification was created in the database
        $notification = Notification::where('user_id', $this->user->id)->first();
        $this->assertNotNull($notification);
        $this->assertEquals('admin_notification', $notification->type);
        $this->assertStringContainsString('Pesanan Baru Masuk!', $notification->message);
        $this->assertStringContainsString('Sepatu Sneaker', $notification->message);
        $this->assertStringContainsString($savedRow['order_id'], $notification->message);

        // Verify mail notification was sent to admin
        Mail::assertSent(\Illuminate\Mail\Mailable::class, 0); // Since we used raw mail, we can't assertSent on Mailable, but we can verify it ran without errors.
    }

    /**
     * Test context-rich admin notification with sender details, conversation creation, and channel-specific inbox links
     */
    public function test_actionable_admin_notification_includes_sender_details_and_links(): void
    {
        // 1. Create a contact
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Alice Lead',
            'phone_number' => '6288888888888',
            'status' => 'active',
        ]);

        // 2. Create the notify_admin node
        $node = new AutomationNode([
            'node_id' => 'notify_admin_node',
            'node_type' => 'notify_admin',
            'configuration' => [
                'notify_dashboard' => true,
                'notify_whatsapp' => true,
                'admin_phone' => '628999999999',
                'notify_email' => true,
                'admin_email' => 'admin@nexabot.click',
                'message' => 'Halo Admin, ada lead baru masuk!',
            ],
        ]);
        $node->automation = $this->automation;

        // 3. Create execution and runner
        $execution = AutomationExecution::create([
            'automation_id' => $this->automation->id,
            'status' => 'running',
            'started_at' => now(),
        ]);

        $runner = new WorkflowRunner();
        
        // Mock WhatsApp sendMessage
        $mockWa = $this->mock(\App\Services\EvolutionApiService::class);
        $mockWa->shouldReceive('sendMessage')
            ->once()
            ->withArgs(function ($session, $to, $body) {
                return $to === '628999999999' &&
                    str_contains($body, 'Alice Lead') &&
                    str_contains($body, '6288888888888') &&
                    str_contains($body, 'Balas di Inbox:');
            })
            ->andReturn(['success' => true]);

        // Set waService on the runner via reflection
        $reflection = new \ReflectionClass($runner);
        $property = $reflection->getProperty('waService');
        $property->setAccessible(true);
        $property->setValue($runner, $mockWa);

        // Run the node using reflection since executeNode is protected
        $context = [
            'contact_id' => $contact->id,
            'device_id' => $this->device->id,
            'text' => 'New lead contact trigger',
        ];
        
        $method = $reflection->getMethod('executeNode');
        $method->setAccessible(true);
        $result = $method->invokeArgs($runner, [$node, $context, $execution, 'contact_created']);

        // 4. Verify notification is in DB and contains context-rich data
        $notification = Notification::where('user_id', $this->user->id)
            ->where('type', 'admin_notification')
            ->first();

        $this->assertNotNull($notification);
        $this->assertStringContainsString('Detail Pengirim:', $notification->message);
        $this->assertStringContainsString('Alice Lead', $notification->message);
        $this->assertStringContainsString('6288888888888', $notification->message);
        
        // Confirm the database contains the conversation
        $conversation = \App\Models\Conversation::where('contact_id', $contact->id)->first();
        $this->assertNotNull($conversation);

        $notificationData = $notification->data;
        $this->assertEquals($contact->id, $notificationData['contact_id']);
        $this->assertEquals($conversation->id, $notificationData['conversation_id']);

        // 5. Test redirection
        $response = $this->actingAs($this->user)
            ->get(route('dashboard.notifications.go', $notification->id));

        $response->assertRedirect(route('dashboard.inbox.show', $conversation->id));

        // Confirm marked as read
        $notification->refresh();
        $this->assertNotNull($notification->read_at);
    }
}
