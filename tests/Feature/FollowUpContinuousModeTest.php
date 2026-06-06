<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\WhatsappDevice;
use App\Models\Contact;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\FollowUpCampaign;
use App\Models\FollowUpCustomer;
use App\Models\FollowUpLog;
use App\Models\AISetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class FollowUpContinuousModeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Package $businessPackage;
    protected WhatsappDevice $device;
    protected FollowUpCampaign $campaign;
    protected Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create Business Package
        $this->businessPackage = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business Package',
            'price' => 500000,
            'features' => json_encode([
                'follow_up_enabled' => true,
                'follow_up_campaigns_max' => 5,
                'follow_up_steps_max' => 5,
                'follow_up_modes' => ['once', 'periodic', 'continuous'],
                'follow_up_max_cycles' => 5,
                'follow_up_adaptive_ai' => true,
            ]),
        ]);

        // 2. Create User
        $this->user = User::create([
            'name' => 'Test Seller',
            'email' => 'seller@nexabot.click',
            'status' => 'active',
        ]);

        // 3. Create active subscription
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->businessPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        // 4. Create WhatsApp Device
        $this->device = WhatsappDevice::create([
            'user_id' => $this->user->id,
            'name' => 'My Store Phone',
            'phone' => '6281234567890',
            'session_name' => 'session_test_123',
            'status' => 'connected',
        ]);

        // 5. Create AI settings
        AISetting::create([
            'user_id' => $this->user->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'is_enabled' => true,
        ]);

        // 6. Create Follow Up Campaign in Continuous mode
        $this->campaign = FollowUpCampaign::create([
            'user_id' => $this->user->id,
            'name' => 'Continuous Follow Up Test',
            'delay_value' => 1,
            'delay_unit' => 'hours',
            'max_follow_up' => 2,
            'run_condition' => 'no_reply',
            'ai_instruction' => 'Ask if they need help completing the checkout.',
            'is_active' => true,
            'follow_up_mode' => 'continuous',
            'reset_on_reply' => true,
            'max_cycles' => 2,
            'adaptive_ai' => true,
        ]);

        // 7. Create Contact
        $this->contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Quiet Buyer',
            'phone_number' => '628999999999',
            'last_interaction' => now()->subHours(2), // quiet for 2 hours (threshold is 1 hour)
            'status' => 'active',
        ]);
    }

    /**
     * Test the full lifecycle of Continuous mode follow-up campaign:
     * Enrollment -> Follow-Up 1 -> Follow-Up 2 -> Customer Reply -> Reset/Restart -> Follow-Up 1 again
     */
    public function test_continuous_mode_lifecycle(): void
    {
        // Setup conversation
        $conversation = Conversation::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'contact_id' => $this->contact->id,
        ]);

        // Last message must be outbound (business sent it, customer is quiet)
        Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $this->contact->id,
            'direction' => 'outbound',
            'message_text' => 'Halo Kak, ini link pembayaran Anda.',
            'status' => 'sent',
            'created_at' => now()->subHours(2),
        ]);

        // --- STEP 1: ENROLL ---
        // Run the processor command to enroll the quiet contact
        Artisan::call('nexabot:process-follow-ups');

        $this->assertDatabaseHas('follow_up_customers', [
            'campaign_id' => $this->campaign->id,
            'contact_id' => $this->contact->id,
            'follow_up_count' => 0,
            'cycle_count' => 0,
            'status' => 'scheduled',
        ]);

        // --- STEP 2: SEND FOLLOW-UP 1 ---
        // Run processor again to process the scheduled item
        Artisan::call('nexabot:process-follow-ups');

        $customer = FollowUpCustomer::where('campaign_id', $this->campaign->id)
            ->where('contact_id', $this->contact->id)
            ->first();

        $this->assertEquals(1, $customer->follow_up_count);
        $this->assertEquals('waiting', $customer->status);
        $this->assertNotNull($customer->last_follow_up_at);
        $this->assertNotNull($customer->next_follow_up_at);

        // --- STEP 3: SEND FOLLOW-UP 2 (Max Limit Reached) ---
        // Manually travel next_follow_up_at to past to trigger follow-up 2
        $customer->update([
            'next_follow_up_at' => now()->subMinutes(1),
        ]);
        $this->contact->update([
            'last_interaction' => now()->subHours(2),
        ]);

        Artisan::call('nexabot:process-follow-ups');
        $customer->refresh();

        $this->assertEquals(2, $customer->follow_up_count);
        $this->assertEquals('completed', $customer->status); // Reached max_follow_up (2x)

        // --- STEP 4: CUSTOMER REPLIES ---
        // Simulate an inbound reply from the customer
        $inboundMsg = Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $this->contact->id,
            'direction' => 'inbound',
            'message_text' => 'Maaf, apakah diskonnya masih berlaku?',
            'status' => 'delivered',
            'created_at' => now()->subMinutes(5),
        ]);

        // Run scheduler - it checks if there is any inbound message since the last follow up
        // Since $inboundMsg is newer than last_follow_up_at, it should mark customer as 'replied'
        $customer->update([
            'next_follow_up_at' => now()->subMinutes(1),
            // The check reads pending: 'waiting' or 'scheduled'
            'status' => 'waiting',
        ]);

        Artisan::call('nexabot:process-follow-ups');
        $customer->refresh();

        $this->assertEquals('replied', $customer->status);

        // --- STEP 5: BUSINESS REPLIES AND GOES QUIET AGAIN ---
        // Business answers the question
        Message::create([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $this->contact->id,
            'direction' => 'outbound',
            'message_text' => 'Ya, diskon berlaku sampai besok Kak!',
            'status' => 'sent',
            'created_at' => now()->subHours(2), // quiet again for 2 hours
        ]);

        $this->contact->update([
            'last_interaction' => now()->subHours(2),
        ]);

        // Run processor - this should trigger the restart/cycle logic:
        // Already enrolled but status is 'replied' and mode is 'continuous' and cycle_count < max_cycles (0 < 2)
        Artisan::call('nexabot:process-follow-ups');
        $customer->refresh();

        $this->assertEquals('scheduled', $customer->status);
        $this->assertEquals(1, $customer->cycle_count); // cycle count incremented
        $this->assertEquals(0, $customer->follow_up_count); // reset_on_reply is true, so follow_up_count reset to 0

        // --- STEP 6: SEND FOLLOW-UP 1 OF THE SECOND CYCLE ---
        Artisan::call('nexabot:process-follow-ups');
        $customer->refresh();

        $this->assertEquals(1, $customer->follow_up_count);
        $this->assertEquals('waiting', $customer->status);
    }
}
