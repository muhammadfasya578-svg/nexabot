<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../bootstrap/app.php';

$kernel = app(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = app(App\Services\EvolutionApiService::class);
$sessionName = 'session_user_50_001_1782128370';

echo "=== CHECKING SESSION CONNECTION STATE FOR {$sessionName} ===\n";
$res = $service->checkConnection($sessionName);
print_r($res);
