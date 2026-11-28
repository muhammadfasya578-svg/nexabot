<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminAuthController;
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

// Admin Authentication (separate guard & session)
Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

Route::middleware(['admin.auth', 'verified'])->group(function () {
    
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

    Route::post('/billing/{transaction}/reject', [BillingManagementController::class, 'rejectPayment'])
        ->name('billing.reject')
        ->middleware('can:billing.edit');

    Route::post('/billing/ai/{transaction}/confirm', [BillingManagementController::class, 'confirmAiPayment'])
        ->name('billing.ai.confirm')
        ->middleware('can:billing.edit');

    Route::post('/billing/ai/{transaction}/reject', [BillingManagementController::class, 'rejectAiPayment'])
        ->name('billing.ai.reject')
        ->middleware('can:billing.edit');

    Route::get('/billing/proof/{type}/{invoice}', [\App\Http\Controllers\CheckoutController::class, 'showProof'])
        ->whereIn('type', ['platform', 'ai'])
        ->name('billing.proof')
        ->middleware('can:billing.view');

    Route::get('/billing/export', [BillingManagementController::class, 'export'])
        ->name('billing.export')
        ->middleware('can:billing.view');

    // Founding Partner
    Route::group(['prefix' => 'founding-partners', 'as' => 'founding-partners.'], function () {
        Route::get('/', [FoundingPartnerController::class, 'index'])->name('index')->middleware('can:partner.view');
        Route::get('/export/{format}', [FoundingPartnerController::class, 'export'])->name('export')->middleware('can:partner.view');
        Route::get('/{requestModel}/details', [FoundingPartnerController::class, 'details'])->name('details')->middleware('can:partner.view');
        Route::post('/{requestModel}/status', [FoundingPartnerController::class, 'updateStatus'])->name('update-status')->middleware('can:partner.approve');
        Route::post('/{requestModel}/schedule', [FoundingPartnerController::class, 'scheduleMeeting'])->name('schedule-meeting')->middleware('can:partner.meeting');
        Route::delete('/{requestModel}', [FoundingPartnerController::class, 'destroy'])->name('destroy')->middleware('can:partner.delete');
        
        // Internal Notes
        Route::post('/{requestModel}/notes', [FoundingPartnerController::class, 'addNote'])->name('notes.store')->middleware('can:partner.review');
        Route::put('/notes/{note}', [FoundingPartnerController::class, 'updateNote'])->name('notes.update')->middleware('can:partner.review');
        Route::delete('/notes/{note}', [FoundingPartnerController::class, 'deleteNote'])->name('notes.destroy')->middleware('can:partner.review');
    });

    // CMS & Blog
    Route::group(['middleware' => ['can:blog.view']], function () {
        Route::get('/blog', [BlogPostController::class, 'index'])->name('blog.index');
        Route::get('/blog/create', [BlogPostController::class, 'create'])->name('blog.create')->middleware('can:blog.create');
        Route::post('/blog', [BlogPostController::class, 'store'])->name('blog.store')->middleware('can:blog.create');
        Route::get('/blog/{blog}/edit', [BlogPostController::class, 'edit'])->name('blog.edit')->middleware('can:blog.edit');
        Route::put('/blog/{blog}', [BlogPostController::class, 'update'])->name('blog.update')->middleware('can:blog.edit');
        Route::delete('/blog/{blog}', [BlogPostController::class, 'destroy'])->name('blog.destroy')->middleware('can:blog.delete');
    });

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
        Route::get('/', [TestimonialAdminController::class, 'index'])->name('index')->middleware('can:cms.view');
        Route::get('/export', [TestimonialAdminController::class, 'export'])->name('export')->middleware('can:cms.view');
        Route::get('/{testimonial}', [TestimonialAdminController::class, 'show'])->name('show')->middleware('can:cms.view');
        Route::post('/{testimonial}/approve', [TestimonialAdminController::class, 'approve'])->name('approve')->middleware('can:cms.manage');
        Route::post('/{testimonial}/reject', [TestimonialAdminController::class, 'reject'])->name('reject')->middleware('can:cms.manage');
        Route::post('/{testimonial}/notes', [TestimonialAdminController::class, 'addNote'])->name('notes.store')->middleware('can:cms.manage');
        Route::delete('/{testimonial}', [TestimonialAdminController::class, 'destroy'])->name('destroy')->middleware('can:cms.manage');
    });

});
