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
        if (Schema::hasTable('broadcasts')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                if (!Schema::hasColumn('broadcasts', 'media_url')) {
                    $table->string('media_url', 2048)->nullable()->after('message_content');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('broadcasts')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                if (Schema::hasColumn('broadcasts', 'media_url')) {
                    $table->dropColumn('media_url');
                }
            });
        }
    }
};
