<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\Admin\BlogPostController;
use Illuminate\Support\Facades\Route;

// Homepage
Route::get('/', function () {
    return view('landing_page.app');
})->name('home');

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

// Demo & Landing
Route::get('/demo', function () {
    return view('demo');
})->name('demo');

// Blog Routes
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

// Admin Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::resource('blog', BlogPostController::class)->except(['show']);
});

// Pricing Routes
Route::get('/pricing/{package}', [PackageController::class, 'index'])->name('pricing.detail');

// Google Authentication
use App\Http\Controllers\AuthController;
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/auth/bypass', [AuthController::class, 'localBypass'])->name('auth.bypass');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Customer Dashboard
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BillingController;

Route::middleware(['auth'])->prefix('dashboard')->group(function () {
    // Overview (Accessible even without active subscription in Phase 3)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Subscription, Billing, & Profile
    Route::get('/subscription', [DashboardController::class, 'subscription'])->name('dashboard.subscription');
    Route::post('/subscription/activate', [DashboardController::class, 'activateSubscription'])->name('dashboard.subscription.activate');
    Route::get('/billing', [BillingController::class, 'index'])->name('dashboard.billing');
    Route::get('/profile', [ProfileController::class, 'index'])->name('dashboard.profile');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('dashboard.profile.update');

    // Locked/Placeholder Features
    Route::get('/knowledge-base', [DashboardController::class, 'knowledgeBase'])->name('dashboard.knowledge-base');
    Route::get('/broadcast', [DashboardController::class, 'broadcast'])->name('dashboard.broadcast');

    // AI Settings & Auto Reply (Phase 6)
    Route::get('/ai-settings', [\App\Http\Controllers\AISettingController::class, 'index'])->name('dashboard.ai-settings');
    Route::post('/ai-settings', [\App\Http\Controllers\AISettingController::class, 'update'])->name('dashboard.ai-settings.update');
    Route::post('/ai-settings/toggle', [\App\Http\Controllers\AISettingController::class, 'toggle'])->name('dashboard.ai-settings.toggle');
    Route::get('/ai-settings/get', [\App\Http\Controllers\AISettingController::class, 'getSettings'])->name('dashboard.ai-settings.get');
    Route::get('/ai-settings/statistics', [\App\Http\Controllers\AISettingController::class, 'getStatistics'])->name('dashboard.ai-settings.statistics');

    // AI Test Panel
    Route::get('/ai-test', [\App\Http\Controllers\AITestController::class, 'index'])->name('dashboard.ai-test');
    Route::post('/ai-test', [\App\Http\Controllers\AITestController::class, 'test'])->name('dashboard.ai-test.test');
    Route::get('/ai-test/history', [\App\Http\Controllers\AITestController::class, 'getHistory'])->name('dashboard.ai-test.history');
    Route::delete('/ai-test/history', [\App\Http\Controllers\AITestController::class, 'clearHistory'])->name('dashboard.ai-test.clear-history');

    // WhatsApp Devices Management (Phase 4)
    Route::get('/devices', [\App\Http\Controllers\DeviceController::class, 'index'])->name('dashboard.devices.index');
    Route::post('/devices/connect', [\App\Http\Controllers\DeviceController::class, 'connect'])->name('dashboard.devices.connect.initiate');
    Route::get('/devices/connect/{id}', [\App\Http\Controllers\DeviceController::class, 'connectPage'])->name('dashboard.devices.connect');
    Route::get('/devices/connect/{id}/status', [\App\Http\Controllers\DeviceController::class, 'checkStatusAjax'])->name('dashboard.devices.connect.status');
    Route::get('/devices/connect/{id}/qr', [\App\Http\Controllers\DeviceController::class, 'qrStatusAjax'])->name('dashboard.devices.connect.qr');
    Route::post('/devices/connect/{id}/pairing-code', [\App\Http\Controllers\DeviceController::class, 'requestPairingCodeAjax'])->name('dashboard.devices.connect.pairing-code');
    Route::get('/devices/{id}', [\App\Http\Controllers\DeviceController::class, 'show'])->name('dashboard.devices.show');
    Route::post('/devices/{id}/disconnect', [\App\Http\Controllers\DeviceController::class, 'disconnect'])->name('dashboard.devices.disconnect');
    Route::delete('/devices/{id}/delete', [\App\Http\Controllers\DeviceController::class, 'delete'])->name('dashboard.devices.delete');

    // Inbox & Conversations (Phase 5)
    Route::get('/inbox', [\App\Http\Controllers\InboxController::class, 'index'])->name('dashboard.inbox');
    Route::get('/inbox/{conversation}', [\App\Http\Controllers\InboxController::class, 'show'])->name('dashboard.inbox.show');
    Route::post('/inbox/{conversation}/send', [\App\Http\Controllers\InboxController::class, 'sendMessage'])->name('dashboard.inbox.send');
    Route::post('/inbox/{conversation}/pin', [\App\Http\Controllers\InboxController::class, 'togglePin'])->name('dashboard.inbox.toggle-pin');
    Route::post('/inbox/{conversation}/mute', [\App\Http\Controllers\InboxController::class, 'toggleMute'])->name('dashboard.inbox.toggle-mute');
    Route::post('/inbox/{conversation}/archive', [\App\Http\Controllers\InboxController::class, 'archive'])->name('dashboard.inbox.archive');
    Route::post('/inbox/{conversation}/unarchive', [\App\Http\Controllers\InboxController::class, 'unarchive'])->name('dashboard.inbox.unarchive');
    Route::post('/inbox/{conversation}/mark-read', [\App\Http\Controllers\InboxController::class, 'markAsRead'])->name('dashboard.inbox.mark-read');
    Route::delete('/inbox/{conversation}', [\App\Http\Controllers\InboxController::class, 'delete'])->name('dashboard.inbox.delete');

    // Contacts (Phase 5)
    Route::get('/contacts', [\App\Http\Controllers\ContactController::class, 'index'])->name('dashboard.contacts');
    Route::get('/contacts/create', [\App\Http\Controllers\ContactController::class, 'create'])->name('dashboard.contacts.create');
    Route::post('/contacts', [\App\Http\Controllers\ContactController::class, 'store'])->name('dashboard.contacts.store');
    Route::get('/contacts/{contact}', [\App\Http\Controllers\ContactController::class, 'show'])->name('dashboard.contacts.show');
    Route::get('/contacts/{contact}/edit', [\App\Http\Controllers\ContactController::class, 'edit'])->name('dashboard.contacts.edit');
    Route::post('/contacts/{contact}', [\App\Http\Controllers\ContactController::class, 'update'])->name('dashboard.contacts.update');
    Route::delete('/contacts/{contact}', [\App\Http\Controllers\ContactController::class, 'delete'])->name('dashboard.contacts.delete');
    Route::post('/contacts/{contact}/block', [\App\Http\Controllers\ContactController::class, 'block'])->name('dashboard.contacts.block');
    Route::post('/contacts/{contact}/unblock', [\App\Http\Controllers\ContactController::class, 'unblock'])->name('dashboard.contacts.unblock');
    Route::post('/contacts/{contact}/notes', [\App\Http\Controllers\ContactController::class, 'addNote'])->name('dashboard.contacts.add-note');
    Route::post('/contacts/notes/{note}', [\App\Http\Controllers\ContactController::class, 'updateNote'])->name('dashboard.contacts.update-note');
    Route::delete('/contacts/notes/{note}', [\App\Http\Controllers\ContactController::class, 'deleteNote'])->name('dashboard.contacts.delete-note');
    Route::post('/contacts/notes/{note}/pin', [\App\Http\Controllers\ContactController::class, 'toggleNotePin'])->name('dashboard.contacts.toggle-note-pin');
    Route::post('/contacts/{contact}/tags', [\App\Http\Controllers\ContactController::class, 'addTag'])->name('dashboard.contacts.add-tag');
    Route::delete('/contacts/{contact}/tags', [\App\Http\Controllers\ContactController::class, 'removeTag'])->name('dashboard.contacts.remove-tag');
});

// Checkout & Payment Status pages
use App\Http\Controllers\CheckoutController;
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout/{package:slug}', [CheckoutController::class, 'showCheckout'])->name('checkout');
    Route::post('/checkout/{package:slug}/process', [CheckoutController::class, 'processCheckout'])->name('checkout.process');
    Route::get('/payment/success', [CheckoutController::class, 'paymentSuccess'])->name('payment.success');
    Route::get('/payment/failed', [CheckoutController::class, 'paymentFailed'])->name('payment.failed');
    Route::get('/payment/pending', [CheckoutController::class, 'paymentPending'])->name('payment.pending');
    Route::post('/payment/simulate-confirm/{invoice}', [CheckoutController::class, 'simulateConfirm'])->name('payment.simulate-confirm');
});

// Payment Callback Webhooks (CSRF Excluded in bootstrap/app.php)
use App\Http\Controllers\WebhookController;
Route::post('/api/tripay/callback', [WebhookController::class, 'handleCallback'])->name('api.tripay.callback');
Route::post('/api/midtrans/callback', [WebhookController::class, 'handleCallback'])->name('api.midtrans.callback');
