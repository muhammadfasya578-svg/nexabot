<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\ContactNote;
use App\Models\Message;
use App\Models\WhatsappDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $subscriber;
    protected Package $basicPackage;
    protected WhatsappDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Package
        $this->basicPackage = Package::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'description' => 'Basic package',
            'price' => 100000,
            'features' => json_encode(['whatsapp_limit' => 1]),
        ]);

        // Create User
        $this->subscriber = User::create([
            'name' => 'Subscriber CRM User',
            'email' => 'subscriber_crm@nexabot.click',
            'google_id' => 'google_sub_crm_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Activate Subscription
        Subscription::create([
            'user_id' => $this->subscriber->id,
            'package_id' => $this->basicPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        // Create Device
        $this->device = WhatsappDevice::create([
            'user_id' => $this->subscriber->id,
            'name' => 'Main Phone',
            'phone_number' => '628123456789',
            'status' => 'connected',
            'session_name' => 'session_crm_123',
        ]);

        // Initialize Default Pipeline
        \App\Models\LeadStatus::initializeDefaultPipeline($this->subscriber->id);
    }

    /**
     * Test guest is blocked.
     */
    public function test_guest_cannot_access_leads_crm(): void
    {
        $response = $this->get(route('dashboard.leads.index'));
        $response->assertRedirect('/login');
    }

    /**
     * Test subscriber can load leads index page.
     */
    public function test_subscriber_can_access_leads_index(): void
    {
        $response = $this->actingAs($this->subscriber)->get(route('dashboard.leads.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('dashboard.leads.index');
        $response->assertViewHas('stages');
        $response->assertViewHas('stats');
    }

    /**
     * Test newly created contact defaults to 'new' status.
     */
    public function test_new_contact_defaults_to_new_lead_status(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer A',
            'phone_number' => '6289988776655',
            'status' => 'active',
        ]);

        $this->assertEquals('new', $contact->fresh()->lead_status);
    }

    /**
     * Test updating lead status via AJAX.
     */
    public function test_can_update_lead_status_via_ajax(): void
    {
        $status = \App\Models\LeadStatus::where('user_id', $this->subscriber->id)->where('name', 'Prospek')->first();

        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer B',
            'phone_number' => '6289988776656',
            'status' => 'active',
            'lead_status' => 'new',
        ]);

        $response = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.leads.update-status'), [
                'contact_id' => $contact->id,
                'status' => $status->id
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'lead_status' => 'Prospek'
        ]);

        $this->assertEquals('Prospek', $contact->fresh()->lead_status);
    }

    /**
     * Test fetching lead details via AJAX.
     */
    public function test_can_fetch_lead_details_via_ajax(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer C',
            'phone_number' => '6289988776657',
            'status' => 'active',
            'lead_status' => 'negotiation',
        ]);

        // Add a message
        Message::create([
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'message_text' => 'Halo NexaBot',
            'status' => 'delivered',
        ]);

        $response = $this->actingAs($this->subscriber)
            ->getJson(route('dashboard.leads.show', $contact));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'contact' => ['id', 'name', 'phone_number', 'lead_status', 'created_at', 'last_active', 'total_messages'],
            'notes',
            'tags',
            'all_tags',
            'messages' => [
                '*' => ['id', 'direction', 'message_text', 'created_at', 'ai_reply']
            ]
        ]);
    }

    /**
     * Test adding note to lead via CRM.
     */
    public function test_can_add_note_to_lead(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer D',
            'phone_number' => '6289988776658',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.leads.add-note', $contact), [
                'content' => 'Pelanggan tertarik paket Business.',
                'note_type' => 'sales'
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('contact_notes', [
            'contact_id' => $contact->id,
            'user_id' => $this->subscriber->id,
            'content' => 'Pelanggan tertarik paket Business.',
            'note_type' => 'sales'
        ]);
    }

    /**
     * Test adding and removing tag to lead.
     */
    public function test_can_add_and_remove_tag_from_lead(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer E',
            'phone_number' => '6289988776659',
            'status' => 'active',
        ]);

        $tag = ContactTag::create([
            'user_id' => $this->subscriber->id,
            'name' => 'Hot Lead',
            'color' => '#ef4444'
        ]);

        // Add tag
        $responseAdd = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.leads.add-tag', $contact), [
                'tag_id' => $tag->id
            ]);

        $responseAdd->assertStatus(200);
        $this->assertTrue($contact->tags()->where('contact_tag_id', $tag->id)->exists());

        // Remove tag
        $responseRemove = $this->actingAs($this->subscriber)
            ->deleteJson(route('dashboard.leads.remove-tag', $contact), [
                'tag_id' => $tag->id
            ]);

        $responseRemove->assertStatus(200);
        $this->assertFalse($contact->tags()->where('contact_tag_id', $tag->id)->exists());
    }

    /**
     * Test updating lead value.
     */
    public function test_can_update_lead_value_via_ajax(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Value Test',
            'phone_number' => '6289988776660',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.leads.update-value', $contact), [
                'lead_value' => 1250000
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'lead_value' => 1250000
        ]);

        $this->assertEquals(1250000, $contact->fresh()->lead_value);
        
        // Ensure activity was logged
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'value_updated',
        ]);
    }

    /**
     * Test adding and deleting reminders.
     */
    public function test_can_add_and_delete_reminder(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Reminder Test',
            'phone_number' => '6289988776661',
            'status' => 'active',
        ]);

        $reminderTime = now()->addDays(2)->format('Y-m-d H:i:s');

        // Add Reminder
        $responseAdd = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.leads.add-reminder', $contact), [
                'reminder_at' => $reminderTime,
                'note' => 'Call client again'
            ]);

        $responseAdd->assertStatus(200);
        $responseAdd->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('contact_reminders', [
            'contact_id' => $contact->id,
            'note' => 'Call client again',
            'is_notified' => false
        ]);

        $reminderId = $responseAdd->json('reminder.id');

        // Delete Reminder
        $responseDelete = $this->actingAs($this->subscriber)
            ->deleteJson(route('dashboard.leads.delete-reminder', $reminderId));

        $responseDelete->assertStatus(200);
        $this->assertDatabaseMissing('contact_reminders', [
            'id' => $reminderId
        ]);
    }

    /**
     * Test process lead reminders artisan command.
     */
    public function test_process_lead_reminders_command(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Reminder Cmd Test',
            'phone_number' => '6289988776662',
            'status' => 'active',
        ]);

        // Create a due reminder
        $reminder = \App\Models\ContactReminder::create([
            'contact_id' => $contact->id,
            'user_id' => $this->subscriber->id,
            'reminder_at' => now()->subMinutes(10),
            'note' => 'Call urgently',
            'is_notified' => false
        ]);

        $this->artisan('nexabot:process-lead-reminders')
            ->expectsOutput("Processed 1 lead reminder(s) successfully.")
            ->assertExitCode(0);

        $this->assertTrue($reminder->fresh()->is_notified);
        
        // Check if dashboard notification was created
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->subscriber->id,
            'type' => 'lead_reminder',
        ]);
    }

    /**
     * Test retrieving activities.
     */
    public function test_can_fetch_activities(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Customer Activity Test',
            'phone_number' => '6289988776663',
            'status' => 'active',
        ]);

        // Log manual activity
        \App\Models\ContactActivity::create([
            'contact_id' => $contact->id,
            'user_id' => $this->subscriber->id,
            'activity_type' => 'first_chat',
            'description' => 'Customer pertama kali chat',
        ]);

        $response = $this->actingAs($this->subscriber)
            ->getJson(route('dashboard.leads.activities', $contact));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'activities' => [
                '*' => ['id', 'activity_type', 'description', 'icon', 'color_classes', 'created_at', 'created_at_human']
            ]
        ]);
    }

    /**
     * Test AI Lead Assistant Settings page loads and can be saved.
     */
    public function test_ai_lead_assistant_settings_lifecycle(): void
    {
        // First, check basic subscriber gets locked
        $responseLocked = $this->actingAs($this->subscriber)
            ->get(route('dashboard.leads.ai-settings'));
        $responseLocked->assertStatus(200);
        $responseLocked->assertViewIs('dashboard.settings.ai-locked');

        // Create a Pro package and subscribe the user to it
        $proPackage = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Pro package',
            'price' => 200000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $this->subscriber->subscription()->delete(); // remove old active sub
        Subscription::create([
            'user_id' => $this->subscriber->id,
            'package_id' => $proPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        // View settings
        $response = $this->actingAs($this->subscriber)
            ->get(route('dashboard.leads.ai-settings'));
        
        $response->assertStatus(200);
        $response->assertViewIs('dashboard.leads.ai_settings');
        $response->assertViewHas('settings');

        // Save settings
        $responseSave = $this->actingAs($this->subscriber)
            ->post(route('dashboard.leads.ai-settings.update'), [
                'enabled' => '1',
                'min_confidence' => '85',
                'analyze_chat_history' => '1',
                'analyze_latest_message' => '1',
                'analyze_customer_intent' => '1',
                'analyze_pipeline_status' => '1',
            ]);

        $responseSave->assertRedirect();
        $responseSave->assertSessionHas('success');

        $settings = $this->subscriber->getAiLeadAssistantSetting();
        $this->assertTrue((bool)$settings->enabled);
        $this->assertEquals(85, $settings->min_confidence);
        $this->assertTrue((bool)$settings->analyze_chat_history);
        $this->assertTrue((bool)$settings->analyze_latest_message);
        $this->assertTrue((bool)$settings->analyze_customer_intent);
        $this->assertTrue((bool)$settings->analyze_pipeline_status);
    }

    /**
     * Test incoming message triggers AI Lead Assistant keyword detection and saves recommendation.
     */
    public function test_incoming_message_triggers_ai_lead_assistant_recommendation(): void
    {
        // Upgrade to Pro Package for this test
        $proPackage = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Pro package',
            'price' => 200000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $this->subscriber->subscription()->delete();
        Subscription::create([
            'user_id' => $this->subscriber->id,
            'package_id' => $proPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Keyword Test User',
            'phone_number' => '6289988776664',
            'status' => 'active',
            'lead_status' => 'new',
        ]);

        // Configure setting
        $settings = $this->subscriber->getAiLeadAssistantSetting();
        $settings->update([
            'enabled' => true,
            'min_confidence' => 75,
            'analyze_chat_history' => true,
            'analyze_latest_message' => true,
            'analyze_customer_intent' => true,
            'analyze_pipeline_status' => true,
        ]);

        // Setup AI Setting and Connection to trigger the AI path
        $connection = new \App\Models\UserAIConnection([
            'user_id' => $this->subscriber->id,
            'provider' => 'groq',
            'selected_model' => 'llama-3.1-8b-instant',
            'status' => 'active',
        ]);
        $connection->api_key = 'test-key';
        $connection->save();

        $aiSetting = \App\Models\AISetting::create([
            'user_id' => $this->subscriber->id,
            'active_connection_id' => $connection->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'max_tokens' => 300,
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut.',
            'is_enabled' => true,
        ]);

        // Mock the LLM Response
        $driver = \Mockery::mock(\App\Services\AI\Providers\BYOK\BYOKDriverInterface::class);
        $driver->shouldReceive('generateResponse')
            ->andReturn([
                'content' => json_encode([
                    'recommended_status' => 'Closing',
                    'confidence' => 95,
                    'reason' => 'Customer mengirim bukti transfer'
                ]),
                'input_tokens' => 5,
                'output_tokens' => 8,
                'total_tokens' => 13,
                'model' => 'llama-3.1-8b-instant',
            ]);

        $this->mock(\App\Services\AI\Providers\BYOKProviderManager::class, function ($mock) use ($driver) {
            $mock->shouldReceive('makeDriverInstance')->andReturn($driver);
        });

        // Send simulated webhook request with closing keyword
        $response = $this->postJson(route('api.whatsapp.webhook'), [
            'sessionId' => $this->device->session_name,
            'senderPhone' => '6289988776664',
            'senderName' => 'Keyword Test User',
            'text' => 'Saya sudah transfer ya mas mohon dicek',
            'messageType' => 'text',
            'messageId' => 'msg_abc123',
        ]);

        $response->assertStatus(200);

        // Assert recommendation was saved on the contact
        $contact = $contact->fresh();
        $this->assertEquals('pending', $contact->ai_recommendation_status);
        $this->assertEquals('Closing', $contact->ai_recommended_status);
        $this->assertEquals(95, $contact->ai_confidence);
        $this->assertStringContainsString('transfer', $contact->ai_recommendation_reason);
    }

    /**
     * Test approving pending AI Recommendation changes lead status.
     */
    public function test_can_approve_ai_lead_recommendation(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Approve Test User',
            'phone_number' => '6289988776665',
            'status' => 'active',
            'lead_status' => 'new',
            'ai_recommended_status' => 'Closing',
            'ai_confidence' => 95,
            'ai_recommendation_status' => 'pending',
        ]);

        $response = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.leads.approve-recommendation', $contact));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'lead_status' => 'Closing',
        ]);

        $contact = $contact->fresh();
        $this->assertEquals('Closing', $contact->lead_status);
        $this->assertEquals('approved', $contact->ai_recommendation_status);

        // Ensure activity was logged
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'status_change',
        ]);
    }

    /**
     * Test dismissing pending AI Recommendation ignores it.
     */
    public function test_can_dismiss_ai_lead_recommendation(): void
    {
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Dismiss Test User',
            'phone_number' => '6289988776666',
            'status' => 'active',
            'lead_status' => 'new',
            'ai_recommended_status' => 'Tidak Jadi',
            'ai_confidence' => 93,
            'ai_recommendation_status' => 'pending',
        ]);

        $response = $this->actingAs($this->subscriber)
            ->postJson(route('dashboard.leads.dismiss-recommendation', $contact));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $contact = $contact->fresh();
        $this->assertEquals('new', $contact->lead_status); // remains unchanged
        $this->assertEquals('ignored', $contact->ai_recommendation_status);
    }

    /**
     * Test quiet leads scan command recommends follow_up status.
     */
    public function test_quiet_leads_scan_recommends_follow_up(): void
    {
        // Upgrade to Pro Package for this test
        $proPackage = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Pro package',
            'price' => 200000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $this->subscriber->subscription()->delete();
        Subscription::create([
            'user_id' => $this->subscriber->id,
            'package_id' => $proPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        // 1. Create a quiet contact
        $contact = Contact::create([
            'user_id' => $this->subscriber->id,
            'device_id' => $this->device->id,
            'name' => 'Quiet User',
            'phone_number' => '6289988776667',
            'status' => 'active',
            'lead_status' => 'new',
            'last_interaction' => now()->subDays(4),
            'ai_recommendation_status' => 'none',
        ]);

        // Create an outbound message (meaning we sent a message and they didn't reply)
        Message::create([
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'message_text' => 'Halo Kak, ada yang bisa dibantu?',
            'status' => 'sent',
            'created_at' => now()->subDays(4),
        ]);

        // Enable settings
        $settings = $this->subscriber->getAiLeadAssistantSetting();
        $settings->update([
            'enabled' => true,
        ]);

        // Create active follow-up campaign for the user
        \App\Models\FollowUpCampaign::create([
            'user_id' => $this->subscriber->id,
            'name' => 'Test Campaign',
            'delay_value' => 24,
            'delay_unit' => 'hours',
            'max_follow_up' => 3,
            'run_condition' => 'no_reply',
            'ai_instruction' => 'Test follow up prompt',
            'follow_up_mode' => 'once',
            'max_cycles' => 1,
            'is_active' => true,
        ]);

        // Run the command
        $this->artisan('nexabot:process-lead-reminders')
            ->expectsOutput("Generated 1 AI follow-up recommendation(s).")
            ->assertExitCode(0);

        // Verify recommendation
        $contact = $contact->fresh();
        $this->assertEquals('pending', $contact->ai_recommendation_status);
        $this->assertEquals('Follow Up', $contact->ai_recommended_status);
        $this->assertEquals(90, $contact->ai_confidence);
        $this->assertStringContainsString('24 jam', $contact->ai_recommendation_reason);
    }
}
