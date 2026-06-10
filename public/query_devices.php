<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$devices = \App\Models\WhatsappDevice::all()->toArray();
file_put_contents(__DIR__ . '/query_devices.txt', json_encode($devices, JSON_PRETTY_PRINT));
echo "Done query";
