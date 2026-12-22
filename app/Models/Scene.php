<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Scene extends Model
{
    protected static string $table = 'scenes';

    public static function forStoryboard(int $storyboardId): array
    {
        return DB::all(
            'SELECT * FROM scenes WHERE storyboard_id = ? ORDER BY scene_no ASC, id ASC',
            [$storyboardId]
        );
    }

    public static function forProject(int $projectId): array
    {
        return DB::all(
            'SELECT * FROM scenes WHERE project_id = ? ORDER BY scene_no ASC, id ASC',
            [$projectId]
        );
    }

    public static function findOwned(int $id, int $workspaceId): ?array
    {
        return DB::one(
            'SELECT s.* FROM scenes s JOIN video_projects p ON p.id = s.project_id
             WHERE s.id = ? AND p.workspace_id = ? AND s.deleted_at IS NULL',
            [$id, $workspaceId]
        );
    }
}
