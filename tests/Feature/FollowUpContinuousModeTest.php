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
     * Test the full lifecycle of Continuous mode follow-up campaign.
     *
     * NOTE: The command runs enrollContacts() then sendScheduledFollowUps() in a
     * single pass. Because next_follow_up_at is set to now() on enrollment, the
     * first follow-up message is dispatched atomically in the same command run.
     * So after the 1st call: enrolled + FU1 already sent (follow_up_count=1).
     *
     * Lifecycle: Enroll+FU1 → FU2 (max) → Reply → Cycle Restart + FU1 of cycle 2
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
        $m1 = new Message([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $this->contact->id,
            'direction' => 'outbound',
            'message_text' => 'Halo Kak, ini link pembayaran Anda.',
            'status' => 'sent',
        ]);
        $m1->timestamps = false;
        $m1->created_at = now()->subHours(2);
        $m1->save();

        // --- STEP 1: ENROLL + SEND FOLLOW-UP 1 (atomic in one command pass) ---
        // enrollContacts() creates record with next_follow_up_at=now().
        // sendScheduledFollowUps() in the same run picks it up immediately.
        Artisan::call('nexabot:process-follow-ups');

        $customer = FollowUpCustomer::where('campaign_id', $this->campaign->id)
            ->where('contact_id', $this->contact->id)
            ->first();

        $this->assertNotNull($customer, 'Customer should be enrolled after first command run.');
        $this->assertEquals(1, $customer->follow_up_count);
        $this->assertEquals(0, $customer->cycle_count);
        $this->assertEquals('waiting', $customer->status);
        $this->assertNotNull($customer->last_follow_up_at);
        $this->assertNotNull($customer->next_follow_up_at);

        // --- STEP 2: SEND FOLLOW-UP 2 (Max follow_up limit reached for this cycle) ---
        // Travel next_follow_up_at to the past so the processor picks it up.
        $customer->update([
            'next_follow_up_at' => now()->subMinutes(1),
        ]);
        $this->contact->update([
            'last_interaction' => now()->subHours(2),
        ]);

        Artisan::call('nexabot:process-follow-ups');
        $customer->refresh();

        $this->assertEquals(2, $customer->follow_up_count);
        // In continuous mode, after max_follow_up is reached but cycles remain,
        // status becomes 'waiting' (not 'completed') until customer replies.
        $this->assertEquals('waiting', $customer->status);

        // Adjust last_follow_up_at so that the inbound reply (created 30 mins ago) is newer.
        $customer->update([
            'last_follow_up_at' => now()->subHour(),
        ]);

        // --- STEP 3: CUSTOMER REPLIES ---
        // Set inbound reply timestamp to 30 minutes ago so STEP 4's outbound can be newer.
        $m2 = new Message([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $this->contact->id,
            'direction' => 'inbound',
            'message_text' => 'Maaf, apakah diskonnya masih berlaku?',
            'status' => 'delivered',
        ]);
        $m2->timestamps = false;
        $m2->created_at = now()->subMinutes(30);
        $m2->save();

        // Advance next_follow_up_at so checkCustomerReplies picks it up.
        $customer->update([
            'next_follow_up_at' => now()->subMinutes(1),
        ]);

        Artisan::call('nexabot:process-follow-ups');
        $customer->refresh();

        $this->assertEquals('replied', $customer->status);

        // --- STEP 4: BUSINESS GOES QUIET AGAIN → CYCLE RESTART + FU1 of Cycle 2 ---
        // IMPORTANT: Outbound must be NEWER than inbound (30 min ago) so that
        // enrollContacts() sees lastMessage->direction='outbound' and does NOT skip
        // before reaching the $alreadyEnrolled cycle-restart block.
        // The delay threshold (1h) is satisfied separately via contact->last_interaction.
        $m3 = new Message([
            'user_id' => $this->user->id,
            'conversation_id' => $conversation->id,
            'whatsapp_device_id' => $this->device->id,
            'contact_id' => $this->contact->id,
            'direction' => 'outbound',
            'message_text' => 'Ya, diskon berlaku sampai besok Kak!',
            'status' => 'sent',
        ]);
        $m3->timestamps = false;
        $m3->created_at = now()->subMinutes(5);
        $m3->save();

        // last_interaction 2h ago satisfies 1-hour delay threshold for cycle restart.
        $this->contact->update([
            'last_interaction' => now()->subHours(2),
        ]);

        // enrollContacts(): status='replied' + continuous + cycle_count(0) < max_cycles(2)
        //   → resets: cycle_count=1, follow_up_count=0, next_follow_up_at=now(), status='scheduled'
        // sendScheduledFollowUps(): immediately picks up scheduled, sends FU1 of cycle 2
        //   → follow_up_count=1, status='waiting'
        Artisan::call('nexabot:process-follow-ups');
        $customer->refresh();

        $this->assertEquals(1, $customer->follow_up_count);  // FU1 of cycle 2 sent
        $this->assertEquals(1, $customer->cycle_count);      // cycle incremented
        $this->assertEquals('waiting', $customer->status);   // waiting for reply or next FU
    }
}
