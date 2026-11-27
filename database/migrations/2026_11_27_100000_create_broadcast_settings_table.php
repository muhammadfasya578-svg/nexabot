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
        Schema::create('broadcast_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('send_delay_seconds')->default(8);
            $table->boolean('jitter_enabled')->default(false);
            $table->unsignedSmallInteger('daily_limit_per_device')->default(200);
            $table->unsignedTinyInteger('messages_per_recipient')->default(1);
            $table->unsignedSmallInteger('intra_message_delay_seconds')->default(8);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcast_settings');
    }
};
