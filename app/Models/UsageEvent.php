<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class UsageEvent extends Model
{
    protected static string $table = 'usage_events';

    public static function forWorkspace(int $workspaceId, int $limit = 50): array
    {
        return DB::all(
            'SELECT * FROM usage_events WHERE workspace_id = ? ORDER BY created_at DESC LIMIT ' . (int) $limit,
            [$workspaceId]
        );
    }

    public static function monthCredits(int $workspaceId, string $yearMonth): int
    {
        $row = DB::one(
            'SELECT COALESCE(SUM(credits_delta),0) AS total FROM usage_events WHERE workspace_id = ? AND DATE_FORMAT(created_at,"%Y-%m") = ?',
            [$workspaceId, $yearMonth]
        );
        return (int) $row['total'];
    }
}
