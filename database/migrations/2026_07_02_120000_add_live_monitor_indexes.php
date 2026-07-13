<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add indexes if they don't exist
        try {
            DB::statement("ALTER TABLE conversations ADD INDEX idx_user_id_msg_time (user_id, last_message_at)");
        } catch (\Exception $e) {
            // Index might already exist
        }
        
        try {
            DB::statement("ALTER TABLE conversations ADD INDEX idx_device_id (device_id)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts ADD INDEX idx_lead_status (lead_status)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts ADD INDEX idx_lead_label (lead_label)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts ADD INDEX idx_agent_id (agent_id)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts ADD INDEX idx_agent_name (agent_name)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts ADD INDEX idx_name (name)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts ADD INDEX idx_phone_number (phone_number)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts ADD INDEX idx_transfer_status (transfer_status)");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE follow_up_customers ADD INDEX idx_contact_id_status (contact_id, status)");
        } catch (\Exception $e) {}
    }

    public function down(): void
    {
        // Drop indexes if they exist
        try {
            DB::statement("ALTER TABLE conversations DROP INDEX idx_user_id_msg_time");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE conversations DROP INDEX idx_device_id");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts DROP INDEX idx_lead_status");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts DROP INDEX idx_lead_label");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts DROP INDEX idx_agent_id");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts DROP INDEX idx_agent_name");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts DROP INDEX idx_name");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts DROP INDEX idx_phone_number");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE contacts DROP INDEX idx_transfer_status");
        } catch (\Exception $e) {}
        
        try {
            DB::statement("ALTER TABLE follow_up_customers DROP INDEX idx_contact_id_status");
        } catch (\Exception $e) {}
    }
};
