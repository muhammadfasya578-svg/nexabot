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
        Schema::create('founding_partner_requests', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('logo')->nullable();
            $table->string('pic_name');
            $table->string('pic_position')->nullable();
            $table->string('email');
            $table->string('whatsapp');
            $table->string('website')->nullable();
            $table->integer('cs_count')->default(0);
            $table->integer('leads_per_day')->default(0);
            $table->text('current_ai_obstacles')->nullable();
            $table->text('joining_reason')->nullable();
            
            // Statuses: 'Waiting', 'Review', 'Meeting', 'Approved', 'Rejected'
            $table->string('status')->default('Waiting');
            
            // Meeting Details
            $table->date('meeting_date')->nullable();
            $table->time('meeting_time')->nullable();
            $table->string('meeting_location')->nullable();
            $table->text('meeting_notes')->nullable();
            $table->string('meeting_status')->nullable(); // e.g., 'Scheduled', 'Completed', 'Cancelled'
            
            $table->timestamps();
        });

        Schema::create('founding_partner_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('founding_partner_request_id')
                  ->constrained('founding_partner_requests')
                  ->onDelete('cascade');
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->text('note');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('founding_partner_notes');
        Schema::dropIfExists('founding_partner_requests');
    }
};
