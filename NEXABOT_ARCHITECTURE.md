# NexaBot SaaS Platform - Complete Architecture & Implementation Plan

## Executive Summary
Building a production-ready AI-powered WhatsApp Automation SaaS platform with enterprise-grade architecture, scalability, and security.

---

## PHASE 1: Database & Models Foundation (PRIORITY)

### Database Schema Overview
```
Users
├── id, email, name, password, google_id, avatar, status
├── has_many: subscriptions, devices, contacts, messages, broadcasts
├── has_many: automations, api_keys, notifications
└── has_one: latest subscription, latest transaction

Packages
├── id, name, slug, price, duration_days, description
├── features: device_limit, daily_reply_limit, knowledge_base, broadcast, automation
├── has_many: subscriptions, transactions

Subscriptions
├── id, user_id, package_id, status, started_at, expired_at
├── belongs_to: user, package
└── has_many: devices, whatsapp_devices

Transactions
├── id, user_id, subscription_id, package_id, amount, payment_method
├── status: pending, success, failed
├── midtrans_transaction_id, order_id
├── belongs_to: user, subscription, package

WhatsappDevices
├── id, user_id, subscription_id, session_name, phone_number
├── status: connecting, connected, disconnected, expired
├── profile_name, profile_picture, connected_at, last_seen
├── belongs_to: user, subscription
└── has_many: messages, contacts

Contacts
├── id, user_id, device_id, phone_number, name, tags, notes
├── profile_picture, last_interaction, is_blocked
├── timestamps

Messages
├── id, user_id, device_id, contact_id, content, type, sender
├── status: sent, delivered, read
├── ai_reply: boolean, ai_response (text)
├── direction: incoming, outgoing
├── timestamps

KnowledgeBases
├── id, user_id, subscription_id, name, description
├── embedding_model, status: active/inactive
├── has_many: knowledge_documents

KnowledgeDocuments
├── id, knowledge_base_id, title, content, type
├── type: faq, pdf, docx, txt, url
├── embeddings (JSON for vector storage)
├── file_path (for PDF/DOCX/TXT), url (for website)

Broadcasts
├── id, user_id, subscription_id, title, content, type
├── status: draft, scheduled, sent, failed
├── scheduled_at, sent_at, contacts_count
├── has_many: broadcast_logs

BroadcastLogs
├── id, broadcast_id, contact_id, device_id, status, response
├── sent_at, delivered_at, read_at

Automations
├── id, user_id, subscription_id, name, description
├── workflow (JSON: nodes, edges, config)
├── status: active/inactive, trigger_config
├── has_many: automation_logs

AutomationLogs
├── id, automation_id, trigger_contact_id, device_id
├── status, executed_at, execution_time_ms

ApiKeys
├── id, user_id, name, key (hashed), secret (hashed)
├── rate_limit, expires_at, last_used_at
├── permissions: JSON array

ActivityLogs
├── id, user_id, action, model, model_id, changes (JSON)
├── ip_address, user_agent, timestamps

Notifications
├── id, user_id, type, title, message, read_at
├── data: JSON (contextual info)
├── timestamps
```

---

## PHASE 2: Core Services Architecture

### Service Layer Structure
```
app/Services/
├── Auth/
│   ├── AuthenticationService.php
│   └── SocialiteService.php
├── Payment/
│   ├── MidtransPaymentService.php (EXISTING)
│   ├── TripayPaymentService.php (EXISTING)
│   └── InvoiceGeneratorService.php
├── WhatsApp/
│   ├── EvolutionApiService.php (EXISTING)
│   └── WhatsAppDeviceService.php
├── AI/
│   ├── GeminiAIService.php
│   ├── KnowledgeSearchService.php
│   └── PromptBuilderService.php
├── Knowledge/
│   ├── KnowledgeBaseService.php
│   ├── DocumentProcessorService.php
│   └── EmbeddingService.php
├── Broadcast/
│   └── BroadcastService.php
├── Automation/
│   ├── AutomationEngineService.php
│   └── WorkflowExecutorService.php
├── Analytics/
│   └── AnalyticsService.php
└── Admin/
    └── AdminService.php
```

### Repository Pattern
```
app/Repositories/
├── UserRepository.php
├── SubscriptionRepository.php
├── DeviceRepository.php
├── MessageRepository.php
├── ContactRepository.php
├── BroadcastRepository.php
├── AutomationRepository.php
└── AnalyticsRepository.php
```

### Contracts (Interfaces)
```
app/Services/Contracts/
├── AIProviderContract.php (support multiple AI providers)
├── PaymentProviderContract.php
├── StorageContract.php
└── QueueContract.php
```

---

## PHASE 3: Controller Architecture

### Dashboard Controllers
```
app/Http/Controllers/Dashboard/
├── DashboardController.php (EXISTING - PARTIAL)
├── DeviceController.php (EXISTING - PARTIAL)
├── ProfileController.php (EXISTING)
├── SubscriptionController.php (EXISTING - PARTIAL)
├── InboxController.php (NEW)
├── ContactController.php (NEW)
├── SettingsController.php (NEW)
├── KnowledgeBaseController.php (NEW)
├── BroadcastController.php (NEW)
├── AutomationController.php (NEW)
└── AnalyticsController.php (NEW)
```

### API Controllers (for Business tier)
```
app/Http/Controllers/API/
├── MessageController.php
├── ContactController.php
├── BroadcastController.php
├── DeviceController.php
├── AnalyticsController.php
└── WebhookController.php
```

### Admin Controllers
```
app/Http/Controllers/Admin/
├── DashboardController.php
├── UserController.php
├── PackageController.php
├── TransactionController.php
├── DeviceController.php
├── AnalyticsController.php
└── SystemController.php
```

---

## PHASE 4: Authentication & Authorization

### Middleware
```
app/Http/Middleware/
├── CheckSubscription.php (verify active subscription)
├── CheckFeature.php (verify package feature access)
├── CheckAPIKey.php (API authentication)
├── TenantIsolation.php (multi-tenant security)
├── RateLimit.php (API rate limiting)
└── AuditLog.php (activity logging)
```

### Policies & Authorization
```
app/Policies/
├── UserPolicy.php
├── SubscriptionPolicy.php
├── DevicePolicy.php
├── MessagePolicy.php
├── BroadcastPolicy.php
├── AutomationPolicy.php
└── AdminPolicy.php
```

---

## PHASE 5: Events & Listeners

### Events
```
app/Events/
├── PaymentSuccessful.php (EXISTING)
├── SubscriptionActivated.php (EXISTING)
├── DeviceConnected.php
├── DeviceDisconnected.php
├── MessageReceived.php
├── BroadcastCompleted.php
├── AutomationTriggered.php
└── SubscriptionExpiring.php
```

### Listeners
```
app/Listeners/
├── SendPaymentSuccessNotification.php (EXISTING)
├── ProcessMessageWithAI.php
├── LogActivity.php
├── SendNotification.php
└── UpdateAnalytics.php
```

---

## PHASE 6: Jobs & Queues

### Jobs
```
app/Jobs/
├── ProcessIncomingMessage.php
├── GenerateAIReply.php
├── ProcessBroadcast.php
├── ExecuteAutomation.php
├── UpdateAnalytics.php
├── SyncMessageStatus.php
├── RenewSubscription.php
└── GenerateInvoice.php
```

---

## PHASE 7: Views & Frontend Architecture

### Dashboard Views
```
resources/views/dashboard/
├── layout.blade.php
├── index.blade.php (EXISTING)
├── profile.blade.php (EXISTING)
├── subscription.blade.php (EXISTING)
├── devices/
│   ├── index.blade.php (EXISTING)
│   ├── show.blade.php
│   └── connect.blade.php
├── inbox/
│   ├── index.blade.php
│   ├── chat.blade.php
│   └── partials/
├── contacts/
│   ├── index.blade.php
│   ├── show.blade.php
│   └── import.blade.php
├── knowledge-base/
│   ├── index.blade.php
│   ├── create.blade.php
│   ├── edit.blade.php
│   └── document/
├── broadcast/
│   ├── index.blade.php
│   ├── create.blade.php
│   └── history.blade.php
├── automation/
│   ├── index.blade.php
│   ├── builder.blade.php
│   └── logs.blade.php
├── analytics/
│   ├── index.blade.php
│   └── charts/
└── settings/
    ├── profile.blade.php
    ├── password.blade.php
    ├── api-keys.blade.php
    └── notifications.blade.php
```

### Admin Views
```
resources/views/admin/
├── layout.blade.php
├── dashboard.blade.php
├── users/
├── packages/
├── transactions/
├── devices/
├── system/
└── logs/
```

---

## PHASE 8: Routes & API Endpoints

### Web Routes
```
routes/web.php:
├── Auth Routes (Google, Email, Password)
├── Dashboard Routes (prefix: /dashboard)
│   ├── devices
│   ├── inbox
│   ├── contacts
│   ├── knowledge-base
│   ├── broadcast
│   ├── automation
│   ├── analytics
│   └── settings
├── Subscription Routes
│   ├── checkout
│   ├── success
│   └── invoice
└── Admin Routes (prefix: /admin, middleware: admin)
    ├── users
    ├── packages
    ├── transactions
    ├── analytics
    └── system
```

### API Routes (v1)
```
routes/api.php:
├── auth/login
├── auth/register
├── messages/
├── contacts/
├── devices/
├── broadcasts/
├── automations/
├── analytics/
└── webhooks/midtrans
```

---

## PHASE 9: Configuration & Environment

### .env Setup
```
APP_NAME=NexaBot
APP_ENV=production
DB_CONNECTION=mysql
REDIS_HOST=redis

# Google OAuth
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=

# Midtrans
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=true

# WhatsApp Engine
EVOLUTION_API_URL=
EVOLUTION_API_KEY=

# AI
GEMINI_API_KEY=

# Queue
QUEUE_CONNECTION=redis

# Cache
CACHE_DRIVER=redis
```

---

## PHASE 10: Database Migrations Needed

1. ✅ Users (DONE)
2. ✅ Packages (DONE)
3. ✅ Subscriptions (DONE)
4. ✅ Transactions (DONE)
5. ✅ WhatsApp Devices (DONE)
6. ✅ Contacts & Messages (DONE)
7. ❌ Knowledge Bases
8. ❌ Knowledge Documents
9. ❌ Broadcasts
10. ❌ Broadcast Logs
11. ❌ Automations
12. ❌ Automation Logs
13. ❌ API Keys
14. ❌ Activity Logs
15. ❌ Notifications

---

## PHASE 11: Security Considerations

- ✅ Google OAuth (Socialite)
- ✅ Password Hashing
- ❌ Role-Based Access Control (RBAC)
- ❌ Multi-Tenant Isolation
- ❌ API Key Management
- ❌ Rate Limiting
- ❌ CSRF Protection
- ❌ Audit Logging
- ❌ Encrypted Credentials Storage

---

## PHASE 12: Performance & Optimization

- ✅ Database Structure
- ❌ Query Optimization
- ❌ N+1 Prevention
- ❌ Caching Strategy (Redis)
- ❌ Queue Implementation
- ❌ Lazy Loading
- ❌ Pagination

---

## Implementation Priority

**Tier 1 (Critical):**
1. Create missing migrations & models
2. Build service layer
3. Implement AI integration
4. Build dashboard views

**Tier 2 (High):**
1. Knowledge Base system
2. Broadcast system
3. Admin panel
4. Analytics

**Tier 3 (Medium):**
1. Automation system
2. API system
3. Advanced features
4. Optimization

---

## Next Steps

1. Complete all missing migrations
2. Create all models with proper relationships
3. Build service layer (abstract away business logic)
4. Implement controllers with services
5. Create blade views
6. Add security layers (policies, middleware)
7. Implement caching & queues
8. Build admin panel
9. Write comprehensive tests
10. Deploy to production

