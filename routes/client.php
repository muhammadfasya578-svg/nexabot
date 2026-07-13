<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Client\ClientDashboardController;

/*
|--------------------------------------------------------------------------
| Client Portal Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'client.portal'])->group(function () {
    // Dashboard overview
    Route::get('/', [ClientDashboardController::class, 'index'])->name('client.dashboard');

    // Subscription
    Route::get('/subscription', [ClientDashboardController::class, 'subscription'])->name('client.subscription');
    Route::post('/subscription/toggle-auto-renew', [ClientDashboardController::class, 'toggleAutoRenew'])->name('client.subscription.toggle-auto-renew');

    // Billing
    Route::get('/billing', [ClientDashboardController::class, 'billing'])->name('client.billing');
    Route::get('/billing/invoice/{invoice}', [ClientDashboardController::class, 'downloadInvoice'])->name('client.billing.invoice');

    // Profile
    Route::get('/profile', [ClientDashboardController::class, 'profile'])->name('client.profile');
    Route::post('/profile', [ClientDashboardController::class, 'updateProfile'])->name('client.profile.update');

    // Notifications
    Route::get('/notifications', [ClientDashboardController::class, 'notifications'])->name('client.notifications');

    // Support
    Route::get('/support', [ClientDashboardController::class, 'support'])->name('client.support');

    // Settings
    Route::get('/settings', [ClientDashboardController::class, 'settings'])->name('client.settings');
    Route::post('/settings', [ClientDashboardController::class, 'updateSettings'])->name('client.settings.update');
});
