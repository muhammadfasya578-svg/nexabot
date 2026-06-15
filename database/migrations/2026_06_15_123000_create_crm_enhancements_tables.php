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
        // 1. Add lead_value to contacts table
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'lead_value')) {
                $table->decimal('lead_value', 12, 2)->default(0.00)->after('lead_status');
            }
        });

        // 2. Create contact_activities table
        if (!Schema::hasTable('contact_activities')) {
            Schema::create('contact_activities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('contact_id');
                $table->unsignedBigInteger('user_id');
                $table->string('activity_type'); // e.g. status_change, message_inbound, message_ai, followup_sent, note_added, tag_added
                $table->text('description');
                $table->timestamps();

                $table->foreign('contact_id')->references('id')->on('contacts')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                
                $table->index(['contact_id', 'created_at']);
                $table->index('user_id');
            });
        }

        // 3. Create contact_reminders table
        if (!Schema::hasTable('contact_reminders')) {
            Schema::create('contact_reminders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('contact_id');
                $table->unsignedBigInteger('user_id');
                $table->dateTime('reminder_at');
                $table->text('note')->nullable();
                $table->boolean('is_notified')->default(false);
                $table->timestamps();

                $table->foreign('contact_id')->references('id')->on('contacts')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                
                $table->index(['user_id', 'reminder_at', 'is_notified']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_reminders');
        Schema::dropIfExists('contact_activities');
        
        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'lead_value')) {
                $table->dropColumn('lead_value');
            }
        });
    }
};
