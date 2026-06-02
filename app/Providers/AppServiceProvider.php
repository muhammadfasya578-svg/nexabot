<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AI\GeminiAIService;
use App\Services\Knowledge\KnowledgeBaseService;
use App\Services\Broadcast\BroadcastService;
use App\Services\Automation\AutomationService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Payment Services
        $this->app->bind(
            \App\Services\Contracts\PaymentServiceInterface::class,
            \App\Services\MidtransPaymentService::class
        );

        // AI Services
        $this->app->singleton(GeminiAIService::class, function () {
            return new GeminiAIService();
        });

        // Knowledge Base Service
        $this->app->singleton(KnowledgeBaseService::class, function ($app) {
            return new KnowledgeBaseService(
                $app->make(GeminiAIService::class)
            );
        });

        // Broadcast Service
        $this->app->singleton(BroadcastService::class, function () {
            return new BroadcastService();
        });

        // Automation Service
        $this->app->singleton(AutomationService::class, function () {
            return new AutomationService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS in production
        if (str_starts_with(config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Eager load commonly needed relationships
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(!app()->isLocal());

        // Custom pagination view
        \Illuminate\Pagination\Paginator::useBootstrapFive();
    }
}
