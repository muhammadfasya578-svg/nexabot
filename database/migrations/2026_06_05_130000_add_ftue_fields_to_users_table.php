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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('onboarding_completed')->default(false)->after('status');
            $table->timestamp('onboarding_completed_at')->nullable()->after('onboarding_completed');
            $table->boolean('dashboard_tour_completed')->default(false)->after('onboarding_completed_at');
            $table->timestamp('dashboard_tour_completed_at')->nullable()->after('dashboard_tour_completed');
            $table->string('business_type')->nullable()->after('dashboard_tour_completed_at');
            $table->text('business_goal')->nullable()->after('business_type'); // Stores json/serialized goals
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'onboarding_completed',
                'onboarding_completed_at',
                'dashboard_tour_completed',
                'dashboard_tour_completed_at',
                'business_type',
                'business_goal',
            ]);
        });
    }
};
