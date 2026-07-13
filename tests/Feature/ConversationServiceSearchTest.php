<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationServiceSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_contact_name_phone_whatsapp_and_tags(): void
    {
        $user = User::factory()->create();

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'name' => 'Test Device',
            'phone' => '6281234567890',
            'session_name' => 'session_test_123',
            'status' => 'connected',
        ]);

        $contact = Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Budi Santoso',
            'phone_number' => '6281234567890',
            'whatsapp_lid' => '12345',
            'last_interaction' => now(),
        ]);

        $tag = ContactTag::create([
            'user_id' => $user->id,
            'name' => 'VIP Customer',
            'color' => '#10b981',
        ]);
        $contact->tags()->attach($tag->id);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'device_id' => $device->id,
            'last_message_at' => now(),
            'unread_count' => 0,
        ]);

        $service = app(ConversationService::class);

        $nameResults = $service->search($user->id, 'budi');
        $this->assertTrue($nameResults->contains('id', $conversation->id));

        $phoneResults = $service->search($user->id, '123456');
        $this->assertTrue($phoneResults->contains('id', $conversation->id));

        $whatsappResults = $service->search($user->id, '12345');
        $this->assertTrue($whatsappResults->contains('id', $conversation->id));

        $tagResults = $service->search($user->id, 'vip');
        $this->assertTrue($tagResults->contains('id', $conversation->id));
    }
}
