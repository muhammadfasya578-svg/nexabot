<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('proof_of_payment')->nullable()->after('payment_url');
        });

        Schema::table('ai_transactions', function (Blueprint $table) {
            $table->string('proof_of_payment')->nullable()->after('payment_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('proof_of_payment');
        });

        Schema::table('ai_transactions', function (Blueprint $table) {
            $table->dropColumn('proof_of_payment');
        });
    }
};
