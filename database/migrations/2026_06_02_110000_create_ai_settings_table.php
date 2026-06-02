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
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('bot_name')->default('NexaBot Assistant');
            $table->enum('language', ['indonesian', 'english', 'malay', 'custom'])->default('indonesian');
            $table->longText('system_prompt')->default('You are a professional customer service assistant. Always answer politely and keep responses concise.');
            $table->decimal('temperature', 3, 2)->default(0.7); // 0.0 to 1.0
            $table->enum('response_length', ['short', 'medium', 'long'])->default('medium');
            $table->longText('fallback_message')->default('Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();

            $table->unique('user_id');
            $table->index('is_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
    }
};
