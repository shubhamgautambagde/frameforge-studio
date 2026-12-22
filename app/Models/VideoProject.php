<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class VideoProject extends Model
{
    protected static string $table = 'video_projects';

    public static function forWorkspace(int $workspaceId, array $filters = [], int $offset = 0, int $limit = 20): array
    {
        $sql = 'SELECT p.*, u.full_name AS owner_name,
                       (SELECT COUNT(*) FROM scenes s WHERE s.project_id = p.id) AS scene_count,
                       (SELECT COALESCE(SUM(s.duration_sec),0) FROM scenes s WHERE s.project_id = p.id) AS duration_sec
                FROM video_projects p
                LEFT JOIN users u ON u.id = p.owner_user_id
                WHERE p.workspace_id = ? AND p.deleted_at IS NULL';
        $params = [$workspaceId];
        if (!empty($filters['status'])) {
            $sql .= ' AND p.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (p.title LIKE ? OR p.description LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY p.updated_at DESC LIMIT 20 OFFSET ' . (int) $offset;
        return DB::all($sql, $params);
    }

    public static function findOwned(int $id, int $workspaceId): ?array
    {
        return DB::one(
            'SELECT * FROM video_projects WHERE id = ? AND workspace_id = ? AND deleted_at IS NULL',
            [$id, $workspaceId]
        );
    }
}
