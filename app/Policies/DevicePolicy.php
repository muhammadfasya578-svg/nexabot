<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WhatsappDevice;

class DevicePolicy
{
    /**
     * Determine if user can view device.
     */
    public function view(User $user, WhatsappDevice $device): bool
    {
        return $user->id === $device->user_id;
    }

    /**
     * Determine if user can create device.
     */
    public function create(User $user): bool
    {
        return $user->hasActiveSubscription() && 
               !$user->hasReachedWhatsappDeviceLimit();
    }

    /**
     * Determine if user can update device.
     */
    public function update(User $user, WhatsappDevice $device): bool
    {
        return $user->id === $device->user_id;
    }

    /**
     * Determine if user can delete device.
     */
    public function delete(User $user, WhatsappDevice $device): bool
    {
        return $user->id === $device->user_id;
    }
}
