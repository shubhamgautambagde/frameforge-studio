<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Workspace extends Model
{
    protected static string $table = 'workspaces';

    public static function findBySlug(string $slug): ?array
    {
        return DB::one('SELECT * FROM workspaces WHERE slug = ? AND status = "active"', [$slug]);
    }

    public static function memberRow(int $workspaceId, int $userId): ?array
    {
        return DB::one(
            'SELECT wm.*, r.name AS role_name, r.label AS role_label
             FROM workspace_members wm JOIN roles r ON r.id = wm.role_id
             WHERE wm.workspace_id = ? AND wm.user_id = ?',
            [$workspaceId, $userId]
        );
    }

    public static function creditsBalance(int $workspaceId): int
    {
        $row = DB::one('SELECT credits_balance FROM workspaces WHERE id = ?', [$workspaceId]);
        return (int) ($row['credits_balance'] ?? 0);
    }
}
