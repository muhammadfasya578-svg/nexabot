<?php

namespace App\Policies;

use App\Models\User;
use App\Models\KnowledgeBase;

class KnowledgeBasePolicy
{
    /**
     * Determine if user can view knowledge base.
     */
    public function view(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $user->id === $knowledgeBase->user_id;
    }

    /**
     * Determine if user can create knowledge base.
     */
    public function create(User $user): bool
    {
        return $user->hasActiveSubscription() && 
               in_array($user->activeSubscription()->package->slug, ['pro', 'business']);
    }

    /**
     * Determine if user can update knowledge base.
     */
    public function update(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $user->id === $knowledgeBase->user_id;
    }

    /**
     * Determine if user can delete knowledge base.
     */
    public function delete(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $user->id === $knowledgeBase->user_id;
    }
}
