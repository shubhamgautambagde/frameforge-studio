<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Models\RenderExport;
use Models\VideoProject;
use Services\ExportService;
use Services\VideoProvider;

final class ExportController extends Controller
{
    public function index(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $exports = RenderExport::forProject((int) $project['id']);
        $approvedCount = (int) DB::one(
            'SELECT COUNT(*) c FROM clips WHERE project_id = ? AND review_status = "approved" AND deleted_at IS NULL',
            [$project['id']]
        )['c'];
        $this->render('exports/index', compact('project', 'exports', 'approvedCount') + [
            'title' => 'Export · ' . $project['title'],
            'providerConfigured' => VideoProvider::configured(),
        ]);
    }

    public function store(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $projectId = (int) $request->input('project_id', 0);
        $project = VideoProject::findOwned($projectId, (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $format = (string) $request->input('format', 'manifest_json');
        $result = ExportService::create((int) $ws['id'], (int) Auth::id(), $project, $format);
        if (!$result['ok'] || ($result['status'] ?? '') === 'failed') {
            flash_put('error', $result['message'] ?? 'Export failed.');
        } else {
            flash_put('success', $result['message'] ?? 'Export ready.');
        }
        Response::redirect('/projects/' . $project['id'] . '/export');
    }

    public function download(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $export = RenderExport::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$export) {
            Response::fail('forbidden', 'Export not found.', 403);
        }
        $path = ExportService::absolutePath($export);
        if (!$path) {
            Response::fail('not_found', 'Export file missing.', 404);
        }
        $mime = $export['format'] === 'srt' ? 'application/x-subrip'
            : ($export['format'] === 'manifest_zip' ? 'application/zip' : 'application/json');
        Response::streamFile($path, $mime, ExportService::downloadName($export), true);
    }
}
