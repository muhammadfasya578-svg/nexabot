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
        Schema::table('follow_up_campaigns', function (Blueprint $table) {
            $table->string('follow_up_mode')->default('once')->after('run_condition'); // once, periodic, continuous
            $table->boolean('reset_on_reply')->default(true)->after('follow_up_mode');
            $table->integer('max_cycles')->default(1)->after('reset_on_reply');
            $table->boolean('adaptive_ai')->default(false)->after('max_cycles');
        });

        Schema::table('follow_up_customers', function (Blueprint $table) {
            $table->integer('cycle_count')->default(0)->after('follow_up_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('follow_up_customers', function (Blueprint $table) {
            $table->dropColumn('cycle_count');
        });

        Schema::table('follow_up_campaigns', function (Blueprint $table) {
            $table->dropColumn(['follow_up_mode', 'reset_on_reply', 'max_cycles', 'adaptive_ai']);
        });
    }
};
