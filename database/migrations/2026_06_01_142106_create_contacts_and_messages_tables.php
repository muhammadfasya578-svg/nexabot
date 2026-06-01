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
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('phone_number');
            $table->string('tag')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();

            // Prevent duplicate contact for same tenant
            $table->unique(['user_id', 'phone_number']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_device_id')->constrained('whatsapp_devices')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->enum('direction', ['inbound', 'outbound']);
            $table->text('message_text')->nullable();
            $table->string('message_type')->default('text');
            $table->string('status')->default('sent');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('contacts');
    }
};
