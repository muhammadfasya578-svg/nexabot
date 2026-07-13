<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'agent_id')) {
                $table->unsignedBigInteger('agent_id')->nullable()->after('lead_status_id');
            }
            if (!Schema::hasColumn('contacts', 'agent_name')) {
                $table->string('agent_name')->nullable()->after('agent_id');
            }
            if (!Schema::hasColumn('contacts', 'claimed_by')) {
                $table->unsignedBigInteger('claimed_by')->nullable()->after('agent_name');
            }
            if (!Schema::hasColumn('contacts', 'claimed_at')) {
                $table->timestamp('claimed_at')->nullable()->after('claimed_by');
            }
            if (!Schema::hasColumn('contacts', 'released_at')) {
                $table->timestamp('released_at')->nullable()->after('claimed_at');
            }
            if (!Schema::hasColumn('contacts', 'transfer_by')) {
                $table->unsignedBigInteger('transfer_by')->nullable()->after('released_at');
            }
            if (!Schema::hasColumn('contacts', 'lead_label')) {
                $table->string('lead_label')->nullable()->after('transfer_by');
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'agent_id')) {
                $table->foreign('agent_id')->references('id')->on('users')->nullOnDelete();
            }
            if (Schema::hasColumn('contacts', 'claimed_by')) {
                $table->foreign('claimed_by')->references('id')->on('users')->nullOnDelete();
            }
            if (Schema::hasColumn('contacts', 'transfer_by')) {
                $table->foreign('transfer_by')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'agent_id')) {
                $table->dropForeign(['agent_id']);
            }
            if (Schema::hasColumn('contacts', 'claimed_by')) {
                $table->dropForeign(['claimed_by']);
            }
            if (Schema::hasColumn('contacts', 'transfer_by')) {
                $table->dropForeign(['transfer_by']);
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            $columns = ['agent_id', 'agent_name', 'claimed_by', 'claimed_at', 'released_at', 'transfer_by', 'lead_label'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('contacts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
