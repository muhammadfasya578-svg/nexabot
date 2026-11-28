<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTransaction extends Model
{
    protected $table = 'ai_transactions';

    protected $fillable = [
        'user_id',
        'ai_plan_id',
        'invoice_number',
        'reference',
        'amount',
        'payment_method',
        'payment_url',
        'status',
        'paid_at',
        'notes',
        'proof_of_payment',
        'reject_reason',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the user that made this transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the AI plan associated with this transaction.
     */
    public function aiPlan(): BelongsTo
    {
        return $this->belongsTo(AiPlan::class, 'ai_plan_id');
    }

    /**
     * Get formatted amount.
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    /**
     * Check if this is a paid transaction.
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
