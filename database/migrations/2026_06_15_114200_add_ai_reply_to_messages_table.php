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
            if (!Schema::hasColumn('messages', 'ai_reply')) {
                $table->boolean('ai_reply')->default(false)->after('status');
            }
            if (!Schema::hasColumn('messages', 'ai_response')) {
                $table->boolean('ai_response')->default(false)->after('ai_reply');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['ai_reply', 'ai_response']);
        });
    }
};
