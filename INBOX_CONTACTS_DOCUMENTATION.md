# NexaBot Inbox & Contact Management Module - Complete Documentation

## Overview

The Inbox & Contact Management module is a production-ready WhatsApp CRM system that enables users to:
- View and manage WhatsApp conversations
- Send and receive messages  
- Manage contacts with tags and notes
- Search and filter conversations
- Track message status and delivery

## Architecture

### Database Schema

#### conversations Table
- **id**: Primary key
- **user_id**: Foreign key to users table (tenant isolation)
- **device_id**: Foreign key to whatsapp_devices table
- **contact_id**: Foreign key to contacts table
- **last_message**: Text of last message
- **last_message_at**: Timestamp of last message
- **unread_count**: Count of unread messages
- **is_pinned**: Boolean for pinned conversations
- **is_muted**: Boolean for muted conversations
- **is_archived**: Boolean for archived conversations
- **created_at, updated_at**: Timestamps

Indexes:
- `user_id, device_id` - For fetching user conversations
- `user_id, is_archived` - For filtering archived
- `last_message_at` - For sorting by recent

#### messages Table (Enhanced)
- **id**: Primary key
- **conversation_id**: Foreign key to conversations
- **user_id**: Foreign key to users (tenant isolation)
- **whatsapp_device_id**: Foreign key to whatsapp_devices
- **contact_id**: Foreign key to contacts
- **wa_message_id**: WhatsApp's unique message ID
- **direction**: 'inbound' or 'outbound'
- **message_text**: Message content
- **message_type**: 'text', 'image', 'document', 'audio', 'video', 'sticker'
- **status**: 'pending', 'sent', 'delivered', 'read', 'failed'
- **read_at**: When message was read by recipient
- **delivered_at**: When message was delivered
- **ai_reply**: Boolean for AI-generated replies
- **ai_response**: AI response text if applicable

#### message_attachments Table
- **id**: Primary key
- **message_id**: Foreign key to messages
- **attachment_type**: Type of attachment
- **file_name**: Original filename
- **mime_type**: MIME type
- **file_size**: File size in bytes
- **file_url**: URL to download file
- **thumbnail_url**: URL to thumbnail (for images)
- **metadata**: JSON metadata

#### contact_tags Table
- **id**: Primary key
- **user_id**: Foreign key to users
- **name**: Tag name (unique per user)
- **color**: Hex color or tailwind color
- **description**: Tag description

#### contact_tag Pivot Table
- **id**: Primary key
- **contact_id**: Foreign key to contacts
- **contact_tag_id**: Foreign key to contact_tags
- Unique constraint: (contact_id, contact_tag_id)

#### contact_notes Table
- **id**: Primary key
- **contact_id**: Foreign key to contacts
- **user_id**: Foreign key to users (who wrote the note)
- **content**: Note text
- **note_type**: 'general', 'sales', 'support', 'internal'
- **is_pinned**: Boolean for pinned notes

#### contacts Table (Enhanced)
- **id**: Primary key
- **user_id**: Foreign key to users (tenant isolation)
- **device_id**: Foreign key to whatsapp_devices
- **phone_number**: Contact phone number
- **name**: Contact name
- **profile_picture**: Avatar URL
- **last_interaction**: Last interaction timestamp
- **is_blocked**: Boolean for blocked contacts
- **total_messages**: Count of messages
- **status**: 'active', 'inactive', 'blocked'

### Models & Relationships

```
User
  ├── has many Conversations
  ├── has many Messages
  ├── has many Contacts
  ├── has many ContactTags
  └── has many ContactNotes

WhatsappDevice
  ├── has many Conversations
  ├── has many Messages
  └── has many Contacts

Conversation
  ├── belongs to User
  ├── belongs to WhatsappDevice
  ├── belongs to Contact
  └── has many Messages

Message
  ├── belongs to User
  ├── belongs to Conversation
  ├── belongs to WhatsappDevice
  ├── belongs to Contact
  └── has many MessageAttachments

MessageAttachment
  └── belongs to Message

Contact
  ├── belongs to User
  ├── belongs to WhatsappDevice
  ├── has many Messages
  ├── has many Conversations
  ├── has many ContactTags (pivot)
  └── has many ContactNotes

ContactTag
  ├── belongs to User
  └── belongs to many Contacts

ContactNote
  ├── belongs to Contact
  └── belongs to User
```

### Services

#### ConversationService
**Purpose**: Manages conversation operations

**Methods**:
- `getOrCreate(device, contact)` - Get or create conversation
- `updateWithMessage(conversation, message)` - Update conversation with message
- `getUserConversations(userId, deviceId, filter, perPage)` - Paginated conversations
- `search(userId, search, perPage)` - Search conversations
- `markAsRead(conversation)` - Mark all messages as read
- `togglePin(conversation)` - Toggle pin status
- `toggleMute(conversation)` - Toggle mute status
- `archive(conversation)` - Archive conversation
- `unarchive(conversation)` - Unarchive conversation
- `getStatistics(userId)` - Get conversation stats

#### MessageService
**Purpose**: Manages message operations

**Methods**:
- `sendMessage(device, contact, text, type, metadata)` - Send outbound message
- `receiveMessage(device, contact, text, type, waMessageId)` - Store incoming message
- `attachFile(message, type, fileName, mimeType, size, url, thumbnail, metadata)` - Add attachment
- `markAsRead(message)` - Mark message as read
- `markAsDelivered(message)` - Mark message as delivered
- `markAsSent(message, waMessageId)` - Mark message as sent
- `getMessages(conversation, perPage)` - Get paginated messages
- `getMessageThread(conversation)` - Get all messages in thread
- `searchMessages(conversation, query)` - Search messages
- `deleteMessage(message)` - Delete message
- `getStatistics(userId)` - Get message stats

#### ContactService
**Purpose**: Manages contact operations

**Methods**:
- `createOrUpdate(device, phone, name, picture)` - Create/update contact
- `getUserContacts(userId, perPage)` - Get paginated contacts
- `search(userId, search, perPage)` - Search contacts
- `getByTag(userId, tagId, perPage)` - Get contacts by tag
- `addTag(contact, tagId)` - Add tag to contact
- `removeTag(contact, tagId)` - Remove tag from contact
- `createNote(contact, userId, content, type)` - Create note
- `updateNote(note, content, type)` - Update note
- `deleteNote(note)` - Delete note
- `togglePinNote(note)` - Toggle note pin
- `block(contact)` - Block contact
- `unblock(contact)` - Unblock contact
- `delete(contact)` - Delete contact
- `getStatistics(userId)` - Get contact stats
- `getOrCreatePredefinedTags(userId)` - Create default tags
- `createTag(userId, name, color, description)` - Create custom tag

### Controllers

#### InboxController
**Routes**:
- `GET /dashboard/inbox` - Show inbox
- `GET /dashboard/inbox/{conversation}` - Show conversation
- `POST /dashboard/inbox/{conversation}/send` - Send message
- `POST /dashboard/inbox/{conversation}/pin` - Toggle pin
- `POST /dashboard/inbox/{conversation}/mute` - Toggle mute
- `POST /dashboard/inbox/{conversation}/archive` - Archive
- `POST /dashboard/inbox/{conversation}/unarchive` - Unarchive
- `POST /dashboard/inbox/{conversation}/mark-read` - Mark read
- `DELETE /dashboard/inbox/{conversation}` - Delete

#### ContactController
**Routes**:
- `GET /dashboard/contacts` - List contacts
- `GET /dashboard/contacts/create` - Create form
- `POST /dashboard/contacts` - Store contact
- `GET /dashboard/contacts/{contact}` - Show contact profile
- `GET /dashboard/contacts/{contact}/edit` - Edit form
- `POST /dashboard/contacts/{contact}` - Update contact
- `DELETE /dashboard/contacts/{contact}` - Delete contact
- `POST /dashboard/contacts/{contact}/block` - Block contact
- `POST /dashboard/contacts/{contact}/unblock` - Unblock contact
- `POST /dashboard/contacts/{contact}/notes` - Add note
- `POST /dashboard/contacts/notes/{note}` - Update note
- `DELETE /dashboard/contacts/notes/{note}` - Delete note
- `POST /dashboard/contacts/notes/{note}/pin` - Toggle note pin
- `POST /dashboard/contacts/{contact}/tags` - Add tag
- `DELETE /dashboard/contacts/{contact}/tags` - Remove tag

### Authorization Policies

#### ConversationPolicy
- Users can only view conversations they own
- Users can only manage conversations of their own
- Subscription required to create conversations

#### ContactPolicy
- Users can only view contacts they own
- Users can only manage contacts they own
- Subscription required to create contacts

## Features

### Inbox Features

1. **Conversation List**
   - 3-column responsive layout
   - Profile pictures and contact names
   - Unread message count badges
   - Last message preview
   - Time since last message
   - Pin/mute/archive actions

2. **Message Thread**
   - Chronological message display
   - Inbound/outbound differentiation
   - Message status indicators (pending, sent, delivered, read)
   - File attachments with previews
   - Timestamp on each message
   - Auto-scroll to latest message

3. **Message Composer**
   - Text input with character counter
   - Emoji picker button
   - File attachment button
   - Send button with loading state
   - Typing indicator

4. **Filtering & Search**
   - Filter by: All, Unread, Read, Today, This Week, Tagged, Archived
   - Search by phone, name, or message content
   - Real-time search results

5. **Conversation Management**
   - Pin important conversations
   - Mute conversation notifications
   - Archive conversations
   - Delete conversations
   - Mark all as read

### Contact Features

1. **Contact List**
   - Table view with sorting
   - Profile pictures
   - Contact name and phone
   - Associated tags
   - Message count
   - Last interaction date
   - Bulk actions

2. **Contact Profile**
   - Avatar display
   - Contact info (name, phone)
   - Total messages count
   - Conversation count
   - Last interaction date
   - Tags display
   - Recent messages
   - Internal notes section

3. **Contact Management**
   - Create new contacts
   - Edit contact info
   - Delete contacts
   - Block/unblock contacts
   - Assign tags
   - Add/edit/delete notes
   - Pin important notes

4. **Tags System**
   - Predefined tags: Customer, Lead, Hot Lead, VIP, School, Business
   - Custom tags with custom colors
   - Multi-tag assignment
   - Filter by tag

5. **Notes System**
   - 4 note types: General, Sales, Support, Internal
   - Pin important notes
   - Note timestamps
   - Author information
   - Full note history

## Usage Guide

### Sending a Message

1. Navigate to Inbox
2. Click on a conversation or create new
3. Type message in composer
4. Attach files if needed
5. Click Send button
6. Message status updates in real-time

### Managing Contacts

1. Go to Contacts page
2. Click "Tambah Kontak" to create new
3. Fill contact details and tags
4. View contact profile by clicking contact name
5. Add/edit notes in the notes section
6. Manage tags from contact profile

### Searching Conversations

1. In Inbox, use search bar
2. Search by phone, name, or message content
3. Use filter dropdown for predefined filters
4. Results update in real-time

### Filtering Conversations

**All** - Show all conversations
**Unread** - Show only conversations with unread messages
**Read** - Show only conversations with all read messages
**Today** - Show conversations from today
**Archived** - Show archived conversations
**Pinned** - Show pinned conversations

## Real-time Features

### Current Implementation
- Message status updates via webhook callbacks
- Conversation list updates on message send
- Unread count updates

### Future Real-time Enhancement
Using Laravel Reverb or Broadcasting:
- Real-time message delivery (delivered/read status)
- Real-time typing indicators
- Real-time online status
- Real-time conversation updates

### Implementation Steps for Real-time
1. Setup Laravel Reverb or Broadcast driver
2. Create Events:
   - `MessageSent` event
   - `MessageRead` event
   - `TypingIndicator` event
3. Create Listeners to broadcast events
4. Update frontend to listen for events
5. Update real-time status in UI

## Security

### User Isolation (Multi-tenancy)
- All queries filtered by `user_id`
- Authorization policies enforce ownership
- Cannot access other users' data

### Tenant Isolation (Device-level)
- Conversations tied to specific device
- Messages tied to device and user
- Contacts associated with device

### Authorization
- Gates and Policies check ownership
- Route middleware ensures authentication
- CSRF protection on forms
- SQL injection prevention via Eloquent

### Data Ownership Validation
- All CRUD operations verify user ownership
- Webhook handlers validate device ownership
- Message receivers validate device

## Performance Optimizations

### Database
- Proper indexing on frequently queried columns
- Eager loading relationships with `with()`
- Pagination for large datasets
- Soft deletes for data retention

### Caching
- Cache contact tags per user
- Cache conversation metadata
- Cache message statistics
- Use Redis for cache driver

### Lazy Loading
- Pagination on conversation list
- Lazy load message attachments
- Load messages on demand
- Paginate notes and messages

### Query Optimization
- Select only needed columns
- Use count() for statistics
- Batch operations where possible
- Avoid N+1 queries

## Integration Points

### WhatsApp Engine Integration
When receiving messages from WhatsApp:

```php
// In WebhookController or similar
$contact = $contactService->createOrUpdate(
    $device,
    $phoneNumber,
    $name,
    $profilePicture
);

$message = $messageService->receiveMessage(
    $device,
    $contact,
    $messageText,
    $messageType,
    $waMessageId
);

// Broadcast event for real-time
MessageReceived::broadcast($message);
```

When sending messages:
```php
$message = $messageService->sendMessage(
    $device,
    $contact,
    $messageText
);

// Send to WhatsApp Engine API
$waEngine->sendMessage($device, $contact->phone_number, $messageText);

// Message status updates via webhook callback
```

## Testing

### Unit Tests
- Test ContactService methods
- Test MessageService methods
- Test ConversationService methods
- Test Policy authorization

### Feature Tests
- Test Inbox routes and views
- Test Contact CRUD operations
- Test search and filter functionality
- Test real-time updates

### Example Test
```php
test('can send message', function () {
    $user = User::factory()->create();
    $device = WhatsappDevice::factory()->create(['user_id' => $user->id]);
    $contact = Contact::factory()->create(['device_id' => $device->id]);
    $conversation = Conversation::factory()->create([
        'user_id' => $user->id,
        'device_id' => $device->id,
        'contact_id' => $contact->id,
    ]);

    $response = $this->actingAs($user)
        ->post(route('dashboard.inbox.send', $conversation), [
            'message' => 'Test message',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversation->id,
        'message_text' => 'Test message',
    ]);
});
```

## Future Enhancements

1. **Message Scheduling**
   - Schedule messages to send later
   - Recurring message templates
   - Bulk scheduling

2. **Message Templates**
   - Pre-built message templates
   - Template variables
   - Quick replies

3. **Automated Responses**
   - Auto-reply rules
   - Keyword-based responses
   - Working hours configuration

4. **Advanced Analytics**
   - Message statistics
   - Response time analytics
   - Contact engagement metrics

5. **Team Collaboration**
   - Assign conversations to team members
   - Internal comments
   - Assignment notifications

6. **Integrations**
   - CRM integrations
   - Calendar integrations
   - External API webhooks

7. **Compliance**
   - Message retention policies
   - GDPR compliance
   - Data export functionality

## Troubleshooting

### Messages not appearing
1. Check device connection status
2. Verify user subscription is active
3. Check message status in database
4. Review webhook logs

### Contacts not syncing
1. Verify device is connected
2. Check contact creation logic
3. Verify phone number format
4. Review error logs

### Search not working
1. Check search query format
2. Verify database has data
3. Check search index status
4. Review database performance

## Support & Maintenance

### Regular Maintenance
- Archive old conversations
- Delete inactive contacts
- Backup database regularly
- Monitor database size

### Monitoring
- Track message delivery times
- Monitor conversation counts
- Alert on failed messages
- Track system performance

### Updates
- Keep dependencies updated
- Monitor WhatsApp API changes
- Update security patches
- Review performance metrics

---

**Version**: 1.0.0  
**Last Updated**: June 2, 2026  
**Status**: Production Ready
