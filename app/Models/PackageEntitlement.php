<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageEntitlement extends Model
{
    protected $fillable = [
        'package_id',
        'key',
        'value',
        'value_type',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function typedValue(): bool|int
    {
        if ($this->value_type === 'boolean') {
            return filter_var($this->value, FILTER_VALIDATE_BOOLEAN);
        }

        return (int) $this->value;
    }
}
