<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AISetting;

class AISettingPolicy
{
    /**
     * Determine if the user can view the AI setting.
     */
    public function view(User $user, AISetting $aiSetting): bool
    {
        return $user->id === $aiSetting->user_id && $user->hasActiveSubscription();
    }

    /**
     * Determine if the user can create AI settings.
     */
    public function create(User $user): bool
    {
        return $user->hasActiveSubscription();
    }

    /**
     * Determine if the user can update the AI setting.
     */
    public function update(User $user, AISetting $aiSetting): bool
    {
        return $user->id === $aiSetting->user_id && $user->hasActiveSubscription();
    }

    /**
     * Determine if the user can delete the AI setting.
     */
    public function delete(User $user, AISetting $aiSetting): bool
    {
        return $user->id === $aiSetting->user_id && $user->hasActiveSubscription();
    }
}
