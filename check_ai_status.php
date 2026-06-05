<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\AISetting;
use App\Models\AIUsageLog;
use App\Models\Message;

echo "=== ACTIVE AI SETTINGS ===\n";
$settings = AISetting::with('user', 'activeConnection')->get();
foreach ($settings as $s) {
    echo "User ID: {$s->user_id} ({$s->user?->name})\n";
    echo "Enabled: " . ($s->is_enabled ? 'YES' : 'NO') . "\n";
    echo "Connection ID: {$s->active_connection_id}\n";
    if ($s->activeConnection) {
        echo "  Provider: {$s->activeConnection->provider}\n";
        echo "  Model: {$s->activeConnection->model_name}\n";
    } else {
        echo "  Provider: Fallback (Google Gemini)\n";
    }
    echo "---------------------------\n";
}

echo "\n=== RECENT AI USAGE LOGS (FAILED) ===\n";
$failedLogs = AIUsageLog::where('status', 'failed')->latest('id')->limit(5)->get();
foreach ($failedLogs as $log) {
    echo "ID: {$log->id}\n";
    echo "User ID: {$log->user_id}\n";
    echo "Input: {$log->input_text}\n";
    echo "Error: {$log->error_message}\n";
    echo "Created At: {$log->created_at}\n";
    echo "---------------------------\n";
}

echo "\n=== RECENT MESSAGES ===\n";
$recentMsgs = Message::with('conversation.contact')->latest('id')->limit(5)->get();
foreach ($recentMsgs as $msg) {
    echo "ID: {$msg->id}\n";
    echo "From: " . ($msg->isOutbound() ? 'Bot' : $msg->conversation?->contact?->phone_number) . "\n";
    echo "Text: {$msg->message_text}\n";
    echo "Type: {$msg->message_type}\n";
    echo "Created At: {$msg->created_at}\n";
    echo "---------------------------\n";
}
