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
        // Add missing columns to broadcasts table
        if (Schema::hasTable('broadcasts')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                if (!Schema::hasColumn('broadcasts', 'device_id')) {
                    $table->foreignId('device_id')->nullable()->constrained('whatsapp_devices')->onDelete('set null')->after('subscription_id');
                }
                if (!Schema::hasColumn('broadcasts', 'campaign_name')) {
                    $table->renameColumn('title', 'campaign_name');
                }
                if (!Schema::hasColumn('broadcasts', 'message_type')) {
                    $table->string('message_type')->default('text')->after('content');
                }
                if (!Schema::hasColumn('broadcasts', 'message_content')) {
                    $table->renameColumn('content', 'message_content');
                }
                if (!Schema::hasColumn('broadcasts', 'total_recipients')) {
                    $table->renameColumn('contacts_count', 'total_recipients');
                }
                if (!Schema::hasColumn('broadcasts', 'delivered_count')) {
                    $table->integer('delivered_count')->default(0)->after('success_count');
                }
                if (!Schema::hasColumn('broadcasts', 'recipient_selection_type')) {
                    $table->enum('recipient_selection_type', ['individual', 'tags', 'all', 'filtered', 'imported'])->default('individual')->after('contact_filter');
                }
                if (!Schema::hasColumn('broadcasts', 'message_delay')) {
                    $table->integer('message_delay')->default(3)->comment('Delay in seconds between messages');
                }
                if (!Schema::hasColumn('broadcasts', 'variables')) {
                    $table->json('variables')->nullable()->comment('Variables for personalization');
                }
            });
        }

        // Create broadcast_recipients table
        Schema::create('broadcast_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broadcast_id')->constrained('broadcasts')->onDelete('cascade');
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->onDelete('set null');
            $table->string('phone_number');
            $table->enum('status', ['pending', 'queued', 'sending', 'delivered', 'failed', 'cancelled'])->default('pending');
            $table->string('message_id')->nullable()->comment('WhatsApp message ID');
            $table->text('failed_reason')->nullable();
            $table->datetime('sent_at')->nullable();
            $table->datetime('delivered_at')->nullable();
            $table->timestamps();
            
            $table->index('broadcast_id');
            $table->index('contact_id');
            $table->index('status');
            $table->unique(['broadcast_id', 'contact_id']);
        });

        // Create broadcast_schedules table
        Schema::create('broadcast_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broadcast_id')->constrained('broadcasts')->onDelete('cascade');
            $table->datetime('scheduled_at');
            $table->string('timezone')->default('UTC');
            $table->enum('status', ['pending', 'executed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->datetime('executed_at')->nullable();
            $table->timestamps();
            
            $table->index('broadcast_id');
            $table->index('scheduled_at');
            $table->index('status');
        });

        // Update broadcast_logs to include more details
        if (Schema::hasTable('broadcast_logs')) {
            Schema::table('broadcast_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('broadcast_logs', 'message_id')) {
                    $table->string('message_id')->nullable()->after('status');
                }
                if (!Schema::hasColumn('broadcast_logs', 'personalized_content')) {
                    $table->longText('personalized_content')->nullable()->after('response');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcast_schedules');
        Schema::dropIfExists('broadcast_recipients');
        
        if (Schema::hasTable('broadcasts')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                $table->dropForeignKeyIfExists(['device_id']);
                $table->dropColumnIfExists('device_id');
                $table->dropColumnIfExists('message_type');
                $table->dropColumnIfExists('message_delay');
                $table->dropColumnIfExists('variables');
                $table->dropColumnIfExists('recipient_selection_type');
                $table->dropColumnIfExists('delivered_count');
            });
        }

        if (Schema::hasTable('broadcast_logs')) {
            Schema::table('broadcast_logs', function (Blueprint $table) {
                $table->dropColumnIfExists('message_id');
                $table->dropColumnIfExists('personalized_content');
            });
        }
    }
};
