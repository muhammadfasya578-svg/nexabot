<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Automation;

class AutomationPolicy
{
    /**
     * Determine if user can view automation.
     */
    public function view(User $user, Automation $automation): bool
    {
        return $user->id === $automation->user_id;
    }

    /**
     * Determine if user can create automation.
     */
    public function create(User $user): bool
    {
        return $user->hasActiveSubscription() && 
               $user->activeSubscription()->package->slug === 'business';
    }

    /**
     * Determine if user can update automation.
     */
    public function update(User $user, Automation $automation): bool
    {
        return $user->id === $automation->user_id;
    }

    /**
     * Determine if user can delete automation.
     */
    public function delete(User $user, Automation $automation): bool
    {
        return $user->id === $automation->user_id;
    }
}
