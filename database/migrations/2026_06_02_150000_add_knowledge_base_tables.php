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
        // Create knowledge_chunks table if it doesn't exist
        if (!Schema::hasTable('knowledge_chunks')) {
            Schema::create('knowledge_chunks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('document_id')->constrained('knowledge_documents')->onDelete('cascade');
                $table->longText('content');
                $table->integer('chunk_index')->default(0);
                $table->integer('token_count')->default(0);
                $table->string('metadata_source')->nullable();
                $table->timestamps();
                
                $table->index(['document_id', 'chunk_index']);
                $table->index('created_at');
                if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                    $table->fullText('content');
                }
            });
        }

        // Create knowledge_sources table if it doesn't exist
        if (!Schema::hasTable('knowledge_sources')) {
            Schema::create('knowledge_sources', function (Blueprint $table) {
                $table->id();
                $table->foreignId('knowledge_base_id')->constrained('knowledge_bases')->onDelete('cascade');
                $table->enum('type', ['faq', 'manual', 'product', 'policy', 'sop'])->default('faq');
                $table->string('title')->nullable();
                $table->string('question', 500)->nullable();
                $table->longText('answer')->nullable();
                $table->string('category')->nullable();
                $table->enum('status', ['active', 'inactive', 'archived'])->default('active');
                $table->foreignId('chunk_id')->nullable()->constrained('knowledge_chunks')->onDelete('set null');
                $table->timestamps();
                
                $table->index(['knowledge_base_id', 'status']);
                $table->index('type');
                $table->index('created_at');
                if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                    $table->fullText(['question', 'answer']);
                }
            });
        }

        // Update knowledge_bases table to add missing fields
        if (!Schema::hasColumn('knowledge_bases', 'total_documents')) {
            Schema::table('knowledge_bases', function (Blueprint $table) {
                $table->integer('total_documents')->default(0)->after('status');
                $table->integer('total_chunks')->default(0)->after('total_documents');
                $table->bigInteger('storage_usage')->default(0)->after('total_chunks');
                $table->timestamp('last_trained_at')->nullable()->after('storage_usage');
            });
        }

        // Update knowledge_documents table to match expected structure
        if (!Schema::hasColumn('knowledge_documents', 'file_name')) {
            Schema::table('knowledge_documents', function (Blueprint $table) {
                $table->renameColumn('title', 'file_name');
            });
        }

        if (!Schema::hasColumn('knowledge_documents', 'file_type')) {
            Schema::table('knowledge_documents', function (Blueprint $table) {
                if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                    $table->dropColumn('type');
                    $table->enum('file_type', ['pdf', 'docx', 'txt', 'website'])->default('txt')->after('file_name');
                } else {
                    $table->string('file_type')->default('txt')->after('file_name');
                }
            });
        }

        if (!Schema::hasColumn('knowledge_documents', 'file_size')) {
            Schema::table('knowledge_documents', function (Blueprint $table) {
                $table->integer('file_size')->default(0)->after('file_type');
                if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                    $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending')->after('file_size');
                    $table->enum('source_type', ['upload', 'website', 'manual', 'faq'])->default('upload')->after('status');
                } else {
                    $table->string('status')->default('pending')->after('file_size');
                    $table->string('source_type')->default('upload')->after('status');
                }
                $table->string('source_url')->nullable()->after('source_type');
                $table->string('error_message')->nullable()->after('chunk_count');
                $table->timestamp('processed_at')->nullable()->after('error_message');
            });
        }

        if (Schema::hasColumn('knowledge_documents', 'content')) {
            Schema::table('knowledge_documents', function (Blueprint $table) {
                $table->dropColumn('content');
            });
        }

        if (Schema::hasColumn('knowledge_documents', 'embeddings')) {
            Schema::table('knowledge_documents', function (Blueprint $table) {
                $table->dropColumn('embeddings');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('knowledge_sources');
        Schema::dropIfExists('knowledge_chunks');

        if (Schema::hasColumn('knowledge_bases', 'total_documents')) {
            Schema::table('knowledge_bases', function (Blueprint $table) {
                $table->dropColumn(['total_documents', 'total_chunks', 'storage_usage', 'last_trained_at']);
            });
        }
    }
};
