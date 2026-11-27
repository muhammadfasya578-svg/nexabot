<?php

namespace App\Http\Controllers;

use App\Models\AiPlan;
use App\Models\Package;
use App\Models\PackageSlugAlias;
use App\Services\EntitlementService;
use Illuminate\Support\Facades\Schema;

class PackageController extends Controller
{
    public function index(string $packageSlug)
    {
        $entitlements = app(EntitlementService::class);
        $salesWaUrl = $entitlements->salesWaUrl("Halo NexaBot AI, saya tertarik konsultasi paket {$packageSlug}");

        if ($packageSlug === 'ai-subscription') {
            $aiPlans = AiPlan::available()->get();
            return view('pricing.detail', [
                'packageKey' => 'ai-subscription',
                'package' => null,
                'formattedFeatures' => ['included' => [], 'excluded' => []],
                'aiPlans' => $aiPlans,
                'salesWaUrl' => $salesWaUrl,
            ]);
        }

        $pkg = Package::with('entitlements')->where('slug', $packageSlug)->first();

        if (!$pkg && Schema::hasTable('package_slug_aliases')) {
            $alias = PackageSlugAlias::where('legacy_slug', $packageSlug)->with('targetPackage')->first();
            if ($alias?->targetPackage && $alias->targetPackage->is_active) {
                return redirect()->route('pricing.detail', ['package' => $alias->targetPackage->slug], 301);
            }
        }

        if (!$pkg || !$pkg->is_active) {
            abort(404);
        }

        $formattedFeatures = $entitlements->formatUiFeatures($pkg);
        $salesWaUrl = $entitlements->salesWaUrl("Halo NexaBot AI, saya tertarik dengan paket {$pkg->name}");

        return view('pricing.detail', [
            'packageKey' => $pkg->slug,
            'package' => $pkg,
            'formattedFeatures' => $formattedFeatures,
            'aiPlans' => collect(),
            'salesWaUrl' => $salesWaUrl,
        ]);
    }
}
