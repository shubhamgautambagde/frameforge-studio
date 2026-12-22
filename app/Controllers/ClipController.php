<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Request;
use Core\Response;
use Models\Clip;
use Models\VideoProject;
use Services\ClipService;
use Services\QuotaService;

final class ClipController extends Controller
{
    public function index(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $filters = [
            'review_status' => (string) $request->query('review_status', ''),
            'status' => (string) $request->query('status', ''),
            'q' => (string) $request->query('q', ''),
        ];
        $clips = Clip::forWorkspace((int) $ws['id'], $filters, 0, 48);
        $projects = VideoProject::forWorkspace((int) $ws['id'], [], 0, 50);
        $this->render('clips/index', compact('clips', 'projects', 'filters') + ['title' => 'Clip library']);
    }

    public function show(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $clip = Clip::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$clip) {
            Response::fail('not_found', 'Clip not found.', 404);
        }
        $this->render('clips/show', compact('clip') + ['title' => $clip['title']]);
    }

    public function download(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $clip = Clip::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$clip) {
            Response::fail('forbidden', 'You cannot access this clip.', 403);
        }
        $path = ClipService::absolutePath($clip);
        if (!$path) {
            Response::fail('not_found', 'File missing on storage.', 404);
        }
        Response::streamFile($path, (string) ($clip['mime_type'] ?? 'application/octet-stream'), 'clip-' . $clip['id'] . '.' . pathinfo($clip['storage_path'], PATHINFO_EXTENSION), true);
    }

    public function storeUpload(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $file = $request->file('file');
        $projectId = (int) $request->input('project_id', 0) ?: null;
        $sceneId = (int) $request->input('scene_id', 0) ?: null;
        $title = trim((string) $request->input('title', ''));

        if ($projectId) {
            $project = VideoProject::findOwned($projectId, (int) $ws['id']);
            if (!$project) {
                Response::fail('forbidden', 'Project not found in your workspace.', 403);
            }
        }
        if (!$file) {
            flash_put('error', 'Choose a file to upload.');
            Response::redirect('/clips');
        }
        if (!QuotaService::canUpload($ws, (int) $file['size'])) {
            flash_put('error', 'File exceeds the upload size allowed by your plan.');
            Response::redirect('/clips');
        }
        $result = ClipService::store((int) $ws['id'], (int) Auth::id(), $projectId, $sceneId, $file, $title);
        if (!$result['ok']) {
            flash_put('error', $result['message'] ?? 'Upload rejected.');
        } else {
            flash_put('success', 'Clip uploaded and pending review.');
        }
        Response::redirect('/clips');
    }

    public function review(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $clip = Clip::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$clip) {
            Response::fail('not_found', 'Clip not found.', 404);
        }
        $decision = (string) $request->input('decision', '');
        $note = trim((string) $request->input('review_note', ''));
        $result = ClipService::review($clip, $decision, $note, (int) Auth::id());
        flash_put($result['ok'] ? 'success' : 'error', $result['message'] ?? ($result['ok'] ? 'Review recorded.' : 'Review not recorded.'));
        Response::redirect($request->header('referer') ?: '/clips');
    }
}
