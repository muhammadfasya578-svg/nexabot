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
        Schema::create('follow_up_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->integer('delay_value');
            $table->string('delay_unit'); // minutes, hours, days
            $table->integer('max_follow_up'); // max follow up steps allowed
            $table->string('run_condition'); // no_reply, no_buy, etc.
            $table->text('ai_instruction');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('follow_up_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained('follow_up_campaigns')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->integer('follow_up_count')->default(0);
            $table->timestamp('last_follow_up_at')->nullable();
            $table->timestamp('next_follow_up_at')->nullable();
            $table->string('status')->default('waiting'); // waiting, scheduled, completed, stopped, replied, converted
            $table->timestamps();

            // Prevent a contact from being added multiple times in the same campaign concurrently
            $table->unique(['campaign_id', 'contact_id']);
        });

        Schema::create('follow_up_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained('follow_up_campaigns')->cascadeOnDelete();
            $table->foreignId('follow_up_customer_id')->constrained('follow_up_customers')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->text('message_text');
            $table->timestamp('sent_at');
            $table->string('status')->default('success'); // success, failed
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_up_logs');
        Schema::dropIfExists('follow_up_customers');
        Schema::dropIfExists('follow_up_campaigns');
    }
};
