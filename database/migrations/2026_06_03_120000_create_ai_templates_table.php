<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->string('category'); // customer_service, sales, education, healthcare, marketing, support, business, custom
            $table->enum('package_type', ['basic', 'pro', 'business', 'all'])->default('basic');
            $table->longText('system_prompt');
            $table->string('icon')->default('bot'); // lucide icon name
            $table->string('color_class')->default('bg-slate-100 text-slate-600'); // tailwind classes
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_community')->default(false); // future: community templates
            $table->string('author')->nullable(); // future: marketplace author
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['package_type', 'is_active', 'sort_order']);
            $table->index('category');
        });

        Schema::create('user_template_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->constrained('ai_templates')->cascadeOnDelete();
            $table->timestamp('applied_at')->useCurrent();

            $table->index(['user_id', 'applied_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_template_usage');
        Schema::dropIfExists('ai_templates');
    }
};
