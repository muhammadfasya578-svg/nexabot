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
        if (!Schema::hasTable('lead_statuses')) {
            Schema::create('lead_statuses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('name');
                $table->text('description')->nullable();
                $table->text('conditions')->nullable();
                $table->string('color')->default('#3b82f6'); // default blue
                $table->integer('sort_order')->default(0);
                $table->timestamps();
    
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        } else {
            Schema::table('lead_statuses', function (Blueprint $table) {
                if (!Schema::hasColumn('lead_statuses', 'conditions')) {
                    $table->text('conditions')->nullable();
                }
                if (!Schema::hasColumn('lead_statuses', 'color')) {
                    $table->string('color')->default('#3b82f6');
                }
                if (!Schema::hasColumn('lead_statuses', 'sort_order')) {
                    $table->integer('sort_order')->default(0);
                }
            });
        }

        Schema::table('contacts', function (Blueprint $table) {
            $table->unsignedBigInteger('lead_status_id')->nullable()->after('lead_status');
            $table->foreign('lead_status_id')->references('id')->on('lead_statuses')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['lead_status_id']);
            $table->dropColumn('lead_status_id');
        });

        Schema::dropIfExists('lead_statuses');
    }
};
