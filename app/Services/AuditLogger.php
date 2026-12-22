<?php
declare(strict_types=1);

namespace Services;

use Core\Auth;
use Core\Database as DB;

final class AuditLogger
{
    public static function log(
        string $action,
        string $entityType = '',
        ?int $entityId = null,
        array $detail = [],
        ?int $workspaceId = null
    ): void {
        DB::insert(
            'INSERT INTO audit_logs (workspace_id, actor_user_id, action, entity_type, entity_id, detail_json, ip_hash, created_at)
             VALUES (?,?,?,?,?,?,?,NOW())',
            [
                $workspaceId ?? Auth::workspaceId(),
                Auth::id(),
                $action,
                $entityType,
                $entityId,
                json_encode($detail, JSON_UNESCAPED_UNICODE),
                client_ip_hash(),
            ]
        );
    }
}
