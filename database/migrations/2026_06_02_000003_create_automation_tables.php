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
        Schema::create('automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->onDelete('set null');
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('workflow')->nullable();
            $table->json('trigger_config')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->integer('execution_count')->default(0);
            $table->datetime('last_executed_at')->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('status');
        });

        Schema::create('automation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->onDelete('cascade');
            $table->foreignId('trigger_contact_id')->nullable()->constrained('contacts')->onDelete('set null');
            $table->foreignId('device_id')->nullable()->constrained('whatsapp_devices')->onDelete('set null');
            $table->enum('status', ['pending', 'executing', 'completed', 'failed'])->default('pending');
            $table->json('executed_nodes')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('execution_time_ms')->default(0);
            $table->timestamps();
            
            $table->index('automation_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('automation_logs');
        Schema::dropIfExists('automations');
    }
};
