<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->foreignId('active_template_id')
                ->nullable()
                ->after('active_connection_id')
                ->constrained('ai_templates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropForeign(['active_template_id']);
            $table->dropColumn('active_template_id');
        });
    }
};
