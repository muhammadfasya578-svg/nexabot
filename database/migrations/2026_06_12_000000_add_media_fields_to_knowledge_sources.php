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
        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->string('media_type')->default('text')->after('type');
            $table->string('media_file')->nullable()->after('answer');
            $table->string('media_url', 2048)->nullable()->after('media_file');
            $table->string('media_caption', 1000)->nullable()->after('media_url');
            $table->integer('media_file_size')->default(0)->after('media_caption');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->dropColumn(['media_type', 'media_file', 'media_url', 'media_caption', 'media_file_size']);
        });
    }
};
