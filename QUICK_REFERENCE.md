# 🚀 NexaBot Quick Reference Card

## Phase 1: COMPLETE ✓

### What's Been Built
```
✓ 5 Database Migrations (50+ columns, 9 new tables)
✓ 12 Eloquent Models (with relationships)
✓ 4 Service Classes (AI, Knowledge, Broadcast, Automation)
✓ 4 Authorization Policies
✓ 4 Middleware Classes
✓ 2 Service Providers (Auth + App)
✓ HTTP Kernel with middleware
✓ Package Pricing (3 tiers)
✓ Documentation (3 guides + setup script)
```

---

## 🎯 Immediate Next Steps

### 1. Create Dashboard Controllers
```bash
cd /home/blehkenzz/Docker/nexabot/app/Http/Controllers
touch DashboardController.php
touch KnowledgeBaseController.php
touch BroadcastController.php
touch AutomationController.php
touch InboxController.php
touch ContactController.php
touch AnalyticsController.php
```

### 2. Create Dashboard Routes
```bash
# Edit routes/web.php
Route::middleware(['auth', 'check.subscription'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('knowledge-bases', KnowledgeBaseController::class);
    Route::resource('broadcasts', BroadcastController::class);
    Route::resource('automations', AutomationController::class);
    // ... etc
});
```

### 3. Create Dashboard Layout
```bash
mkdir -p resources/views/dashboard/layouts
touch resources/views/dashboard/layouts/app.blade.php
touch resources/views/dashboard/layouts/sidebar.blade.php
```

---

## 📊 Database Tables Reference

### User-Related
```
users          - User accounts
subscriptions  - Package subscriptions
packages       - Pricing tiers
```

### Features
```
knowledge_bases        - User's knowledge bases
knowledge_documents    - Documents with embeddings
broadcasts            - Broadcast campaigns
broadcast_logs        - Delivery tracking
automations           - Workflow definitions
automation_logs       - Execution logs
api_keys              - API access credentials
```

### Tracking & Audit
```
contacts       - WhatsApp contacts
messages       - Message history
activity_logs  - User activity (audit)
notifications  - In-app notifications
```

---

## 🔐 Authorization Reference

### Who Can Do What

| Feature | Basic | Pro | Business |
|---------|-------|-----|----------|
| 1st Device | ✓ | ✓ | ✓ |
| 2+ Devices | ✗ | ✓ | ✓ |
| Knowledge Base | ✗ | ✓ | ✓ |
| Broadcasts | ✗ | ✓ | ✓ |
| Automations | ✗ | ✗ | ✓ |
| API Access | ✗ | ✗ | ✓ |
| Daily Replies | 100 | 1000 | ∞ |

### Middleware Stack
```php
// Applied to all routes
app → TrustProxies → ValidatePostSize → TrimStrings

// Web middleware
web → Sessions → CSRF → SubstituteBindings → AuditLog

// Dashboard middleware
'auth' → 'check.subscription' → 'check.feature'

// Tenant safety
tenant.isolation → scopes queries to user_id
```

---

## 📁 File Structure Quick Map

```
app/Models/
├── User.php (enhanced)
├── Subscription.php (enhanced)
├── WhatsappDevice.php (enhanced)
├── KnowledgeBase.php + KnowledgeDocument.php
├── Broadcast.php + BroadcastLog.php
├── Automation.php + AutomationLog.php
├── ApiKey.php
├── Contact.php + Message.php
├── ActivityLog.php + Notification.php
└── Package.php

app/Services/
├── AI/GeminiAIService.php
├── Knowledge/KnowledgeBaseService.php
├── Broadcast/BroadcastService.php
└── Automation/AutomationService.php

app/Http/
├── Middleware/ (4 custom middleware)
├── Policies/ (4 authorization policies)
├── Controllers/ (6 pending)
└── Kernel.php

routes/
├── web.php (main routes)
├── dashboard.php (pending)
└── api.php (pending)

resources/views/dashboard/
├── layouts/ (pending)
├── knowledge-base/ (pending)
├── broadcast/ (pending)
├── automation/ (pending)
├── inbox/ (pending)
├── contacts/ (pending)
└── analytics/ (pending)
```

---

## 🛠️ Essential Commands

### Docker Operations
```bash
# View logs
docker logs -f nexabot-app

# Access shell
docker exec -it nexabot-app bash

# Run artisan
docker exec nexabot-app php artisan [command]

# Interactive tinker
docker exec -it nexabot-app php artisan tinker
```

### Laravel Operations
```bash
# Inside container:
php artisan migrate:status          # View migration status
php artisan migrate --force         # Run pending migrations
php artisan db:seed --class=Name    # Run seeder
php artisan make:controller Name    # Generate controller
php artisan make:model Name         # Generate model
php artisan make:middleware Name    # Generate middleware
php artisan cache:clear             # Clear all caches
php artisan queue:work --timeout=60 # Start queue worker
php artisan queue:failed            # View failed jobs
```

### Asset Building
```bash
# Inside container:
npm run build                # Production build
npm run dev                  # Development build with watch
npm test                     # Run tests
```

---

## 🚨 Common Issues & Solutions

### Issue: Database connection failed
**Solution**: 
```bash
# Check if mariadb container is running
docker ps | grep mariadb

# Run migrations in Docker
docker exec nexabot-app php artisan migrate --force
```

### Issue: Middleware not working
**Solution**: Check that routes have proper middleware:
```php
Route::middleware(['auth', 'check.subscription'])->group(function () {
    // routes here
});
```

### Issue: Policy authorization denied
**Solution**: Verify:
1. Policy is registered in AuthServiceProvider
2. Model has proper relationship to user
3. Policy method returns true/false correctly

### Issue: Deployment script fails
**Solution**:
```bash
# Run with verbose output
bash -x setup.sh

# Check Docker permissions
docker ps  # Should not error
```

---

## 📚 Key Dependencies

### Pre-installed
- Laravel 12
- PHP 8.4
- MySQL/MariaDB
- Redis
- Node.js

### Configuration Files
- `.env` - Environment variables
- `config/app.php` - App configuration
- `config/database.php` - Database config
- `config/services.php` - Service credentials

### Required API Keys
```env
GOOGLE_CLIENT_ID=xxx
GOOGLE_CLIENT_SECRET=xxx
MIDTRANS_SERVER_KEY=xxx
SERVICES_GEMINI_API_KEY=xxx
EVOLUTION_API_URL=xxx
```

---

## 🎓 Architecture Patterns Used

1. **Service Layer Pattern**
   - Business logic in services
   - Controllers call services
   - Services handle database operations

2. **Policy-Based Authorization**
   - Define permissions in policy classes
   - Use @can blade directive or authorize() method
   - Traits for shared logic

3. **Multi-Tenant via Middleware**
   - TenantIsolation middleware stores user_id
   - All queries scoped to user
   - Prevents accidental data leaks

4. **Event-Driven Processing**
   - Listeners respond to events
   - Decoupled from controllers
   - Queue jobs for async processing

5. **Repository Pattern Ready**
   - Models implement Eloquent directly
   - Can add repository layer if needed
   - Interfaces for payment services

---

## ⏱️ Estimated Effort for Phase 2

| Task | Hours | Status |
|------|-------|--------|
| Controllers (6) | 3-4 | Pending |
| Views/Templates (15+) | 3-4 | Pending |
| Message Pipeline | 2-3 | Pending |
| Queue Jobs (5) | 1-2 | Pending |
| API Layer | 2-3 | Pending |
| Testing & Debugging | 1-2 | Pending |
| **Phase 2 Total** | **12-18** | Ready to start |

---

## 📞 Quick Reference URLs

- Dashboard: `http://localhost:8000/dashboard`
- PhpMyAdmin: `http://localhost:8085`
- Evolution API: `http://localhost:8300`
- App Logs: `storage/logs/laravel.log`

---

## ✅ Pre-Phase 2 Checklist

- [x] Database migrations executed
- [x] Packages seeded
- [x] Services registered
- [x] Policies configured
- [x] Middleware registered
- [x] Documentation complete
- [ ] Controllers created
- [ ] Routes defined
- [ ] Views created
- [ ] Features tested

---

**Status**: Phase 1 COMPLETE - Ready for Phase 2 ✓
**Last Updated**: 2026-06-02
**Next**: Create Dashboard Controllers & Views
