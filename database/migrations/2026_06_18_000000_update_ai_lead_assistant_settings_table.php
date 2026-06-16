<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_lead_assistant_settings', function (Blueprint $table) {
            // Add new dynamic pipeline settings
            if (!Schema::hasColumn('ai_lead_assistant_settings', 'min_confidence')) {
                $table->integer('min_confidence')->default(75)->after('enabled');
            }
            if (!Schema::hasColumn('ai_lead_assistant_settings', 'analyze_chat_history')) {
                $table->boolean('analyze_chat_history')->default(true)->after('min_confidence');
            }
            if (!Schema::hasColumn('ai_lead_assistant_settings', 'analyze_latest_message')) {
                $table->boolean('analyze_latest_message')->default(true)->after('analyze_chat_history');
            }
            if (!Schema::hasColumn('ai_lead_assistant_settings', 'analyze_customer_intent')) {
                $table->boolean('analyze_customer_intent')->default(true)->after('analyze_latest_message');
            }
            if (!Schema::hasColumn('ai_lead_assistant_settings', 'analyze_pipeline_status')) {
                $table->boolean('analyze_pipeline_status')->default(true)->after('analyze_customer_intent');
            }

            // Drop legacy static columns if they exist
            $legacyColumns = [
                'auto_analyze_chat',
                'rec_lead_status',
                'detect_closing',
                'detect_negotiation',
                'detect_cancelled',
                'detect_prospect',
                'show_ai_confidence',
                'auto_create_lead',
                'closing_keywords',
                'cancelled_keywords',
                'follow_up_days'
            ];

            foreach ($legacyColumns as $col) {
                if (Schema::hasColumn('ai_lead_assistant_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_lead_assistant_settings', function (Blueprint $table) {
            $table->dropColumn([
                'min_confidence',
                'analyze_chat_history',
                'analyze_latest_message',
                'analyze_customer_intent',
                'analyze_pipeline_status'
            ]);

            // Recreate legacy columns
            $table->boolean('auto_analyze_chat')->default(true);
            $table->boolean('rec_lead_status')->default(true);
            $table->boolean('detect_closing')->default(true);
            $table->boolean('detect_negotiation')->default(true);
            $table->boolean('detect_cancelled')->default(true);
            $table->boolean('detect_prospect')->default(true);
            $table->boolean('show_ai_confidence')->default(true);
            $table->boolean('auto_create_lead')->default(false);
            $table->text('closing_keywords')->nullable();
            $table->text('cancelled_keywords')->nullable();
            $table->integer('follow_up_days')->default(3);
        });
    }
};
