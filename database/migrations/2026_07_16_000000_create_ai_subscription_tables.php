<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates the AI Subscription system tables.
     * These are COMPLETELY SEPARATE from existing platform subscription tables.
     * No existing tables are modified or dropped.
     */
    public function up(): void
    {
        // ─── 1. AI Plans Table ───────────────────────────────────────────
        if (!Schema::hasTable('ai_plans')) {
            Schema::create('ai_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name');                          // AI Core, AI Standard, etc.
                $table->string('slug')->unique();                // ai-core, ai-standard, etc.
                $table->text('description')->nullable();
                $table->unsignedBigInteger('price');             // Price in IDR (e.g., 49000)
                $table->unsignedInteger('duration_days')->default(30);
                
                // Feature flags
                $table->boolean('has_ai_chat')->default(true);
                $table->boolean('has_ai_auto_reply')->default(true);
                $table->boolean('has_faq')->default(true);
                $table->boolean('has_knowledge_base')->default(true);
                $table->boolean('has_basic_prompt')->default(true);
                $table->boolean('has_ai_reply_suggestions')->default(false);
                $table->boolean('has_ai_memory')->default(false);
                $table->boolean('has_conversation_context')->default(false);
                $table->boolean('has_translation')->default(false);
                $table->boolean('has_summary')->default(false);
                $table->boolean('has_vision_ai')->default(false);
                $table->boolean('has_ocr')->default(false);
                $table->boolean('has_document_reader')->default(false);
                $table->boolean('has_invoice_reader')->default(false);
                $table->boolean('has_screenshot_reader')->default(false);
                $table->boolean('has_product_image_analysis')->default(false);
                $table->boolean('has_identity_card_reader')->default(false);
                $table->boolean('has_ai_lead_scoring')->default(false);
                $table->boolean('has_ai_sentiment_analysis')->default(false);
                $table->boolean('has_ai_business_insight')->default(false);
                $table->boolean('has_ai_recommendation_engine')->default(false);
                $table->boolean('has_dedicated_ai_resource')->default(false);
                $table->boolean('has_priority_processing')->default(false);
                $table->boolean('has_dedicated_ai_model')->default(false);
                $table->boolean('has_topup_credits')->default(false);

                // Limits
                $table->integer('vision_limit')->default(0);     // 0 = no vision, -1 = unlimited/flexible
                $table->integer('text_limit')->default(-1);      // -1 = unlimited
                
                // Status & display
                $table->enum('status', ['active', 'coming_soon', 'inactive'])->default('active');
                $table->boolean('is_popular')->default(false);
                $table->boolean('is_enterprise')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                
                $table->timestamps();
                
                $table->index('status');
                $table->index('sort_order');
            });
        }

        // ─── 2. AI Subscriptions Table ───────────────────────────────────
        if (!Schema::hasTable('ai_subscriptions')) {
            Schema::create('ai_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('ai_plan_id')->constrained('ai_plans')->onDelete('restrict');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('expired_at')->nullable();
                $table->enum('status', ['active', 'expired', 'cancelled', 'suspended'])->default('active');
                $table->boolean('auto_renew')->default(false);
                $table->timestamps();
                
                $table->index(['user_id', 'status']);
                $table->index('expired_at');
            });
        }

        // ─── 3. AI Usage Table ───────────────────────────────────────────
        if (!Schema::hasTable('ai_usage')) {
            Schema::create('ai_usage', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('ai_subscription_id')->nullable()->constrained('ai_subscriptions')->onDelete('set null');
                $table->enum('usage_type', ['text', 'vision']); // text or vision
                $table->string('feature')->nullable();           // e.g., 'ai_chat', 'ocr', 'invoice_reader'
                $table->string('model_used')->nullable();        // AI model used
                $table->unsignedInteger('tokens_used')->default(0);
                $table->text('metadata')->nullable();            // JSON metadata
                $table->timestamps();
                
                $table->index(['user_id', 'usage_type', 'created_at']);
                $table->index(['ai_subscription_id', 'usage_type']);
            });
        }

        // ─── 4. AI Transactions Table ────────────────────────────────────
        if (!Schema::hasTable('ai_transactions')) {
            Schema::create('ai_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('ai_plan_id')->constrained('ai_plans')->onDelete('restrict');
                $table->string('invoice_number')->unique();
                $table->string('reference')->nullable();
                $table->unsignedBigInteger('amount');
                $table->string('payment_method')->nullable();
                $table->string('payment_url')->nullable();
                $table->enum('status', ['pending', 'paid', 'failed', 'expired', 'refunded'])->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                
                $table->index(['user_id', 'status']);
                $table->index('invoice_number');
            });
        }

        // ─── 5. Seed AI Plans ────────────────────────────────────────────
        if (!app()->runningUnitTests()) {
            $plans = [
                [
                    'name' => 'AI Core',
                    'slug' => 'ai-core',
                    'description' => 'Paket dasar AI untuk chat otomatis dan auto reply. Cocok untuk bisnis yang baru mulai menggunakan AI.',
                    'price' => 49000,
                    'duration_days' => 30,
                    'has_ai_chat' => true,
                    'has_ai_auto_reply' => true,
                    'has_faq' => true,
                    'has_knowledge_base' => true,
                    'has_basic_prompt' => true,
                    'has_ai_reply_suggestions' => false,
                    'has_ai_memory' => false,
                    'has_conversation_context' => false,
                    'has_translation' => false,
                    'has_summary' => false,
                    'has_vision_ai' => false,
                    'has_ocr' => false,
                    'vision_limit' => 0,
                    'text_limit' => -1,
                    'status' => 'active',
                    'is_popular' => false,
                    'is_enterprise' => false,
                    'sort_order' => 1,
                ],
                [
                    'name' => 'AI Standard',
                    'slug' => 'ai-standard',
                    'description' => 'AI lebih cerdas dengan memory, context, dan suggestion. Termasuk 50 image analysis per bulan.',
                    'price' => 149000,
                    'duration_days' => 30,
                    'has_ai_chat' => true,
                    'has_ai_auto_reply' => true,
                    'has_faq' => true,
                    'has_knowledge_base' => true,
                    'has_basic_prompt' => true,
                    'has_ai_reply_suggestions' => true,
                    'has_ai_memory' => true,
                    'has_conversation_context' => true,
                    'has_translation' => true,
                    'has_summary' => true,
                    'has_vision_ai' => true,
                    'has_ocr' => false,
                    'has_document_reader' => false,
                    'has_invoice_reader' => false,
                    'has_screenshot_reader' => false,
                    'has_product_image_analysis' => false,
                    'has_identity_card_reader' => false,
                    'vision_limit' => 50,
                    'text_limit' => -1,
                    'status' => 'active',
                    'is_popular' => true,
                    'is_enterprise' => false,
                    'sort_order' => 2,
                ],
                [
                    'name' => 'AI Vision',
                    'slug' => 'ai-vision',
                    'description' => 'AI lengkap dengan Vision AI, OCR, dan semua reader. Termasuk 100 image analysis per bulan.',
                    'price' => 299000,
                    'duration_days' => 30,
                    'has_ai_chat' => true,
                    'has_ai_auto_reply' => true,
                    'has_faq' => true,
                    'has_knowledge_base' => true,
                    'has_basic_prompt' => true,
                    'has_ai_reply_suggestions' => true,
                    'has_ai_memory' => true,
                    'has_conversation_context' => true,
                    'has_translation' => true,
                    'has_summary' => true,
                    'has_vision_ai' => true,
                    'has_ocr' => true,
                    'has_document_reader' => true,
                    'has_invoice_reader' => true,
                    'has_screenshot_reader' => true,
                    'has_product_image_analysis' => true,
                    'has_identity_card_reader' => true,
                    'vision_limit' => 100,
                    'text_limit' => -1,
                    'status' => 'active',
                    'is_popular' => false,
                    'is_enterprise' => false,
                    'sort_order' => 3,
                ],
                [
                    'name' => 'AI Intelligence',
                    'slug' => 'ai-intelligence',
                    'description' => 'AI canggih dengan Lead Scoring, Sentiment Analysis, dan Business Insight. Coming Soon.',
                    'price' => 0,
                    'duration_days' => 30,
                    'has_ai_chat' => true,
                    'has_ai_auto_reply' => true,
                    'has_faq' => true,
                    'has_knowledge_base' => true,
                    'has_basic_prompt' => true,
                    'has_ai_reply_suggestions' => true,
                    'has_ai_memory' => true,
                    'has_conversation_context' => true,
                    'has_translation' => true,
                    'has_summary' => true,
                    'has_vision_ai' => true,
                    'has_ocr' => true,
                    'has_document_reader' => true,
                    'has_invoice_reader' => true,
                    'has_screenshot_reader' => true,
                    'has_product_image_analysis' => true,
                    'has_identity_card_reader' => true,
                    'has_ai_lead_scoring' => true,
                    'has_ai_sentiment_analysis' => true,
                    'has_ai_business_insight' => true,
                    'has_ai_recommendation_engine' => true,
                    'vision_limit' => 200,
                    'text_limit' => -1,
                    'status' => 'coming_soon',
                    'is_popular' => false,
                    'is_enterprise' => false,
                    'sort_order' => 4,
                ],
                [
                    'name' => 'AI Enterprise',
                    'slug' => 'ai-enterprise',
                    'description' => 'Solusi AI enterprise tanpa batas. Dedicated resource, priority processing, dan flexible credits.',
                    'price' => 1500000,
                    'duration_days' => 30,
                    'has_ai_chat' => true,
                    'has_ai_auto_reply' => true,
                    'has_faq' => true,
                    'has_knowledge_base' => true,
                    'has_basic_prompt' => true,
                    'has_ai_reply_suggestions' => true,
                    'has_ai_memory' => true,
                    'has_conversation_context' => true,
                    'has_translation' => true,
                    'has_summary' => true,
                    'has_vision_ai' => true,
                    'has_ocr' => true,
                    'has_document_reader' => true,
                    'has_invoice_reader' => true,
                    'has_screenshot_reader' => true,
                    'has_product_image_analysis' => true,
                    'has_identity_card_reader' => true,
                    'has_ai_lead_scoring' => true,
                    'has_ai_sentiment_analysis' => true,
                    'has_ai_business_insight' => true,
                    'has_ai_recommendation_engine' => true,
                    'has_dedicated_ai_resource' => true,
                    'has_priority_processing' => true,
                    'has_dedicated_ai_model' => true,
                    'has_topup_credits' => true,
                    'vision_limit' => -1,
                    'text_limit' => -1,
                    'status' => 'active',
                    'is_popular' => false,
                    'is_enterprise' => true,
                    'sort_order' => 5,
                ],
            ];

            foreach ($plans as $plan) {
                DB::table('ai_plans')->updateOrInsert(
                    ['slug' => $plan['slug']],
                    array_merge($plan, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );
            }

            // Migrate existing users with ai_expired_at to AI Standard plan
            if (Schema::hasColumn('users', 'ai_expired_at')) {
                $aiStandardPlan = DB::table('ai_plans')->where('slug', 'ai-standard')->first();
                if ($aiStandardPlan) {
                    $usersWithAi = DB::table('users')
                        ->whereNotNull('ai_expired_at')
                        ->where('ai_expired_at', '>', now())
                        ->get();

                    foreach ($usersWithAi as $user) {
                        // Check if user already has an ai_subscription
                        $existingAiSub = DB::table('ai_subscriptions')
                            ->where('user_id', $user->id)
                            ->where('status', 'active')
                            ->first();

                        if (!$existingAiSub) {
                            DB::table('ai_subscriptions')->insert([
                                'user_id' => $user->id,
                                'ai_plan_id' => $aiStandardPlan->id,
                                'started_at' => now(),
                                'expired_at' => $user->ai_expired_at,
                                'status' => 'active',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_usage');
        Schema::dropIfExists('ai_transactions');
        Schema::dropIfExists('ai_subscriptions');
        Schema::dropIfExists('ai_plans');
    }
};
