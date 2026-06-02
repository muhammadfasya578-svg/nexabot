# AI Settings & AI Auto Reply Engine - Quick Reference

## Quick Start

### Enable AI for Your Account

1. **Go to AI Settings**: Dashboard → AI Settings
2. **Configure your AI**:
   - Enter Bot Name (e.g., "Customer Support Bot")
   - Choose Language
   - Write System Prompt (instructions for AI)
   - Adjust Temperature (0=accurate, 1=creative)
   - Set Response Length (short/medium/long)
   - Set Fallback Message (if AI fails)
3. **Click Enable AI**: Toggle will turn green
4. **Test**: Go to Test AI panel and send a message

### Test Your AI (No WhatsApp Required)

1. **Go to Test AI**: Dashboard → Test AI
2. **Type a message**: "What are your business hours?"
3. **Click Send Test Message**
4. **View response**: AI response appears in real-time
5. **Try examples**: Click example buttons for quick testing

### Monitor Usage

**On AI Settings page**, see real-time statistics:
- ✓ Daily Limit (e.g., 100/day for Basic)
- ✓ Today's Replies (number used today)
- ✓ Remaining Quota
- ✓ Average Response Time
- ✓ Monthly Total Replies

---

## Database Tables

### ai_settings
Stores your AI configuration

```
id, user_id, bot_name, language, system_prompt, 
temperature, response_length, fallback_message, 
is_enabled, created_at, updated_at
```

### ai_usage_logs
Tracks every AI request (for limits and billing)

```
id, user_id, device_id, conversation_id, request_type,
input_tokens, output_tokens, total_tokens, response_time_ms,
status, error_message, input_text, response_text,
created_at, updated_at
```

### ai_conversations
Stores message history for context memory

```
id, user_id, conversation_id, ai_usage_log_id,
role (user/assistant), content, tokens, metadata,
created_at, updated_at
```

---

## Key Files

### Models
```
app/Models/AISetting.php           - Main settings model
app/Models/AIUsageLog.php          - Usage tracking model
app/Models/AIConversation.php      - Conversation history model
```

### Controllers
```
app/Http/Controllers/AISettingController.php  - Settings management
app/Http/Controllers/AITestController.php     - Test panel
```

### Services
```
app/Services/AI/AIResponseService.php         - Main orchestrator
app/Services/AI/PromptBuilder.php             - Prompt builder
app/Services/AI/Providers/AIProviderInterface.php
app/Services/AI/Providers/GeminiProvider.php  - Google Gemini API
```

### Views
```
resources/views/dashboard/ai-settings/index.blade.php  - Settings page
resources/views/dashboard/ai-settings/test.blade.php   - Test panel
```

### Policies
```
app/Policies/AISettingPolicy.php   - Authorization checks
```

---

## Routes

```
GET    /dashboard/ai-settings              → Show settings page
POST   /dashboard/ai-settings              → Update settings
POST   /dashboard/ai-settings/toggle       → Enable/disable AI
GET    /dashboard/ai-settings/get          → Get settings (AJAX)
GET    /dashboard/ai-settings/statistics   → Get stats (AJAX)

GET    /dashboard/ai-test                  → Show test panel
POST   /dashboard/ai-test                  → Test AI response
GET    /dashboard/ai-test/history          → Get test history
DELETE /dashboard/ai-test/history          → Clear history
```

---

## Package Limits

| Package | Daily Limit | Can Use AI | Notes |
|---------|-------------|-----------|-------|
| Basic | 100 | ✅ Yes | Good for testing |
| Pro | 1,000 | ✅ Yes | Recommended |
| Business | Unlimited | ✅ Yes | Enterprise |
| Smart Admission | 1,000 | ✅ Yes | Academic |

**Limit resets daily at midnight (server time)**

---

## API Integration Examples

### Generate Response

```php
use App\Services\AI\AIResponseService;

$aiService = new AIResponseService();
$result = $aiService->generateResponse(
    $user,
    $conversation,
    'Customer message text here'
);

if ($result['status'] === 'success') {
    echo "AI Response: " . $result['response'];
    echo "Tokens Used: " . $result['tokens_used'];
    echo "Time: " . $result['response_time_ms'] . "ms";
} else {
    echo "Fallback: " . $result['response'];
}
```

### Test Response

```php
$result = $aiService->testResponse($user, 'Test message');

if ($result['status'] === 'success') {
    // Display response
} else {
    echo $result['message']; // Error message
}
```

### Get Statistics

```php
$stats = $aiService->getStatistics($user);

echo "Today Replies: " . $stats['today_replies'];
echo "Daily Limit: " . $stats['daily_limit'];
echo "Remaining: " . $stats['remaining_daily'];
```

---

## Sidebar Menu

Two new menu items added:

```
⚙️  AI Settings      → /dashboard/ai-settings
🧪 Test AI          → /dashboard/ai-test
```

Located in "Fitur SaaS" section

---

## System Prompt Examples

### Customer Service
```
You are a professional customer service representative.
Always be polite and helpful.
Keep responses under 150 words.
If you don't know the answer, direct to human admin.
Use Indonesian language.
```

### Sales Assistant
```
You are a sales assistant for our products.
Provide product information when asked.
Encourage customers to make purchases.
Offer discounts if appropriate.
Keep responses concise and friendly.
```

### School Admission
```
You are a school admission assistant.
Provide information about enrollment.
Share admission requirements.
Direct urgent matters to admissions office.
Use professional, helpful tone.
```

---

## Temperature Guide

| Value | Label | Use Case |
|-------|-------|----------|
| 0.0 | Very Accurate | Customer service, facts |
| 0.3 | Accurate | Information, FAQ responses |
| 0.5 | Balanced | General conversation |
| 0.7 | Creative | Brainstorming, suggestions |
| 1.0 | Very Creative | Creative writing, ideas |

**Recommended**: 0.7 (balanced) for most use cases

---

## Troubleshooting

### AI Not Responding
1. Check if AI is enabled in settings
2. Verify you have remaining daily quota
3. Check Gemini API key in .env
4. Test in AI Test panel first

### "Daily Limit Reached"
- Limit is per 24 hours (resets at midnight)
- Upgrade to higher package for more quota
- Previous day's usage doesn't carry over

### Test Works But Auto-Reply Doesn't
1. Check if AI is enabled
2. Verify WhatsApp device is connected
3. Check conversation exists with contact
4. View logs for error details

### Settings Not Saving
1. Check validation errors
2. Ensure system prompt < 2000 characters
3. Check browser console for AJAX errors
4. Refresh page and try again

---

## Daily Limit Reset

**Time**: Every day at 00:00 (midnight) server time
**Timezone**: UTC or as configured in `app/config/app.php`
**What Resets**: today_replies counter only
**What Doesn't Reset**: Monthly stats or historical data

---

## Performance Tips

1. **Use concise system prompts** - Reduces token usage
2. **Set appropriate temperature** - 0.7 is usually optimal
3. **Test before enabling** - Use test panel first
4. **Monitor response times** - Consider disabling if > 5s
5. **Check daily usage** - Don't run out of quota mid-day

---

## Security Notes

- ✅ API keys encrypted in database
- ✅ User isolation (can only see own settings)
- ✅ Subscription required to use AI
- ✅ Rate limiting enforced
- ✅ Input validation on all fields

---

## Integration Checklist

- ✅ Migrations created and executed
- ✅ Models with relationships
- ✅ Services for AI logic
- ✅ Controllers for HTTP handling
- ✅ Routes registered
- ✅ Views created
- ✅ Authorization policies
- ✅ Sidebar menu updated
- ✅ Gemini API integration
- ✅ Daily limit enforcement
- ✅ Error handling
- ✅ Documentation complete

---

## Files Created/Modified

### New Files (18)
```
database/migrations/2026_06_02_110000_create_ai_settings_table.php
database/migrations/2026_06_02_110001_create_ai_usage_logs_table.php
database/migrations/2026_06_02_110002_create_ai_conversations_table.php
app/Models/AISetting.php
app/Models/AIUsageLog.php
app/Models/AIConversation.php
app/Services/AI/AIResponseService.php
app/Services/AI/PromptBuilder.php
app/Services/AI/Providers/AIProviderInterface.php
app/Services/AI/Providers/GeminiProvider.php
app/Http/Controllers/AISettingController.php
app/Http/Controllers/AITestController.php
app/Policies/AISettingPolicy.php
database/seeders/AISettingSeeder.php
resources/views/dashboard/ai-settings/index.blade.php
resources/views/dashboard/ai-settings/test.blade.php
AI_SETTINGS_DOCUMENTATION.md (this file)
AI_SETTINGS_QUICK_REFERENCE.md
```

### Modified Files (3)
```
routes/web.php                          - Added AI routes
app/Models/User.php                     - Added AI relationships
app/Providers/AuthServiceProvider.php   - Registered policies
resources/views/dashboard/layout.blade.php  - Updated sidebar
```

---

## Getting Help

1. **Check logs**: `storage/logs/laravel.log`
2. **Test in UI**: Use Test AI panel
3. **Verify settings**: Check database directly
4. **Read documentation**: See AI_SETTINGS_DOCUMENTATION.md
5. **Common issues**: See Troubleshooting section above

---

## Version Info

- **Module**: AI Settings & AI Auto Reply
- **Version**: 1.0.0
- **Release Date**: June 2, 2026
- **Status**: ✨ Production Ready
- **Laravel**: 11.x
- **PHP**: 8.3+
- **Database**: MySQL 8.0+ / MariaDB 10.4+
