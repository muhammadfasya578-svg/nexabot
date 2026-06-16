<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lead_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->unsignedInteger('order');
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('example_conversations')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_statuses');
    }
};
?>
