# WhatsApp Broadcast System - Quick Reference

## Quick Start

### User-Facing Features
1. **Dashboard**: `/dashboard/broadcast` - Overview and campaign list
2. **Create**: `/dashboard/broadcast/create` - New campaign form
3. **View**: `/dashboard/broadcast/{id}` - Campaign details and analytics
4. **Edit**: `/dashboard/broadcast/{id}/edit` - Modify draft campaigns
5. **Export**: `/dashboard/broadcast/{id}/export` - Download results as CSV

### Key Components

| Component | Location | Purpose |
|-----------|----------|---------|
| Controller | `app/Http/Controllers/BroadcastController.php` | Handle HTTP requests |
| Service | `app/Services/Broadcast/BroadcastService.php` | Business logic |
| Models | `app/Models/Broadcast*.php` | Database entities |
| Policy | `app/Policies/BroadcastPolicy.php` | Authorization |
| Jobs | `app/Jobs/*BroadcastJob.php` | Queue processing |
| Views | `resources/views/dashboard/broadcast/` | UI templates |
| Routes | `routes/web.php` | URL routing |
| Migrations | `database/migrations/*broadcast*.php` | Database schema |

## Usage Examples

### Create a Broadcast (Code)
```php
$service = new BroadcastService();

// 1. Create broadcast
$broadcast = $service->create($userId, [
    'device_id' => 1,
    'campaign_name' => 'Monthly Newsletter',
    'message_type' => 'text',
    'message_content' => 'Halo {{name}}, berikut newsletter bulan ini...',
    'recipient_selection_type' => 'tags',
    'message_delay' => 5,
]);

// 2. Add recipients
$recipients = [
    ['contact_id' => 1],
    ['contact_id' => 2],
    ['phone_number' => '62812345678'],
];
$service->addRecipients($broadcast, $recipients);

// 3. Queue for sending
$service->queueBroadcast($broadcast, sendNow: true);
```

### Check Broadcast Status
```php
$broadcast = Broadcast::find(1);

// Get statistics
$stats = $service->getStats($broadcast);
echo "Delivered: {$stats['delivered']} / {$stats['total']}";
echo "Success Rate: {$stats['success_rate']}%";

// Check specific rates
$successRate = $broadcast->successRate();
$failureRate = $broadcast->failureRate();
$deliveryRate = $broadcast->deliveryRate();
```

### Verify Package Limits
```php
$service = new BroadcastService();

// Check if user can send
$canSend = $service->canSendBroadcast($userId, $totalRecipients);

if (!$canSend) {
    echo "Monthly limit exceeded or insufficient plan";
}

// Get monthly usage
$usage = $service->getMonthlyUsage($userId);
echo "This month: $usage / 1000 recipients";
```

## Database Queries

### Get User's Broadcasts
```php
$broadcasts = Broadcast::where('user_id', $userId)
    ->with(['device', 'subscription.package'])
    ->orderBy('created_at', 'desc')
    ->paginate(15);
```

### Get Failed Recipients
```php
$failed = BroadcastRecipient::where('broadcast_id', $broadcastId)
    ->where('status', 'failed')
    ->with('contact')
    ->get();
```

### Get Delivery Stats
```php
$stats = BroadcastRecipient::where('broadcast_id', $broadcastId)
    ->groupBy('status')
    ->selectRaw('status, count(*) as total')
    ->get();
```

### Get Monthly Usage
```php
$usage = Broadcast::where('user_id', $userId)
    ->whereBetween('created_at', [
        now()->startOfMonth(),
        now()->endOfMonth()
    ])
    ->sum('total_recipients');
```

## API Integration

### WhatsApp API Integration Point
File: `app/Jobs/SendBroadcastJob.php`

```php
// Replace this method to integrate with actual WhatsApp API:
protected function sendViaWhatsApp(string $message): array
{
    // Currently simulates success
    // Integrate with:
    // - Evolution API
    // - WhatsApp Business API
    // - Custom WhatsApp integration
    
    return [
        'success' => true,
        'message_id' => 'wamid_' . uniqid(),
    ];
}
```

### Expected Response Format
```php
[
    'success' => bool,        // true/false
    'message_id' => string,   // WhatsApp message ID
    'error' => string,        // Error message if success=false
]
```

## Configuration

### Message Delay
```php
// User sets in form: 1-60 seconds
// Default: 3 seconds
// Calculated per recipient: delay * recipient_index
```

### Timezones
```php
// Supported in schedule form
- UTC
- Asia/Jakarta (WIB)
- Asia/Bangkok
// Add more as needed
```

### Queue Configuration
Edit `config/queue.php`:
```php
'default' => env('QUEUE_DRIVER', 'database'),
'connections' => [
    'database' => [
        'driver' => 'database',
        'table' => 'jobs',
        'queue' => 'default',
        'retry_after' => 90,
    ],
]
```

## Monitoring

### Queue Status
```bash
# Check pending jobs
php artisan queue:failed

# Listen for jobs
php artisan queue:listen

# Retry failed jobs
php artisan queue:retry {id}
```

### Database Status
```sql
-- Check broadcasts
SELECT * FROM broadcasts WHERE user_id = ?;

-- Check recipient status distribution
SELECT status, COUNT(*) FROM broadcast_recipients 
WHERE broadcast_id = ? GROUP BY status;

-- Check failed reasons
SELECT failed_reason, COUNT(*) FROM broadcast_recipients
WHERE broadcast_id = ? AND status = 'failed' 
GROUP BY failed_reason;
```

## Troubleshooting

### Debug Logs
Check `storage/logs/laravel.log`:
```
[BROADCAST] SendBroadcastJob Error: {error}
[BROADCAST] Created broadcast: {id}
[BROADCAST] Updated recipient status: {id} -> {status}
```

### Common Issues

| Problem | Solution |
|---------|----------|
| Messages not sent | Check queue: `php artisan queue:listen` |
| Status not updating | Verify recipient relationships in database |
| Monthly limit wrong | Clear cache: `php artisan cache:clear` |
| Device not showing | Verify device is connected: `status = 'connected'` |
| Cannot create broadcast | Check if Pro+ subscription active |
| Recipients list empty | Verify contact filtering logic |

## Security Checklist

- [ ] All routes have auth middleware
- [ ] Policy checks before CRUD operations
- [ ] User isolation enforced at query level
- [ ] Input validation on all forms
- [ ] CSRF protection on POST/PUT/DELETE
- [ ] Rate limiting on API endpoints (if added)
- [ ] Audit logging for admin operations
- [ ] Sensitive data sanitized in exports

## Performance Tips

1. **Pagination**: Always paginate large recipient lists (20 per page)
2. **Eager Loading**: Use `->with()` to load relationships
3. **Indexing**: Database indexes on `user_id`, `status`, `scheduled_at`
4. **Caching**: Cache monthly usage calculation
5. **Job Delays**: Stagger jobs to avoid database overload
6. **Cleanup**: Periodically delete old broadcast logs

## Testing Checklist

### Controller Tests
- [ ] Only authenticated users can access
- [ ] Policy gates work correctly
- [ ] Validation errors returned properly
- [ ] Redirects on success/failure

### Service Tests
- [ ] Recipients correctly filtered by type
- [ ] Message personalization works
- [ ] Statistics calculated correctly
- [ ] Monthly limits enforced

### Integration Tests
- [ ] Create → Queue → Send flow works
- [ ] Status updates propagate correctly
- [ ] Export generates valid CSV
- [ ] Scheduling triggers jobs

### Manual Tests
- [ ] Send as text message
- [ ] Send with personalizations
- [ ] Send to tagged contacts
- [ ] Cancel scheduled broadcast
- [ ] Resend failed messages
- [ ] Export and verify CSV

## Code Examples

### Get Today's Broadcasts
```php
$today = Broadcast::where('user_id', auth()->id())
    ->whereDate('created_at', today())
    ->count();
```

### Calculate Success Rate
```php
$broadcast = Broadcast::find($id);
$successRate = $broadcast->successRate(); // Returns 0-100
```

### Queue a Broadcast
```php
SendBroadcastJob::dispatch($broadcast, $recipient)
    ->delay(now()->addSeconds(10));
```

### Personalize a Message
```php
$service = new BroadcastService();
$content = $service->personalizeContent($broadcast, [
    'name' => 'John Doe',
    'phone' => '6281234567890',
    'tag' => 'VIP',
]);
```

## Environment Variables

Add to `.env`:
```
BROADCAST_DELAY=3
BROADCAST_MAX_RETRY=3
BROADCAST_TIMEOUT=300
```

## Related Documentation

- [Broadcast System Guide](./BROADCAST_SYSTEM_GUIDE.md) - Comprehensive documentation
- [Laravel Queues](https://laravel.com/docs/11.x/queues) - Queue system docs
- [Authorization Policies](https://laravel.com/docs/11.x/authorization) - Policy docs
- [Broadcasting](https://laravel.com/docs/11.x/broadcasting) - Real-time updates (future)
