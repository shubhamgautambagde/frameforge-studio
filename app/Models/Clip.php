<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Clip extends Model
{
    protected static string $table = 'clips';

    public static function forWorkspace(int $workspaceId, array $filters = [], int $offset = 0, int $limit = 24): array
    {
        $sql = 'SELECT c.*, u.full_name AS creator_name, ru.full_name AS reviewer_name,
                       p.title AS project_title
                FROM clips c
                LEFT JOIN users u ON u.id = c.created_by
                LEFT JOIN users ru ON ru.id = c.reviewed_by
                LEFT JOIN video_projects p ON p.id = c.project_id
                WHERE c.workspace_id = ? AND c.deleted_at IS NULL';
        $params = [$workspaceId];
        foreach (['status', 'review_status', 'source_kind'] as $f) {
            if (!empty($filters[$f])) {
                $sql .= ' AND c.' . $f . ' = ?';
                $params[] = $filters[$f];
            }
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND c.title LIKE ?';
            $params[] = '%' . $filters['q'] . '%';
        }
        $sql .= ' ORDER BY c.created_at DESC LIMIT 24 OFFSET ' . (int) $offset;
        return DB::all($sql, $params);
    }

    public static function findOwned(int $id, int $workspaceId): ?array
    {
        return DB::one('SELECT * FROM clips WHERE id = ? AND workspace_id = ? AND deleted_at IS NULL', [$id, $workspaceId]);
    }
}
