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
     * Package hierarchy for access control.
     * A higher tier can access all lower-tier templates.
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
     * Get templates available for a given package slug.
     * A user on 'pro' sees basic + pro templates.
     * A user on 'business' sees all templates.
     */
    public function scopeForPackage(Builder $query, string $packageSlug): Builder
    {
        $level = self::PACKAGE_LEVELS[$packageSlug] ?? 1;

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
