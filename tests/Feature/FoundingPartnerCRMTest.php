<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\FoundingPartnerRequest;
use App\Models\FoundingPartnerNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundingPartnerCRMTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles and permissions
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    /**
     * Test that guest/unauthorized user cannot access CRM.
     */
    public function test_guest_cannot_access_founding_partners_crm()
    {
        $response = $this->get(route('admin.founding-partners.index'));
        $response->assertRedirect('/login');
    }

    public function test_unauthorized_user_cannot_access_founding_partners_crm()
    {
        // Support user doesn't have partner.view permission
        $user = User::factory()->create();
        $user->assignRole('Support');

        $response = $this->actingAs($user)->get(route('admin.founding-partners.index'));
        $response->assertStatus(403);
    }

    /**
     * Test index page displays correct stats and lists requests.
     */
    public function test_authorized_user_can_view_dashboard_and_list()
    {
        $owner = User::factory()->create();
        $owner->assignRole('Owner'); // Owner has partner.view and partner.review

        $request = FoundingPartnerRequest::create([
            'company_name' => 'PT Test Corp',
            'pic_name' => 'John Doe',
            'email' => 'john@test.com',
            'whatsapp' => '08123456789',
            'cs_count' => 5,
            'leads_per_day' => 50,
            'status' => 'Waiting'
        ]);

        $response = $this->actingAs($owner)->get(route('admin.founding-partners.index'));
        
        $response->assertStatus(200);
        $response->assertSee('PT Test Corp');
        $response->assertSee('John Doe');
        $response->assertSee('Waiting');
    }

    /**
     * Test status updating.
     */
    public function test_authorized_user_can_update_status()
    {
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        $request = FoundingPartnerRequest::create([
            'company_name' => 'PT Test Corp',
            'pic_name' => 'John Doe',
            'email' => 'john@test.com',
            'whatsapp' => '08123456789',
            'status' => 'Waiting'
        ]);

        $response = $this->actingAs($owner)->post(route('admin.founding-partners.update-status', $request), [
            'status' => 'Review'
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        
        $this->assertEquals('Review', $request->refresh()->status);
        $this->assertCount(1, $request->notes);
        $this->assertStringContainsString('Status updated to Review', $request->notes->first()->note);
    }

    /**
     * Test meeting scheduling.
     */
    public function test_authorized_user_can_schedule_meeting()
    {
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        $request = FoundingPartnerRequest::create([
            'company_name' => 'PT Test Corp',
            'pic_name' => 'John Doe',
            'email' => 'john@test.com',
            'whatsapp' => '08123456789',
            'status' => 'Waiting'
        ]);

        $response = $this->actingAs($owner)->post(route('admin.founding-partners.schedule-meeting', $request), [
            'meeting_date' => '2026-07-10',
            'meeting_time' => '14:00',
            'meeting_location' => 'https://meet.google.com/abc-defg-hij',
            'meeting_notes' => 'Agenda kelayakan.'
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $request->refresh();
        $this->assertEquals('Meeting', $request->status);
        $this->assertEquals('2026-07-10', \Carbon\Carbon::parse($request->meeting_date)->format('Y-m-d'));
        $this->assertStringStartsWith('14:00', $request->meeting_time);
        $this->assertEquals('https://meet.google.com/abc-defg-hij', $request->meeting_location);
    }

    /**
     * Test note CRUD.
     */
    public function test_note_management_actions()
    {
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        $request = FoundingPartnerRequest::create([
            'company_name' => 'PT Test Corp',
            'pic_name' => 'John Doe',
            'email' => 'john@test.com',
            'whatsapp' => '08123456789',
            'status' => 'Waiting'
        ]);

        // 1. Add Note
        $response = $this->actingAs($owner)->post(route('admin.founding-partners.notes.store', $request), [
            'note' => 'Ini catatan test.'
        ]);

        $response->assertStatus(200);
        $this->assertCount(1, $request->notes);
        $note = $request->notes->first();
        $this->assertEquals('Ini catatan test.', $note->note);

        // 2. Edit Note
        $response = $this->actingAs($owner)->put(route('admin.founding-partners.notes.update', $note), [
            'note' => 'Catatan setelah diedit.'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Catatan setelah diedit.', $note->refresh()->note);

        // 3. Delete Note
        $response = $this->actingAs($owner)->delete(route('admin.founding-partners.notes.destroy', $note));
        $response->assertStatus(200);
        $this->assertCount(0, $request->refresh()->notes);
    }

    /**
     * Test export format.
     */
    public function test_export_download_csv()
    {
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        $response = $this->actingAs($owner)->get(route('admin.founding-partners.export', 'csv'));
        
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    /**
     * Test public submission stores correctly in DB.
     */
    public function test_public_submission_stores_correctly()
    {
        $response = $this->post(route('founding-partner.store'), [
            'partner_name' => 'Aditya Pratama',
            'partner_company' => 'PT Innovindo Jaya',
            'partner_email' => 'aditya@innovindo.co.id',
            'partner_whatsapp' => '08987654321',
            'partner_notes' => 'Integrasi bot dengan custom inventory system.'
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $this->assertDatabaseHas('founding_partner_requests', [
            'company_name' => 'PT Innovindo Jaya',
            'pic_name' => 'Aditya Pratama',
            'email' => 'aditya@innovindo.co.id',
            'whatsapp' => '08987654321',
            'joining_reason' => 'Integrasi bot dengan custom inventory system.'
        ]);
    }
}
