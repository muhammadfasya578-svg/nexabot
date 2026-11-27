<?php

namespace Tests\Unit;

use App\Models\AISetting;
use App\Models\AITemplate;
use App\Models\Broadcast;
use App\Models\KnowledgeBase;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappDevice;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3ABatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    private function createUserWithPackage(string $slug, array $userAttributes = []): User
    {
        $user = User::factory()->create($userAttributes);
        $package = Package::where('slug', $slug)->firstOrFail();

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        return $user;
    }

    public function test_user_has_feature_and_limits_delegate_to_entitlements(): void
    {
        $basic = $this->createUserWithPackage('basic');
        $pro = $this->createUserWithPackage('pro');
        $business = $this->createUserWithPackage('business');
        $smart = $this->createUserWithPackage('smart-admission');

        $this->assertFalse($basic->hasFeature('broadcast'));
        $this->assertFalse($basic->hasFeature('team_members'));
        $this->assertSame(1, $basic->whatsappDeviceLimit());
        $this->assertSame(1, $basic->teamMemberLimit());

        $this->assertTrue($pro->hasFeature('broadcast'));
        $this->assertTrue($pro->hasFeature('team_members'));
        $this->assertSame(2, $pro->whatsappDeviceLimit());
        $this->assertSame(3, $pro->teamMemberLimit());

        $this->assertTrue($business->hasFeature('followup_adaptive_ai'));
        $this->assertSame(5, $business->whatsappDeviceLimit());
        $this->assertSame(10, $business->teamMemberLimit());

        $this->assertTrue($smart->hasFeature('broadcast'));
        $this->assertFalse($smart->hasFeature('team_members'));
        $this->assertSame(5, $smart->whatsappDeviceLimit());
    }

    public function test_provision_starter_subscription_resolves_basic_via_alias(): void
    {
        $user = User::factory()->create();
        $user->provisionStarterSubscription();

        $this->assertSame('basic', $user->activeSubscription()?->package?->slug);
    }

    public function test_ai_setting_daily_limit_respects_matrix_and_removes_user_9_bypass(): void
    {
        $basicUser9 = $this->createUserWithPackage('basic', ['id' => 9]);
        $setting9 = AISetting::create(['user_id' => $basicUser9->id]);
        $this->assertSame(50, $setting9->getDailyLimit());

        $proUser = $this->createUserWithPackage('pro');
        $proSetting = AISetting::create(['user_id' => $proUser->id]);
        $this->assertSame(1000, $proSetting->getDailyLimit());

        $bizUser = $this->createUserWithPackage('business');
        $bizSetting = AISetting::create(['user_id' => $bizUser->id]);
        $this->assertSame(999999, $bizSetting->getDailyLimit());

        // User without platform subscription + active AI add-on => 999999
        $noSubWithAi = User::factory()->create(['ai_expired_at' => now()->addDays(15)]);
        $noSubSetting = AISetting::create(['user_id' => $noSubWithAi->id]);
        $this->assertSame(999999, $noSubSetting->getDailyLimit());

        // User with local AI server => 999999
        $localServerUser = $this->createUserWithPackage('basic');
        $localSetting = new AISetting();
        $localSetting->setRawAttributes(['user_id' => $localServerUser->id, 'ai_engine' => 'nexabot_ai_server']);
        $localSetting->setRelation('user', $localServerUser);
        $this->assertSame(999999, $localSetting->getDailyLimit());
    }

    public function test_knowledge_base_limits_match_final_matrix(): void
    {
        $basic = $this->createUserWithPackage('basic');
        $kbBasic = KnowledgeBase::create(['user_id' => $basic->id, 'name' => 'Basic KB']);
        $this->assertSame(20, $kbBasic->getMaxDocuments());
        $this->assertSame(104857600, $kbBasic->getMaxStorage());
        $this->assertSame(2000, $kbBasic->getMaxChunks());

        $pro = $this->createUserWithPackage('pro');
        $kbPro = KnowledgeBase::create(['user_id' => $pro->id, 'name' => 'Pro KB']);
        $this->assertSame(200, $kbPro->getMaxDocuments());
        $this->assertSame(2147483648, $kbPro->getMaxStorage());
        $this->assertSame(20000, $kbPro->getMaxChunks());

        $biz = $this->createUserWithPackage('business');
        $kbBiz = KnowledgeBase::create(['user_id' => $biz->id, 'name' => 'Biz KB']);
        $this->assertSame(999999, $kbBiz->getMaxDocuments());
        $this->assertSame(999999 * 1024 * 1024 * 1024, $kbBiz->getMaxStorage());
        $this->assertSame(999999, $kbBiz->getMaxChunks());

        $smart = $this->createUserWithPackage('smart-admission');
        $kbSmart = KnowledgeBase::create(['user_id' => $smart->id, 'name' => 'Smart KB']);
        $this->assertSame(200, $kbSmart->getMaxDocuments());
        $this->assertSame(104857600, $kbSmart->getMaxStorage());
        $this->assertSame(20000, $kbSmart->getMaxChunks());
    }

    public function test_ai_template_resolve_tier_level_supports_aliases_and_legacy(): void
    {
        $this->assertSame(1, AITemplate::resolveTierLevel('basic'));
        $this->assertSame(1, AITemplate::resolveTierLevel('starter'));
        $this->assertSame(2, AITemplate::resolveTierLevel('pro'));
        $this->assertSame(2, AITemplate::resolveTierLevel('pro-ai'));
        $this->assertSame(2, AITemplate::resolveTierLevel('professional'));
        $this->assertSame(3, AITemplate::resolveTierLevel('business'));
        $this->assertSame(3, AITemplate::resolveTierLevel('business-ai'));
        $this->assertSame(3, AITemplate::resolveTierLevel('enterprise'));
        $this->assertSame(4, AITemplate::resolveTierLevel('smart-admission'));
    }

    public function test_broadcast_is_locked_by_package_uses_entitlements(): void
    {
        $basic = $this->createUserWithPackage('basic');
        $basicDevice = WhatsappDevice::create([
            'user_id' => $basic->id,
            'session_name' => 'sess_basic',
            'status' => 'connected',
        ]);
        $basicBroadcast = Broadcast::create([
            'user_id' => $basic->id,
            'subscription_id' => $basic->activeSubscription()->id,
            'device_id' => $basicDevice->id,
            'campaign_name' => 'Test Basic',
            'message_content' => 'Hi',
            'total_recipients' => 10,
        ]);
        $this->assertTrue($basicBroadcast->isLockedByPackage());

        $pro = $this->createUserWithPackage('pro');
        $proDevice = WhatsappDevice::create([
            'user_id' => $pro->id,
            'session_name' => 'sess_pro',
            'status' => 'connected',
        ]);
        $proBroadcastOk = Broadcast::create([
            'user_id' => $pro->id,
            'subscription_id' => $pro->activeSubscription()->id,
            'device_id' => $proDevice->id,
            'campaign_name' => 'Test Pro OK',
            'message_content' => 'Hi',
            'total_recipients' => 500,
        ]);
        $this->assertFalse($proBroadcastOk->isLockedByPackage());
    }
}
