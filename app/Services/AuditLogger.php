<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Log an audit trail entry.
     *
     * @param string $activity Description of action (e.g. "Mengubah AI Settings")
     * @param string $category Category (e.g. auth, inbox, crm, broadcast, follow_up, ai, team, billing)
     * @param string|array|null $detail JSON/Text details of changes or context
     * @param int|null $userId User performing the action (defaults to current Auth user)
     * @param int|null $workspaceId Active workspace ID (defaults to session workspace)
     * @return AuditLog|null
     */
    public static function log(
        string $activity,
        string $category,
        $detail = null,
        ?int $userId = null,
        ?int $workspaceId = null
    ): ?AuditLog {
        // Resolve user
        $userId = $userId ?? session('original_user_id') ?? Auth::id();
        if (!$userId) {
            return null; // Skip if no user context
        }

        // Resolve workspace
        if (!$workspaceId) {
            $workspaceId = session('active_workspace_id');
            if (!$workspaceId) {
                $user = Auth::user();
                if ($user) {
                    $workspaceId = Workspace::where('owner_id', $user->id)->value('id')
                        ?? WorkspaceMember::where('email', $user->email)->where('status', 'active')->value('workspace_id');
                }
            }
        }

        if (!$workspaceId) {
            return null; // Skip if no workspace context
        }

        // Format details
        if (is_array($detail) || is_object($detail)) {
            $detail = json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        return AuditLog::create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'category' => $category,
            'activity' => $activity,
            'detail' => $detail,
            'ip_address' => request()->ip(),
            'device' => request()->userAgent() ? substr(request()->userAgent(), 0, 255) : null,
        ]);
    }
}
