<?php

namespace Tests\Feature;

use App\Http\Controllers\LiveMonitorController;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LiveMonitorControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_updates_agent_and_activity(): void
    {
        $user = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Budi',
            'phone_number' => '6281234567890',
        ]);

        $this->actingAs($user);

        $request = Request::create('/live-monitor/contacts/' . $contact->id . '/claim', 'POST');
        $controller = new LiveMonitorController(app(\App\Services\LiveMonitorLeadService::class));
        $response = $controller->claim($request, $contact);

        $this->assertEquals(200, $response->getStatusCode());
        $contact->refresh();
        $this->assertEquals($user->id, $contact->agent_id);
        $this->assertEquals($user->name, $contact->agent_name);
        $this->assertNotNull($contact->claimed_at);
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'claim',
        ]);
    }

    public function test_release_clears_agent_and_sets_activity(): void
    {
        $user = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Sari',
            'phone_number' => '6289876543210',
            'agent_id' => $user->id,
            'agent_name' => $user->name,
            'claimed_at' => now(),
        ]);

        $this->actingAs($user);

        $request = Request::create('/live-monitor/contacts/' . $contact->id . '/release', 'POST');
        $controller = new LiveMonitorController(app(\App\Services\LiveMonitorLeadService::class));
        $response = $controller->release($request, $contact);

        $this->assertEquals(200, $response->getStatusCode());
        $contact->refresh();
        $this->assertNull($contact->agent_id);
        $this->assertNull($contact->agent_name);
        $this->assertNotNull($contact->released_at);
        $this->assertDatabaseHas('contact_activities', [
            'contact_id' => $contact->id,
            'activity_type' => 'release',
        ]);
    }
}
