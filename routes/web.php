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
    Route::get('/ai-settings', [DashboardController::class, 'aiSettings'])->name('dashboard.ai-settings');
    Route::get('/knowledge-base', [DashboardController::class, 'knowledgeBase'])->name('dashboard.knowledge-base');
    Route::get('/broadcast', [DashboardController::class, 'broadcast'])->name('dashboard.broadcast');

    // WhatsApp Devices Management (Phase 4)
    Route::get('/devices', [\App\Http\Controllers\DeviceController::class, 'index'])->name('dashboard.devices.index');
    Route::post('/devices/connect', [\App\Http\Controllers\DeviceController::class, 'connect'])->name('dashboard.devices.connect.initiate');
    Route::get('/devices/connect/{id}', [\App\Http\Controllers\DeviceController::class, 'connectPage'])->name('dashboard.devices.connect');
    Route::get('/devices/connect/{id}/status', [\App\Http\Controllers\DeviceController::class, 'checkStatusAjax'])->name('dashboard.devices.connect.status');
    Route::get('/devices/connect/{id}/qr', [\App\Http\Controllers\DeviceController::class, 'qrStatusAjax'])->name('dashboard.devices.connect.qr');
    Route::get('/devices/{id}', [\App\Http\Controllers\DeviceController::class, 'show'])->name('dashboard.devices.show');
    Route::post('/devices/{id}/disconnect', [\App\Http\Controllers\DeviceController::class, 'disconnect'])->name('dashboard.devices.disconnect');
    Route::delete('/devices/{id}/delete', [\App\Http\Controllers\DeviceController::class, 'delete'])->name('dashboard.devices.delete');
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
