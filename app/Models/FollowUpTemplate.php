<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpTemplate extends Model
{
    protected $fillable = [
        'name',
        'description',
        'prompt',
        'category',
        'badge',
        'color',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];
}
