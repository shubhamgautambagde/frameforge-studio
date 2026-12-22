<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\Storyboard;
use Models\VideoProject;

final class ProjectService
{
    public const STATUSES = ['draft', 'storyboard', 'rendering', 'review', 'approved', 'archived', 'exported'];
    public const ASPECTS = ['16:9', '9:16', '1:1', '4:3'];

    public static function create(int $workspaceId, int $userId, array $data): int
    {
        $projectId = DB::transaction(function () use ($workspaceId, $userId, $data) {
            $pid = DB::insert(
                'INSERT INTO video_projects (workspace_id, owner_user_id, title, description, aspect_ratio, status, visibility, created_at, updated_at)
                 VALUES (?,?,?,?,?,"draft","team",NOW(),NOW())',
                [
                    $workspaceId, $userId,
                    $data['title'],
                    $data['description'] ?? '',
                    $data['aspect_ratio'] ?? '16:9',
                ]
            );
            DB::insert(
                'INSERT INTO storyboards (project_id, version, title, synopsis, narration_style, status, created_by, created_at, updated_at)
                 VALUES (?,1,?,"","neutral","active",?,NOW(),NOW())',
                [$pid, $data['title'] . ' Storyboard', $userId]
            );
            return $pid;
        });
        AuditLogger::log('project.create', 'video_projects', $projectId, ['title' => $data['title']]);
        self::refreshTotals($projectId);
        return $projectId;
    }

    public static function update(array $project, array $data): void
    {
        $allowed = ['title' => 'title', 'description' => 'description', 'aspect_ratio' => 'aspect_ratio'];
        $set = [];
        $params = [];
        foreach ($allowed as $field => $column) {
            if (array_key_exists($field, $data)) {
                $set[] = $column . ' = ?';
                $params[] = $data[$field];
            }
        }
        if (!$set) {
            return;
        }
        $params[] = $project['id'];
        DB::exec('UPDATE video_projects SET ' . implode(',', $set) . ', updated_at = NOW() WHERE id = ?', $params);
        AuditLogger::log('project.update', 'video_projects', $project['id']);
    }

    public static function archive(array $project): void
    {
        DB::exec('UPDATE video_projects SET status = "archived", updated_at = NOW() WHERE id = ?', [$project['id']]);
        AuditLogger::log('project.archive', 'video_projects', $project['id']);
    }

    public static function canDelete(array $project): bool
    {
        $row = DB::one(
            'SELECT COUNT(*) c FROM video_jobs WHERE project_id = ? AND status IN ("queued","running")',
            [$project['id']]
        );
        return (int) $row['c'] === 0;
    }

    public static function delete(int $projectId): void
    {
        DB::exec('UPDATE video_projects SET deleted_at = NOW(), status = "archived" WHERE id = ?', [$projectId]);
        DB::exec('UPDATE scenes SET deleted_at = NOW() WHERE project_id = ?', [$projectId]);
        AuditLogger::log('project.delete', 'video_projects', $projectId);
    }

    public static function transition(array $project, string $newStatus): bool
    {
        $allowed = [
            'draft' => ['storyboard'],
            'storyboard' => ['rendering', 'review'],
            'rendering' => ['review', 'failed'],
            'review' => ['approved', 'storyboard'],
            'approved' => ['exported', 'review'],
            'exported' => ['approved'],
            'archived' => [],
        ];
        if (!in_array($newStatus, self::STATUSES, true)) {
            return false;
        }
        $current = $project['status'];
        if ($current === 'archived') {
            return false;
        }
        if ($newStatus !== $current && !in_array($newStatus, $allowed[$current] ?? [], true)) {
            return false;
        }
        DB::exec('UPDATE video_projects SET status = ?, updated_at = NOW() WHERE id = ?', [$newStatus, $project['id']]);
        AuditLogger::log('project.status', 'video_projects', $project['id'], ['from' => $current, 'to' => $newStatus]);
        return true;
    }

    public static function refreshTotals(int $projectId): void
    {
        $row = DB::one(
            'SELECT COUNT(*) scenes, COALESCE(SUM(duration_sec),0) seconds FROM scenes WHERE project_id = ? AND deleted_at IS NULL',
            [$projectId]
        );
        DB::exec(
            'UPDATE video_projects SET total_scenes = ?, total_duration_sec = ?, updated_at = NOW() WHERE id = ?',
            [(int) $row['scenes'], (int) $row['seconds'], $projectId]
        );
    }

    public static function board(int $projectId): ?array
    {
        return Storyboard::activeForProject($projectId);
    }
}
