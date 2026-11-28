<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceMember extends Model
{
    protected $table = 'workspace_members';

    protected $fillable = [
        'workspace_id',
        'email',
        'name',
        'role',    // Sub-peran: Admin CS, Sales, Manager, dll.
        'status', // pending, active
        'invite_token',
        'invite_expires_at',
        'invite_sent_at',
        'invite_delivery_status',
        'permissions',
        'joined_at',
        'last_login_at',
    ];

    protected $casts = [
        'permissions' => 'array',
        'invite_expires_at' => 'datetime',
        'invite_sent_at' => 'datetime',
        'joined_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    /**
     * Get the workspace.
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    /**
     * Check if a pending invite has expired.
     */
    public function isInviteExpired(): bool
    {
        return $this->status === 'pending'
            && $this->invite_expires_at !== null
            && $this->invite_expires_at->isPast();
    }

    /**
     * Check if member has a specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        // Default to no permissions if empty
        if (empty($this->permissions)) {
            return false;
        }

        return in_array($permission, $this->permissions);
    }
}
