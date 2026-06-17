<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactTag extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'color',
        'description',
    ];

    /**
     * Get the user that owns the tag.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the contacts with this tag.
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(ContactTag::class);
    }

    /**
     * Predefined tags with colors
     */
    public static function getPredefinedTags(): array
    {
        return [
            ['name' => 'Pelanggan', 'color' => '#10b981'],
            ['name' => 'Lead', 'color' => '#f59e0b'],
            ['name' => 'Prioritas Tinggi', 'color' => '#ef4444'],
            ['name' => 'VIP', 'color' => '#8b5cf6'],
            ['name' => 'Sekolah', 'color' => '#3b82f6'],
            ['name' => 'Bisnis', 'color' => '#6366f1'],
        ];
    }
}
