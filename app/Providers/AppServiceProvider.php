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

        // Auto run migrations if database columns are missing
        try {
            $hasSettings = \Illuminate\Support\Facades\Schema::hasTable('ai_settings');
            $hasColumn = $hasSettings && \Illuminate\Support\Facades\Schema::hasColumn('ai_settings', 'knowledge_source');
            
            $migrationsTableExists = \Illuminate\Support\Facades\Schema::hasTable('migrations');
            $pendingMigrationMissing = false;
            $migrations = [];
            
            if ($migrationsTableExists) {
                $migrations = \Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->toArray();
                if (!in_array('2026_06_03_150000_add_data_ai_type_to_knowledge_sources', $migrations) ||
                    !in_array('2026_06_03_010000_make_device_id_nullable_in_ai_usage_logs', $migrations)) {
                    $pendingMigrationMissing = true;
                }
            }
            
            // Write database status for agent debugging
            $statusData = [
                'time' => date('Y-m-d H:i:s'),
                'ai_settings_exists' => $hasSettings,
                'knowledge_source_exists' => $hasColumn,
                'pending_migration_missing' => $pendingMigrationMissing,
                'migrations_count' => count($migrations),
                'migrations' => $migrations,
                'ai_settings_columns' => $hasSettings ? \Illuminate\Support\Facades\Schema::getColumnListing('ai_settings') : [],
                'knowledge_sources_columns' => \Illuminate\Support\Facades\Schema::hasTable('knowledge_sources') ? \Illuminate\Support\Facades\Schema::getColumnListing('knowledge_sources') : [],
            ];
            
            if (($hasSettings && !$hasColumn) || $pendingMigrationMissing) {
                \Illuminate\Support\Facades\Log::info('Auto-running migrations: columns or enum missing');
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            }

            // Check if queue restart file exists
            $restartFile = base_path('trigger_restart.txt');
            if (file_exists($restartFile)) {
                @unlink($restartFile);
                \Illuminate\Support\Facades\Artisan::call('queue:restart');
                \Illuminate\Support\Facades\Log::info('Queue worker restart triggered via AppServiceProvider file check.');
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Auto-migration/Restart error: ' . $e->getMessage());
        }
    }
}
