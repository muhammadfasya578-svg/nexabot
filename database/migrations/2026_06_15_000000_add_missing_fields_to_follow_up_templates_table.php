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
        Schema::table('follow_up_templates', function (Blueprint $table) {
            if (!Schema::hasColumn('follow_up_templates', 'category')) {
                $table->string('category')->nullable()->after('prompt');
            }
            if (!Schema::hasColumn('follow_up_templates', 'badge')) {
                $table->string('badge')->nullable()->after('category');
            }
            if (!Schema::hasColumn('follow_up_templates', 'color')) {
                $table->string('color')->nullable()->after('badge');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('follow_up_templates', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('follow_up_templates', 'category')) {
                $columns[] = 'category';
            }
            if (Schema::hasColumn('follow_up_templates', 'badge')) {
                $columns[] = 'badge';
            }
            if (Schema::hasColumn('follow_up_templates', 'color')) {
                $columns[] = 'color';
            }
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
