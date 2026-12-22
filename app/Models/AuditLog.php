<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class AuditLog extends Model
{
    protected static string $table = 'audit_logs';

    public static function recent(int $workspaceId, int $limit = 50): array
    {
        return DB::all(
            'SELECT a.*, u.full_name, u.email FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id
             WHERE a.workspace_id = ? OR a.workspace_id IS NULL
             ORDER BY a.created_at DESC LIMIT ' . (int) $limit,
            [$workspaceId]
        );
    }
}
