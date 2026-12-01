<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AI\GeminiAIService;
use App\Services\Knowledge\KnowledgeBaseService;
use App\Services\Broadcast\BroadcastService;
use App\Services\Automation\AutomationService;
use App\Models\UserAIConnection;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Services\AI\Providers\GeminiProvider;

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
            \App\Services\ManualPaymentService::class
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
        // Register Super Admin bypass gate
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        // Force HTTPS in production or behind SSL proxy
        if (str_starts_with(config('app.url'), 'https://') || (request()->header('x-forwarded-proto') === 'https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Prevent broken styles when Vite dev server hot file is present but unreachable/incompatible
        if (!app()->runningInConsole() && file_exists(public_path('hot'))) {
            $hotUrl = trim((string) @file_get_contents(public_path('hot')));
            $hotHost = parse_url($hotUrl, PHP_URL_HOST);
            $reqHost = request()->getHost();

            $isMixedContent = (request()->isSecure() || request()->header('x-forwarded-proto') === 'https') && str_starts_with($hotUrl, 'http://');
            $isPublicDomain = in_array($reqHost, ['nexabot.ti-project.site', 'www.nexabot.ti-project.site', 'nexabot.click', 'www.nexabot.click'], true);
            $isHostMismatch = $hotHost && $hotHost !== $reqHost;

            if ($isPublicDomain || $isMixedContent || $isHostMismatch) {
                \Illuminate\Support\Facades\Vite::useHotFile(storage_path('framework/cache/vite.hot'));
            }
        }

        // Auto-patch storage link if missing or broken
        try {
            $linkPath = public_path('storage');
            $targetPath = storage_path('app/public');
            
            if (file_exists($linkPath) && !is_link($linkPath)) {
                @rename($linkPath, $linkPath . '_backup_' . time());
            }

            if (!file_exists($linkPath)) {
                if (is_link($linkPath)) {
                    @unlink($linkPath);
                }
                if (!file_exists($targetPath)) {
                    @mkdir($targetPath, 0755, true);
                }
                @symlink($targetPath, $linkPath);
                \Illuminate\Support\Facades\Log::info("AppServiceProvider: programmatically linked {$targetPath} to {$linkPath}");
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('AppServiceProvider: Failed to auto-link storage: ' . $e->getMessage());
        }

        // Eager load commonly needed relationships
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(!app()->isLocal());

        // Custom pagination view
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // Auto run migrations if database columns are missing
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('knowledge_sources')) {
                $missingColumns = [];
                $table = 'knowledge_sources';
                if (!\Illuminate\Support\Facades\Schema::hasColumn($table, 'media_type')) {
                    $missingColumns[] = 'media_type';
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn($table, 'media_file')) {
                    $missingColumns[] = 'media_file';
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn($table, 'media_url')) {
                    $missingColumns[] = 'media_url';
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn($table, 'media_caption')) {
                    $missingColumns[] = 'media_caption';
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn($table, 'media_file_size')) {
                    $missingColumns[] = 'media_file_size';
                }

                if (!empty($missingColumns)) {
                    \Illuminate\Support\Facades\Log::info('AppServiceProvider: Adding missing media columns to knowledge_sources table programmatically.', ['columns' => $missingColumns]);
                    \Illuminate\Support\Facades\Schema::table($table, function (\Illuminate\Database\Schema\Blueprint $bp) use ($missingColumns) {
                        if (in_array('media_type', $missingColumns)) {
                            $bp->string('media_type')->default('text')->after('type');
                        }
                        if (in_array('media_file', $missingColumns)) {
                            $bp->string('media_file')->nullable()->after('answer');
                        }
                        if (in_array('media_url', $missingColumns)) {
                            $bp->string('media_url', 2048)->nullable()->after('media_file');
                        }
                        if (in_array('media_caption', $missingColumns)) {
                            $bp->string('media_caption', 1000)->nullable()->after('media_url');
                        }
                        if (in_array('media_file_size', $missingColumns)) {
                            $bp->integer('media_file_size')->default(0)->after('media_caption');
                        }
                    });
                }
            }

            $hasSettings = \Illuminate\Support\Facades\Schema::hasTable('ai_settings');
            $hasColumn = $hasSettings && \Illuminate\Support\Facades\Schema::hasColumn('ai_settings', 'knowledge_source');
            
            $migrationsTableExists = \Illuminate\Support\Facades\Schema::hasTable('migrations');
            $pendingMigrationMissing = false;
            $migrations = [];
            
            if ($migrationsTableExists) {
                $migrations = \Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->toArray();
                if (!in_array('2026_06_03_150000_add_data_ai_type_to_knowledge_sources', $migrations) ||
                    !in_array('2026_06_03_010000_make_device_id_nullable_in_ai_usage_logs', $migrations) ||
                    !in_array('2026_06_12_000000_add_media_fields_to_knowledge_sources', $migrations)) {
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

            // Temporary test block
            $testFile = base_path('trigger_test.txt');
            if (file_exists($testFile)) {
                @unlink($testFile);
                \Illuminate\Support\Facades\Log::info('Running programmatic AI pipeline test...');
                try {
                    $user = \App\Models\User::find(48);
                    if (!$user) {
                        \Illuminate\Support\Facades\Log::warning('[Test] User 48 not found.');
                    } else {
                        // Use the primary BYOK connection (not fallback_api_key which may be empty).
                        $connection = \App\Models\UserAIConnection::where('user_id', 48)
                            ->where('is_active', true)
                            ->first();

                        if (!$connection || empty($connection->api_key)) {
                            \Illuminate\Support\Facades\Log::warning('[Test] No active BYOK connection with api_key for user 48. Falling back to platform Gemini.');
                            $driver = \App\Services\AI\Providers\GeminiProvider::forPlatformFallback();
                            $apiKeyMasked = 'platform-gemini';
                            $modelUsed    = $driver->getModel();
                        } else {
                            $driver = \App\Services\AI\Providers\BYOK\BYOKProviderManager::makeDriver($connection);
                            $apiKeyMasked = substr($connection->api_key, 0, 12) . '...' . substr($connection->api_key, -4);
                            $modelUsed    = $connection->model_name ?? $connection->selected_model ?? 'unknown';
                        }

                        \Illuminate\Support\Facades\Log::info('[Test] Driver instantiated', [
                            'driver'    => get_class($driver),
                            'model'     => $modelUsed,
                            'api_key'   => $apiKeyMasked,
                        ]);

                        $setting      = $user->aiSetting;
                        $systemPrompt = $setting->system_prompt ?? 'You are a helpful assistant.';

                        $conversation = \App\Models\Conversation::where('user_id', 48)->latest('id')->first();
                        if ($conversation) {
                            $promptData = \App\Services\AI\PromptBuilder::buildPrompt(
                                $systemPrompt,
                                $conversation,
                                10,   // limit history to 10 messages for the test
                                2000  // tight char limit to avoid payload bloat
                            );
                            \Illuminate\Support\Facades\Log::info('[Test] buildPrompt output (truncated):', [
                                'history_count' => count($promptData['message_history']),
                                'system_len'    => strlen($promptData['system_prompt']),
                            ]);
                        } else {
                            \Illuminate\Support\Facades\Log::warning('[Test] No conversation found for user 48 — using empty history.');
                            $promptData = ['system_prompt' => $systemPrompt, 'message_history' => []];
                        }

                        $res = $driver->generateResponse(
                            $promptData['system_prompt'],
                            $promptData['message_history'],
                            'hallo, tes koneksi AI.'
                        );

                        \Illuminate\Support\Facades\Log::info('[Test] SUCCESS — response received', [
                            'content'       => $res['content'] ?? '(empty)',
                            'total_tokens'  => $res['total_tokens'] ?? 0,
                            'model'         => $res['model'] ?? $modelUsed,
                        ]);
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('[Test] FAILED: ' . $e->getMessage(), [
                        'exception' => $e,
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Auto-migration/Restart error: ' . $e->getMessage());
        }
    }
}
