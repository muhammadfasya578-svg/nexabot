<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::find(48); // User ID from logs is 48
if (!$user) {
    echo "User 48 not found\n";
} else {
    echo "User ID: " . $user->id . "\n";
    $sub = $user->activeSubscription();
    echo "Active Sub: " . ($sub ? 'Yes ('.$sub->package->slug.')' : 'No') . "\n";
    echo "Can Access KB: " . ($user->canAccessKnowledgeBase() ? 'Yes' : 'No') . "\n";
    
    $aiSetting = $user->aiSetting;
    echo "Priority Mode: " . ($aiSetting ? $aiSetting->priority_mode : 'null') . "\n";
    echo "Knowledge Source: " . ($aiSetting ? $aiSetting->knowledge_source : 'null') . "\n";
}
