<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Message;

$audioMessages = Message::whereHas('attachments')
    ->with('attachments')
    ->latest('id')
    ->limit(10)
    ->get();

echo "Found " . $audioMessages->count() . " messages with attachments:\n";
foreach ($audioMessages as $m) {
    echo "ID: " . $m->id . ", Type: " . $m->message_type . ", Direction: " . $m->direction . "\n";
    foreach ($m->attachments as $att) {
        echo "  - Attachment ID: " . $att->id . "\n";
        echo "    File Name: " . $att->file_name . "\n";
        echo "    File URL: " . $att->file_url . "\n";
        echo "    Mime Type: " . $att->mime_type . "\n";
        // Check if file exists in public path
        $relativePath = str_replace(url('/'), '', $att->file_url);
        $fullPath = public_path($relativePath);
        echo "    Relative Path: " . $relativePath . "\n";
        echo "    Full Path: " . $fullPath . "\n";
        echo "    Exists? " . (file_exists($fullPath) ? 'YES' : 'NO') . "\n";
    }
    echo "---\n";
}
