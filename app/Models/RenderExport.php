<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class RenderExport extends Model
{
    protected static string $table = 'render_exports';

    public static function forProject(int $projectId): array
    {
        return DB::all('SELECT * FROM render_exports WHERE project_id = ? ORDER BY created_at DESC', [$projectId]);
    }

    public static function findOwned(int $id, int $workspaceId): ?array
    {
        return DB::one('SELECT * FROM render_exports WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);
    }
}
