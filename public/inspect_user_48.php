<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = \App\Models\User::find(48);
if (!$user) {
    echo "User 48 not found\n";
    exit;
}

$sub = $user->activeSubscription();
$aiSetting = $user->aiSetting;
$kbCount = $user->knowledgeBases()->count();

$data = [
    'user_id' => $user->id,
    'has_active_sub' => !empty($sub),
    'package_slug' => $sub ? $sub->package->slug : null,
    'can_access_kb' => $user->canAccessKnowledgeBase(),
    'kb_count' => $kbCount,
    'ai_setting' => $aiSetting ? $aiSetting->toArray() : null,
];

file_put_contents(__DIR__ . '/inspect_user_48.txt', json_encode($data, JSON_PRETTY_PRINT));
echo "Done inspecting User 48\n";
