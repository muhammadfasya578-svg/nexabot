<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $adminUser;
    protected $normalUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles and permissions
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        // Create standard Super Admin
        $this->adminUser = User::where('email', 'admin@nexabot.click')->first();

        // Create a user with no client permissions
        $this->normalUser = User::factory()->create();
        $this->normalUser->assignRole('Support'); // Support has client.view, but not client.create / client.edit / client.delete
    }

    /**
     * Test client view list access.
     */
    public function test_view_clients_list_access()
    {
        // Support can view clients list
        $response = $this->actingAs($this->normalUser)
            ->get(route('admin.clients'));
        $response->assertStatus(200);

        // Guest is redirected
        \Illuminate\Support\Facades\Auth::logout();
        $response = $this->get(route('admin.clients'));
        $response->assertRedirect('/login');
    }

    /**
     * Test client creation.
     */
    public function test_create_client_with_activity_log()
    {
        Storage::fake('public');

        $logo = UploadedFile::fake()->create('company_logo.png', 100, 'image/png');

        $clientData = [
            'company_name' => 'PT. Inovasi Digital',
            'company_logo' => $logo,
            'owner_name' => 'Joko Anwar',
            'email' => 'joko@inovasi.com',
            'phone' => '08123456789',
            'website' => 'https://inovasi.com',
            'industry' => 'Technology',
            'address' => 'Sudirman No. 12',
            'city' => 'Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'country' => 'Indonesia',
            'postal_code' => '12190',
            'timezone' => 'Asia/Jakarta',
            'language' => 'id',
            'status' => 'active',
        ];

        // Standard user cannot create client
        $response = $this->actingAs($this->normalUser)
            ->post(route('admin.clients.store'), $clientData);
        $response->assertStatus(403);

        // Admin can create
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.clients.store'), $clientData);

        $response->assertRedirect(route('admin.clients'));
        
        // Assert client exists in database
        $this->assertDatabaseHas('clients', [
            'company_name' => 'PT. Inovasi Digital',
            'email' => 'joko@inovasi.com',
            'status' => 'active',
        ]);

        // Assert activity log is recorded
        $client = Client::where('email', 'joko@inovasi.com')->first();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminUser->id,
            'action' => 'Create Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
        ]);
    }

    /**
     * Test edit and update client.
     */
    public function test_edit_and_update_client_with_activity_log()
    {
        $client = Client::create([
            'company_name' => 'PT. Lama',
            'owner_name' => 'Budi',
            'email' => 'budi@lama.com',
            'phone' => '081222',
            'status' => 'trial',
        ]);

        $updateData = [
            'company_name' => 'PT. Baru',
            'owner_name' => 'Budi Updated',
            'email' => 'budi@lama.com', // same email
            'phone' => '081333',
            'status' => 'active',
        ];

        // Standard user cannot edit
        $response = $this->actingAs($this->normalUser)
            ->put(route('admin.clients.update', $client), $updateData);
        $response->assertStatus(403);

        // Admin can edit
        $response = $this->actingAs($this->adminUser)
            ->put(route('admin.clients.update', $client), $updateData);

        $response->assertRedirect(route('admin.clients'));
        
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'company_name' => 'PT. Baru',
            'owner_name' => 'Budi Updated',
            'status' => 'active',
        ]);

        // Assert activity log is recorded
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminUser->id,
            'action' => 'Edit Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
        ]);
    }

    /**
     * Test suspend client.
     */
    public function test_suspend_client_records_reason()
    {
        $client = Client::create([
            'company_name' => 'PT. Suspended Corp',
            'owner_name' => 'Riko',
            'email' => 'riko@suspended.com',
            'phone' => '08123',
            'status' => 'active',
        ]);

        $suspendData = [
            'reason' => 'Melanggar aturan pembayaran bulanan.',
        ];

        // Admin suspends client
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.clients.suspend', $client), $suspendData);

        $response->assertRedirect();
        
        $this->assertEquals(Client::STATUS_SUSPENDED, $client->fresh()->status);

        // Assert activity log is recorded with the correct reason
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminUser->id,
            'action' => 'Suspend Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
        ]);

        $log = ActivityLog::where('model_id', $client->id)->where('action', 'Suspend Client')->first();
        $this->assertNotNull($log);
        $this->assertEquals('Melanggar aturan pembayaran bulanan.', $log->changes['reason']);
    }

    /**
     * Test activate client.
     */
    public function test_activate_client()
    {
        $client = Client::create([
            'company_name' => 'PT. Suspended Corp',
            'owner_name' => 'Riko',
            'email' => 'riko@suspended.com',
            'phone' => '08123',
            'status' => 'suspended',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.clients.activate', $client));

        $response->assertRedirect();
        $this->assertEquals(Client::STATUS_ACTIVE, $client->fresh()->status);

        // Assert activity log is recorded
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminUser->id,
            'action' => 'Activate Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
        ]);
    }

    /**
     * Test soft delete client.
     */
    public function test_soft_delete_client()
    {
        $client = Client::create([
            'company_name' => 'PT. Delete Corp',
            'owner_name' => 'Riko',
            'email' => 'riko@delete.com',
            'phone' => '08123',
            'status' => 'active',
        ]);

        // Standard user cannot delete
        $response = $this->actingAs($this->normalUser)
            ->delete(route('admin.clients.destroy', $client));
        $response->assertStatus(403);

        // Admin can delete
        $response = $this->actingAs($this->adminUser)
            ->delete(route('admin.clients.destroy', $client));

        $response->assertRedirect(route('admin.clients'));
        
        // Assert soft deleted
        $this->assertSoftDeleted('clients', [
            'id' => $client->id,
        ]);

        // Assert activity log is recorded
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminUser->id,
            'action' => 'Delete Client',
            'model_type' => Client::class,
            'model_id' => $client->id,
        ]);
    }

    /**
     * Test export clients list.
     */
    public function test_export_clients()
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.clients.export', ['format' => 'csv']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="clients-export-' . date('Ymd') . '-' . substr(date('His'), 0, 2) . substr(date('His'), 2, 2) . substr(date('His'), 4, 2) . '.csv"');
    }

    /**
     * Test import clients list.
     */
    public function test_import_clients()
    {
        $csvContent = "\xEF\xBB\xBF" . "Company Name,Owner Name,Email,Phone,Website,Industry,City,Province,Country,Status\n" .
                      "PT. Import Satu,Owner Satu,satu@import.com,08122,https://satu.com,Retail,Bandung,Jawa Barat,Indonesia,active\n" .
                      "PT. Import Dua,Owner Dua,dua@import.com,08133,https://dua.com,Edutech,Surabaya,Jawa Timur,Indonesia,trial\n";

        $file = UploadedFile::fake()->createWithContent('clients.csv', $csvContent);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.clients.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('clients', [
            'company_name' => 'PT. Import Satu',
            'email' => 'satu@import.com',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('clients', [
            'company_name' => 'PT. Import Dua',
            'email' => 'dua@import.com',
            'status' => 'trial',
        ]);
    }

    /**
     * Test show syncs real-time status from linked user, and suspend/activate sync back to user.
     */
    public function test_client_show_and_status_sync_with_linked_user()
    {
        $user = User::factory()->create([
            'email' => 'sync-client@example.com',
            'status' => 'active',
        ]);

        $client = Client::create([
            'company_name' => 'PT. Sync Test',
            'owner_name' => 'Sync Owner',
            'email' => 'sync-client@example.com',
            'phone' => '08123456',
            'status' => 'suspended',
        ]);

        // Show page should reflect real-time user status (active)
        $showResponse = $this->actingAs($this->adminUser, 'admin')
            ->get(route('admin.clients.show', $client));
        $showResponse->assertStatus(200);
        $showResponse->assertViewHas('client', fn ($viewClient) => $viewClient->status === 'active');

        // Suspend should update both client and linked user
        $this->actingAs($this->adminUser, 'admin')
            ->post(route('admin.clients.suspend', $client), ['reason' => 'Test sync'])
            ->assertRedirect();

        $this->assertEquals('suspended', $client->fresh()->status);
        $this->assertEquals('suspended', $user->fresh()->status);

        // Activate should update both client and linked user
        $this->actingAs($this->adminUser, 'admin')
            ->post(route('admin.clients.activate', $client))
            ->assertRedirect();

        $this->assertEquals('active', $client->fresh()->status);
        $this->assertEquals('active', $user->fresh()->status);
    }
}
