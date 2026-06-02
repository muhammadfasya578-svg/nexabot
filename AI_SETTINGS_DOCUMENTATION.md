# AI Settings & AI Auto Reply Engine - Complete Documentation

## Overview

This document describes the complete AI Settings and AI Auto Reply Engine module for NexaBot SaaS. This is a production-ready system that enables users to configure and deploy AI-powered automatic WhatsApp message replies powered by Google Gemini API.

**Status**: ✅ Production Ready (Phase 2)  
**Release Date**: June 2, 2026  
**Version**: 1.0.0  

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Database Schema](#database-schema)
3. [Models & Relationships](#models--relationships)
4. [Services Layer](#services-layer)
5. [Controllers & Routes](#controllers--routes)
6. [Views & UI](#views--ui)
7. [AI Provider Integration](#ai-provider-integration)
8. [Daily Limits & Package Tiers](#daily-limits--package-tiers)
9. [Webhook Integration](#webhook-integration)
10. [Testing & Debugging](#testing--debugging)
11. [Troubleshooting](#troubleshooting)

---

## Architecture Overview

### High-Level Flow

```
Customer Message (WhatsApp)
        ↓
WhatsApp Engine Webhook
        ↓
Laravel Handler
        ↓
AI Settings Check (Enabled?)
        ↓
Daily Limit Check
        ↓
AIResponseService.generateResponse()
        ↓
GeminiProvider (Google Gemini API)
        ↓
AI Response
        ↓
Save Usage Log & History
        ↓
Send Reply via WhatsApp Engine
        ↓
Update Conversation
        ↓
Customer Receives Reply
```

### Component Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    Frontend Layer                            │
├─────────────────────────────────────────────────────────────┤
│  AISettingController      AITestController                   │
│  ├─ Settings Page         ├─ Test Panel                      │
│  ├─ Statistics Dashboard  ├─ Test History                    │
│  └─ Blade Views           └─ Example Messages                │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                    Service Layer                             │
├─────────────────────────────────────────────────────────────┤
│  AIResponseService                                           │
│  ├─ generateResponse()     PromptBuilder                     │
│  ├─ testResponse()         ├─ buildPrompt()                  │
│  ├─ saveUsageLog()         ├─ addContactContext()            │
│  └─ getStatistics()        └─ validatePromptLength()         │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                   Provider Layer                             │
├─────────────────────────────────────────────────────────────┤
│  AIProviderInterface                                         │
│  ├─ GeminiProvider         (Google Gemini API)               │
│  ├─ OpenAIProvider         (Planned)                         │
│  └─ ClaudeProvider         (Planned)                         │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                   Database Layer                             │
├─────────────────────────────────────────────────────────────┤
│  ai_settings              ai_usage_logs   ai_conversations   │
│  ├─ user_id               ├─ user_id      ├─ user_id         │
│  ├─ bot_name              ├─ device_id    ├─ conversation_id │
│  ├─ system_prompt         ├─ tokens_used  ├─ role            │
│  ├─ temperature           ├─ response_time├─ content         │
│  ├─ is_enabled            └─ status       └─ metadata        │
│  └─ fallback_message                                         │
└─────────────────────────────────────────────────────────────┘
```

---

## Database Schema

### `ai_settings` Table

Main configuration table for user AI settings.

```sql
CREATE TABLE ai_settings (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL (FOREIGN KEY),
    bot_name VARCHAR(255) DEFAULT 'NexaBot Assistant',
    language ENUM('indonesian', 'english', 'malay', 'custom') DEFAULT 'indonesian',
    system_prompt LONGTEXT,
    temperature DECIMAL(3,2) DEFAULT 0.7,
    response_length ENUM('short', 'medium', 'long') DEFAULT 'medium',
    fallback_message LONGTEXT,
    is_enabled BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE KEY (user_id),
    INDEX (is_enabled)
);
```

**Fields Explanation**:
- `bot_name`: Friendly name displayed to customers
- `language`: Language setting for responses
- `system_prompt`: Instructions for AI behavior (max 2000 chars)
- `temperature`: Randomness factor (0.0=accurate, 1.0=creative)
- `response_length`: Max response length (short/medium/long)
- `fallback_message`: Message sent if AI fails
- `is_enabled`: Whether auto-reply is active

### `ai_usage_logs` Table

Tracks every AI request for billing, monitoring, and limits.

```sql
CREATE TABLE ai_usage_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL (FOREIGN KEY),
    device_id BIGINT NOT NULL (FOREIGN KEY),
    conversation_id BIGINT NULLABLE (FOREIGN KEY),
    request_type VARCHAR(255), -- 'auto_reply', 'test'
    input_tokens INT DEFAULT 0,
    output_tokens INT DEFAULT 0,
    total_tokens INT DEFAULT 0,
    response_time_ms INT DEFAULT 0,
    status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
    error_message TEXT NULLABLE,
    input_text LONGTEXT NULLABLE,
    response_text LONGTEXT NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    INDEX (user_id, created_at),
    INDEX (device_id, created_at),
    INDEX (status, created_at)
);
```

**Fields Explanation**:
- `request_type`: Type of request (auto_reply from WhatsApp or test from panel)
- `input_tokens`: Tokens used for input prompt
- `output_tokens`: Tokens used for AI response
- `total_tokens`: Sum of input + output (for billing)
- `response_time_ms`: Time taken in milliseconds
- `status`: success/failed/pending
- `error_message`: Error details if failed

### `ai_conversations` Table

Stores conversation history for context memory.

```sql
CREATE TABLE ai_conversations (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL (FOREIGN KEY),
    conversation_id BIGINT NOT NULL (FOREIGN KEY),
    ai_usage_log_id BIGINT NULLABLE (FOREIGN KEY),
    role ENUM('user', 'assistant') DEFAULT 'user',
    content LONGTEXT,
    tokens INT DEFAULT 0,
    metadata JSON NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    INDEX (conversation_id, created_at),
    INDEX (user_id, created_at)
);
```

**Fields Explanation**:
- `role`: Who sent message (user=customer, assistant=AI)
- `content`: The actual message content
- `tokens`: Token count for this message
- `metadata`: JSON for sentiment, intent, etc.

---

## Models & Relationships

### AISetting Model

```php
class AISetting extends Model
{
    // Relationships
    belongsTo(User::class)
    hasMany(AIUsageLog::class)
    hasMany(AIConversation::class)

    // Key Methods
    getTodayRequestCount(): int
    getTodayTokenUsage(): int
    getDailyLimit(): int
    isDailyLimitReached(): bool
    getRemainingDailyRequests(): int
    getAverageResponseTime(): float
    getMonthlyReplyCount(): int
    getTemperatureLabel(): string
    getResponseLengthLabel(): string
    getMaxResponseTokens(): int
}
```

**Usage**:
```php
$user = Auth::user();
$aiSetting = $user->aiSetting;

// Check if daily limit reached
if ($aiSetting->isDailyLimitReached()) {
    abort(429, 'Daily limit reached');
}

// Get statistics
$todayCount = $aiSetting->getTodayRequestCount();
$dailyLimit = $aiSetting->getDailyLimit();
$remaining = $aiSetting->getRemainingDailyRequests();
```

### AIUsageLog Model

```php
class AIUsageLog extends Model
{
    // Relationships
    belongsTo(User::class)
    belongsTo(WhatsappDevice::class)
    belongsTo(Conversation::class)

    // Key Methods
    isSuccessful(): bool
    getStatusBadgeColor(): string
    getFormattedResponseTime(): string
}
```

### AIConversation Model

```php
class AIConversation extends Model
{
    // Relationships
    belongsTo(User::class)
    belongsTo(Conversation::class)
    belongsTo(AIUsageLog::class)

    // Key Methods
    isAssistantMessage(): bool
    isUserMessage(): bool
    getDisplayRole(): string
}
```

---

## Services Layer

### AIResponseService

Main orchestrator for AI response generation.

#### Method: `generateResponse()`

Generates AI response for a message.

```php
public function generateResponse(
    User $user,
    Conversation $conversation,
    string $userMessage,
    string $requestType = 'auto_reply'
): array
```

**Returns**:
```php
[
    'status' => 'success|fallback',
    'response' => 'Generated AI response',
    'tokens_used' => 150,
    'response_time_ms' => 523,
    'usage_log_id' => 1
]
```

**Example**:
```php
try {
    $result = $aiService->generateResponse(
        $user,
        $conversation,
        'Hello, how can I help?'
    );

    if ($result['status'] === 'success') {
        // Send the response
        $messageService->sendMessage(
            $conversation->device,
            $conversation->contact,
            $result['response']
        );
    }
} catch (\Exception $e) {
    Log::error('AI generation failed', ['error' => $e->getMessage()]);
}
```

#### Method: `testResponse()`

Test AI response without WhatsApp.

```php
public function testResponse(User $user, string $testMessage): array
```

**Returns**:
```php
[
    'status' => 'success|error',
    'response' => 'Test response text',
    'tokens_used' => 100,
    'response_time' => 450,
    'message' => 'Error message if failed'
]
```

#### Method: `getStatistics()`

Get dashboard statistics.

```php
public function getStatistics(User $user): array
```

**Returns**:
```php
[
    'is_enabled' => true,
    'today_replies' => 42,
    'monthly_replies' => 1250,
    'daily_limit' => 1000,
    'remaining_daily' => 958,
    'average_response_time' => 523.5,
    'tokens_used_today' => 12500
]
```

### PromptBuilder

Builds complete prompts with conversation context.

```php
class PromptBuilder
{
    public static function buildPrompt(
        string $systemPrompt,
        Conversation $conversation,
        int $contextMessages = 10
    ): array

    public static function addContactContext(
        string $systemPrompt,
        Conversation $conversation
    ): string

    public static function validatePromptLength(
        string $prompt,
        int $maxLength = 2000
    ): bool

    public static function truncatePrompt(
        string $prompt,
        int $maxLength = 2000
    ): string
}
```

**Usage**:
```php
$promptData = PromptBuilder::buildPrompt(
    $aiSetting->system_prompt,
    $conversation,
    10 // Last 10 messages
);

// Add customer context
$systemPrompt = PromptBuilder::addContactContext(
    $promptData['system_prompt'],
    $conversation
);

// Validate and truncate if needed
if (!PromptBuilder::validatePromptLength($systemPrompt)) {
    $systemPrompt = PromptBuilder::truncatePrompt($systemPrompt);
}
```

---

## AI Provider Integration

### AIProviderInterface

Abstract interface for AI providers.

```php
interface AIProviderInterface
{
    public function generateResponse(
        string $systemPrompt,
        array $messageHistory,
        string $userMessage,
        float $temperature = 0.7,
        int $maxTokens = 300
    ): array;

    public function estimateTokens(string $text): int;
    public function isAvailable(): bool;
    public function getName(): string;
}
```

### GeminiProvider

Concrete implementation for Google Gemini API.

**Configuration**:
```php
// config/services.php
'gemini' => [
    'api_key' => env('GEMINI_API_KEY'),
]
```

**Set API Key**:
```bash
# In .env
GEMINI_API_KEY=your_google_gemini_api_key_here
```

**Usage**:
```php
$provider = new GeminiProvider();

$response = $provider->generateResponse(
    'You are helpful assistant',
    [
        ['role' => 'user', 'content' => 'Hello']
    ],
    'How are you?',
    0.7,  // temperature
    300   // max tokens
);

// Returns:
[
    'content' => 'Generated response',
    'input_tokens' => 50,
    'output_tokens' => 100,
    'total_tokens' => 150,
    'model' => 'gemini-1.5-flash'
]
```

---

## Controllers & Routes

### AISettingController

Manages AI settings CRUD operations.

**Routes**:
```
GET    /dashboard/ai-settings              # Show settings page
POST   /dashboard/ai-settings              # Update settings
POST   /dashboard/ai-settings/toggle       # Toggle enable/disable
GET    /dashboard/ai-settings/get          # Get settings (AJAX)
GET    /dashboard/ai-settings/statistics   # Get statistics (AJAX)
```

**Methods**:
- `index()`: Show AI settings page
- `update()`: Update AI settings
- `toggle()`: Toggle AI enabled/disabled
- `getSettings()`: Get current settings (JSON)
- `getStatistics()`: Get dashboard statistics (JSON)

### AITestController

Handles AI testing functionality.

**Routes**:
```
GET    /dashboard/ai-test                  # Show test panel
POST   /dashboard/ai-test                  # Test AI response
GET    /dashboard/ai-test/history          # Get test history
DELETE /dashboard/ai-test/history          # Clear test history
```

**Methods**:
- `index()`: Show test panel
- `test()`: Test AI response
- `getHistory()`: Get recent test history
- `clearHistory()`: Clear test history

---

## Views & UI

### AI Settings Page (`ai-settings/index.blade.php`)

Professional settings management dashboard.

**Features**:
- Bot name, language, system prompt configuration
- Temperature slider (0.0 = accurate, 1.0 = creative)
- Response length options (short/medium/long)
- Fallback message configuration
- Enable/disable toggle
- Real-time statistics card
- Package limit display
- Live character counter for prompts

**Statistics Displayed**:
- Daily limit and usage
- Today's replies count
- Monthly replies count
- Average response time
- Tokens used today
- Remaining daily quota

### Test Panel (`ai-settings/test.blade.php`)

Interactive testing interface.

**Features**:
- Send test messages
- View AI responses in real-time
- Display response metrics (tokens, time, model)
- Example messages for quick testing
- Test history (last 20 tests)
- Clear history button

**No WhatsApp required** - Perfect for testing prompts before enabling auto-reply.

---

## Daily Limits & Package Tiers

### Package Limit Matrix

| Feature | Basic | Pro | Business | Smart Admission |
|---------|-------|-----|----------|-----------------|
| AI Enabled | ✅ | ✅ | ✅ | ✅ |
| Daily Replies | 100 | 1,000 | Unlimited | 1,000 |
| Max Prompt Length | 2,000 chars | 2,000 chars | 2,000 chars | 2,000 chars |
| Knowledge Base | ❌ | ✅ | ✅ | ✅ |
| Token Billing | Per request | Per request | Unlimited | Per request |

### Daily Limit Check Flow

```php
// In AIResponseService::generateResponse()
1. Check if AI is enabled
   ↓ (if disabled) → throw Exception
2. Get package subscription
   ↓
3. Get daily limit from package
   ↓
4. Count today's successful requests
   ↓
5. Compare: used >= limit?
   ↓ (if yes) → throw Exception
   ↓ (if no) → Continue to generate
6. Generate response
   ↓
7. Log usage
   ↓
8. Save to ai_usage_logs
```

### Automatic Daily Reset

Limits reset at **00:00 (midnight)** server time daily.

```php
$aiSetting->getTodayRequestCount() // Uses where('created_at', '>=', now()->startOfDay())
```

---

## Webhook Integration

### Receiving WhatsApp Messages

When a WhatsApp message arrives via webhook:

```php
// In your webhook handler
use App\Services\AI\AIResponseService;
use App\Services\MessageService;

public function handleWhatsAppWebhook(Request $request)
{
    // Parse incoming message
    $device = WhatsappDevice::find($deviceId);
    $contact = Contact::where('phone_number', $senderPhone)->first();
    $user = $device->user;

    // Check if AI is enabled
    $aiSetting = $user->aiSetting;
    if (!$aiSetting || !$aiSetting->is_enabled) {
        // Don't use AI, just save the message
        return;
    }

    // Get conversation
    $conversation = Conversation::firstOrCreate([
        'device_id' => $device->id,
        'contact_id' => $contact->id,
    ]);

    // Generate AI response
    $aiService = new AIResponseService();
    $result = $aiService->generateResponse(
        $user,
        $conversation,
        $messageText
    );

    // Send response via WhatsApp
    if ($result['status'] === 'success' || $result['status'] === 'fallback') {
        // Send the response
        $messageService->sendMessage(
            $device,
            $contact,
            $result['response']
        );

        // Save to conversation
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'body' => $result['response'],
            'direction' => 'outbound',
            'status' => 'sent',
            'user_id' => $user->id,
        ]);
    }
}
```

---

## Testing & Debugging

### Test Panel Testing

1. Navigate to **Dashboard → Test AI**
2. Enter a test message
3. Click **Send Test Message**
4. View response, tokens, and response time
5. Use example messages for quick testing

### Unit Testing

```php
// tests/Feature/AIResponseServiceTest.php
class AIResponseServiceTest extends TestCase
{
    public function test_generate_response_success()
    {
        $user = User::factory()->create();
        $aiSetting = AISetting::factory()->create([
            'user_id' => $user->id,
            'is_enabled' => true,
        ]);
        $conversation = Conversation::factory()->create([
            'user_id' => $user->id,
        ]);

        $service = new AIResponseService();
        $result = $service->generateResponse(
            $user,
            $conversation,
            'Test message'
        );

        $this->assertEquals('success', $result['status']);
        $this->assertNotEmpty($result['response']);
        $this->assertGreater(0, $result['tokens_used']);
    }

    public function test_daily_limit_enforced()
    {
        $user = User::factory()->create();
        $aiSetting = AISetting::factory()->create([
            'user_id' => $user->id,
            'is_enabled' => true,
        ]);

        // Create mock that daily limit is reached
        for ($i = 0; $i < $aiSetting->getDailyLimit(); $i++) {
            AIUsageLog::create([
                'user_id' => $user->id,
                'status' => 'success',
                'created_at' => now(),
            ]);
        }

        $this->assertTrue($aiSetting->isDailyLimitReached());
    }
}
```

### Manual Testing Steps

1. **Enable AI Settings**
   - Go to AI Settings
   - Fill in bot name, system prompt
   - Click "Enable AI"

2. **Test Panel**
   - Go to Test AI
   - Send test message
   - Verify response appears

3. **Monitor Usage**
   - Check statistics card
   - Verify token counts
   - Check response times

---

## Troubleshooting

### Issue: "AI provider is currently unavailable"

**Cause**: Gemini API key not set or API is down

**Solution**:
```bash
# Check .env
GEMINI_API_KEY=your_key_here

# Verify in code
$provider = new GeminiProvider();
if ($provider->isAvailable()) {
    echo "API is available";
}
```

### Issue: "Daily limit reached"

**Cause**: User has used all daily requests

**Solution**:
```php
// Check remaining
$aiSetting = $user->aiSetting;
echo $aiSetting->getRemainingDailyRequests();

// Limit resets at midnight (server timezone)
// Or manually reset: AIUsageLog::where('user_id', $user->id)->delete();
```

### Issue: "AI response is blank or 'fallback' status"

**Cause**: Gemini API error or connection issue

**Solution**:
1. Check error message in logs: `storage/logs/laravel.log`
2. Verify system prompt is valid
3. Check Gemini API status
4. Ensure fallback_message is set

### Issue: "Tokens count is wrong"

**Cause**: Estimation algorithm is approximate

**Solution**:
- Token estimation uses `word_count / 1.3` formula
- This is an approximation; Gemini API returns actual tokens
- For accurate counts, use Gemini's returned values

---

## Performance Optimization

### Caching

```php
// Cache AI settings for 1 hour
$aiSetting = Cache::remember(
    "ai_setting_{$user->id}",
    now()->addHour(),
    fn() => AISetting::where('user_id', $user->id)->first()
);
```

### Database Indexing

Indexes are already created on:
- `ai_settings.user_id` (UNIQUE)
- `ai_usage_logs.user_id`
- `ai_usage_logs.created_at`
- `ai_conversations.conversation_id`

### Query Optimization

Always use eager loading:
```php
// ✅ Good
$users = User::with(['aiSetting', 'aiUsageLogs'])->get();

// ❌ Bad - N+1 query
$users = User::all();
foreach ($users as $user) {
    $aiSetting = $user->aiSetting; // Extra query per user
}
```

---

## Future Enhancements

### Planned Features

1. **Multiple AI Providers**
   - OpenAI (GPT-4, GPT-3.5)
   - Anthropic Claude
   - DeepSeek
   - Local LLMs (Ollama)

2. **Advanced Prompt Management**
   - Prompt templates library
   - Version history
   - A/B testing
   - Prompt optimization tips

3. **Knowledge Base Integration**
   - Feed documents to AI for context
   - Automatic chunking and embedding
   - Semantic search

4. **Analytics & Reporting**
   - Conversation success rate
   - Customer satisfaction ratings
   - Response quality metrics
   - Usage trends and forecasting

5. **Message Scheduling**
   - Schedule AI responses
   - Batch processing
   - Time-zone aware scheduling

6. **Team Collaboration**
   - Share AI settings between team members
   - Role-based access control
   - Audit logging

---

## Deployment Checklist

- ✅ Migrations executed successfully
- ✅ Models created with relationships
- ✅ Services implemented with AI logic
- ✅ Controllers handle HTTP requests
- ✅ Routes configured in web.php
- ✅ Views created with Blade templates
- ✅ Policies registered in AuthServiceProvider
- ✅ Sidebar menu updated
- ✅ GeminiProvider integration ready
- ✅ Daily limit enforcement implemented
- ✅ Error handling and fallback messages
- ✅ Webhook integration ready

---

## Support & Help

For detailed implementation questions or bugs:
1. Check logs: `storage/logs/laravel.log`
2. Test in AI Test panel first
3. Verify Gemini API key and quota
4. Check database for ai_usage_logs entries

---

**Module Version**: 1.0.0  
**Last Updated**: June 2, 2026  
**Status**: ✨ Production Ready
