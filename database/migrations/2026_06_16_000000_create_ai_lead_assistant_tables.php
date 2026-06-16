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
        // 1. Create ai_lead_assistant_settings table
        if (!Schema::hasTable('ai_lead_assistant_settings')) {
            Schema::create('ai_lead_assistant_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->boolean('enabled')->default(false);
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
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }

        // 2. Add recommendation columns to contacts table
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'ai_recommended_status')) {
                $table->string('ai_recommended_status')->nullable()->after('lead_value');
            }
            if (!Schema::hasColumn('contacts', 'ai_confidence')) {
                $table->integer('ai_confidence')->nullable()->after('ai_recommended_status');
            }
            if (!Schema::hasColumn('contacts', 'ai_recommendation_reason')) {
                $table->text('ai_recommendation_reason')->nullable()->after('ai_confidence');
            }
            if (!Schema::hasColumn('contacts', 'ai_recommendation_status')) {
                $table->string('ai_recommendation_status')->default('none')->after('ai_recommendation_reason'); // none, pending, approved, ignored
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_lead_assistant_settings');

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn([
                'ai_recommended_status',
                'ai_confidence',
                'ai_recommendation_reason',
                'ai_recommendation_status'
            ]);
        });
    }
};
