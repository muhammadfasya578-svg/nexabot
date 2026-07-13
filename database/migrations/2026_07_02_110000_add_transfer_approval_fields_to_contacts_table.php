<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'transfer_status')) {
                $table->string('transfer_status')->nullable()->after('transfer_by');
            }
            if (!Schema::hasColumn('contacts', 'transfer_requested_to')) {
                $table->unsignedBigInteger('transfer_requested_to')->nullable()->after('transfer_status');
            }
            if (!Schema::hasColumn('contacts', 'transfer_requested_by')) {
                $table->unsignedBigInteger('transfer_requested_by')->nullable()->after('transfer_requested_to');
            }
            if (!Schema::hasColumn('contacts', 'transfer_requested_at')) {
                $table->timestamp('transfer_requested_at')->nullable()->after('transfer_requested_by');
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'transfer_requested_to')) {
                $table->foreign('transfer_requested_to')->references('id')->on('users')->nullOnDelete();
            }
            if (Schema::hasColumn('contacts', 'transfer_requested_by')) {
                $table->foreign('transfer_requested_by')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'transfer_requested_to')) {
                $table->dropForeign(['transfer_requested_to']);
            }
            if (Schema::hasColumn('contacts', 'transfer_requested_by')) {
                $table->dropForeign(['transfer_requested_by']);
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            $columns = ['transfer_status', 'transfer_requested_to', 'transfer_requested_by', 'transfer_requested_at'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('contacts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
