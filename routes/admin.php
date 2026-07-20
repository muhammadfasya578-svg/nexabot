<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\BillingManagementController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\PermissionManagementController;
use App\Http\Controllers\Admin\ClientManagementController;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\FoundingPartnerController;
use App\Http\Controllers\Admin\TestimonialAdminController;
use App\Http\Controllers\Admin\AiPackageController;

/*
|--------------------------------------------------------------------------
| Super Admin Routes (admin.nexabot.click)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    
    // Dashboard Overview
    Route::get('/', [AdminDashboardController::class, 'index'])
        ->name('index')
        ->middleware('can:dashboard.view');

    // Client Management
    Route::get('/clients', [ClientManagementController::class, 'index'])->name('clients')->middleware('can:client.view');
    Route::prefix('clients')->name('clients.')->group(function () {
        Route::get('/create', [ClientManagementController::class, 'create'])->name('create')->middleware('can:client.create');
        Route::post('/', [ClientManagementController::class, 'store'])->name('store')->middleware('can:client.create');
        Route::get('/{client}', [ClientManagementController::class, 'show'])->name('show')->middleware('can:client.view');
        Route::get('/{client}/edit', [ClientManagementController::class, 'edit'])->name('edit')->middleware('can:client.edit');
        Route::put('/{client}', [ClientManagementController::class, 'update'])->name('update')->middleware('can:client.edit');
        Route::delete('/{client}', [ClientManagementController::class, 'destroy'])->name('destroy')->middleware('can:client.delete');
        Route::post('/{client}/suspend', [ClientManagementController::class, 'suspend'])->name('suspend')->middleware('can:client.suspend');
        Route::post('/{client}/activate', [ClientManagementController::class, 'activate'])->name('activate')->middleware('can:client.activate');
    });
    Route::get('/clients-export', [ClientManagementController::class, 'export'])->name('clients.export')->middleware('can:client.view');
    Route::post('/clients-import', [ClientManagementController::class, 'import'])->name('clients.import')->middleware('can:client.create');

    // Subscription & Billing
    Route::get('/billing', [BillingManagementController::class, 'index'])
        ->name('billing.index')
        ->middleware('can:billing.view');
        
    Route::post('/billing/{transaction}/confirm', [BillingManagementController::class, 'confirmPayment'])
        ->name('billing.confirm')
        ->middleware('can:billing.edit');

    Route::post('/billing/ai/{transaction}/confirm', [BillingManagementController::class, 'confirmAiPayment'])
        ->name('billing.ai.confirm')
        ->middleware('can:billing.edit');

    // Subscription Plans CRUD
    Route::get('/plans', [SubscriptionPlanController::class, 'index'])->name('plans.index')->middleware('can:subscription.view');
    Route::get('/plans/create', [SubscriptionPlanController::class, 'create'])->name('plans.create')->middleware('can:subscription.create');
    Route::post('/plans', [SubscriptionPlanController::class, 'store'])->name('plans.store')->middleware('can:subscription.create');
    Route::get('/plans/{plan}/edit', [SubscriptionPlanController::class, 'edit'])->name('plans.edit')->middleware('can:subscription.edit');
    Route::put('/plans/{plan}', [SubscriptionPlanController::class, 'update'])->name('plans.update')->middleware('can:subscription.edit');
    Route::delete('/plans/{plan}', [SubscriptionPlanController::class, 'destroy'])->name('plans.destroy')->middleware('can:subscription.delete');

    // Subscriptions CRUD & Operations
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index')->middleware('can:subscription.view');
    Route::get('/subscriptions/create', [SubscriptionController::class, 'create'])->name('subscriptions.create')->middleware('can:subscription.create');
    Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store')->middleware('can:subscription.create');
    Route::get('/subscriptions/{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show')->middleware('can:subscription.view');
    Route::get('/subscriptions/{subscription}/edit', [SubscriptionController::class, 'edit'])->name('subscriptions.edit')->middleware('can:subscription.edit');
    Route::put('/subscriptions/{subscription}', [SubscriptionController::class, 'update'])->name('subscriptions.update')->middleware('can:subscription.edit');
    Route::delete('/subscriptions/{subscription}', [SubscriptionController::class, 'destroy'])->name('subscriptions.destroy')->middleware('can:subscription.delete');
    Route::post('/subscriptions/{subscription}/suspend', [SubscriptionController::class, 'suspend'])->name('subscriptions.suspend')->middleware('can:subscription.edit');
    Route::post('/subscriptions/{subscription}/activate', [SubscriptionController::class, 'activate'])->name('subscriptions.activate')->middleware('can:subscription.edit');
    Route::get('/subscriptions-export', [SubscriptionController::class, 'export'])->name('subscriptions.export')->middleware('can:subscription.view');

    // Invoices CRUD & Operations
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index')->middleware('can:invoice.view');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create')->middleware('can:invoice.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('can:invoice.create');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show')->middleware('can:invoice.view');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit')->middleware('can:invoice.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update')->middleware('can:invoice.edit');
    Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy')->middleware('can:invoice.delete');
    Route::post('/invoices/{invoice}/pay', [InvoiceController::class, 'pay'])->name('invoices.pay')->middleware('can:invoice.edit');
    Route::get('/invoices-export', [InvoiceController::class, 'export'])->name('invoices.export')->middleware('can:invoice.view');

    // Payments CRUD & Operations
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index')->middleware('can:payment.view');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store')->middleware('can:payment.create');
    Route::get('/payments-export', [PaymentController::class, 'export'])->name('payments.export')->middleware('can:payment.view');

    // AI Infrastructure
    Route::get('/ai-infra', function () {
        return view('admin.placeholder', ['page' => 'AI Infrastructure']);
    })->name('ai-infra')->middleware('can:ai.view');

    // Founding Partner
    Route::group(['prefix' => 'founding-partners', 'as' => 'founding-partners.', 'middleware' => ['can:partner.view']], function () {
        Route::get('/', [FoundingPartnerController::class, 'index'])->name('index');
        Route::get('/export/{format}', [FoundingPartnerController::class, 'export'])->name('export');
        Route::get('/{requestModel}/details', [FoundingPartnerController::class, 'details'])->name('details');
        Route::post('/{requestModel}/status', [FoundingPartnerController::class, 'updateStatus'])->name('update-status');
        Route::post('/{requestModel}/schedule', [FoundingPartnerController::class, 'scheduleMeeting'])->name('schedule-meeting');
        Route::delete('/{requestModel}', [FoundingPartnerController::class, 'destroy'])->name('destroy');
        
        // Internal Notes
        Route::post('/{requestModel}/notes', [FoundingPartnerController::class, 'addNote'])->name('notes.store');
        Route::put('/notes/{note}', [FoundingPartnerController::class, 'updateNote'])->name('notes.update');
        Route::delete('/notes/{note}', [FoundingPartnerController::class, 'deleteNote'])->name('notes.destroy');
    });

    // Support Center
    Route::get('/support', function () {
        return view('admin.placeholder', ['page' => 'Support Center']);
    })->name('support')->middleware('can:ticket.view');

    // Analytics
    Route::get('/analytics', function () {
        return view('admin.placeholder', ['page' => 'Analytics']);
    })->name('analytics')->middleware('can:analytics.view');

    // CMS & Blog
    Route::group(['middleware' => ['can:blog.view']], function () {
        Route::get('/blog', [BlogPostController::class, 'index'])->name('blog.index');
        Route::get('/blog/create', [BlogPostController::class, 'create'])->name('blog.create')->middleware('can:blog.create');
        Route::post('/blog', [BlogPostController::class, 'store'])->name('blog.store')->middleware('can:blog.create');
        Route::get('/blog/{blog}/edit', [BlogPostController::class, 'edit'])->name('blog.edit')->middleware('can:blog.edit');
        Route::put('/blog/{blog}', [BlogPostController::class, 'update'])->name('blog.update')->middleware('can:blog.edit');
        Route::delete('/blog/{blog}', [BlogPostController::class, 'destroy'])->name('blog.destroy')->middleware('can:blog.delete');
    });

    Route::middleware('can:cms.view')->group(function () {
        Route::get('/cms', function () {
            return view('admin.placeholder', ['page' => 'Landing Page CMS']);
        })->name('cms');
    });

    // Announcement
    Route::get('/announcements', function () {
        return view('admin.placeholder', ['page' => 'Announcements']);
    })->name('announcements')->middleware('can:announcement.view');

    // User Management & Security
    Route::get('/users', function () {
        return view('admin.placeholder', ['page' => 'User Management']);
    })->name('users')->middleware('can:user.view');

    Route::get('/activities', function () {
        return view('admin.placeholder', ['page' => 'Activity Log']);
    })->name('activities')->middleware('can:activity.view');

    // Settings
    Route::get('/settings', function () {
        return view('admin.placeholder', ['page' => 'Settings']);
    })->name('settings')->middleware('can:settings.view');

    // Role Management UI
    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleManagementController::class, 'index'])->name('index')->middleware('can:role.view');
        Route::post('/', [RoleManagementController::class, 'store'])->name('store')->middleware('can:role.create');
        Route::put('/{role}', [RoleManagementController::class, 'update'])->name('update')->middleware('can:role.edit');
        Route::delete('/{role}', [RoleManagementController::class, 'destroy'])->name('destroy')->middleware('can:role.delete');
    });

    // Permission Management UI
    Route::prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', [PermissionManagementController::class, 'index'])->name('index')->middleware('can:permission.view');
        Route::post('/', [PermissionManagementController::class, 'store'])->name('store')->middleware('can:permission.manage');
        Route::delete('/{permission}', [PermissionManagementController::class, 'destroy'])->name('destroy')->middleware('can:permission.manage');
    });
    // Testimonials Management
    Route::group(['prefix' => 'testimonials', 'as' => 'testimonials.'], function () {
        Route::get('/', [TestimonialAdminController::class, 'index'])->name('index');
        Route::get('/export', [TestimonialAdminController::class, 'export'])->name('export');
        Route::get('/{testimonial}', [TestimonialAdminController::class, 'show'])->name('show');
        Route::post('/{testimonial}/approve', [TestimonialAdminController::class, 'approve'])->name('approve');
        Route::post('/{testimonial}/reject', [TestimonialAdminController::class, 'reject'])->name('reject');
        Route::post('/{testimonial}/notes', [TestimonialAdminController::class, 'addNote'])->name('notes.store');
        Route::delete('/{testimonial}', [TestimonialAdminController::class, 'destroy'])->name('destroy');
    });

    // AI Packages Management
    Route::prefix('ai-packages')->name('ai-packages.')->group(function () {
        Route::get('/', [AiPackageController::class, 'index'])->name('index');
        Route::get('/create', [AiPackageController::class, 'create'])->name('create');
        Route::post('/', [AiPackageController::class, 'store'])->name('store');
        Route::get('/analytics', [AiPackageController::class, 'analytics'])->name('analytics');
        Route::get('/{aiPackage}/edit', [AiPackageController::class, 'edit'])->name('edit');
        Route::put('/{aiPackage}', [AiPackageController::class, 'update'])->name('update');
        Route::delete('/{aiPackage}', [AiPackageController::class, 'destroy'])->name('destroy');
        Route::post('/{aiPackage}/toggle-coming-soon', [AiPackageController::class, 'toggleComingSoon'])->name('toggle-coming-soon');
    });
});
