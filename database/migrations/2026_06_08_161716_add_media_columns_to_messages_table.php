<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('file_url')->nullable()->after('message_type');
            $table->string('file_name')->nullable()->after('file_url');
            $table->string('file_mime')->nullable()->after('file_name');
            $table->bigInteger('file_size')->nullable()->after('file_mime');
            $table->string('thumbnail_url')->nullable()->after('file_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['file_url', 'file_name', 'file_mime', 'file_size', 'thumbnail_url']);
        });
    }
};
