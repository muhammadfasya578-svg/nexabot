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
use App\Services\Automation\WorkflowRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Package $businessPackage;
    protected Package $starterPackage;
    protected Automation $automation;
    protected WhatsappDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Packages
        $this->starterPackage = Package::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'description' => 'Starter package',
            'price' => 0,
            'features' => json_encode(['whatsapp_limit' => 1]),
        ]);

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

        // Create initial automation
        $this->automation = Automation::create([
            'user_id' => $this->user->id,
            'name' => 'Multi-condition Test Automation',
            'is_active' => true,
        ]);
    }

    /**
     * Test saving workflow with multiple conditions and actions.
     */
    public function test_save_workflow_with_multiple_conditions(): void
    {
        $payload = [
            'nodes' => [
                [
                    'id' => 'node_trigger',
                    'type' => 'message_received',
                    'configuration' => [],
                    'x' => 100,
                    'y' => 100,
                ],
                [
                    'id' => 'node_cond_0',
                    'type' => 'contains_text',
                    'configuration' => ['keyword' => 'harga, info'],
                    'x' => 100,
                    'y' => 250,
                ],
                [
                    'id' => 'node_cond_1',
                    'type' => 'has_tag',
                    'configuration' => ['tag' => 'VIP'],
                    'x' => 100,
                    'y' => 400,
                ],
                [
                    'id' => 'node_action_0',
                    'type' => 'send_message',
                    'configuration' => ['message' => 'Halo member VIP! Ini daftar harganya.', 'device_id' => $this->device->id],
                    'x' => 100,
                    'y' => 550,
                ]
            ],
            'connections' => [
                [
                    'sourceId' => 'node_trigger',
                    'targetId' => 'node_cond_0',
                    'sourcePort' => 'output',
                    'targetPort' => 'input',
                ],
                [
                    'sourceId' => 'node_cond_0',
                    'targetId' => 'node_cond_1',
                    'sourcePort' => 'yes',
                    'targetPort' => 'input',
                ],
                [
                    'sourceId' => 'node_cond_1',
                    'targetId' => 'node_action_0',
                    'sourcePort' => 'yes',
                    'targetPort' => 'input',
                ]
            ]
        ];

        $response = $this->actingAs($this->user)
            ->putJson(route('dashboard.automation.save', $this->automation->id), $payload);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify database records
        $this->assertDatabaseCount('automation_nodes', 4);
        $this->assertDatabaseCount('automation_connections', 3);

        $this->assertDatabaseHas('automation_nodes', [
            'node_id' => 'node_cond_1',
            'node_type' => 'has_tag',
        ]);
    }

    /**
     * Test that a starter-plan user is blocked from the automation feature by middleware.
     */
    public function test_save_workflow_package_validation_fails(): void
    {
        // Change user subscription to Starter (has no automation feature)
        $this->user->subscriptions()->delete();
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->starterPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $payload = [
            'nodes' => [
                [
                    'id' => 'node_trigger',
                    'type' => 'message_received',
                    'configuration' => [],
                    'x' => 100,
                    'y' => 100,
                ],
                [
                    'id' => 'node_cond_0',
                    'type' => 'contains_text',
                    'configuration' => ['keyword' => 'harga, info'],
                    'x' => 100,
                    'y' => 250,
                ]
            ],
            'connections' => [
                [
                    'sourceId' => 'node_trigger',
                    'targetId' => 'node_cond_0',
                    'sourcePort' => 'output',
                    'targetPort' => 'input',
                ]
            ]
        ];

        // Starter has no 'automation' feature → middleware blocks with feature_placeholder (200 HTML)
        $response = $this->actingAs($this->user)
            ->putJson(route('dashboard.automation.save', $this->automation->id), $payload);

        // middleware returns 200 with feature_placeholder view (not JSON 422)
        $response->assertStatus(200);
    }

    /**
     * Test sequential multiple condition execution with runner.
     */
    public function test_workflow_runner_evaluates_multiple_conditions_sequentially(): void
    {
        // 1. Save workflow
        $this->test_save_workflow_with_multiple_conditions();

        // 2. Create contact & execution context
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'VIP Customer',
            'phone_number' => '628999999999',
            'status' => 'active',
        ]);
        // Add VIP tag to contact
        $tag = \App\Models\ContactTag::create([
            'user_id' => $this->user->id,
            'name' => 'VIP',
        ]);
        $contact->tags()->attach($tag->id);

        $execution = AutomationExecution::create([
            'automation_id' => $this->automation->id,
            'status' => 'pending',
            'started_at' => now(),
        ]);

        // Run workflow runner directly with matching message
        $runner = new WorkflowRunner();
        $context = [
            'contact_id' => $contact->id,
            'device_id' => $this->device->id,
            'text' => 'Berapa harga produk ini?',
        ];

        $runner->run($execution, 'message_received', $context);

        // Refresh execution
        $execution->refresh();
        $this->assertEquals('completed', $execution->status);

        // Verify logs show traversal: trigger -> cond_0 -> cond_1 -> action_0
        $logs = AutomationLog::where('execution_id', $execution->id)->orderBy('id')->get();
        $this->assertCount(4, $logs);
        
        $this->assertEquals('node_trigger', $logs[0]->node_id);
        $this->assertEquals('node_cond_0', $logs[1]->node_id);
        $this->assertEquals('node_cond_1', $logs[2]->node_id);
        $this->assertEquals('node_action_0', $logs[3]->node_id);
    }

    /**
     * Test workflow runner stops execution early when one condition fails.
     */
    public function test_workflow_runner_stops_early_on_condition_mismatch(): void
    {
        $this->test_save_workflow_with_multiple_conditions();

        // Create contact WITHOUT VIP tag
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'device_id' => $this->device->id,
            'name' => 'Regular Customer',
            'phone_number' => '628999999999',
            'status' => 'active',
        ]);

        $execution = AutomationExecution::create([
            'automation_id' => $this->automation->id,
            'status' => 'pending',
            'started_at' => now(),
        ]);

        $runner = new WorkflowRunner();
        $context = [
            'contact_id' => $contact->id,
            'device_id' => $this->device->id,
            'text' => 'Berapa harga produk ini?', // Matches contains_text, but contact does not have VIP tag
        ];

        $runner->run($execution, 'message_received', $context);

        $execution->refresh();
        $this->assertEquals('completed', $execution->status);

        // Verify logs only go up to node_cond_1 (fails there, does NOT reach action_0)
        $logs = AutomationLog::where('execution_id', $execution->id)->orderBy('id')->get();
        $this->assertCount(3, $logs);
        
        $this->assertEquals('node_trigger', $logs[0]->node_id);
        $this->assertEquals('node_cond_0', $logs[1]->node_id);
        $this->assertEquals('node_cond_1', $logs[2]->node_id);
    }
}
