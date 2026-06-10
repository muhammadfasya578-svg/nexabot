<?php

namespace Tests\Unit;

use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\WhatsappDevice;
use App\Services\Broadcast\BroadcastService;
use App\Services\Automation\WorkflowRunner;
use Tests\TestCase;

class TestableWorkflowRunner extends WorkflowRunner
{
    public function exposeReplaceVariables(string $template, array $context, ?Contact $contact, ?WhatsappDevice $device = null): string
    {
        return $this->replaceVariables($template, $context, $contact, $device);
    }
}

class BroadcastPersonalizationTest extends TestCase
{
    public function test_broadcast_personalize_content_replaces_my_phone_variants(): void
    {
        $device = new WhatsappDevice();
        $device->phone_number = '6281111111111';

        $broadcast = new Broadcast();
        $broadcast->message_content = 'Halo @name, silakan hubungi bot kami di @my-phone atau @my_phone atau {{my-phone}} atau {{my_phone}}';
        $broadcast->setRelation('device', $device);

        $service = new BroadcastService();
        $contactData = [
            'name' => 'Alice',
            'phone' => '6282222222222',
            'tag' => 'Premium',
        ];

        $result = $service->personalizeContent($broadcast, $contactData);

        $this->assertSame(
            'Halo Alice, silakan hubungi bot kami di 6281111111111 atau 6281111111111 atau 6281111111111 atau 6281111111111',
            $result
        );
    }

    public function test_workflow_runner_replaces_my_phone_variants(): void
    {
        $device = new WhatsappDevice();
        $device->phone_number = '6283333333333';

        $runner = new TestableWorkflowRunner();
        $context = [
            'text' => 'Halo bot',
        ];

        $result = $runner->exposeReplaceVariables(
            'Hubungi @my-phone atau {{my_phone}}',
            $context,
            null,
            $device
        );

        $this->assertSame('Hubungi 6283333333333 atau 6283333333333', $result);
    }
}
