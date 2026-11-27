<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AITemplate extends Model
{
    protected $table = 'ai_templates';

    protected $fillable = [
        'name',
        'description',
        'category',
        'package_type',
        'system_prompt',
        'icon',
        'color_class',
        'is_default',
        'is_active',
        'is_community',
        'author',
        'sort_order',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'is_community' => 'boolean',
    ];

    /**
     * @deprecated Use EntitlementService / resolveTierLevel() instead.
     *             Retained for backward compatibility.
     */
    public const PACKAGE_LEVELS = [
        'all'      => 0,
        'basic'    => 1,
        'pro'      => 2,
        'pro-ai'   => 2,
        'business' => 3,
        'business-ai' => 3,
        'smart-admission' => 4,
    ];

    /**
     * Resolve template tier level for a package slug using PackageSlugAlias + entitlements.
     */
    public static function resolveTierLevel(string $packageSlug): int
    {
        if ($packageSlug === 'smart-admission') {
            return 4;
        }

        $package = app(\App\Services\EntitlementService::class)->resolvePackageBySlug($packageSlug);
        if (!$package) {
            return self::PACKAGE_LEVELS[$packageSlug] ?? 1;
        }

        return match ($package->slug) {
            'enterprise', 'business', 'business-ai' => 3,
            'pro', 'pro-ai' => 2,
            default => 1,
        };
    }

    /**
     * Get templates available for a given package slug.
     * A user on 'pro' sees basic + pro templates.
     * A user on 'business' sees all templates.
     */
    public function scopeForPackage(Builder $query, string $packageSlug): Builder
    {
        $level = self::resolveTierLevel($packageSlug);

        // Get package types accessible at or below the user's level
        $accessible = collect(self::PACKAGE_LEVELS)
            ->filter(fn($l) => $l <= $level || $l === 0)
            ->keys()
            ->toArray();

        return $query->whereIn('package_type', $accessible)
                     ->where('is_active', true)
                     ->orderBy('sort_order')
                     ->orderBy('name');
    }

    /**
     * Scope for the System Prompt tab – all templates visible,
     * but front-end gates "Use" button by package.
     */
    public function scopeAllActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
                     ->orderBy('sort_order')
                     ->orderBy('name');
    }

    /**
     * Get category label for display.
     */
    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'customer_service' => 'Customer Service',
            'sales'            => 'Sales',
            'education'        => 'Education',
            'healthcare'       => 'Healthcare',
            'marketing'        => 'Marketing',
            'support'          => 'Support',
            'business'         => 'Business',
            'hr'               => 'HR',
            'legal'            => 'Legal',
            'finance'          => 'Finance',
            'custom'           => 'Custom',
            default            => ucfirst($this->category),
        };
    }

    /**
     * Usage log relationship.
     */
    public function usages()
    {
        return $this->hasMany(UserTemplateUsage::class, 'template_id');
    }
}
