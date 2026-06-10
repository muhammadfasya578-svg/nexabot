<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

header('Content-Type: application/json');
$aiSetting = \App\Models\AISetting::where('user_id', 48)->first();
echo json_encode([
    'priority_mode' => $aiSetting ? $aiSetting->priority_mode : null,
    'knowledge_source' => $aiSetting ? $aiSetting->knowledge_source : null,
    'full_setting' => $aiSetting ? $aiSetting->toArray() : null
]);
