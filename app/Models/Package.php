<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'price',
        'original_price',
        'description',
        'ui_features',
        'status',
        'is_popular',
        'is_enterprise',
        'is_active',
        'sort_order',
        'duration_days',
        'billing_cycle',
    ];

    protected $casts = [
        'price' => 'integer',
        'original_price' => 'integer',
        'ui_features' => 'array',
        'is_popular' => 'boolean',
        'is_enterprise' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'duration_days' => 'integer',
    ];

    /**
     * Get the subscriptions for the package.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the entitlements for the package.
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(PackageEntitlement::class);
    }

    /**
     * Get legacy slug aliases pointing to this package.
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(PackageSlugAlias::class, 'target_package_id');
    }

    /**
     * Scope: only active purchasable/visible packages ordered by sort_order.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
