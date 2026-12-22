<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\CaptionCue;
use Models\CaptionTrack;
use Models\RenderExport;

final class ExportService
{
    public const FORMATS = ['srt', 'manifest_json', 'manifest_zip', 'video_mp4'];

    public static function create(int $workspaceId, int $userId, array $project, string $format): array
    {
        if (!in_array($format, self::FORMATS, true)) {
            return ['ok' => false, 'code' => 'invalid_format', 'message' => 'Unsupported export format.'];
        }

        // Video composite export requires the configured render provider; never fake it.
        if ($format === 'video_mp4') {
            $id = DB::insert(
                'INSERT INTO render_exports (workspace_id, project_id, requested_by, format, status, credits_cost, error_code, error_message, created_at, updated_at)
                 VALUES (?,?,?,?,"failed",0,"unsupported_provider",?,NOW(),NOW())',
                [
                    $workspaceId, $project['id'], $userId, $format,
                    'MP4 rendering requires a configured AI video provider. Connect one in Admin → Settings; caption and manifest exports are available now.',
                ]
            );
            AuditLogger::log('export.unsupported', 'render_exports', $id, ['format' => $format]);
            return ['ok' => true, 'export_id' => $id, 'status' => 'failed',
                    'message' => 'Video rendering is not available without a configured provider.'];
        }

        $cost = (int) config('limits.credit_cost_export', 1);
        if (!CreditService::canReserve($workspaceId, $cost)) {
            return ['ok' => false, 'code' => 'insufficient_credits', 'message' => 'Not enough credits for this export.'];
        }

        $approved = DB::one(
            'SELECT COUNT(*) c FROM clips WHERE project_id = ? AND review_status = "approved" AND deleted_at IS NULL',
            [$project['id']]
        );
        if ($format !== 'srt' && (int) $approved['c'] === 0) {
            return ['ok' => false, 'code' => 'no_approved_clips',
                    'message' => 'Approve at least one clip before exporting the sequence manifest.'];
        }

        $exportId = DB::transaction(function () use ($workspaceId, $userId, $project, $format, $cost) {
            $id = DB::insert(
                'INSERT INTO render_exports (workspace_id, project_id, requested_by, format, status, credits_cost, created_at, updated_at)
                 VALUES (?,?,?,?,"processing",?,NOW(),NOW())',
                [$workspaceId, $project['id'], $userId, $format, $cost]
            );
            if (!CreditService::reserve($workspaceId, $cost, 'export', 'render_exports', $id, $userId)) {
                throw new \RuntimeException('insufficient_credits');
            }
            return $id;
        });

        try {
            $filePath = self::buildFile($exportId, $project, $format);
            if (is_array($filePath)) {
                throw new \RuntimeException($filePath['message'] ?? 'Export build failed.');
            }
            $size = is_file($filePath) ? filesize($filePath) : 0;
            DB::exec(
                'UPDATE render_exports SET status = "succeeded", file_path = ?, file_size = ?, completed_at = NOW(), updated_at = NOW() WHERE id = ?',
                ['exports/' . basename($filePath), $size, $exportId]
            );
            CreditService::settle($workspaceId, $cost, 'export', 'render_exports', $exportId, $userId);
            AuditLogger::log('export.success', 'render_exports', $exportId, ['format' => $format]);
            return ['ok' => true, 'export_id' => $exportId, 'status' => 'succeeded'];
        } catch (\Throwable $e) {
            DB::exec(
                'UPDATE render_exports SET status = "failed", error_code = "build_failed", error_message = ?, updated_at = NOW() WHERE id = ?',
                [mb_substr($e->getMessage(), 0, 500), $exportId]
            );
            CreditService::release($workspaceId, $cost, 'export', 'render_exports', $exportId, $userId);
            return ['ok' => false, 'code' => 'build_failed', 'message' => $e->getMessage()];
        }
    }

    /** @return string|array<string,string> absolute path, or ['message'=>...] on validation failure. */
    private static function buildFile(int $exportId, array $project, string $format)
    {
        $dir = config('paths.private') . '/exports';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $base = 'export_' . $exportId;

        if ($format === 'srt') {
            $track = DB::one('SELECT * FROM caption_tracks WHERE project_id = ? ORDER BY id ASC LIMIT 1', [$project['id']]);
            if (!$track) {
                return ['message' => 'No caption track exists for this project yet.'];
            }
            $cues = CaptionCue::forTrack((int) $track['id']);
            if (!$cues) {
                return ['message' => 'The caption track has no cues yet.'];
            }
            $content = CaptionService::toSrt($track, $cues);
            $path = $dir . '/' . $base . '.srt';
            file_put_contents($path, $content);
            return $path;
        }

        $manifest = self::manifestArray($project);
        $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $jsonPath = $dir . '/' . $base . '.json';
        file_put_contents($jsonPath, $json);

        if ($format === 'manifest_json') {
            return $jsonPath;
        }

        if (!class_exists(\ZipArchive::class)) {
            return ['message' => 'PHP zip extension unavailable on this host; JSON export still works.'];
        }
        $zipPath = $dir . '/' . $base . '.zip';
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return ['message' => 'Could not create ZIP archive (ZipArchive unavailable).'];
        }
        $zip->addFile($jsonPath, 'project-manifest.json');
        foreach (CaptionTrack::where(['project_id' => $project['id']]) as $track) {
            $cues = CaptionCue::forTrack((int) $track['id']);
            if ($cues) {
                $zip->addFromString('captions/' . $track['language'] . '.srt', CaptionService::toSrt($track, $cues));
            }
        }
        $zip->close();
        return $zipPath;
    }

    private static function manifestArray(array $project): array
    {
        $scenes = DB::all('SELECT id, scene_no, title, status, duration_sec, prompt_text, voiceover_text FROM scenes WHERE project_id = ? AND deleted_at IS NULL ORDER BY scene_no', [$project['id']]);
        $clips = DB::all(
            'SELECT id, title, scene_id, duration_sec, width, height, source_kind, review_status, created_at
             FROM clips WHERE project_id = ? AND deleted_at IS NULL ORDER BY id ASC',
            [$project['id']]
        );
        $tracks = [];
        foreach (CaptionTrack::where(['project_id' => $project['id']]) as $track) {
            $tracks[] = [
                'id' => (int) $track['id'],
                'language' => $track['language'],
                'label' => $track['label'],
                'cues' => CaptionCue::forTrack((int) $track['id']),
            ];
        }
        return [
            'generator' => config('app.name') . ' manifest export',
            'generated_at_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'project' => [
                'id' => (int) $project['id'],
                'title' => $project['title'],
                'description' => $project['description'],
                'aspect_ratio' => $project['aspect_ratio'],
                'status' => $project['status'],
            ],
            'scenes' => $scenes,
            'approved_clips' => array_values(array_filter($clips, fn($c) => $c['review_status'] === 'approved')),
            'all_clips' => $clips,
            'caption_tracks' => $tracks,
            'notes' => 'Video media files are not embedded; connect an AI provider to render MP4 output.',
        ];
    }

    public static function absolutePath(array $row): ?string
    {
        if (!$row['file_path']) {
            return null;
        }
        $path = config('paths.private') . '/' . $row['file_path'];
        return is_file($path) ? $path : null;
    }

    public static function downloadName(array $row): string
    {
        return 'export-' . (int) $row['id'] . '.' . pathinfo($row['file_path'] ?? '', PATHINFO_EXTENSION);
    }
}
