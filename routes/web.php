<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/pricing/{package}', function ($package) {
    $validPackages = ['basic', 'pro', 'business', 'smart-admission'];
    if (!in_array($package, $validPackages)) {
        abort(404);
    }
    return view('pricing.detail', compact('package'));
});
