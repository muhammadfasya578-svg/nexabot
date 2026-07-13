<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class UserAIConnection extends Model
{
    protected $table = 'user_ai_connections';

    protected $fillable = [
        'user_id',
        'provider',
        'api_key',
        'api_key_encrypted',
        'selected_model',
        'status',
        'custom_url',
        'base_url',
    ];

    /**
     * Get the decrypted API key.
     */
    public function getApiKeyAttribute(): ?string
    {
        if (empty($this->api_key_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->api_key_encrypted);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get the model name (maps to selected_model).
     */
    public function getModelNameAttribute(): ?string
    {
        return $this->selected_model;
    }

    /**
     * Set the API key (encrypts automatically).
     */
    public function setApiKeyAttribute(?string $value): void
    {
        $this->api_key_encrypted = Crypt::encryptString($value ?? '');
    }

    /**
     * Get the user that owns the connection.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the settings using this connection.
     */
    public function aiSettings(): HasMany
    {
        return $this->hasMany(AISetting::class, 'active_connection_id');
    }
}
