<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Extend packages table as Single Source of Truth for platform plans
        Schema::table('packages', function (Blueprint $table) {
            if (!Schema::hasColumn('packages', 'original_price')) {
                $table->unsignedBigInteger('original_price')->nullable()->after('price');
            }
            if (!Schema::hasColumn('packages', 'billing_cycle')) {
                $table->string('billing_cycle', 20)->default('monthly')->after('duration_days');
            }
            if (!Schema::hasColumn('packages', 'is_popular')) {
                $table->boolean('is_popular')->default(false)->after('status');
            }
            if (!Schema::hasColumn('packages', 'is_enterprise')) {
                $table->boolean('is_enterprise')->default(false)->after('is_popular');
            }
            if (!Schema::hasColumn('packages', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('is_enterprise');
            }
            if (!Schema::hasColumn('packages', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('is_active');
            }
            if (!Schema::hasColumn('packages', 'ui_features')) {
                $table->json('ui_features')->nullable()->after('description');
            }
        });

        // 2. Add fair_use_monthly_requests (nullable, NULL by default) to ai_plans
        if (Schema::hasTable('ai_plans') && !Schema::hasColumn('ai_plans', 'fair_use_monthly_requests')) {
            Schema::table('ai_plans', function (Blueprint $table) {
                $table->unsignedInteger('fair_use_monthly_requests')->nullable()->after('text_limit');
            });
        }

        // 3. Create package_entitlements relational table (numeric limits + boolean feature flags)
        if (!Schema::hasTable('package_entitlements')) {
            Schema::create('package_entitlements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
                $table->string('key', 100);
                $table->string('value', 100);
                $table->enum('value_type', ['boolean', 'integer'])->default('integer');
                $table->timestamps();

                $table->unique(['package_id', 'key']);
                $table->index('key');
            });
        }

        // 4. Create package_slug_aliases for backward-compatible legacy slug mapping
        if (!Schema::hasTable('package_slug_aliases')) {
            Schema::create('package_slug_aliases', function (Blueprint $table) {
                $table->id();
                $table->string('legacy_slug', 100)->unique();
                $table->foreignId('target_package_id')->constrained('packages')->cascadeOnDelete();
                $table->string('target_slug', 100);
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Mark subscription_plans as DEPRECATED without dropping it (legacy FK safety)
        if (Schema::hasTable('subscription_plans') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE subscription_plans COMMENT = 'DEPRECATED: Replaced by packages + package_entitlements. Retained for legacy FK compatibility.'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_slug_aliases');
        Schema::dropIfExists('package_entitlements');

        if (Schema::hasTable('ai_plans') && Schema::hasColumn('ai_plans', 'fair_use_monthly_requests')) {
            Schema::table('ai_plans', function (Blueprint $table) {
                $table->dropColumn('fair_use_monthly_requests');
            });
        }

        Schema::table('packages', function (Blueprint $table) {
            $cols = array_filter([
                'original_price',
                'billing_cycle',
                'is_popular',
                'is_enterprise',
                'is_active',
                'sort_order',
                'ui_features',
            ], fn ($col) => Schema::hasColumn('packages', $col));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
