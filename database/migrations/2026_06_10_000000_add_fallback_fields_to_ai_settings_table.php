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
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->string('fallback_provider')->nullable()->after('is_enabled');
            $table->string('fallback_model')->nullable()->after('fallback_provider');
            $table->text('fallback_api_key')->nullable()->after('fallback_model');
            $table->string('fallback_base_url')->nullable()->after('fallback_api_key');
            if (!Schema::hasColumn('ai_settings', 'context_limit')) {
                $table->integer('context_limit')->default(50)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn([
                'fallback_provider',
                'fallback_model',
                'fallback_api_key',
                'fallback_base_url',
            ]);
        });
    }
};
