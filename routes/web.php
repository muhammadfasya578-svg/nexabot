<?php

use App\Http\Controllers\PackageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/demo', function () {
    return view('demo');
})->name('demo');

Route::get('/pricing/{package}', [PackageController::class, 'index'])->name('pricing.detail');
