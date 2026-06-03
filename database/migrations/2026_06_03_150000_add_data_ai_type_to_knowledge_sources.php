<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds 'data_ai' to the knowledge_sources.type ENUM.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            // SQLite doesn't support ENUM; the column is already a string, nothing to do.
            return;
        }

        // MariaDB / MySQL: ALTER the ENUM to include 'data_ai'
        DB::statement("ALTER TABLE `knowledge_sources` MODIFY `type` ENUM('faq', 'manual', 'product', 'policy', 'sop', 'data_ai') NOT NULL DEFAULT 'faq'");
    }

    /**
     * Reverse the migrations.
     * Remove 'data_ai' entries and revert enum.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        // Remove data_ai entries first to avoid integrity error on rollback
        DB::table('knowledge_sources')->where('type', 'data_ai')->delete();

        DB::statement("ALTER TABLE `knowledge_sources` MODIFY `type` ENUM('faq', 'manual', 'product', 'policy', 'sop') NOT NULL DEFAULT 'faq'");
    }
};
