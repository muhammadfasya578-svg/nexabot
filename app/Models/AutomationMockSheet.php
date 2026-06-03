<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationMockSheet extends Model
{
    // Define the custom table name
    protected $table = 'automation_mock_sheets';

    protected $fillable = [
        'user_id',
        'name',
        'data',
    ];

    protected $casts = [
        'data' => 'json',
    ];

    /**
     * Get the user that owns the mock sheet.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
