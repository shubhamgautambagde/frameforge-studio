<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\Scene;
use Models\Storyboard;

final class StoryboardService
{
    public static function ensureBoard(int $projectId): array
    {
        $board = Storyboard::activeForProject($projectId);
        if ($board) {
            return $board;
        }
        $id = DB::insert(
            'INSERT INTO storyboards (project_id, version, title, synopsis, narration_style, status, created_by, created_at, updated_at)
             VALUES (?,1,?,"","neutral","active",NULL,NOW(),NOW())',
            [$projectId, 'Storyboard']
        );
        return Storyboard::find($id);
    }

    public static function addScene(int $projectId, array $data): int
    {
        $board = self::ensureBoard($projectId);
        $nextNo = (int) (DB::one('SELECT COALESCE(MAX(scene_no),0)+1 n FROM scenes WHERE storyboard_id = ?', [$board['id']])['n'] ?? 1);
        $sceneId = DB::insert(
            'INSERT INTO scenes (project_id, storyboard_id, scene_no, title, prompt_text, visual_style, voiceover_text, caption_text, duration_sec, status, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,"pending",NOW(),NOW())',
            [
                $projectId, $board['id'], $nextNo,
                $data['title'],
                $data['prompt_text'] ?? '',
                $data['visual_style'] ?? '',
                $data['voiceover_text'] ?? '',
                $data['caption_text'] ?? '',
                (int) $data['duration_sec'],
            ]
        );
        DB::exec('UPDATE video_projects SET status = CASE WHEN status = "draft" THEN "storyboard" ELSE status END, updated_at = NOW() WHERE id = ?', [$projectId]);
        ProjectService::refreshTotals($projectId);
        AuditLogger::log('scene.create', 'scenes', $sceneId, ['project_id' => $projectId]);
        return $sceneId;
    }

    public static function updateScene(array $scene, array $data): void
    {
        $allowed = ['title', 'prompt_text', 'visual_style', 'voiceover_text', 'caption_text', 'duration_sec'];
        $set = [];
        $params = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $set[] = $field . ' = ?';
                $params[] = $field === 'duration_sec' ? (int) $data[$field] : trim((string) $data[$field]);
            }
        }
        if (!$set) {
            return;
        }
        $params[] = $scene['id'];
        DB::exec('UPDATE scenes SET ' . implode(',', $set) . ', updated_at = NOW() WHERE id = ?', $params);
        ProjectService::refreshTotals((int) $scene['project_id']);
        AuditLogger::log('scene.update', 'scenes', $scene['id']);
    }

    public static function reorder(int $projectId, array $orderedIds): bool
    {
        $existing = array_map('intval', array_column(Scene::forProject($projectId), 'id'));
        sort($orderedIds);
        sort($existing);
        if ($orderedIds !== $existing) {
            return false;
        }
        DB::transaction(function () use ($projectId, $orderedIds) {
            foreach (array_values($orderedIds) as $index => $sceneId) {
                DB::exec('UPDATE scenes SET scene_no = ?, updated_at = NOW() WHERE id = ? AND project_id = ?',
                    [$index + 1, $sceneId, $projectId]);
            }
        });
        AuditLogger::log('scene.reorder', 'video_projects', $projectId, ['count' => count($orderedIds)]);
        return true;
    }

    public static function canDelete(array $scene): bool
    {
        $linked = DB::one(
            'SELECT COUNT(*) c FROM clips WHERE scene_id = ? AND review_status = "approved" AND deleted_at IS NULL',
            [$scene['id']]
        );
        $busy = DB::one(
            'SELECT COUNT(*) c FROM video_jobs WHERE scene_id = ? AND status IN ("queued","running")',
            [$scene['id']]
        );
        return (int) $linked['c'] === 0 && (int) $busy['c'] === 0;
    }

    public static function delete(int $sceneId): void
    {
        $scene = Scene::find($sceneId);
        if (!$scene) {
            return;
        }
        DB::exec('UPDATE scenes SET deleted_at = NOW() WHERE id = ?', [$sceneId]);
        ProjectService::refreshTotals((int) $scene['project_id']);
        AuditLogger::log('scene.delete', 'scenes', $sceneId);
    }
}
