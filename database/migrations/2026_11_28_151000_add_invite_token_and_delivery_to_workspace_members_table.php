<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspace_members', function (Blueprint $table) {
            $table->string('invite_token', 64)->nullable()->unique()->after('status');
            $table->timestamp('invite_expires_at')->nullable()->after('invite_token');
            $table->timestamp('invite_sent_at')->nullable()->after('invite_expires_at');
            $table->string('invite_delivery_status', 32)->nullable()->after('invite_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('workspace_members', function (Blueprint $table) {
            $table->dropUnique(['invite_token']);
            $table->dropColumn([
                'invite_token',
                'invite_expires_at',
                'invite_sent_at',
                'invite_delivery_status',
            ]);
        });
    }
};
