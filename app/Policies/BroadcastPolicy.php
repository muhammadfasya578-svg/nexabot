<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Broadcast;

class BroadcastPolicy
{
    /**
     * Determine if user can view broadcast.
     */
    public function view(User $user, Broadcast $broadcast): bool
    {
        return $user->id === $broadcast->user_id;
    }

    /**
     * Determine if user can create broadcast.
     */
    public function create(User $user): bool
    {
        return $user->hasActiveSubscription() && 
               $user->activeSubscription()->package->slug !== 'basic';
    }

    /**
     * Determine if user can update broadcast.
     */
    public function update(User $user, Broadcast $broadcast): bool
    {
        return $user->id === $broadcast->user_id && $broadcast->status === 'draft';
    }

    /**
     * Determine if user can delete broadcast.
     */
    public function delete(User $user, Broadcast $broadcast): bool
    {
        return $user->id === $broadcast->user_id && $broadcast->status !== 'sent';
    }
}
