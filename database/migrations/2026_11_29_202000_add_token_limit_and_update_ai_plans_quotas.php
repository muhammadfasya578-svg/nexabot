<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_plans') && !Schema::hasColumn('ai_plans', 'token_limit')) {
            Schema::table('ai_plans', function (Blueprint $table) {
                $table->bigInteger('token_limit')->default(-1)->after('text_limit');
            });
        }

        if (Schema::hasTable('ai_plans') && !app()->runningUnitTests()) {
            $updates = [
                'ai-core' => [
                    'price' => 49000,
                    'text_limit' => 1500,
                    'token_limit' => 3000000,
                    'vision_limit' => 0,
                    'has_vision_ai' => false,
                    'description' => 'Paket dasar AI dengan 1.500 balasan/bln dan 3 juta token/bln. Cocok untuk bisnis yang baru mulai menggunakan AI.',
                ],
                'ai-standard' => [
                    'price' => 149000,
                    'text_limit' => 5000,
                    'token_limit' => 10000000,
                    'vision_limit' => 50,
                    'has_vision_ai' => true,
                    'description' => 'AI lebih cerdas dengan 5.000 balasan/bln, 10 juta token/bln, dan 50 Vision AI/bln.',
                ],
                'ai-vision' => [
                    'price' => 299000,
                    'text_limit' => 10000,
                    'token_limit' => 20000000,
                    'vision_limit' => 100,
                    'has_vision_ai' => true,
                    'description' => 'AI lengkap dengan 10.000 balasan/bln, 20 juta token/bln, dan 100 Vision AI/bln beserta OCR & reader.',
                ],
            ];

            foreach ($updates as $slug => $values) {
                DB::table('ai_plans')->where('slug', $slug)->update($values);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_plans') && Schema::hasColumn('ai_plans', 'token_limit')) {
            Schema::table('ai_plans', function (Blueprint $table) {
                $table->dropColumn('token_limit');
            });
        }
    }
};
