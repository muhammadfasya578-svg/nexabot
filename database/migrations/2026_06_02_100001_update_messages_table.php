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
        Schema::table('messages', function (Blueprint $table) {
            // Add conversation_id if it doesn't exist
            if (!Schema::hasColumn('messages', 'conversation_id')) {
                $table->foreignId('conversation_id')->nullable()->after('id')->constrained('conversations')->cascadeOnDelete();
            }

            // Add wa_message_id if it doesn't exist
            if (!Schema::hasColumn('messages', 'wa_message_id')) {
                $table->string('wa_message_id')->nullable()->unique()->after('conversation_id');
            }

            // Add user_id if it doesn't exist
            if (!Schema::hasColumn('messages', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('wa_message_id')->constrained('users')->cascadeOnDelete();
            }

            // Add read_at if it doesn't exist
            if (!Schema::hasColumn('messages', 'read_at')) {
                $table->dateTime('read_at')->nullable()->after('status');
            }

            // Add delivered_at if it doesn't exist
            if (!Schema::hasColumn('messages', 'delivered_at')) {
                $table->dateTime('delivered_at')->nullable()->after('read_at');
            }

            // Rename direction values if column exists
            if (Schema::hasColumn('messages', 'direction')) {
                // Already has direction column, ensure consistency
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            if (Schema::hasColumn('messages', 'conversation_id')) {
                $table->dropForeign(['conversation_id']);
                $table->dropColumn('conversation_id');
            }
            if (Schema::hasColumn('messages', 'wa_message_id')) {
                $table->dropUnique(['wa_message_id']);
                $table->dropColumn('wa_message_id');
            }
            if (Schema::hasColumn('messages', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
            if (Schema::hasColumn('messages', 'read_at')) {
                $table->dropColumn('read_at');
            }
            if (Schema::hasColumn('messages', 'delivered_at')) {
                $table->dropColumn('delivered_at');
            }
        });
    }
};
