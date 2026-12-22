<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class VideoJob extends Model
{
    protected static string $table = 'video_jobs';

    public static function forWorkspace(int $workspaceId, array $filters = [], int $offset = 0, int $limit = 20): array
    {
        $sql = 'SELECT j.*, s.title AS scene_title, u.full_name AS requester_name
                FROM video_jobs j
                LEFT JOIN scenes s ON s.id = j.scene_id
                LEFT JOIN users u ON u.id = j.requested_by
                WHERE j.workspace_id = ?';
        $params = [$workspaceId];
        if (!empty($filters['status'])) {
            $sql .= ' AND j.status = ?';
            $params[] = $filters['status'];
        }
        $sql .= ' ORDER BY j.created_at DESC LIMIT 20 OFFSET ' . (int) $offset;
        return DB::all($sql, $params);
    }

    public static function findOwned(int $id, int $workspaceId): ?array
    {
        return DB::one('SELECT * FROM video_jobs WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);
    }

    public static function activeForScene(int $sceneId, array $statuses = ['queued', 'running']): ?array
    {
        $in = implode(',', array_fill(0, count($statuses), '?'));
        return DB::one(
            'SELECT * FROM video_jobs WHERE scene_id = ? AND status IN (' . $in . ') LIMIT 1',
            array_merge([$sceneId], $statuses)
        );
    }
}
