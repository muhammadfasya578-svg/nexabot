<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('ai_settings', 'ai_engine')) {
                $table->string('ai_engine')->default('byok')->nullable()->after('is_enabled');
            }
            if (!Schema::hasColumn('ai_settings', 'local_server_url')) {
                $table->string('local_server_url')->nullable()->after('ai_engine');
            }
            if (!Schema::hasColumn('ai_settings', 'local_server_model')) {
                $table->string('local_server_model')->nullable()->after('local_server_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $cols = Schema::getColumnListing('ai_settings');
            $drop = array_intersect(['ai_engine', 'local_server_url', 'local_server_model'], $cols);
            if ($drop) $table->dropColumn(array_values($drop));
        });
    }
};
