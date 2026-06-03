# NexaBot WhatsApp Broadcast System - Complete Implementation Guide

## Overview

The WhatsApp Broadcast System is a production-ready feature that allows SaaS users to send mass WhatsApp messages to their contacts with full tracking and analytics capabilities.

## Features

### Core Features
- **Campaign Management**: Create, edit, duplicate, and delete broadcast campaigns
- **Multiple Recipient Types**: Select recipients by individual contacts, tags, type, or all contacts
- **Message Types**: Support for text, image, document, and combined media messages
- **Personalization**: Use variables like {{name}}, {{phone}}, {{tag}} for custom messaging
- **Schedule Support**: Send immediately or schedule for a specific date and time
- **Rate Limiting**: Configurable message delays to prevent WhatsApp spam detection
- **Status Tracking**: Real-time tracking of message delivery status
- **Analytics**: Comprehensive statistics on delivery rates, failures, and success metrics
- **Export**: Download campaign results as CSV

### Package-Based Access
- **Basic Plan**: No access to broadcast feature
- **Pro Plan**: 1,000 recipients per month limit
- **Business Plan**: Unlimited broadcast recipients

## Database Schema

### broadcasts
- `id`: Primary key
- `user_id`: Foreign key to users
- `subscription_id`: Foreign key to subscriptions
- `device_id`: Foreign key to whatsapp_devices
- `campaign_name`: Broadcast campaign name
- `message_type`: Type of message (text, image, document, etc.)
- `message_content`: The actual message content
- `status`: draft, scheduled, queued, sent, failed, cancelled
- `scheduled_at`: When to send the broadcast
- `sent_at`: When the broadcast was sent
- `total_recipients`: Number of recipients
- `success_count`: Number of successfully sent messages
- `delivered_count`: Number of delivered messages
- `failed_count`: Number of failed messages
- `recipient_selection_type`: How recipients were selected
- `contact_filter`: JSON filter criteria
- `message_delay`: Delay in seconds between messages
- `variables`: JSON array of personalization variables

### broadcast_recipients
- `id`: Primary key
- `broadcast_id`: Foreign key to broadcasts
- `contact_id`: Foreign key to contacts
- `phone_number`: Phone number of recipient
- `status`: pending, queued, sending, delivered, failed, cancelled
- `message_id`: WhatsApp message ID
- `failed_reason`: Reason for failure if applicable
- `sent_at`: When message was sent
- `delivered_at`: When message was delivered

### broadcast_schedules
- `id`: Primary key
- `broadcast_id`: Foreign key to broadcasts
- `scheduled_at`: When to send
- `timezone`: User's timezone
- `status`: pending, executed, failed
- `error_message`: Error message if failed
- `executed_at`: When executed

### broadcast_logs
- `id`: Primary key
- `broadcast_id`: Foreign key to broadcasts
- `contact_id`: Foreign key to contacts
- `device_id`: Foreign key to whatsapp_devices
- `status`: pending, sent, delivered, failed
- `message_id`: WhatsApp message ID
- `response`: API response details
- `personalized_content`: The personalized message that was sent
- `sent_at`: When sent
- `delivered_at`: When delivered
- `read_at`: When read

## Models

### Broadcast
```php
// Main broadcast model with relationships
- belongsTo(User)
- belongsTo(Subscription)
- belongsTo(WhatsappDevice)
- hasMany(BroadcastRecipient)
- hasMany(BroadcastSchedule)
- hasMany(BroadcastLog)
- hasManyThrough(Contact) via BroadcastRecipient

// Methods
- successRate(): float
- failureRate(): float
- deliveryRate(): float
- isLockedByPackage(): bool
```

### BroadcastRecipient
```php
// Individual recipient record for each broadcast
- belongsTo(Broadcast)
- belongsTo(Contact)
```

### BroadcastSchedule
```php
// Schedule information for broadcasts
- belongsTo(Broadcast)
- isPending(): bool
```

### BroadcastLog
```php
// Detailed log of each sent message
- belongsTo(Broadcast)
- belongsTo(Contact)
- belongsTo(WhatsappDevice)
```

## Controllers

### BroadcastController
- **index()**: List all broadcasts with statistics
- **create()**: Show form to create new broadcast
- **store()**: Save new broadcast
- **show()**: Display broadcast details and analytics
- **edit()**: Edit draft broadcast
- **update()**: Update draft broadcast
- **destroy()**: Delete broadcast
- **duplicate()**: Create a copy of broadcast
- **cancel()**: Cancel scheduled/queued broadcast
- **resendFailed()**: Retry failed messages
- **export()**: Export results as CSV

## Services

### BroadcastService
Main business logic layer for broadcast operations:

```php
// Core Methods
create(userId, data): Broadcast
addRecipients(broadcast, recipients): int
getRecipientsByType(broadcast): array
queueBroadcast(broadcast, sendNow): bool
sendNow(broadcast): bool
scheduleForLater(broadcast): bool
personalizeContent(broadcast, contactData): string
getStats(broadcast): array
updateRecipientStatus(broadcast, recipient, status): void
updateBroadcastCounters(broadcast): void
getMonthlyUsage(userId): int
canSendBroadcast(userId, totalRecipients): bool
cancel(broadcast): bool
duplicate(broadcast): Broadcast
delete(broadcast): bool
```

## Queue Jobs

### SendBroadcastJob
Handles sending individual messages:
- Personalizes message content
- Sends via WhatsApp API
- Updates recipient status
- Logs message delivery
- Retries on failure (3 attempts)

### ProcessBroadcastScheduleJob
Executes scheduled broadcasts:
- Checks if scheduled time has passed
- Triggers sending process
- Updates schedule status
- Handles errors

## Routes

### Broadcast Routes (Dashboard)
```
GET    /dashboard/broadcast                    # List broadcasts
GET    /dashboard/broadcast/create             # Create form
POST   /dashboard/broadcast                    # Store new
GET    /dashboard/broadcast/{id}               # Show details
GET    /dashboard/broadcast/{id}/edit          # Edit form
PUT    /dashboard/broadcast/{id}               # Update
DELETE /dashboard/broadcast/{id}               # Delete
POST   /dashboard/broadcast/{id}/duplicate     # Duplicate
POST   /dashboard/broadcast/{id}/cancel        # Cancel
POST   /dashboard/broadcast/{id}/resend-failed # Resend failed
GET    /dashboard/broadcast/{id}/export        # Export CSV
```

## Authorization (Policies)

BroadcastPolicy enforces:
- Users can only view their own broadcasts
- Only Pro+ users can create broadcasts
- Only draft broadcasts can be edited
- Only draft/cancelled broadcasts can be deleted
- Only scheduled/queued broadcasts can be cancelled
- Any broadcast can be duplicated by owner
- Failed messages can be resent for sent/queued broadcasts
- Results can be exported by owner

## Usage Flow

### 1. Create Campaign
```
User → Create Form → Fill Details → Save as Draft
```

### 2. Select Recipients
```
Choose Selection Type:
- Individual: Select specific contacts
- Tags: Select by contact tags
- All: All contacts
- Filtered: Filter by contact type
- Imported: Upload phone numbers
```

### 3. Configure Message
```
- Select Message Type (text/image/document)
- Write Content (with {{variable}} placeholders)
- Set Message Delay (1-60 seconds)
```

### 4. Schedule or Send
```
Option A: Send Now
- Immediately queue for sending
- Messages sent with configured delay

Option B: Schedule Later
- Set date, time, and timezone
- Job executes at scheduled time
```

### 5. Monitor Progress
```
- Real-time status updates
- Analytics dashboard
- Progress bars
- Recipient list with status
```

### 6. Export Results
```
- Download CSV with all recipient details
- Includes sent/delivered/failed status
- Includes timestamps and failure reasons
```

## Personalization Variables

### Available Variables
- `{{name}}`: Contact full name
- `{{phone}}`: Contact phone number
- `{{tag}}`: First contact tag

### Example
```
Halo {{name}}, nomor Anda: {{phone}}
Kategori: {{tag}}

Pesan spesial untuk Anda!
```

## Package Limits

### Basic Plan
- ❌ No broadcast access
- Shows upgrade prompt

### Pro Plan
- ✅ Broadcast enabled
- 1,000 recipients per month limit
- Tracked across all campaigns

### Business Plan
- ✅ Broadcast enabled
- Unlimited recipients
- Unlimited campaigns

## Rate Limiting

### WhatsApp Compliance
- Default: 3 seconds between messages
- Configurable: 1-60 seconds
- Prevents spam detection
- Ensures delivery reliability

## Message Status Flow

```
Pending
  ↓
Queued
  ↓
Sending
  ├→ Delivered ✓
  ├→ Failed ✗
  └→ Cancelled ⊘
```

## API Integration Points

The SendBroadcastJob includes hooks for WhatsApp API integration:

```php
// Currently returns simulated success
// Replace with actual API calls:

$messageService->sendMessage(
    devicePhone: string,
    recipientPhone: string,
    content: string,
    messageType: string
): array {
    'success': bool,
    'message_id': string,
    'error': string
}
```

## Monitoring & Analytics

### Dashboard Statistics
- Total Broadcasts Sent
- Total Messages Delivered
- Total Messages Failed
- Total Recipients
- Monthly Usage (Pro plan)

### Per-Campaign Analytics
- Total Recipients
- Pending/Queued/Delivered/Failed counts
- Success Rate (%)
- Failure Rate (%)
- Delivery Rate (%)
- Progress bars for visual tracking

### Detailed Recipient List
- Phone number
- Contact name
- Current status
- Sent timestamp
- Delivered timestamp
- Failure reason (if applicable)

## Security & Authorization

### User Isolation
- Users only see their own broadcasts
- Cross-user access prevented at policy level

### Tenant Isolation
- Data filtered by user_id at all levels
- Subscription-based feature access

### Permission Checks
- Package verification before broadcast creation
- Monthly limit validation
- Device connectivity verification

### Audit Logging
- All broadcast actions logged
- Failure tracking
- Retry attempts recorded

## Performance Optimizations

### Database
- Indexed queries on user_id, status, scheduled_at
- Efficient relationship loading with ->with()
- Pagination for recipient lists (20 per page)

### Caching
- Can implement Redis for monthly usage tracking
- Schedule cache invalidation on status changes

### Queue Processing
- Asynchronous job processing
- Configurable delay between messages
- Retry mechanism with exponential backoff

### Lazy Loading
- Paginated recipient display
- On-demand statistics calculation
- Deferred log entry creation

## Customization

### Extending Variables
Add to `BroadcastService::personalizeContent()`:
```php
$contactData = [
    'name' => $contact->name,
    'phone' => $contact->phone_number,
    'tag' => $contact->tags()->pluck('name')->first(),
    // Add custom fields:
    'company' => $contact->company,
    'custom_field' => $contact->custom_field,
];
```

### Adding Message Types
1. Update migration with new enum value
2. Add handling in SendBroadcastJob
3. Update UI in create/edit forms
4. Add file upload logic if needed

### Custom Filters
Extend `BroadcastService::getRecipientsByType()` with new filter types.

## Troubleshooting

### Issue: "Feature not available in your plan"
- **Solution**: Verify user has active Pro+ subscription
- Check `User::activeSubscription()` returns valid subscription

### Issue: "No WhatsApp device connected"
- **Solution**: User must connect device before broadcasting
- Device status must be 'connected'

### Issue: Messages not sending
- **Solution**: Check queue processing with `php artisan queue:listen`
- Verify WhatsApp API credentials in .env
- Check failed_jobs table for error details

### Issue: Monthly limit exceeded
- **Solution**: Wait for next month or upgrade to Business plan
- Usage tracked from start of month

## Testing

### Unit Tests
```bash
php artisan test tests/Unit/BroadcastServiceTest.php
```

### Feature Tests
```bash
php artisan test tests/Feature/BroadcastControllerTest.php
```

### Manual Testing Checklist
- [ ] Create broadcast as Pro user
- [ ] Create broadcast as Basic user (should fail)
- [ ] Send to individual contacts
- [ ] Send to tagged contacts
- [ ] Schedule for future time
- [ ] Cancel scheduled broadcast
- [ ] Resend failed messages
- [ ] Export results
- [ ] Verify monthly limits
- [ ] Test personalization variables

## Future Enhancements

1. **AI-Powered Personalization**: Use NexaBot AI to generate personalized messages
2. **Template Library**: Pre-built message templates
3. **A/B Testing**: Compare multiple message variations
4. **Contact Segmentation**: Advanced filtering and targeting
5. **Webhook Integration**: Track delivery via webhooks
6. **Multi-Device Broadcasting**: Send from multiple devices simultaneously
7. **Media Management**: Store and manage broadcast media files
8. **Message Automation**: Time-based and event-based triggers
9. **Two-Way Conversations**: Reply handling for broadcast responses
10. **Advanced Analytics**: Detailed demographic breakdowns

## Support

For issues or questions about the broadcast system, refer to:
- Code comments in controllers and services
- Inline documentation in model methods
- Policy conditions in BroadcastPolicy
- Database schema in migrations
