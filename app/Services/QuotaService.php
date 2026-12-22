<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;

final class QuotaService
{
    public static function planLimits(?array $workspace): array
    {
        $fallback = [
            'max_projects' => (int) config('limits.default_projects_free', 3),
            'max_scenes_per_project' => (int) config('limits.default_scenes_per_project', 20),
            'max_upload_mb' => 10,
            'credits_monthly' => (int) config('limits.default_credits_free', 10),
        ];
        if (!$workspace || empty($workspace['plan_id'])) {
            return $fallback;
        }
        $plan = DB::one('SELECT * FROM plans WHERE id = ?', [$workspace['plan_id']]);
        if (!$plan) {
            return $fallback;
        }
        return [
            'max_projects' => (int) $plan['max_projects'],
            'max_scenes_per_project' => (int) $plan['max_scenes_per_project'],
            'max_upload_mb' => (int) $plan['max_upload_mb'],
            'credits_monthly' => (int) $plan['render_credits_monthly'],
        ];
    }

    public static function activeProjectCount(int $workspaceId): int
    {
        $row = DB::one(
            'SELECT COUNT(*) c FROM video_projects WHERE workspace_id = ? AND deleted_at IS NULL AND status <> "archived"',
            [$workspaceId]
        );
        return (int) $row['c'];
    }

    public static function canCreateProject(array $workspace): bool
    {
        $limits = self::planLimits($workspace);
        return self::activeProjectCount($workspace['id']) < $limits['max_projects'];
    }

    public static function sceneCount(int $projectId): int
    {
        $row = DB::one('SELECT COUNT(*) c FROM scenes WHERE project_id = ? AND deleted_at IS NULL', [$projectId]);
        return (int) $row['c'];
    }

    public static function canAddScene(array $workspace, int $projectId): bool
    {
        $limits = self::planLimits($workspace);
        return self::sceneCount($projectId) < $limits['max_scenes_per_project'];
    }

    public static function canUpload(array $workspace, int $bytes): bool
    {
        $limits = self::planLimits($workspace);
        return $bytes > 0 && $bytes <= $limits['max_upload_mb'] * 1024 * 1024
            && $bytes <= (int) config('limits.clip_max_bytes');
    }
}
