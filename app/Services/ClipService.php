<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\Clip;

final class ClipService
{
    public const REVIEW_APPROVED = 'approved';
    public const REVIEW_REJECTED = 'rejected';
    public const REVIEW_PENDING = 'pending';

    public static function validateUpload(array $file, int $maxBytes): ?array
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['code' => 'no_file', 'message' => 'Choose a clip or image file first.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['code' => 'upload_failed', 'message' => 'The upload did not complete (code ' . (int) $file['error'] . ').'];
        }
        if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
            return ['code' => 'file_too_large', 'message' => 'File exceeds the allowed size for your plan.'];
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowedMimes = (array) config('limits.clip_allowed_mimes', []);
        if (!in_array($mime, $allowedMimes, true)) {
            return ['code' => 'invalid_mime', 'message' => 'Unsupported file type. Allowed: ' . implode(', ', $allowedMimes) . '.'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = (array) config('limits.clip_allowed_ext', []);
        if (!in_array($ext, $allowedExt, true)) {
            return ['code' => 'invalid_extension', 'message' => 'Unsupported file extension.'];
        }
        // Block SVG/HTML disguised as images; no executable content in storage.
        if (str_contains($mime, 'svg') || str_contains($mime, 'html')) {
            return ['code' => 'unsafe_type', 'message' => 'SVG and HTML files are not accepted.'];
        }
        return null;
    }

    public static function store(int $workspaceId, int $userId, ?int $projectId, ?int $sceneId, array $file, string $title): array
    {
        $maxBytes = min(
            (int) config('limits.clip_max_bytes', 20 * 1024 * 1024),
            (int) QuotaService::planLimits(AuthWorkspace::get($workspaceId))['max_upload_mb'] * 1024 * 1024
        );
        $error = self::validateUpload($file, $maxBytes);
        if ($error) {
            return ['ok' => false] + $error;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $name = 'clip_' . random_token(20) . '.' . $ext;
        $dir = config('paths.private') . '/uploads/clips';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            // CLI/test fallback for non-HTTP uploads.
            if (!@rename($file['tmp_name'], $dest) && !copy($file['tmp_name'], $dest)) {
                return ['ok' => false, 'code' => 'storage_error', 'message' => 'Could not store the file on disk.'];
            }
        }
        @chmod($dest, 0640);

        $width = $height = null;
        $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $dest);
        if (str_starts_with((string) $mime, 'image/')) {
            $dim = @getimagesize($dest);
            if ($dim) {
                $width = (int) $dim[0];
                $height = (int) $dim[1];
            }
        }

        $clipId = DB::insert(
            'INSERT INTO clips (workspace_id, project_id, scene_id, job_id, title, storage_path, thumbnail_path, duration_sec, width, height, file_size, mime_type, status, review_status, source_kind, created_by, created_at, updated_at)
             VALUES (?,?,?,?,?,?,NULL,NULL,?,?,?,?,"ready","pending","upload",?,NOW(),NOW())',
            [
                $workspaceId, $projectId, $sceneId, null,
                $title !== '' ? $title : pathinfo($file['name'], PATHINFO_FILENAME),
                'uploads/clips/' . $name,
                $width, $height, (int) $file['size'], $mime, $userId,
            ]
        );
        if ($sceneId) {
            DB::exec('UPDATE scenes SET status = "completed", updated_at = NOW() WHERE id = ?', [$sceneId]);
        }
        AuditLogger::log('clip.upload', 'clips', $clipId, ['bytes' => (int) $file['size'], 'mime' => $mime]);
        return ['ok' => true, 'clip_id' => $clipId];
    }

    public static function review(array $clip, string $decision, ?string $note, int $reviewerId): array
    {
        if (!in_array($decision, [self::REVIEW_APPROVED, self::REVIEW_REJECTED], true)) {
            return ['ok' => false, 'code' => 'invalid_decision', 'message' => 'Decision must be approve or reject.'];
        }
        if ($clip['review_status'] !== self::REVIEW_PENDING) {
            return ['ok' => false, 'code' => 'bad_state', 'message' => 'This clip was already reviewed.'];
        }
        DB::transaction(function () use ($clip, $decision, $note, $reviewerId) {
            DB::exec(
                'UPDATE clips SET review_status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ?, status = ?, updated_at = NOW() WHERE id = ?',
                [
                    $decision, $reviewerId, mb_substr((string) $note, 0, 500),
                    $decision === self::REVIEW_APPROVED ? 'ready' : 'archived',
                    $clip['id'],
                ]
            );
            if ($clip['scene_id']) {
                DB::exec(
                    'UPDATE scenes SET status = ?, updated_at = NOW() WHERE id = ?',
                    [$decision === self::REVIEW_APPROVED ? 'approved' : 'rejected', $clip['scene_id']]
                );
            }
            if ($clip['created_by'] && (int) $clip['created_by'] !== $reviewerId) {
                DB::insert(
                    'INSERT INTO notifications (user_id, type, title, body_json, created_at) VALUES (?,?,?,?,NOW())',
                    [
                        $clip['created_by'], 'clip_reviewed',
                        ($decision === self::REVIEW_APPROVED ? 'Clip approved' : 'Clip rejected'),
                        json_encode(['clip_id' => $clip['id'], 'decision' => $decision, 'note' => $note], JSON_UNESCAPED_UNICODE),
                    ]
                );
            }
        });
        AuditLogger::log('clip.' . $decision, 'clips', (int) $clip['id'], ['note' => $note]);
        return ['ok' => true];
    }

    public static function absolutePath(array $clip): ?string
    {
        $path = config('paths.private') . '/' . $clip['storage_path'];
        return is_file($path) ? $path : null;
    }

    public static function moderationPending(int $limit = 50): array
    {
        return DB::all(
            'SELECT c.*, u.full_name, w.name AS workspace_name FROM clips c
             JOIN workspaces w ON w.id = c.workspace_id
             LEFT JOIN users u ON u.id = c.created_by
             WHERE c.deleted_at IS NULL AND c.review_status IN ("pending","rejected")
             ORDER BY c.updated_at DESC LIMIT ' . (int) $limit
        );
    }
}

/** Small helper to avoid an extra import cycle in this service. */
final class AuthWorkspace
{
    public static function get(int $workspaceId): ?array
    {
        return DB::one('SELECT w.*, p.slug AS plan_slug FROM workspaces w LEFT JOIN plans p ON p.id = w.plan_id WHERE w.id = ?', [$workspaceId]);
    }
}
