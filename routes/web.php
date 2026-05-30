<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\Admin\BlogPostController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing_page.app');
});

// Route::get('/', function () {
//     return view('landing');
// });

Route::get('/demo', function () {
    return view('demo');
})->name('demo');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::resource('blog', BlogPostController::class)->except(['show']);
});

Route::get('/pricing/{package}', [PackageController::class, 'index'])->name('pricing.detail');
