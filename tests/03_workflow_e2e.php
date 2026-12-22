<?php
declare(strict_types=1);

use Core\Database as DB;
use Models\Clip;
use Models\RenderExport;
use Models\Scene;
use Services\AuthService;
use Services\CaptionService;
use Services\ClipService;
use Services\CreditService;
use Services\ExportService;
use Services\JobService;
use Services\ProjectService;
use Services\QuotaService;
use Services\StoryboardService;

$reg = AuthService::register([
    'name' => 'Workflow User',
    'email' => unique_email('wf'),
    'password' => 'StrongPass123!',
    'workspace_name' => 'Workflow Studio',
]);
$wsId = (int) $reg['workspace_id'];
$userId = (int) $reg['user_id'];
$ws = DB::one('SELECT * FROM workspaces WHERE id = ?', [$wsId]);
$startingBalance = (int) $ws['credits_balance'];

// 1. Project + storyboard + two scenes.
$projectId = ProjectService::create($wsId, $userId, [
    'title' => 'E2E Launch video',
    'description' => 'End-to-end test project',
    'aspect_ratio' => '16:9',
]);
T::assert($projectId > 0, 'project created');
T::assert(QuotaService::canAddScene($ws, $projectId), 'free plan allows adding scenes');

$scene1 = StoryboardService::addScene($projectId, [
    'title' => 'Opening shot', 'prompt_text' => 'Soft logo reveal', 'duration_sec' => 5,
]);
$scene2 = StoryboardService::addScene($projectId, [
    'title' => 'Feature walkthrough', 'prompt_text' => 'Screen flow', 'duration_sec' => 12,
]);
T::eq(2, (int) DB::one('SELECT COUNT(*) c FROM scenes WHERE project_id = ? AND deleted_at IS NULL', [$projectId])['c'], 'two scenes persisted');
$project = DB::one('SELECT * FROM video_projects WHERE id = ?', [$projectId]);
T::eq(2, (int) $project['total_scenes'], 'project scene total updated');
T::eq(17, (int) $project['total_duration_sec'], 'project duration total updated');

// 2. Render request with no provider: honest failure + credit release.
$before = CreditService::balance($wsId);
$sceneRow = Scene::find($scene1);
$result = JobService::requestRender($wsId, $userId, $sceneRow, 'ai_text_video');
T::assert(!$result['ok'], 'render fails honestly when provider disabled');
T::eq('provider_disabled', $result['code'] ?? null, 'failure code is provider_disabled');
$after = CreditService::balance($wsId);
T::eq($before, $after, 'reserved credits released after provider_disabled failure');
$job = DB::one('SELECT * FROM video_jobs WHERE scene_id = ? ORDER BY id DESC LIMIT 1', [$scene1]);
T::eq('failed', $job['status'], 'job row marked failed');
T::eq('failed', Scene::find($scene1)['status'], 'scene marked failed after render failure');

// 3. Upload a real clip fixture, review it approved.
$png = fixture_png();
$upload = [
    'tmp_name' => $png,
    'size' => filesize($png),
    'name' => 'test-clip.png',
    'error' => UPLOAD_ERR_OK,
];
$store = ClipService::store($wsId, $userId, $projectId, $scene1, $upload, 'Opening frame');
T::assert($store['ok'] ?? false, 'upload accepted for valid image fixture');
$clip = Clip::find($store['clip_id']);
$absClip = config('paths.private') . '/' . $clip['storage_path'];
T::assert(is_file($absClip), 'clip file exists in private storage');
$review = ClipService::review($clip, 'approved', 'Looks good', $userId);
T::assert($review['ok'], 'clip approved');
$clip = Clip::find($clip['id']);
T::eq('approved', $clip['review_status'], 'review status persisted approved');

// 4. Captions: track + two cues, SRT exportable.
$trackId = CaptionService::addTrack($projectId, $userId, 'en', 'English CC');
$track = DB::one('SELECT * FROM caption_tracks WHERE id = ?', [$trackId]);
$cuesResult = CaptionService::saveCues($track, [
    ['start_ms' => 0, 'end_ms' => 2000, 'text' => 'Welcome to FrameForge'],
    ['start_ms' => 2000, 'end_ms' => 4500, 'text' => 'Review and export your sequence'],
]);
T::assert($cuesResult['ok'], 'valid cues saved');
T::eq(2, (int) DB::one('SELECT total_cues c FROM caption_tracks WHERE id = ?', [$trackId])['c'], 'cue count updated');
$cues = \Models\CaptionCue::forTrack($trackId);
$srt = CaptionService::toSrt($track, $cues);
T::assert(str_contains($srt, '00:00:00,000 --> 00:00:02,000'), 'SRT time format rendered');

// Overlap rejected.
$bad = CaptionService::saveCues($track, [
    ['start_ms' => 1000, 'end_ms' => 3000, 'text' => 'a'],
    ['start_ms' => 2500, 'end_ms' => 4000, 'text' => 'b'],
]);
T::assert(!$bad['ok'] && ($bad['code'] ?? '') === 'overlap', 'overlapping cues rejected');

// 5. Exports: SRT and manifest succeed; MP4 fails honestly without provider.
$project = DB::one('SELECT * FROM video_projects WHERE id = ?', [$projectId]);
$srtExport = ExportService::create($wsId, $userId, $project, 'srt');
T::assert($srtExport['ok'] && ($srtExport['status'] ?? '') === 'succeeded', 'SRT export succeeded');
$manifest = ExportService::create($wsId, $userId, $project, 'manifest_json');
T::assert($manifest['ok'] && ($manifest['status'] ?? '') === 'succeeded', 'manifest JSON export succeeded after approved clip');
$mp4 = ExportService::create($wsId, $userId, $project, 'video_mp4');
T::assert($mp4['ok'] && ($mp4['status'] ?? '') === 'failed', 'MP4 export recorded as failed unsupported_provider');
$mp4Row = RenderExport::find($mp4['export_id']);
T::eq('unsupported_provider', $mp4Row['error_code'], 'MP4 failure reason recorded');
T::eq(0, (int) $mp4Row['credits_cost'], 'unsupported MP4 export charged no credits');

// Approved clip required for manifests: negative path on a fresh project.
$emptyProjectId = ProjectService::create($wsId, $userId, ['title' => 'Empty', 'aspect_ratio' => '16:9']);
$emptyProject = DB::one('SELECT * FROM video_projects WHERE id = ?', [$emptyProjectId]);
$denied = ExportService::create($wsId, $userId, $emptyProject, 'manifest_json');
T::assert(!$denied['ok'] && ($denied['code'] ?? '') === 'no_approved_clips', 'manifest blocked without approved clips');

// Scene with approved clip cannot be deleted.
T::assert(!StoryboardService::canDelete(Scene::find($scene1)), 'scene with approved clip blocks deletion');

T::assert(CreditService::balance($wsId) < $startingBalance, 'paid exports reduced balance, render failure did not');
