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
        Schema::table('contacts', function (Blueprint $table) {
            // Add device_id if it doesn't exist
            if (!Schema::hasColumn('contacts', 'device_id')) {
                $table->foreignId('device_id')->nullable()->after('user_id')->constrained('whatsapp_devices')->cascadeOnDelete();
            }

            // Add profile_picture if it doesn't exist
            if (!Schema::hasColumn('contacts', 'profile_picture')) {
                $table->string('profile_picture')->nullable()->after('status');
            }

            // Add last_interaction if it doesn't exist
            if (!Schema::hasColumn('contacts', 'last_interaction')) {
                $table->dateTime('last_interaction')->nullable()->after('profile_picture');
            }

            // Add is_blocked if it doesn't exist
            if (!Schema::hasColumn('contacts', 'is_blocked')) {
                $table->boolean('is_blocked')->default(false)->after('last_interaction');
            }

            // Add total_messages if it doesn't exist
            if (!Schema::hasColumn('contacts', 'total_messages')) {
                $table->unsignedInteger('total_messages')->default(0)->after('is_blocked');
            }

            // Add indexes if they don't exist
            if (!Schema::hasColumn('contacts', 'device_id')) {
                $table->index(['user_id', 'device_id']);
            }
            $table->index('last_interaction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'device_id')) {
                $table->dropForeign(['device_id']);
                $table->dropColumn('device_id');
            }
            if (Schema::hasColumn('contacts', 'profile_picture')) {
                $table->dropColumn('profile_picture');
            }
            if (Schema::hasColumn('contacts', 'last_interaction')) {
                $table->dropColumn('last_interaction');
            }
            if (Schema::hasColumn('contacts', 'is_blocked')) {
                $table->dropColumn('is_blocked');
            }
            if (Schema::hasColumn('contacts', 'total_messages')) {
                $table->dropColumn('total_messages');
            }
        });
    }
};
