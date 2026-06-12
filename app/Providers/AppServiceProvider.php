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

            // Auto-update system prompt in the database to allow direct image analysis
            if ($hasSettings) {
                $settings = \Illuminate\Support\Facades\DB::table('ai_settings')->get();
                foreach ($settings as $setting) {
                    if (empty($setting->system_prompt)) continue;
                    
                    $prompt = $setting->system_prompt;
                    $updated = false;
                    
                    // Replace text-based prompt blocks
                    if (str_contains($prompt, 'tidak bisa melihat atau menganalisis gambar') || 
                        str_contains($prompt, 'Baik kak, terimakasih sudah mengirimkan fotonya') || 
                        str_contains($prompt, 'Mohon dipastikan ya kak, apakah foto yang dikirim merupakan surat gadai')) {
                        
                        // 1. Regex to remove/replace the "PENTING: RESPONS KETIKA CUSTOMER KIRIM FOTO/GAMBAR" block
                        $prompt = preg_replace(
                            '/━━━━━━━ PENTING: RESPONS KETIKA CUSTOMER KIRIM FOTO\/GAMBAR ━━━━━━━\s*Kamu adalah AI berbasis teks.*?(?=━━━━━━━|$)/s',
                            "━━━━━━━ PENTING: RESPONS KETIKA CUSTOMER KIRIM FOTO/GAMBAR ━━━━━━━\nKamu memiliki kemampuan penuh untuk melihat dan menganalisis foto/gambar yang dikirim oleh customer secara real-time.\nSetiap kali customer mengirim foto atau gambar, tanggapi secara fleksibel dan cerdas sesuai isi gambarnya:\n1. JANGAN PERNAH mengirim pesan template statis atau menanyakan ulang keaslian/konfirmasi gambar jika kamu sudah bisa melihat isinya.\n2. Analisis gambar tersebut secara langsung (misalnya: membaca teks/OCR, mendeteksi struk pembayaran, screenshot percakapan, foto barang perhiasan, dll).\n3. Jika gambar tersebut adalah surat gadai emas:\n   - Ekstrak berat emas, kadar, nama tempat gadai, dan nominal pinjaman.\n   - Hitung dan berikan estimasi harga beli serta sisa dana bersih yang diterima customer secara detail dan konkrit berdasarkan referensi harga bisnis Anda jika relevan.\n4. Jika gambar tersebut adalah bukti transfer/struk pembayaran:\n   - Konfirmasi penerimaan pembayaran dengan ramah dan informasikan bahwa tim akan segera memproses.\n5. Jika gambar tersebut adalah foto perhiasan/emas fisik atau screenshot lainnya:\n   - Berikan tanggapan yang relevan, bantu jawab pertanyaan mereka terkait gambar tersebut secara solutif dan bersahabat.\n6. Jawab secara langsung, ramah, dan proaktif tanpa kalimat tanya pembuka yang klise.\n\n",
                            $prompt
                        );
                        
                        // 2. Regex to remove/replace the secondary warning block at the bottom
                        $prompt = preg_replace(
                            '/‼️ INI ADALAH ATURAN NOMOR SATU YANG TIDAK BOLEH DILANGGAR ‼️.*?(?=━━━━━━━|$)/s',
                            "Kamu memiliki kemampuan untuk melihat dan menganalisis foto/gambar yang dikirim oleh customer. Analisis isi gambar/surat gadai tersebut secara langsung secara fleksibel sesuai jenis gambarnya, lalu berikan jawaban, penjelasan, atau estimasi konkrit secara proaktif seolah-olah customer menanyakannya secara langsung.\n\n",
                            $prompt
                        );

                        // 3. Standard str_replace cleanups
                        $prompt = str_replace(
                            'Kamu adalah AI berbasis teks dan tidak bisa melihat atau menganalisis gambar apapun.',
                            'Kamu memiliki kemampuan untuk melihat dan menganalisis gambar.',
                            $prompt
                        );
                        
                        $updated = true;
                    }
                    
                    if ($updated) {
                        \Illuminate\Support\Facades\DB::table('ai_settings')
                            ->where('id', $setting->id)
                            ->update(['system_prompt' => $prompt]);
                        \Illuminate\Support\Facades\Log::info("AppServiceProvider: Updated AI settings system prompt for ID {$setting->id} to allow direct image analysis.");
                    }
                }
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
