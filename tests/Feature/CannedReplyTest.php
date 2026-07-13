<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\CannedReply;
use App\Models\Package;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CannedReplyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Create User
        $this->user = User::create([
            'name' => 'CS Agent',
            'email' => 'cs@nexabot.click',
            'google_id' => 'cs-google-123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Create Package & active subscription so dashboard routes are accessible
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);
    }

    public function test_index_seeds_and_returns_default_replies_when_empty()
    {
        $response = $this->actingAs($this->user)
            ->getJson(route('dashboard.canned-replies.index'));

        $response->assertStatus(200);
        $response->assertJsonCount(3);
        $response->assertJsonFragment(['shortcut' => 'halo']);
        $response->assertJsonFragment(['shortcut' => 'bayar']);
        $response->assertJsonFragment(['shortcut' => 'harga']);

        $this->assertDatabaseHas('canned_replies', [
            'user_id' => $this->user->id,
            'shortcut' => 'halo',
        ]);
    }

    public function test_store_creates_new_canned_reply()
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('dashboard.canned-replies.store'), [
                'shortcut' => 'promo',
                'text' => 'Diskon 50% khusus hari ini!',
            ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['shortcut' => 'promo']);

        $this->assertDatabaseHas('canned_replies', [
            'user_id' => $this->user->id,
            'shortcut' => 'promo',
            'text' => 'Diskon 50% khusus hari ini!',
        ]);
    }

    public function test_store_validates_shortcut_uniqueness_for_user()
    {
        // First creation
        CannedReply::create([
            'user_id' => $this->user->id,
            'shortcut' => 'duplicate',
            'text' => 'Some text',
        ]);

        // Attempting to duplicate
        $response = $this->actingAs($this->user)
            ->postJson(route('dashboard.canned-replies.store'), [
                'shortcut' => 'duplicate',
                'text' => 'Other text',
            ]);

        $response->assertStatus(422);
    }

    public function test_destroy_deletes_canned_reply()
    {
        $reply = CannedReply::create([
            'user_id' => $this->user->id,
            'shortcut' => 'delete-me',
            'text' => 'Delete me content',
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('dashboard.canned-replies.destroy', $reply));

        $response->assertStatus(200);
        $this->assertDatabaseMissing('canned_replies', [
            'id' => $reply->id,
        ]);
    }

    public function test_destroy_prevents_deleting_other_users_reply()
    {
        $otherUser = User::create([
            'name' => 'Other Agent',
            'email' => 'other@nexabot.click',
            'status' => 'active',
        ]);

        $reply = CannedReply::create([
            'user_id' => $otherUser->id,
            'shortcut' => 'other-reply',
            'text' => 'Other text',
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('dashboard.canned-replies.destroy', $reply));

        $response->assertStatus(403);
    }
}
