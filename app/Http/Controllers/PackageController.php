<?php

namespace App\Http\Controllers;

class PackageController extends Controller
{
    public function index($package)
    {
        $validPackages = ['basic', 'pro', 'pro-ai', 'business', 'business-ai', 'smart-admission'];

        if (!in_array($package, $validPackages)) {
            abort(404);
        }

        return view('pricing.detail', compact('package'));
    }
}
