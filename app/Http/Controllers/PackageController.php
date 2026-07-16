<?php

namespace App\Http\Controllers;

class PackageController extends Controller
{
    public function index($package)
    {
        $validPackages = ['starter', 'professional', 'business', 'enterprise', 'ai-subscription'];

        if (!in_array($package, $validPackages)) {
            abort(404);
        }

        return view('pricing.detail', compact('package'));
    }
}
