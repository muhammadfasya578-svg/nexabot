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
                'status' => 'prospect'
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'lead_status' => 'prospect'
        ]);

        $this->assertEquals('prospect', $contact->fresh()->lead_status);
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
}
