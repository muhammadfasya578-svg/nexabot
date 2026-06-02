<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\AISetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AISettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create AI settings for all users without them
        $users = User::whereDoesntHave('aiSetting')->get();

        foreach ($users as $user) {
            AISetting::create([
                'user_id' => $user->id,
                'bot_name' => 'NexaBot Assistant',
                'language' => 'indonesian',
                'system_prompt' => 'You are a professional customer service assistant. Always answer politely and keep responses concise. Use Indonesian language unless instructed otherwise.',
                'temperature' => 0.7,
                'response_length' => 'medium',
                'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.',
                'is_enabled' => false,
            ]);
        }
    }
}
