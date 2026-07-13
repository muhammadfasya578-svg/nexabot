<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Testimonial extends Model
{
    protected $fillable = [
        'name',
        'position',
        'company',
        'company_logo',
        'photo',
        'rating',
        'testimonial',
        'permission_show_logo',
        'permission_show_photo',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'rating' => 'integer',
        'permission_show_logo' => 'boolean',
        'permission_show_photo' => 'boolean',
    ];

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', 'waiting');
    }

    public function getStarHtmlAttribute(): string
    {
        $stars = '';
        for ($i = 1; $i <= 5; $i++) {
            $stars .= $i <= $this->rating ? '★' : '☆';
        }
        return $stars;
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo && $this->permission_show_photo) {
            return asset('storage/' . $this->photo);
        }
        return asset('landing_page/image/logo/logo.png');
    }

    public function getCompanyLogoUrlAttribute(): ?string
    {
        if ($this->company_logo && $this->permission_show_logo) {
            return asset('storage/' . $this->company_logo);
        }
        return null;
    }
}
