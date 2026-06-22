<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../bootstrap/app.php';

use App\Models\Contact;
use App\Models\WhatsappDevice;
use Illuminate\Support\Facades\DB;

$kernel = app(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== STARTING BACKFILL OF CONTACTS DEVICE_ID ===\n";

$orphanedContacts = Contact::whereNull('device_id')->get();
echo "Found " . $orphanedContacts->count() . " orphaned contacts with device_id = NULL.\n";

$updatedCount = 0;
foreach ($orphanedContacts as $contact) {
    // Find the active/connected device for this user
    $device = WhatsappDevice::where('user_id', $contact->user_id)
        ->orderByRaw("FIELD(status, 'connected', 'connecting', 'disconnected')")
        ->orderBy('created_at', 'desc')
        ->first();

    if ($device) {
        $contact->update(['device_id' => $device->id]);
        echo "Updated Contact ID: {$contact->id} (User: {$contact->user_id}) -> Device ID: {$device->id} ({$device->session_name})\n";
        $updatedCount++;
    } else {
        echo "Warning: No device found for Contact ID: {$contact->id} (User: {$contact->user_id})\n";
    }
}

echo "=== BACKFILL COMPLETE. Updated {$updatedCount} contacts. ===\n";
