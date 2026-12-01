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
        // Drop dependents first (FK order matters)
        Schema::dropIfExists('automation_logs');
        Schema::dropIfExists('automation_mock_sheets');
        Schema::dropIfExists('automation_executions');
        Schema::dropIfExists('automation_triggers');
        Schema::dropIfExists('automation_connections');
        Schema::dropIfExists('automation_nodes');
        Schema::dropIfExists('automations');

        // Recreate automations table
        Schema::create('automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('inactive'); // 'active' or 'inactive'
            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
        });

        // Create automation_nodes table
        Schema::create('automation_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->onDelete('cascade');
            $table->string('node_id'); // UI representation ID (e.g., node_1, node_2)
            $table->string('node_type'); // trigger, action, condition, delay, webhook, etc.
            $table->json('configuration')->nullable();
            $table->double('position_x')->default(0);
            $table->double('position_y')->default(0);
            $table->timestamps();

            $table->index('automation_id');
            $table->index('node_id');
        });

        // Create automation_connections table
        Schema::create('automation_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->onDelete('cascade');
            $table->string('source_node_id');
            $table->string('target_node_id');
            $table->string('source_port')->default('output');
            $table->string('target_port')->default('input');
            $table->timestamps();

            $table->index('automation_id');
        });

        // Create automation_triggers table
        Schema::create('automation_triggers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->onDelete('cascade');
            $table->string('node_id');
            $table->string('trigger_type'); // message_received, contact_created, etc.
            $table->json('configuration')->nullable();
            $table->timestamps();

            $table->index('automation_id');
            $table->index('trigger_type');
        });

        // Create automation_executions table
        Schema::create('automation_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->onDelete('cascade');
            $table->string('status')->default('pending'); // pending, running, completed, failed, cancelled
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->integer('execution_time')->default(0); // in ms
            $table->timestamps();

            $table->index('automation_id');
            $table->index('status');
        });

        // Create automation_logs table (linked to executions and nodes)
        Schema::create('automation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('execution_id')->constrained('automation_executions')->onDelete('cascade');
            $table->string('node_id');
            $table->string('status'); // pending, running, completed, failed
            $table->json('input_data')->nullable();
            $table->json('output_data')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('execution_id');
            $table->index('node_id');
        });

        // Create mock spreadsheet table to support Google Sheets mock features
        Schema::create('automation_mock_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('name');
            $table->json('data')->nullable(); // array of rows [{col1: val1, col2: val2}]
            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('automation_mock_sheets');
        Schema::dropIfExists('automation_logs');
        Schema::dropIfExists('automation_executions');
        Schema::dropIfExists('automation_triggers');
        Schema::dropIfExists('automation_connections');
        Schema::dropIfExists('automation_nodes');
        Schema::dropIfExists('automations');
    }
};
