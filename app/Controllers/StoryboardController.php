<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Core\Validator;
use Models\Scene;
use Models\VideoProject;
use Services\QuotaService;
use Services\StoryboardService;

final class StoryboardController extends Controller
{
    public function editor(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $board = StoryboardService::ensureBoard((int) $project['id']);
        $scenes = Scene::forProject((int) $project['id']);
        $sceneJobs = DB::all(
            'SELECT scene_id, status, error_code FROM video_jobs WHERE project_id = ? AND scene_id IS NOT NULL',
            [$project['id']]
        );
        $jobsByScene = [];
        foreach ($sceneJobs as $j) {
            $jobsByScene[(int) $j['scene_id']][] = $j;
        }
        $sceneClips = DB::all(
            'SELECT scene_id, review_status, title FROM clips WHERE project_id = ? AND scene_id IS NOT NULL AND deleted_at IS NULL',
            [$project['id']]
        );
        $clipsByScene = [];
        foreach ($sceneClips as $c) {
            $clipsByScene[(int) $c['scene_id']][] = $c;
        }
        $this->render('storyboard/editor', compact('project', 'board', 'scenes', 'jobsByScene', 'clipsByScene') + ['title' => 'Storyboard · ' . $project['title']]);
    }

    public function addScene(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $data = [
            'title' => trim((string) $request->input('title', '')),
            'prompt_text' => trim((string) $request->input('prompt_text', '')),
            'visual_style' => trim((string) $request->input('visual_style', '')),
            'voiceover_text' => trim((string) $request->input('voiceover_text', '')),
            'caption_text' => trim((string) $request->input('caption_text', '')),
            'duration_sec' => (int) $request->input('duration_sec', 5),
        ];
        $v = Validator::make($data, [
            'title' => 'required|min:1|max:160',
            'prompt_text' => 'max:4000',
            'duration_sec' => 'int',
        ]);
        $min = (int) config('limits.scene_min_seconds', 2);
        $max = (int) config('limits.scene_max_seconds', 600);
        if ($v->fails() || $data['duration_sec'] < $min || $data['duration_sec'] > $max) {
            $msg = $v->first('title') ?? ('Duration must be between ' . $min . ' and ' . $max . ' seconds.');
            if ($request->wantsJson()) {
                Response::fail('validation', $msg, 422);
            }
            flash_put('error', $msg);
            Response::redirect('/projects/' . $project['id'] . '/storyboard');
        }
        if (!QuotaService::canAddScene($ws, (int) $project['id'])) {
            flash_put('error', 'Scene limit reached for your plan on this project.');
            Response::redirect('/projects/' . $project['id'] . '/storyboard');
        }
        StoryboardService::addScene((int) $project['id'], $data);
        flash_put('success', 'Scene added.');
        Response::redirect('/projects/' . $project['id'] . '/storyboard');
    }

    public function updateScene(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $scene = Scene::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$scene) {
            Response::fail('not_found', 'Scene not found.', 404);
        }
        $data = $request->input();
        StoryboardService::updateScene($scene, $data);
        if ($request->wantsJson()) {
            Response::ok(['scene' => Scene::find((int) $scene['id'])]);
        }
        flash_put('success', 'Scene updated.');
        Response::redirect('/projects/' . $scene['project_id'] . '/storyboard');
    }

    public function reorder(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $scene = Scene::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$scene) {
            Response::fail('not_found', 'Scene not found.', 404);
        }
        $ids = array_map('intval', (array) $request->input('scene_ids', []));
        if (!StoryboardService::reorder((int) $scene['project_id'], $ids)) {
            Response::fail('invalid_order', 'Scene order did not match this project.', 422);
        }
        Response::ok();
    }

    public function deleteScene(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $scene = Scene::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$scene) {
            Response::fail('not_found', 'Scene not found.', 404);
        }
        if (!StoryboardService::canDelete($scene)) {
            flash_put('error', 'This scene has an approved clip or an active job; resolve it before deleting.');
            Response::redirect('/projects/' . $scene['project_id'] . '/storyboard');
        }
        StoryboardService::delete((int) $scene['id']);
        flash_put('success', 'Scene deleted.');
        Response::redirect('/projects/' . $scene['project_id'] . '/storyboard');
    }
}
