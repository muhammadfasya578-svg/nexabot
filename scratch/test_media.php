<?php
// Set up Laravel environment
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\EvolutionApiService;
use App\Models\WhatsappDevice;
use App\Models\Contact;

$sessionName = 'session_user_48_001_1780908608';
$device = WhatsappDevice::where('session_name', $sessionName)->first();
if (!$device) {
    echo "Error: Device with session {$sessionName} not found in DB!\n";
    exit;
}

$contact = Contact::first();
$to = $contact ? $contact->phone_number : 'test';

echo "Using Device Session: {$device->session_name}\n";
echo "Sending to: {$to}\n";

$attachmentsDir = public_path('uploads/attachments');
if (!is_dir($attachmentsDir)) {
    echo "Error: attachments directory not found at {$attachmentsDir}\n";
    exit;
}

$files = array_diff(scandir($attachmentsDir), ['.', '..']);
if (empty($files)) {
    echo "Error: No files found in public/uploads/attachments/\n";
    exit;
}

$fileName = reset($files);
$internalUrl = "http://app:8000/uploads/attachments/" . $fileName;
echo "Internal URL: {$internalUrl}\n";

$evolutionService = new EvolutionApiService();
$result = $evolutionService->sendMedia(
    $device->session_name,
    $to,
    $internalUrl,
    'image',
    'image/png',
    $fileName,
    'Test internal media sending via active session'
);

print_r($result);
