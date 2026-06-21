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
        $subscription = $user->activeSubscription();
        
        if (!$subscription) {
            return false;
        }

        return in_array($subscription->package->slug, ['basic', 'pro', 'pro-ai', 'business', 'business-ai', 'smart-admission']);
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
        return $user->id === $broadcast->user_id;
    }

    /**
     * Determine if user can cancel broadcast.
     */
    public function cancel(User $user, Broadcast $broadcast): bool
    {
        return $user->id === $broadcast->user_id && 
               in_array($broadcast->status, ['scheduled', 'queued']);
    }

    /**
     * Determine if user can duplicate broadcast.
     */
    public function duplicate(User $user, Broadcast $broadcast): bool
    {
        return $user->id === $broadcast->user_id;
    }

    /**
     * Determine if user can resend failed messages.
     */
    public function resendFailed(User $user, Broadcast $broadcast): bool
    {
        return $user->id === $broadcast->user_id && 
               in_array($broadcast->status, ['sent', 'queued']);
    }

    /**
     * Determine if user can export broadcast results.
     */
    public function export(User $user, Broadcast $broadcast): bool
    {
        return $user->id === $broadcast->user_id;
    }
}
