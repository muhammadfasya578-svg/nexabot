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
        // 1. Create subscription_plans table
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->integer('price');
            $table->string('billing_cycle'); // monthly / yearly
            $table->integer('max_whatsapp_device')->default(1);
            $table->integer('max_user')->default(1);
            $table->integer('max_ai_request')->default(100);
            $table->integer('max_knowledge_base')->default(1);
            $table->integer('max_storage')->default(50); // in MB
            $table->string('status')->default('active'); // active / inactive
            $table->timestamps();
        });

        // 2. Modify existing subscriptions table to support client_id and plan_id
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->onDelete('cascade');
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->boolean('auto_renew')->default(false);
        });

        // 3. Create invoices table
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('subscription_id')->nullable()->constrained()->onDelete('set null');
            $table->integer('subtotal');
            $table->integer('discount')->default(0);
            $table->integer('tax')->default(0);
            $table->integer('total');
            $table->string('status')->default('Unpaid'); // Draft, Unpaid, Paid, Overdue, Cancelled
            $table->timestamp('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // 4. Create payments table
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->onDelete('cascade');
            $table->string('payment_method')->nullable();
            $table->string('payment_gateway')->nullable();
            $table->string('transaction_id')->nullable();
            $table->integer('amount');
            $table->string('status')->default('Pending'); // Pending, Success, Failed, Refund
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
        
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropForeign(['plan_id']);
            $table->dropColumn(['client_id', 'plan_id', 'start_date', 'end_date', 'auto_renew']);
        });

        Schema::dropIfExists('subscription_plans');
    }
};
