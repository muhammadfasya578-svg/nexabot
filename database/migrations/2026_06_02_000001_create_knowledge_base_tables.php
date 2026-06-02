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
        Schema::create('knowledge_bases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->onDelete('set null');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('embedding_model')->default('text-embedding-004');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('status');
        });

        Schema::create('knowledge_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledge_base_id')->constrained('knowledge_bases')->onDelete('cascade');
            $table->string('title');
            $table->longText('content');
            $table->enum('type', ['faq', 'pdf', 'docx', 'txt', 'url'])->default('txt');
            $table->json('embeddings')->nullable();
            $table->string('file_path')->nullable();
            $table->string('url')->nullable();
            $table->integer('chunk_count')->default(0);
            $table->timestamps();
            
            $table->index('knowledge_base_id');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('knowledge_documents');
        Schema::dropIfExists('knowledge_bases');
    }
};
