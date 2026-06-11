<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = \App\Models\User::find(50);
if (!$user) {
    echo "User 50 not found\n";
    exit;
}

$sub = $user->activeSubscription();
$aiSetting = $user->aiSetting;
$kbCount = $user->knowledgeBases()->count();
$kbs = $user->knowledgeBases()->with('documents')->get()->toArray();

$data = [
    'user_id' => $user->id,
    'has_active_sub' => !empty($sub),
    'package_slug' => $sub ? $sub->package->slug : null,
    'can_access_kb' => $user->canAccessKnowledgeBase(),
    'kb_count' => $kbCount,
    'knowledge_bases' => $kbs,
    'ai_setting' => $aiSetting ? $aiSetting->toArray() : null,
];

file_put_contents(__DIR__ . '/inspect_user_50.txt', json_encode($data, JSON_PRETTY_PRINT));
echo "Done inspecting User 50\n";
