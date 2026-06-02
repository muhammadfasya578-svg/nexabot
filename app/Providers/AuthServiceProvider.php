<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use App\Models\Broadcast;
use App\Models\KnowledgeBase;
use App\Models\Automation;
use App\Models\WhatsappDevice;
use App\Models\Conversation;
use App\Models\Contact;
use App\Models\AISetting;
use App\Policies\BroadcastPolicy;
use App\Policies\KnowledgeBasePolicy;
use App\Policies\AutomationPolicy;
use App\Policies\DevicePolicy;
use App\Policies\ConversationPolicy;
use App\Policies\ContactPolicy;
use App\Policies\AISettingPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Broadcast::class => BroadcastPolicy::class,
        KnowledgeBase::class => KnowledgeBasePolicy::class,
        Automation::class => AutomationPolicy::class,
        WhatsappDevice::class => DevicePolicy::class,
        Conversation::class => ConversationPolicy::class,
        Contact::class => ContactPolicy::class,
        AISetting::class => AISettingPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
