<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Message;

$messages = Message::where('message_text', 'like', "%\n%")->limit(5)->get();
echo "Found " . $messages->count() . " messages with newlines.\n";
foreach ($messages as $m) {
    echo "ID: " . $m->id . "\n";
    echo "Text: " . str_replace("\n", "\\n", $m->message_text) . "\n---\n";
}
