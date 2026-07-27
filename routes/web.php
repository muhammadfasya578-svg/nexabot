<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\TestimonialController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $userCount = 0;
    $activeSubscriptionCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
        $userCount = \App\Models\User::count();
    }
    if (\Illuminate\Support\Facades\Schema::hasTable('subscriptions')) {
        $activeSubscriptionCount = \App\Models\Subscription::where('status', 'active')->count();
    }
    
    $testimonials = [];
    $testimonialCount = 0;
    $averageRating = 5.0;
    if (\Illuminate\Support\Facades\Schema::hasTable('testimonials')) {
        $testimonials = \App\Models\Testimonial::approved()->latest()->get();
        $testimonialCount = \App\Models\Testimonial::approved()->count();
        $averageRating = round(\App\Models\Testimonial::approved()->avg('rating') ?? 5.0, 1);
    }
    
    return view('landing_page.app', compact('userCount', 'activeSubscriptionCount', 'testimonials', 'testimonialCount', 'averageRating'));
})->name('home');

Route::get('/founding-partner', function () {
    return view('landing_page.founding-partner');
})->name('founding-partner');

Route::post('/founding-partner', [\App\Http\Controllers\Admin\FoundingPartnerController::class, 'storePublic'])->name('founding-partner.store');

// Testimonial Form (Landing Page)
Route::post('/testimonials', [TestimonialController::class, 'store'])->name('testimonials.store');

// Solutions Landing Pages
Route::get('/whatsapp-chatbot', function () {
    return view('solutions.whatsapp-chatbot');
})->name('solutions.whatsapp-chatbot');

Route::get('/whatsapp-automation', function () {
    return view('solutions.whatsapp-automation');
})->name('solutions.whatsapp-automation');

Route::get('/auto-reply-whatsapp', function () {
    return view('solutions.auto-reply-whatsapp');
})->name('solutions.auto-reply-whatsapp');

Route::get('/ppdb-online', function () {
    return view('solutions.ppdb-online');
})->name('solutions.ppdb-online');

Route::get('/team-management', function () {
    return view('solutions.team-management');
})->name('solutions.team-management');

// Demo & Landing
Route::get('/demo', function () {
    return view('demo');
})->name('demo');

// Blog Routes
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

// Admin Routes
Route::prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));

// Client Portal Routes
Route::prefix('client')->group(base_path('routes/client.php'));

// Pricing Routes
Route::get('/pricing/{package}', [PackageController::class, 'index'])->name('pricing.detail');

// Authentication & Core System Routes
use App\Http\Controllers\AuthController;
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showLogin'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Google OAuth
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/auth/bypass', [AuthController::class, 'localBypass'])->name('auth.bypass');

// Team Login Submission
Route::post('/login/team', [AuthController::class, 'initTeamLogin'])->name('login.team.submit');

// Forgot & Reset Password
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// Email Verification
Route::get('/email/verify', [AuthController::class, 'showVerificationNotice'])->middleware(['auth'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// Workspace Selector
Route::middleware(['auth'])->group(function () {
    Route::get('/workspace/select', [AuthController::class, 'showWorkspaceSelector'])->name('workspace.select');
    Route::post('/workspace/select', [AuthController::class, 'selectWorkspace'])->name('workspace.select.submit');
    // Sidebar workspace switcher (POST - same logic as selectWorkspace)
    Route::post('/workspace/switch', [AuthController::class, 'selectWorkspace'])->name('workspace.switch');
    Route::get('/workspace/switch/{id}', [AuthController::class, 'switchWorkspaceDirect'])->name('workspace.switch.direct');
});

// Customer Dashboard
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BillingController;

Route::middleware(['auth', 'verified', 'check.onboarding', 'workspace.context'])->prefix('dashboard')->group(function () {
    // Overview (Accessible even without active subscription in Phase 3)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Subscription, Billing, & Profile
    Route::middleware(['permission:subscription'])->group(function () {
        Route::get('/subscription', [DashboardController::class, 'subscription'])->name('dashboard.subscription');
        Route::post('/subscription/activate', [DashboardController::class, 'activateSubscription'])->name('dashboard.subscription.activate');
    });
    Route::middleware(['permission:billing'])->get('/billing', [BillingController::class, 'index'])->name('dashboard.billing');
    Route::get('/profile', [ProfileController::class, 'index'])->name('dashboard.profile');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('dashboard.profile.update');
    Route::post('/profile/logout-others', [ProfileController::class, 'logoutOtherDevices'])->name('dashboard.profile.logout-others');
    Route::post('/notifications/read-all', [DashboardController::class, 'readAllNotifications'])->name('dashboard.notifications.read-all');
    Route::get('/notifications/{notification}/go', [DashboardController::class, 'goNotification'])->name('dashboard.notifications.go');
    Route::get('/notifications/poll', [DashboardController::class, 'pollNotifications'])->name('dashboard.notifications.poll');

    // Locked/Placeholder Features
    // Route::get('/broadcast', [DashboardController::class, 'broadcast'])->name('dashboard.broadcast');

    // ─── SaaS Features: Blocked when subscription expired ─────────────────────
    Route::middleware(['active.subscription'])->group(function () {

        // WhatsApp Broadcast (Phase 4)
        Route::middleware(['permission:broadcast', 'check.feature:broadcast'])->group(function () {
            Route::get('/broadcast', [\App\Http\Controllers\BroadcastController::class, 'index'])->name('dashboard.broadcast.index');
            Route::get('/broadcast/create', [\App\Http\Controllers\BroadcastController::class, 'create'])->name('dashboard.broadcast.create');
            Route::post('/broadcast/ai-generate', [\App\Http\Controllers\BroadcastController::class, 'aiGenerate'])->name('dashboard.broadcast.ai-generate');
            Route::post('/broadcast/upload-media', [\App\Http\Controllers\BroadcastController::class, 'uploadMedia'])->name('dashboard.broadcast.upload-media');
            Route::post('/broadcast', [\App\Http\Controllers\BroadcastController::class, 'store'])->name('dashboard.broadcast.store');
            Route::get('/broadcast/{broadcast}', [\App\Http\Controllers\BroadcastController::class, 'show'])->name('dashboard.broadcast.show');
            Route::get('/broadcast/{broadcast}/edit', [\App\Http\Controllers\BroadcastController::class, 'edit'])->name('dashboard.broadcast.edit');
            Route::put('/broadcast/{broadcast}', [\App\Http\Controllers\BroadcastController::class, 'update'])->name('dashboard.broadcast.update');
            Route::delete('/broadcast/{broadcast}', [\App\Http\Controllers\BroadcastController::class, 'destroy'])->name('dashboard.broadcast.destroy');
            Route::post('/broadcast/{broadcast}/duplicate', [\App\Http\Controllers\BroadcastController::class, 'duplicate'])->name('dashboard.broadcast.duplicate');
            Route::post('/broadcast/{broadcast}/cancel', [\App\Http\Controllers\BroadcastController::class, 'cancel'])->name('dashboard.broadcast.cancel');
            Route::post('/broadcast/{broadcast}/resend-failed', [\App\Http\Controllers\BroadcastController::class, 'resendFailed'])->name('dashboard.broadcast.resend-failed');
            Route::get('/broadcast/{broadcast}/export', [\App\Http\Controllers\BroadcastController::class, 'export'])->name('dashboard.broadcast.export');
        });

        // ─── Data AI (Sistem Catatan Informasi Bisnis) ─────────────────────────────
        Route::middleware(['permission:knowledge_base', 'check.ai.subscription:knowledge_base'])->group(function () {
            Route::get('/knowledge-base', [\App\Http\Controllers\DataAIController::class, 'index'])->name('dashboard.knowledge-base');
            Route::post('/knowledge-base/data-ai', [\App\Http\Controllers\DataAIController::class, 'store'])->name('dashboard.data-ai.store');
            Route::get('/knowledge-base/data-ai/{entry}', [\App\Http\Controllers\DataAIController::class, 'show'])->name('dashboard.data-ai.show');
            Route::put('/knowledge-base/data-ai/{entry}', [\App\Http\Controllers\DataAIController::class, 'update'])->name('dashboard.data-ai.update');
            Route::delete('/knowledge-base/data-ai/{entry}', [\App\Http\Controllers\DataAIController::class, 'destroy'])->name('dashboard.data-ai.destroy');
            Route::get('/knowledge-base/data-ai-categories', [\App\Http\Controllers\DataAIController::class, 'categories'])->name('dashboard.data-ai.categories');
 
            // Legacy: Documents (still accessible via direct URL if needed)
            Route::get('/knowledge-base/statistics', [\App\Http\Controllers\KnowledgeBaseController::class, 'getStatistics'])->name('dashboard.knowledge-base.statistics');
            Route::get('/knowledge-base/documents', [\App\Http\Controllers\DocumentController::class, 'index'])->name('dashboard.knowledge-base.documents');
            Route::post('/knowledge-base/documents/upload', [\App\Http\Controllers\DocumentController::class, 'upload'])->name('dashboard.knowledge-base.documents.upload');
            Route::delete('/knowledge-base/documents/{document}', [\App\Http\Controllers\DocumentController::class, 'delete'])->name('dashboard.knowledge-base.documents.delete');
            Route::get('/knowledge-base/documents/{document}/status', [\App\Http\Controllers\DocumentController::class, 'status'])->name('dashboard.knowledge-base.documents.status');
            Route::post('/knowledge-base/documents/{document}/reindex', [\App\Http\Controllers\DocumentController::class, 'reindex'])->name('dashboard.knowledge-base.documents.reindex');
 
            // Legacy: FAQ Management
            Route::get('/knowledge-base/faq', [\App\Http\Controllers\FAQController::class, 'index'])->name('dashboard.knowledge-base.faq');
            Route::post('/knowledge-base/faq', [\App\Http\Controllers\FAQController::class, 'store'])->name('dashboard.knowledge-base.faq.store');
            Route::put('/knowledge-base/faq/{faq}', [\App\Http\Controllers\FAQController::class, 'update'])->name('dashboard.knowledge-base.faq.update');
            Route::delete('/knowledge-base/faq/{faq}', [\App\Http\Controllers\FAQController::class, 'delete'])->name('dashboard.knowledge-base.faq.delete');
            Route::get('/knowledge-base/faq/categories', [\App\Http\Controllers\FAQController::class, 'getCategories'])->name('dashboard.knowledge-base.faq.categories');
 
            // Legacy: Knowledge Search / Test
            Route::get('/knowledge-base/search', [\App\Http\Controllers\KnowledgeSearchController::class, 'index'])->name('dashboard.knowledge-base.search');
            Route::post('/knowledge-base/search', [\App\Http\Controllers\KnowledgeSearchController::class, 'search'])->name('dashboard.knowledge-base.search.query');
            Route::post('/knowledge-base/search/test', [\App\Http\Controllers\KnowledgeSearchController::class, 'testResponse'])->name('dashboard.knowledge-base.search.test');
        });
 
        // AI Settings & Auto Reply (Phase 6)
        Route::middleware(['permission:ai_settings', 'check.ai.subscription:ai_auto_reply'])->group(function () {
            Route::get('/ai-settings', [\App\Http\Controllers\AISettingController::class, 'index'])->name('dashboard.ai-settings');
            Route::post('/ai-settings', [\App\Http\Controllers\AISettingController::class, 'update'])->name('dashboard.ai-settings.update');
            Route::post('/ai-settings/toggle', [\App\Http\Controllers\AISettingController::class, 'toggle'])->name('dashboard.ai-settings.toggle');
            Route::get('/ai-settings/get', [\App\Http\Controllers\AISettingController::class, 'getSettings'])->name('dashboard.ai-settings.get');
            Route::get('/ai-settings/statistics', [\App\Http\Controllers\AISettingController::class, 'getStatistics'])->name('dashboard.ai-settings.statistics');
            Route::post('/ai-settings/validate', [\App\Http\Controllers\AISettingController::class, 'validateKey'])->name('dashboard.ai-settings.validate');
            Route::post('/ai-settings/connection', [\App\Http\Controllers\AISettingController::class, 'saveConnection'])->name('dashboard.ai-settings.connection');
            Route::post('/ai-settings/connection/delete', [\App\Http\Controllers\AISettingController::class, 'deleteConnection'])->name('dashboard.ai-settings.connection.delete');
            Route::post('/ai-settings/select-model', [\App\Http\Controllers\AISettingController::class, 'selectModel'])->name('dashboard.ai-settings.select-model');
            Route::post('/ai-settings/fetch-models', [\App\Http\Controllers\AISettingController::class, 'fetchModels'])->name('dashboard.ai-settings.fetch-models');
            Route::post('/ai-settings/config', [\App\Http\Controllers\AISettingController::class, 'updateConfig'])->name('dashboard.ai-settings.config');
            Route::post('/ai-settings/fallback', [\App\Http\Controllers\AISettingController::class, 'saveFallback'])->name('dashboard.ai-settings.save-fallback');
            Route::post('/ai-settings/test-chat', [\App\Http\Controllers\AISettingController::class, 'testChat'])->name('dashboard.ai-settings.test-chat');
            Route::post('/ai-settings/apply-template', [\App\Http\Controllers\AISettingController::class, 'applyTemplate'])->name('dashboard.ai-settings.apply-template');
            Route::post('/ai-settings/local-server/validate', [\App\Http\Controllers\AISettingController::class, 'validateLocalServer'])->name('dashboard.ai-settings.local-server.validate');
            Route::post('/ai-settings/local-server/save', [\App\Http\Controllers\AISettingController::class, 'saveLocalServer'])->name('dashboard.ai-settings.local-server.save');
        });
 
        // AI Follow Up
        Route::middleware(['permission:ai_follow_up', 'check.ai.subscription:ai_auto_reply'])->group(function () {
            Route::get('/follow-up', [\App\Http\Controllers\FollowUpController::class, 'index'])->name('dashboard.follow-up.index');
            Route::get('/follow-up/create', [\App\Http\Controllers\FollowUpController::class, 'create'])->name('dashboard.follow-up.create');
            Route::post('/follow-up', [\App\Http\Controllers\FollowUpController::class, 'store'])->name('dashboard.follow-up.store');
            Route::get('/follow-up/history', [\App\Http\Controllers\FollowUpController::class, 'history'])->name('dashboard.follow-up.history');
            Route::post('/follow-up/preview', [\App\Http\Controllers\FollowUpController::class, 'preview'])->name('dashboard.follow-up.preview');
            Route::get('/follow-up/{campaign}', [\App\Http\Controllers\FollowUpController::class, 'show'])->name('dashboard.follow-up.show');
            Route::get('/follow-up/{campaign}/edit', [\App\Http\Controllers\FollowUpController::class, 'edit'])->name('dashboard.follow-up.edit');
            Route::put('/follow-up/{campaign}', [\App\Http\Controllers\FollowUpController::class, 'update'])->name('dashboard.follow-up.update');
            Route::delete('/follow-up/{campaign}', [\App\Http\Controllers\FollowUpController::class, 'destroy'])->name('dashboard.follow-up.destroy');
            Route::post('/follow-up/{campaign}/toggle', [\App\Http\Controllers\FollowUpController::class, 'toggle'])->name('dashboard.follow-up.toggle');
            Route::get('/follow-up/customer/{customer}', [\App\Http\Controllers\FollowUpController::class, 'customerDetail'])->name('dashboard.follow-up.customer');
            Route::post('/follow-up/customer/{customer}/stop', [\App\Http\Controllers\FollowUpController::class, 'stopCustomer'])->name('dashboard.follow-up.customer.stop');
        });

        // WhatsApp Devices Management (Phase 4)
        Route::middleware(['permission:whatsapp_devices'])->group(function () {
            Route::get('/devices', [\App\Http\Controllers\DeviceController::class, 'index'])->name('dashboard.devices.index');
            Route::post('/devices/connect', [\App\Http\Controllers\DeviceController::class, 'connect'])->name('dashboard.devices.connect.initiate');
            Route::get('/devices/connect/{id}', [\App\Http\Controllers\DeviceController::class, 'connectPage'])->name('dashboard.devices.connect');
            Route::get('/devices/connect/{id}/status', [\App\Http\Controllers\DeviceController::class, 'checkStatusAjax'])->name('dashboard.devices.connect.status');
            Route::get('/devices/connect/{id}/qr', [\App\Http\Controllers\DeviceController::class, 'qrStatusAjax'])->name('dashboard.devices.connect.qr');
            Route::post('/devices/connect/{id}/pairing-code', [\App\Http\Controllers\DeviceController::class, 'requestPairingCodeAjax'])->name('dashboard.devices.connect.pairing-code');
            Route::get('/devices/{id}', [\App\Http\Controllers\DeviceController::class, 'show'])->name('dashboard.devices.show');
            Route::post('/devices/{id}/disconnect', [\App\Http\Controllers\DeviceController::class, 'disconnect'])->name('dashboard.devices.disconnect');
            Route::post('/devices/{id}/reconnect', [\App\Http\Controllers\DeviceController::class, 'reconnect'])->name('dashboard.devices.reconnect');
            Route::delete('/devices/{id}/delete', [\App\Http\Controllers\DeviceController::class, 'delete'])->name('dashboard.devices.delete');
        });

        // Inbox & Conversations (Phase 5)
        Route::middleware(['permission:inbox'])->group(function () {
            Route::get('/inbox', [\App\Http\Controllers\InboxController::class, 'index'])->name('dashboard.inbox');
            Route::get('/inbox/poll', [\App\Http\Controllers\InboxController::class, 'pollConversations'])->name('dashboard.inbox.poll');
            Route::get('/inbox/{conversation}', [\App\Http\Controllers\InboxController::class, 'show'])->name('dashboard.inbox.show');
            Route::get('/inbox/{conversation}/poll-messages', [\App\Http\Controllers\InboxController::class, 'pollMessages'])->name('dashboard.inbox.poll-messages');
            Route::post('/inbox/{conversation}/send', [\App\Http\Controllers\InboxController::class, 'sendMessage'])->name('dashboard.inbox.send');
            Route::post('/inbox/{conversation}/pin', [\App\Http\Controllers\InboxController::class, 'togglePin'])->name('dashboard.inbox.toggle-pin');
            Route::post('/inbox/{conversation}/mute', [\App\Http\Controllers\InboxController::class, 'toggleMute'])->name('dashboard.inbox.toggle-mute');
            Route::post('/inbox/{conversation}/archive', [\App\Http\Controllers\InboxController::class, 'archive'])->name('dashboard.inbox.archive');
            Route::post('/inbox/{conversation}/unarchive', [\App\Http\Controllers\InboxController::class, 'unarchive'])->name('dashboard.inbox.unarchive');
            Route::post('/inbox/{conversation}/mark-read', [\App\Http\Controllers\InboxController::class, 'markAsRead'])->name('dashboard.inbox.mark-read');
            Route::post('/inbox/{conversation}/reset-ai', [\App\Http\Controllers\InboxController::class, 'resetAI'])->name('dashboard.inbox.reset-ai');
            Route::post('/inbox/{conversation}/toggle-ai-pause', [\App\Http\Controllers\InboxController::class, 'toggleAiPause'])->name('dashboard.inbox.toggle-ai-pause');
            Route::get('/inbox/{conversation}/suggest-replies', [\App\Http\Controllers\InboxController::class, 'suggestReplies'])->name('dashboard.inbox.suggest-replies');
            Route::post('/inbox/toggle-suggestions', [\App\Http\Controllers\InboxController::class, 'toggleSuggestions'])->name('dashboard.inbox.toggle-suggestions');
            Route::delete('/inbox/{conversation}', [\App\Http\Controllers\InboxController::class, 'delete'])->name('dashboard.inbox.delete');

            // Canned Replies management
            Route::get('/inbox-canned-replies', [\App\Http\Controllers\CannedReplyController::class, 'index'])->name('dashboard.canned-replies.index');
            Route::post('/inbox-canned-replies', [\App\Http\Controllers\CannedReplyController::class, 'store'])->name('dashboard.canned-replies.store');
            Route::delete('/inbox-canned-replies/{cannedReply}', [\App\Http\Controllers\CannedReplyController::class, 'destroy'])->name('dashboard.canned-replies.destroy');
        });

        // AI Lead Assistant
        Route::middleware(['permission:ai_lead_assistant'])->group(function () {
            Route::get('/leads/ai-settings', [\App\Http\Controllers\LeadController::class, 'aiLeadSettings'])->name('dashboard.leads.ai-settings');
            Route::post('/leads/ai-settings', [\App\Http\Controllers\LeadController::class, 'updateAiLeadSettings'])->name('dashboard.leads.ai-settings.update');
        });

        // CRM Leads Management
        Route::middleware(['permission:leads_crm', 'check.feature:leads_crm'])->group(function () {
            Route::get('/leads', [\App\Http\Controllers\LeadController::class, 'index'])->name('dashboard.leads.index');
            Route::get('/leads/poll', [\App\Http\Controllers\LeadController::class, 'pollLeads'])->name('dashboard.leads.poll');
            Route::get('/leads/export', [\App\Http\Controllers\LeadController::class, 'export'])->name('dashboard.leads.export');
            Route::get('/leads/pipeline', [\App\Http\Controllers\LeadController::class, 'pipelineIndex'])->name('dashboard.leads.pipeline');
            Route::post('/leads/pipeline', [\App\Http\Controllers\LeadController::class, 'pipelineStore'])->name('dashboard.leads.pipeline.store');
            Route::put('/leads/pipeline/{status}', [\App\Http\Controllers\LeadController::class, 'pipelineUpdate'])->name('dashboard.leads.pipeline.update');
            Route::delete('/leads/pipeline/{status}', [\App\Http\Controllers\LeadController::class, 'pipelineDestroy'])->name('dashboard.leads.pipeline.destroy');
            Route::post('/leads/pipeline/template', [\App\Http\Controllers\LeadController::class, 'pipelineApplyTemplate'])->name('dashboard.leads.pipeline.template');
            Route::post('/leads/pipeline/reorder', [\App\Http\Controllers\LeadController::class, 'pipelineReorder'])->name('dashboard.leads.pipeline.reorder');
            Route::post('/leads/update-status', [\App\Http\Controllers\LeadController::class, 'updateStatus'])->name('dashboard.leads.update-status');
            Route::post('/leads/{contact}/ai-recommendation/approve', [\App\Http\Controllers\LeadController::class, 'approveAiRecommendation'])->name('dashboard.leads.approve-recommendation');
            Route::post('/leads/{contact}/ai-recommendation/dismiss', [\App\Http\Controllers\LeadController::class, 'dismissAiRecommendation'])->name('dashboard.leads.dismiss-recommendation');
            Route::get('/leads/{contact}', [\App\Http\Controllers\LeadController::class, 'show'])->name('dashboard.leads.show');
            Route::post('/leads/{contact}/update-field', [\App\Http\Controllers\LeadController::class, 'updateField'])->name('dashboard.leads.update-field');
            Route::post('/leads/{contact}/notes', [\App\Http\Controllers\LeadController::class, 'addNote'])->name('dashboard.leads.add-note');
            Route::post('/leads/{contact}/tags', [\App\Http\Controllers\LeadController::class, 'addTag'])->name('dashboard.leads.add-tag');
            Route::delete('/leads/{contact}/tags', [\App\Http\Controllers\LeadController::class, 'removeTag'])->name('dashboard.leads.remove-tag');
            Route::post('/leads/{contact}/update-value', [\App\Http\Controllers\LeadController::class, 'updateValue'])->name('dashboard.leads.update-value');
            Route::get('/leads/{contact}/activities', [\App\Http\Controllers\LeadController::class, 'activities'])->name('dashboard.leads.activities');
            Route::post('/leads/{contact}/reminders', [\App\Http\Controllers\LeadController::class, 'addReminder'])->name('dashboard.leads.add-reminder');
            Route::delete('/leads/reminders/{reminder}', [\App\Http\Controllers\LeadController::class, 'deleteReminder'])->name('dashboard.leads.delete-reminder');
        });

        // Contacts (Phase 5)
        Route::middleware(['permission:contacts'])->group(function () {
            Route::get('/contacts', [\App\Http\Controllers\ContactController::class, 'index'])->name('dashboard.contacts');
            Route::get('/contacts/create', [\App\Http\Controllers\ContactController::class, 'create'])->name('dashboard.contacts.create');
            Route::post('/contacts', [\App\Http\Controllers\ContactController::class, 'store'])->name('dashboard.contacts.store');
            Route::get('/contacts/{contact}', [\App\Http\Controllers\ContactController::class, 'show'])->name('dashboard.contacts.show');
            Route::get('/contacts/{contact}/edit', [\App\Http\Controllers\ContactController::class, 'edit'])->name('dashboard.contacts.edit');
            Route::post('/contacts/{contact}', [\App\Http\Controllers\ContactController::class, 'update'])->name('dashboard.contacts.update');
            Route::delete('/contacts/{contact}', [\App\Http\Controllers\ContactController::class, 'delete'])->name('dashboard.contacts.delete');
            Route::post('/contacts/{contact}/block', [\App\Http\Controllers\ContactController::class, 'block'])->name('dashboard.contacts.block');
            Route::post('/contacts/{contact}/unblock', [\App\Http\Controllers\ContactController::class, 'unblock'])->name('dashboard.contacts.unblock');
            Route::post('/contacts/{contact}/reset-ai', [\App\Http\Controllers\ContactController::class, 'resetAI'])->name('dashboard.contacts.reset-ai');
            Route::post('/contacts/{contact}/notes', [\App\Http\Controllers\ContactController::class, 'addNote'])->name('dashboard.contacts.add-note');
            Route::post('/contacts/notes/{note}', [\App\Http\Controllers\ContactController::class, 'updateNote'])->name('dashboard.contacts.update-note');
            Route::delete('/contacts/notes/{note}', [\App\Http\Controllers\ContactController::class, 'deleteNote'])->name('dashboard.contacts.delete-note');
            Route::post('/contacts/notes/{note}/pin', [\App\Http\Controllers\ContactController::class, 'toggleNotePin'])->name('dashboard.contacts.toggle-note-pin');
            Route::post('/contacts/{contact}/tags', [\App\Http\Controllers\ContactController::class, 'addTag'])->name('dashboard.contacts.add-tag');
            Route::delete('/contacts/{contact}/tags', [\App\Http\Controllers\ContactController::class, 'removeTag'])->name('dashboard.contacts.remove-tag');
        });

        // Automation Builder (Phase 5 - Business Package Only)
        Route::middleware(['permission:automation', 'check.feature:automation'])->group(function () {
            Route::get('/automation', [\App\Http\Controllers\AutomationController::class, 'index'])->name('dashboard.automation.index');
            Route::get('/automation/create', [\App\Http\Controllers\AutomationController::class, 'create'])->name('dashboard.automation.create');
            Route::post('/automation', [\App\Http\Controllers\AutomationController::class, 'store'])->name('dashboard.automation.store');
            Route::get('/automation/{automation}/builder', [\App\Http\Controllers\AutomationController::class, 'builder'])->name('dashboard.automation.builder');
            Route::put('/automation/{automation}/save', [\App\Http\Controllers\AutomationController::class, 'saveWorkflow'])->name('dashboard.automation.save');
            Route::post('/automation/{automation}/toggle', [\App\Http\Controllers\AutomationController::class, 'toggleStatus'])->name('dashboard.automation.toggle');
            Route::post('/automation/{automation}/duplicate', [\App\Http\Controllers\AutomationController::class, 'duplicate'])->name('dashboard.automation.duplicate');
            Route::delete('/automation/{automation}', [\App\Http\Controllers\AutomationController::class, 'destroy'])->name('dashboard.automation.destroy');
            Route::get('/automation/{automation}/logs', [\App\Http\Controllers\AutomationController::class, 'logs'])->name('dashboard.automation.logs');
            Route::get('/automation/logs/{execution}', [\App\Http\Controllers\AutomationController::class, 'executionDetails'])->name('dashboard.automation.execution-details');
            Route::post('/automation/upload-media', [\App\Http\Controllers\AutomationController::class, 'uploadMedia'])->name('dashboard.automation.upload-media');

            // Mock Google Sheets Routes
            Route::get('/automation/mock-sheets', [\App\Http\Controllers\AutomationController::class, 'sheetsIndex'])->name('dashboard.automation.sheets.index');
            Route::get('/automation/mock-sheets/{sheet}', [\App\Http\Controllers\AutomationController::class, 'sheetsShow'])->name('dashboard.automation.sheets.show');
            Route::delete('/automation/mock-sheets/{sheet}', [\App\Http\Controllers\AutomationController::class, 'sheetsDestroy'])->name('dashboard.automation.sheets.destroy');
            Route::post('/automation/mock-sheets/{sheet}/add-row', [\App\Http\Controllers\AutomationController::class, 'sheetsAddRow'])->name('dashboard.automation.sheets.add-row');
            Route::put('/automation/mock-sheets/{sheet}/update-row/{rowId}', [\App\Http\Controllers\AutomationController::class, 'sheetsUpdateRow'])->name('dashboard.automation.sheets.update-row');
            Route::delete('/automation/mock-sheets/{sheet}/delete-row/{rowId}', [\App\Http\Controllers\AutomationController::class, 'sheetsDeleteRow'])->name('dashboard.automation.sheets.delete-row');
            Route::post('/automation/mock-sheets/{sheet}/bulk-delete', [\App\Http\Controllers\AutomationController::class, 'sheetsBulkDelete'])->name('dashboard.automation.sheets.bulk-delete');
            Route::get('/automation/mock-sheets/{sheet}/export', [\App\Http\Controllers\AutomationController::class, 'sheetsExport'])->name('dashboard.automation.sheets.export');
        });

        // Analytics & Live Monitor
        Route::middleware(['permission:analytics_dashboard', 'check.feature:analytics'])->get('/analytics', [\App\Http\Controllers\AnalyticsController::class, 'index'])->name('dashboard.analytics');
        Route::middleware(['permission:analytics_dashboard', 'check.feature:analytics'])->get('/analytics/data', [\App\Http\Controllers\AnalyticsController::class, 'apiData'])->name('dashboard.analytics.data');
        Route::middleware(['permission:live_monitoring', 'check.feature:analytics'])->group(function () {
            Route::get('/live-monitor', [\App\Http\Controllers\LiveMonitorController::class, 'index'])->name('dashboard.live-monitor');
            Route::post('/live-monitor/{contact}/claim', [\App\Http\Controllers\LiveMonitorController::class, 'claim'])->name('dashboard.live-monitor.claim-by-id');
            Route::post('/live-monitor/{contact}/release', [\App\Http\Controllers\LiveMonitorController::class, 'release'])->name('dashboard.live-monitor.release-by-id');
            Route::post('/live-monitor/{contact}/transfer', [\App\Http\Controllers\LiveMonitorController::class, 'transfer'])->name('dashboard.live-monitor.transfer-by-id');
            Route::post('/live-monitor/{contact}/transfer/approve', [\App\Http\Controllers\LiveMonitorController::class, 'approveTransfer'])->name('dashboard.live-monitor.transfer-approve-by-id');
            Route::post('/live-monitor/{contact}/transfer/reject', [\App\Http\Controllers\LiveMonitorController::class, 'rejectTransfer'])->name('dashboard.live-monitor.transfer-reject-by-id');
            Route::post('/live-monitor/contacts/{contact}/claim', [\App\Http\Controllers\LiveMonitorController::class, 'claim'])->name('dashboard.live-monitor.claim');
            Route::post('/live-monitor/contacts/{contact}/release', [\App\Http\Controllers\LiveMonitorController::class, 'release'])->name('dashboard.live-monitor.release');
            Route::post('/live-monitor/contacts/{contact}/transfer', [\App\Http\Controllers\LiveMonitorController::class, 'transfer'])->name('dashboard.live-monitor.transfer');
            Route::post('/live-monitor/contacts/{contact}/transfer/approve', [\App\Http\Controllers\LiveMonitorController::class, 'approveTransfer'])->name('dashboard.live-monitor.transfer-approve');
            Route::post('/live-monitor/contacts/{contact}/transfer/reject', [\App\Http\Controllers\LiveMonitorController::class, 'rejectTransfer'])->name('dashboard.live-monitor.transfer-reject');
            Route::post('/live-monitor/contacts/{contact}/status', [\App\Http\Controllers\LiveMonitorController::class, 'updateStatus'])->name('dashboard.live-monitor.status');
            Route::post('/live-monitor/contacts/{contact}/label', [\App\Http\Controllers\LiveMonitorController::class, 'updateLabel'])->name('dashboard.live-monitor.label');
            Route::get('/live-monitor/contacts/{contact}/activity', [\App\Http\Controllers\LiveMonitorController::class, 'activity'])->name('dashboard.live-monitor.activity');
            Route::get('/live-monitor/export', [\App\Http\Controllers\LiveMonitorController::class, 'export'])->name('dashboard.live-monitor.export');
        });

        // Team Management (Settings -> Team Management)
        Route::middleware(['permission:team_management', 'check.feature:team_members'])->group(function () {
            Route::get('/settings/team', [\App\Http\Controllers\TeamController::class, 'index'])->name('dashboard.team.index');
            Route::post('/settings/team/invite', [\App\Http\Controllers\TeamController::class, 'invite'])->name('dashboard.team.invite');
            Route::put('/settings/team/{member}', [\App\Http\Controllers\TeamController::class, 'update'])->name('dashboard.team.update');
            Route::delete('/settings/team/{member}', [\App\Http\Controllers\TeamController::class, 'destroy'])->name('dashboard.team.destroy');
            Route::post('/settings/team/{member}/resend', [\App\Http\Controllers\TeamController::class, 'resend'])->name('dashboard.team.resend');
            Route::get('/settings/audit-logs', [\App\Http\Controllers\TeamController::class, 'auditLogs'])->name('dashboard.audit-logs.index');
            Route::put('/settings/workspace', [\App\Http\Controllers\TeamController::class, 'updateWorkspace'])->name('dashboard.workspace.update');
        });

    }); // end active.subscription group

    // ─── AI Subscription Management (accessible even without platform sub) ───
    Route::prefix('ai-subscription')->name('dashboard.ai-subscription.')->group(function () {
        Route::get('/', [\App\Http\Controllers\AiSubscriptionController::class, 'index'])->name('index');
        Route::get('/data', [\App\Http\Controllers\AiSubscriptionController::class, 'getData'])->name('data');
        Route::get('/billing', [\App\Http\Controllers\AiSubscriptionController::class, 'billing'])->name('billing');
        Route::get('/analytics', [\App\Http\Controllers\AiSubscriptionController::class, 'analytics'])->name('analytics');
        Route::get('/history', [\App\Http\Controllers\AiSubscriptionController::class, 'history'])->name('history');
    });

    // FTUE Onboarding Routes
    Route::post('/onboarding/init-whatsapp', [DashboardController::class, 'initOnboardingWhatsapp'])->name('dashboard.onboarding.init-whatsapp');
    Route::post('/onboarding/request-pairing', [DashboardController::class, 'requestOnboardingPairingCode'])->name('dashboard.onboarding.request-pairing');
    Route::get('/onboarding/whatsapp-status/{id}', [DashboardController::class, 'checkOnboardingWhatsappStatus'])->name('dashboard.onboarding.whatsapp-status');
    Route::post('/onboarding/save-step', [DashboardController::class, 'saveOnboardingStep'])->name('dashboard.onboarding.save-step');
    Route::post('/onboarding/complete', [DashboardController::class, 'completeOnboarding'])->name('dashboard.onboarding.complete');
    Route::post('/onboarding/complete-tour', [DashboardController::class, 'completeTour'])->name('dashboard.onboarding.complete-tour');
    Route::match(['get', 'post'], '/onboarding/reset', [DashboardController::class, 'resetOnboarding'])->name('dashboard.onboarding.reset');
    Route::get('/onboarding/celebration', [DashboardController::class, 'celebration'])->name('dashboard.onboarding.celebration');
    Route::post('/onboarding/complete-checklist', [DashboardController::class, 'completeChecklist'])->name('dashboard.onboarding.complete-checklist');
});

// Public Invite Acceptance Route
Route::get('/workspace/invite/accept/{id}', [\App\Http\Controllers\TeamController::class, 'acceptInvite'])->name('workspace.invite.accept');

// Checkout & Payment Status pages
use App\Http\Controllers\CheckoutController;
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout/{package:slug}', [CheckoutController::class, 'showCheckout'])->name('checkout');
    Route::post('/checkout/{package:slug}/process', [CheckoutController::class, 'processCheckout'])->name('checkout.process');
    Route::get('/payment/success', [CheckoutController::class, 'paymentSuccess'])->name('payment.success');
    Route::get('/payment/failed', [CheckoutController::class, 'paymentFailed'])->name('payment.failed');
    Route::get('/payment/pending', [CheckoutController::class, 'paymentPending'])->name('payment.pending');
    Route::post('/payment/pending', [CheckoutController::class, 'uploadProof'])->name('payment.upload-proof');
    Route::post('/payment/simulate-confirm/{invoice}', [CheckoutController::class, 'simulateConfirm'])->name('payment.simulate-confirm');
});

// ─── AI Checkout & Payment (Separate from Platform) ───────────────────────
use App\Http\Controllers\AiCheckoutController;
Route::middleware(['auth'])->prefix('ai')->group(function () {
    Route::get('/checkout/{aiPlan:slug}', [AiCheckoutController::class, 'showCheckout'])->name('ai.checkout');
    Route::post('/checkout/{aiPlan:slug}/process', [AiCheckoutController::class, 'processCheckout'])->name('ai.checkout.process');
    Route::get('/payment/success', [AiCheckoutController::class, 'paymentSuccess'])->name('ai.payment.success');
    Route::get('/payment/failed', [AiCheckoutController::class, 'paymentFailed'])->name('ai.payment.failed');
    Route::get('/payment/pending', [AiCheckoutController::class, 'paymentPending'])->name('ai.payment.pending');
    Route::post('/payment/pending', [AiCheckoutController::class, 'uploadProof'])->name('ai.payment.upload-proof');
});

// Payment Callback Webhooks (CSRF Excluded in bootstrap/app.php)
use App\Http\Controllers\WebhookController;
Route::post('/api/tripay/callback', [WebhookController::class, 'handleCallback'])->name('api.tripay.callback');
Route::post('/api/midtrans/callback', [WebhookController::class, 'handleCallback'])->name('api.midtrans.callback');
Route::post('/api/doku/callback', [WebhookController::class, 'handleCallback'])->name('api.doku.callback');

// WhatsApp Webhook from wa-engine (CSRF Excluded in bootstrap/app.php)
Route::post('/api/whatsapp/webhook', [\App\Http\Controllers\AutomationController::class, 'handleWebhook'])->name('api.whatsapp.webhook');

Route::get('/debug-login-48', function () {
    Auth::loginUsingId(48);
    return redirect()->route('dashboard.leads.index');
});

Route::get('/debug-login-9', function () {
    Auth::loginUsingId(9);
    return redirect()->route('dashboard.ai-settings');
});

Route::get('/debug-upgrade-9', function () {
    $user = \App\Models\User::find(9);
    if (!$user) {
        return "User 9 not found";
    }
    $subscription = $user->activeSubscription();
    if ($subscription) {
        $package = \App\Models\Package::where('slug', 'business')->first();
        if ($package) {
            $subscription->package_id = $package->id;
            $subscription->save();
            return "Upgraded active subscription to Business!";
        }
        return "Business package not found";
    } else {
        $package = \App\Models\Package::where('slug', 'business')->first();
        if ($package) {
            \App\Models\Subscription::create([
                'user_id' => 9,
                'package_id' => $package->id,
                'status' => 'active',
                'expired_at' => now()->addMonth(),
            ]);
            return "Created new active Business subscription!";
        }
        return "Business package not found";
    }
});

Route::get('/debug-migrate', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return response()->json([
            'status' => 'success',
            'output' => \Illuminate\Support\Facades\Artisan::output()
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
});

Route::get('/debug-db', function () {
    try {
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('ai_settings');
        return response()->json([
            'status' => 'success',
            'columns' => $columns
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
});

Route::get('/run-migrations', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return response()->json([
            'status' => 'success',
            'output' => \Illuminate\Support\Facades\Artisan::output()
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
});

Route::get('/temp-debug-ai', function () {
    try {
        $settings = \App\Models\AISetting::with('user', 'activeConnection')->get()->map(function (\App\Models\AISetting $s) {
            return [
                'user_id' => $s->user_id,
                'user_name' => $s->user?->name,
                'is_enabled' => $s->is_enabled,
                'active_connection_id' => $s->active_connection_id,
                'connection' => $s->activeConnection ? [
                    'provider' => $s->activeConnection->provider,
                    'model_name' => $s->activeConnection->model_name,
                ] : null,
                'daily_limit' => $s->getDailyLimit(),
                'today_requests' => $s->getTodayRequestCount(),
                'is_limit_reached' => $s->isDailyLimitReached(),
            ];
        });

        $logs = \App\Models\AIUsageLog::latest('id')->limit(10)->get();
        $messages = \App\Models\Message::latest('id')->limit(10)->get();

        return response()->json([
            'status' => 'success',
            'settings' => $settings,
            'logs' => $logs,
            'messages' => $messages
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
});

Route::get('/debug-restart-queue', [DashboardController::class, 'debugRestartQueue']);
Route::get('/debug-clear', [DashboardController::class, 'debugClear']);
Route::get('/debug-sub-status', [DashboardController::class, 'debugSubStatus'])->middleware('auth');

Route::get('/debug-session', function () {
    return response()->json([
        'session_all' => session()->all(),
        'auth_user' => Auth::user() ? Auth::user()->toArray() : null,
        'auth_check' => Auth::check(),
    ]);
});

