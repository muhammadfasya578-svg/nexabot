<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['transactions', 'ai_transactions'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'status')) {
                    $table->string('status', 32)->default('pending')->change();
                }
                if (!Schema::hasColumn($tableName, 'reject_reason')) {
                    $table->text('reject_reason')->nullable()->after('proof_of_payment');
                }
                if (!Schema::hasColumn($tableName, 'verified_by')) {
                    $table->unsignedBigInteger('verified_by')->nullable()->after('reject_reason');
                }
                if (!Schema::hasColumn($tableName, 'verified_at')) {
                    $table->timestamp('verified_at')->nullable()->after('verified_by');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['transactions', 'ai_transactions'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $columns = array_filter(
                    ['reject_reason', 'verified_by', 'verified_at'],
                    fn (string $col) => Schema::hasColumn($tableName, $col)
                );

                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
