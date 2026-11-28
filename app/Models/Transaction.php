<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'package_id',
        'invoice_number',
        'reference',
        'amount',
        'payment_method',
        'payment_url',
        'status',
        'paid_at',
        'proof_of_payment',
        'reject_reason',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the user that made the transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the package associated with the transaction.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
