<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\Scene;
use Models\VideoJob;

final class JobService
{
    public const KINDS = ['ai_text_video', 'ai_image_video', 'clip_upload', 'export'];

    public static function requestRender(int $workspaceId, int $userId, array $scene, string $kind = 'ai_text_video'): array
    {
        if (!in_array($kind, ['ai_text_video', 'ai_image_video'], true)) {
            return ['ok' => false, 'code' => 'invalid_kind', 'message' => 'Unsupported render kind.'];
        }
        if (VideoJob::activeForScene((int) $scene['id'])) {
            return ['ok' => false, 'code' => 'duplicate_job', 'message' => 'This scene already has a queued or running job.'];
        }
        $cost = (int) config('limits.credit_cost_ai_job', 5);
        if (!CreditService::canReserve($workspaceId, $cost)) {
            return ['ok' => false, 'code' => 'insufficient_credits', 'message' => 'Not enough render credits. Add credits or upgrade your plan.'];
        }

        $jobId = DB::transaction(function () use ($workspaceId, $userId, $scene, $kind, $cost) {
            $jobId = DB::insert(
                'INSERT INTO video_jobs (workspace_id, project_id, scene_id, kind, provider, status, priority, credits_cost, minutes_cost, requested_by, attempts, created_at, updated_at)
                 VALUES (?,?,?,?,?,"queued",5,?,0,?,0,NOW(),NOW())',
                [
                    $workspaceId, (int) $scene['project_id'], (int) $scene['id'],
                    $kind, VideoProvider::driver(), $cost, $userId,
                ]
            );
            if (!CreditService::reserve($workspaceId, $cost, 'render', 'video_jobs', $jobId, $userId)) {
                throw new \RuntimeException('insufficient_credits');
            }
            DB::insert(
                'INSERT INTO job_queue (queue, payload_json, status, priority, run_after, created_at, updated_at)
                 VALUES ("render",?,"pending",5,NOW(),NOW(),NOW())',
                [json_encode(['job_id' => $jobId], JSON_UNESCAPED_UNICODE)]
            );
            DB::exec('UPDATE scenes SET status = "queued", updated_at = NOW() WHERE id = ?', [$scene['id']]);
            DB::exec('UPDATE video_projects SET status = "rendering", updated_at = NOW() WHERE id = ?', [$scene['project_id']]);
            return $jobId;
        });

        AuditLogger::log('job.request', 'video_jobs', $jobId, ['scene_id' => $scene['id'], 'kind' => $kind]);

        self::dispatch($jobId);
        $job = VideoJob::find($jobId, $workspaceId);
        if (($job['status'] ?? '') === 'failed') {
            return ['ok' => false, 'code' => $job['error_code'] ?? 'failed', 'message' => $job['error_message'] ?? 'Job failed.', 'job_id' => $jobId];
        }
        return ['ok' => true, 'job_id' => $jobId, 'status' => $job['status']];
    }

    /** Attempt one job. Called from web request (fast path) and CLI worker. */
    public static function dispatch(int $jobId): array
    {
        $job = VideoJob::find($jobId);
        if (!$job || $job['status'] !== 'queued') {
            return ['ok' => false, 'code' => 'bad_state'];
        }
        DB::exec('UPDATE video_jobs SET status = "running", started_at = NOW(), attempts = attempts + 1, updated_at = NOW() WHERE id = ?', [$jobId]);

        if (!VideoProvider::configured()) {
            self::fail($job, 'provider_disabled', 'AI video provider is not configured. Connect credentials in Admin → Settings; no render was produced.');
            return ['ok' => false, 'code' => 'provider_disabled'];
        }

        $scene = Scene::find((int) $job['scene_id']);
        $project = DB::one('SELECT aspect_ratio FROM video_projects WHERE id = ?', [$job['project_id']]);
        $payload = [
            'prompt' => $scene['prompt_text'] ?? '',
            'duration' => (int) $scene['duration_sec'],
            'aspect' => $project['aspect_ratio'] ?? '16:9',
        ];
        $result = VideoProvider::submit($payload);
        if (!$result['ok']) {
            self::fail($job, $result['code'] ?? 'provider_error', $result['message'] ?? 'Provider rejected the request.');
            return ['ok' => false, 'code' => $result['code'] ?? 'provider_error'];
        }
        DB::exec(
            'UPDATE video_jobs SET provider_job_id = ?, updated_at = NOW() WHERE id = ?',
            [$result['provider_job_id'] ?? null, $jobId]
        );
        return ['ok' => true, 'queued_async' => true];
    }

    public static function fail(array $job, string $code, string $message): void
    {
        DB::exec(
            'UPDATE video_jobs SET status = "failed", error_code = ?, error_message = ?, finished_at = NOW(), updated_at = NOW() WHERE id = ?',
            [$code, mb_substr($message, 0, 500), $job['id']]
        );
        CreditService::release((int) $job['workspace_id'], (int) $job['credits_cost'], 'render', 'video_jobs', (int) $job['id']);
        if ($job['scene_id']) {
            DB::exec('UPDATE scenes SET status = "failed", updated_at = NOW() WHERE id = ?', [$job['scene_id']]);
        }
        DB::exec('UPDATE job_queue SET status = "failed", error = ?, updated_at = NOW() WHERE JSON_EXTRACT(payload_json,"$.job_id") = ?',
            [$code, $job['id']]);
        AuditLogger::log('job.failed', 'video_jobs', (int) $job['id'], ['code' => $code]);
    }

    public static function retry(array $job, int $userId): array
    {
        if ($job['status'] !== 'failed') {
            return ['ok' => false, 'code' => 'bad_state', 'message' => 'Only failed jobs can be retried.'];
        }
        $cost = (int) $job['credits_cost'];
        if (!CreditService::canReserve((int) $job['workspace_id'], $cost)) {
            return ['ok' => false, 'code' => 'insufficient_credits', 'message' => 'Not enough credits to retry.'];
        }
        DB::transaction(function () use ($job, $userId, $cost) {
            if (!CreditService::reserve((int) $job['workspace_id'], $cost, 'render', 'video_jobs', (int) $job['id'], $userId)) {
                throw new \RuntimeException('insufficient_credits');
            }
            DB::exec(
                'UPDATE video_jobs SET status = "queued", error_code = NULL, error_message = NULL, finished_at = NULL, updated_at = NOW() WHERE id = ?',
                [$job['id']]
            );
            DB::exec('UPDATE scenes SET status = "queued" WHERE id = ?', [$job['scene_id']]);
            DB::insert(
                'INSERT INTO job_queue (queue, payload_json, status, priority, run_after, created_at, updated_at)
                 VALUES ("render",?,"pending",5,NOW(),NOW(),NOW())',
                [json_encode(['job_id' => $job['id']], JSON_UNESCAPED_UNICODE)]
            );
        });
        AuditLogger::log('job.retry', 'video_jobs', (int) $job['id']);
        self::dispatch((int) $job['id']);
        return ['ok' => true, 'job_id' => (int) $job['id']];
    }

    public static function cancel(array $job): array
    {
        if ($job['status'] !== 'queued') {
            return ['ok' => false, 'code' => 'bad_state', 'message' => 'Only queued jobs can be cancelled.'];
        }
        DB::transaction(function () use ($job) {
            DB::exec('UPDATE video_jobs SET status = "cancelled", finished_at = NOW(), updated_at = NOW() WHERE id = ?', [$job['id']]);
            CreditService::release((int) $job['workspace_id'], (int) $job['credits_cost'], 'render', 'video_jobs', (int) $job['id']);
            if ($job['scene_id']) {
                DB::exec('UPDATE scenes SET status = "pending", updated_at = NOW() WHERE id = ?', [$job['scene_id']]);
            }
            DB::exec('UPDATE job_queue SET status = "cancelled", updated_at = NOW() WHERE JSON_EXTRACT(payload_json,"$.job_id") = ?', [$job['id']]);
        });
        AuditLogger::log('job.cancel', 'video_jobs', (int) $job['id']);
        return ['ok' => true];
    }

    /** Called by CLI worker when provider reports success with a downloadable artifact. */
    public static function complete(int $jobId, array $providerArtifact): void
    {
        $job = VideoJob::find($jobId);
        if (!$job || $job['status'] !== 'running') {
            return;
        }
        DB::exec(
            'UPDATE video_jobs SET status = "succeeded", finished_at = NOW(), updated_at = NOW() WHERE id = ?',
            [$jobId]
        );
        CreditService::settle((int) $job['workspace_id'], (int) $job['credits_cost'], 'render', 'video_jobs', $jobId);
        DB::exec('UPDATE scenes SET status = "completed", updated_at = NOW() WHERE id = ?', [$job['scene_id']]);
        AuditLogger::log('job.succeeded', 'video_jobs', $jobId, ['provider' => array_keys($providerArtifact)]);
    }
}
