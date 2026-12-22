<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Storyboard extends Model
{
    protected static string $table = 'storyboards';

    public static function activeForProject(int $projectId): ?array
    {
        return DB::one(
            'SELECT * FROM storyboards WHERE project_id = ? AND status = "active" ORDER BY version DESC LIMIT 1',
            [$projectId]
        );
    }
}
