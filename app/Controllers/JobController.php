<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Request;
use Core\Response;
use Models\Scene;
use Models\VideoJob;
use Services\JobService;
use Services\VideoProvider;

final class JobController extends Controller
{
    public function index(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $filters = ['status' => (string) $request->query('status', '')];
        $jobs = VideoJob::forWorkspace((int) $ws['id'], $filters, 0, 50);
        $this->render('jobs/index', [
            'title' => 'Render queue',
            'jobs' => $jobs,
            'filters' => $filters,
            'providerConfigured' => VideoProvider::configured(),
            'providerDriver' => VideoProvider::driver(),
        ]);
    }

    public function store(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $sceneId = (int) $request->input('scene_id', 0);
        $scene = Scene::findOwned($sceneId, (int) $ws['id']);
        if (!$scene) {
            Response::fail('not_found', 'Scene not found.', 404);
        }
        $kind = $request->input('kind', 'ai_text_video');
        $result = JobService::requestRender((int) $ws['id'], (int) Auth::id(), $scene, (string) $kind);
        if (!$result['ok']) {
            if ($request->wantsJson()) {
                Response::fail($result['code'] ?? 'failed', $result['message'] ?? 'Job could not be created.', 422);
            }
            flash_put('error', $result['message'] ?? 'Job could not be created.');
            Response::redirect('/projects/' . $scene['project_id'] . '/storyboard');
        }
        if ($request->wantsJson()) {
            Response::ok($result);
        }
        flash_put('success', 'Render job queued.');
        Response::redirect('/jobs');
    }

    public function retry(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $job = VideoJob::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$job) {
            Response::fail('not_found', 'Job not found.', 404);
        }
        $result = JobService::retry($job, (int) Auth::id());
        if (!$result['ok']) {
            flash_put('error', $result['message'] ?? 'Retry failed.');
        } else {
            flash_put('success', 'Job requeued.');
        }
        Response::redirect('/jobs');
    }

    public function cancel(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $job = VideoJob::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$job) {
            Response::fail('not_found', 'Job not found.', 404);
        }
        $result = JobService::cancel($job);
        flash_put($result['ok'] ? 'success' : 'error', $result['message'] ?? ($result['ok'] ? 'Job cancelled; credits released.' : 'Job could not be cancelled.'));
        Response::redirect('/jobs');
    }
}
