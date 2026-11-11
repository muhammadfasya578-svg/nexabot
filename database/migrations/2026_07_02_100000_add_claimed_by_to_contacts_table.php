<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'claimed_by')) {
                $table->unsignedBigInteger('claimed_by')->nullable()->after('agent_name');
            }
        });

        try {
            Schema::table('contacts', function (Blueprint $table) {
                if (Schema::hasColumn('contacts', 'claimed_by')) {
                    $table->foreign('claimed_by')->references('id')->on('users')->nullOnDelete();
                }
            });
        } catch (\Throwable $e) {
            // Constraint may already exist
        }
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'claimed_by')) {
                try {
                    $table->dropForeign(['claimed_by']);
                } catch (\Throwable $e) {}
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'claimed_by')) {
                $table->dropColumn('claimed_by');
            }
        });
    }
};
