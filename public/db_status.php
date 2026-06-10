<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$aiSetting = \App\Models\AISetting::where('user_id', 48)->first();
$data = [
    'priority_mode' => $aiSetting ? $aiSetting->priority_mode : null,
    'knowledge_source' => $aiSetting ? $aiSetting->knowledge_source : null,
    'fallback_message' => $aiSetting ? $aiSetting->fallback_message : null,
    'raw' => $aiSetting ? $aiSetting->toArray() : null
];
file_put_contents(__DIR__ . '/db_status.txt', json_encode($data, JSON_PRETTY_PRINT));
echo "Done";
