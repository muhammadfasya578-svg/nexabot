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
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'id'], 'idx_messages_conversation_id_id');
            $table->index(['conversation_id', 'created_at'], 'idx_messages_conversation_id_created_at');
            $table->index(['conversation_id', 'message_type', 'updated_at'], 'idx_messages_conversation_type_updated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('idx_messages_conversation_id_id');
            $table->dropIndex('idx_messages_conversation_id_created_at');
            $table->dropIndex('idx_messages_conversation_type_updated');
        });
    }
};
