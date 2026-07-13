<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\User;
use App\Services\LiveMonitorLeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveMonitorLeadServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_sets_agent_and_status_and_logs_activity(): void
    {
        $owner = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $owner->id,
            'phone_number' => '+6281234567890',
            'name' => 'Budi',
            'status' => 'active',
        ]);

        $service = new LiveMonitorLeadService();
        $result = $service->claim($contact, $owner);

        $contact->refresh();

        $this->assertTrue($result['success']);
        $this->assertSame($owner->id, $contact->agent_id);
        $this->assertSame('claimed', $contact->status);
        $this->assertSame($owner->id, $contact->claimed_by);
        $this->assertNotNull($contact->claimed_at);
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'claim',
        ]);
    }

    public function test_release_clears_assignment_and_sets_unclaimed_status(): void
    {
        $owner = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $owner->id,
            'phone_number' => '+6281234567891',
            'name' => 'Sari',
            'status' => 'claimed',
            'agent_id' => $owner->id,
            'agent_name' => $owner->name,
            'claimed_by' => $owner->id,
            'claimed_at' => now(),
        ]);

        $service = new LiveMonitorLeadService();
        $result = $service->release($contact, $owner);

        $contact->refresh();

        $this->assertTrue($result['success']);
        $this->assertNull($contact->agent_id);
        $this->assertSame('unclaimed', $contact->status);
        $this->assertNull($contact->claimed_at);
        $this->assertNotNull($contact->released_at);
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'release',
        ]);
    }

    public function test_transfer_creates_pending_request_for_target_agent(): void
    {
        $owner = User::factory()->create();
        $target = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $owner->id,
            'phone_number' => '+6281234567892',
            'name' => 'Dina',
            'status' => 'claimed',
            'agent_id' => $owner->id,
            'agent_name' => $owner->name,
            'claimed_by' => $owner->id,
            'claimed_at' => now(),
        ]);

        $service = new LiveMonitorLeadService();
        $result = $service->transfer($contact, $owner, $target->id);

        $contact->refresh();

        $this->assertTrue($result['success']);
        $this->assertSame($owner->id, $contact->agent_id);
        $this->assertSame('claimed', $contact->status);
        $this->assertSame('pending', $contact->transfer_status);
        $this->assertSame($target->id, $contact->transfer_requested_to);
        $this->assertSame($owner->id, $contact->transfer_requested_by);
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'transfer',
        ]);
    }

    public function test_approve_transfer_assigns_target_agent_and_clears_pending_state(): void
    {
        $owner = User::factory()->create();
        $target = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $owner->id,
            'phone_number' => '+6281234567893',
            'name' => 'Rina',
            'status' => 'claimed',
            'agent_id' => $owner->id,
            'agent_name' => $owner->name,
            'claimed_by' => $owner->id,
            'claimed_at' => now(),
            'transfer_status' => 'pending',
            'transfer_requested_to' => $target->id,
            'transfer_requested_by' => $owner->id,
            'transfer_requested_at' => now(),
        ]);

        $service = new LiveMonitorLeadService();
        $result = $service->approveTransfer($contact, $target);

        $contact->refresh();

        $this->assertTrue($result['success']);
        $this->assertSame($target->id, $contact->agent_id);
        $this->assertSame($target->id, $contact->claimed_by);
        $this->assertSame('claimed', $contact->status);
        $this->assertNull($contact->transfer_status);
        $this->assertNull($contact->transfer_requested_to);
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'transfer_approved',
        ]);
    }

    public function test_reject_transfer_keeps_current_agent_and_clears_pending_state(): void
    {
        $owner = User::factory()->create();
        $target = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $owner->id,
            'phone_number' => '+6281234567894',
            'name' => 'Tono',
            'status' => 'claimed',
            'agent_id' => $owner->id,
            'agent_name' => $owner->name,
            'claimed_by' => $owner->id,
            'claimed_at' => now(),
            'transfer_status' => 'pending',
            'transfer_requested_to' => $target->id,
            'transfer_requested_by' => $owner->id,
            'transfer_requested_at' => now(),
        ]);

        $service = new LiveMonitorLeadService();
        $result = $service->rejectTransfer($contact, $target);

        $contact->refresh();

        $this->assertTrue($result['success']);
        $this->assertSame($owner->id, $contact->agent_id);
        $this->assertSame($owner->id, $contact->claimed_by);
        $this->assertNull($contact->transfer_status);
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'transfer_rejected',
        ]);
    }
}
