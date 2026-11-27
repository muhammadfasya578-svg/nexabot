<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @deprecated Replaced by App\Models\Package + App\Models\PackageEntitlement.
 *             Retained only for legacy foreign key compatibility on subscriptions.plan_id.
 */
class SubscriptionPlan extends Model
{
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'billing_cycle', // monthly / yearly
        'max_whatsapp_device',
        'max_user',
        'max_ai_request',
        'max_knowledge_base',
        'max_storage',
        'status',
    ];

    /**
     * Get the subscriptions associated with this plan.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }
}
