<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'google_id', 'avatar', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the latest subscription associated with the user.
     */
    public function subscription()
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    /**
     * Get the subscriptions associated with the user.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the transactions associated with the user.
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the user's active subscription model.
     */
    public function activeSubscription()
    {
        return $this->subscription()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('expired_at')
                      ->orWhere('expired_at', '>', now());
            })
            ->first();
    }

    /**
     * Check if the user has an active subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscription()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('expired_at')
                      ->orWhere('expired_at', '>', now());
            })
            ->exists();
    }

    /**
     * Get the WhatsApp devices associated with the user.
     */
    public function devices()
    {
        return $this->hasMany(WhatsappDevice::class);
    }

    /**
     * Get the device limit based on active subscription package.
     */
    public function whatsappDeviceLimit(): int
    {
        $activeSub = $this->activeSubscription();
        if (!$activeSub) {
            return 0;
        }

        $packageSlug = $activeSub->package->slug;

        return match ($packageSlug) {
            'basic' => 1,
            'pro' => 3,
            'smart-admission' => 5,
            'business' => 10,
            default => 1,
        };
    }

    /**
     * Check if the user has reached their WhatsApp device limit.
     */
    public function hasReachedWhatsappDeviceLimit(): bool
    {
        $limit = $this->whatsappDeviceLimit();
        $currentCount = $this->devices()->count();

        return $currentCount >= $limit;
    }
}
