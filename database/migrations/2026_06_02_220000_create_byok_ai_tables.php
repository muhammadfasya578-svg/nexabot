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
        Schema::create('user_ai_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider'); // 'openrouter', 'google', 'openai', 'anthropic', 'deepseek', 'openai_compatible'
            $table->text('api_key_encrypted');
            $table->string('selected_model')->nullable();
            $table->string('status')->default('disconnected'); // 'connected', 'invalid', 'disconnected'
            $table->string('custom_url')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'provider']);
        });

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->foreignId('active_connection_id')
                ->nullable()
                ->after('user_id')
                ->constrained('user_ai_connections')
                ->nullOnDelete();
            $table->integer('max_tokens')->default(300)->after('temperature');
            $table->integer('auto_reply_delay')->default(0)->after('is_enabled'); // in seconds
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropForeign(['active_connection_id']);
            $table->dropColumn(['active_connection_id', 'max_tokens', 'auto_reply_delay']);
        });

        Schema::dropIfExists('user_ai_connections');
    }
};
