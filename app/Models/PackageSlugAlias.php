<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageSlugAlias extends Model
{
    protected $fillable = [
        'legacy_slug',
        'target_package_id',
        'target_slug',
        'notes',
    ];

    public function targetPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'target_package_id');
    }
}
