<?php
// Bootstrap Laravel
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AIUsageLog;
use Illuminate\Support\Facades\DB;

header('Content-Type: application/json');

try {
    $logs = AIUsageLog::latest()->take(5)->get();
    echo json_encode($logs, JSON_PRETTY_PRINT);
} catch (\Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
