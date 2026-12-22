<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Auth;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Models\VideoJob;
use Services\JobService;

final class JobController extends Controller
{
    public function index(Request $request): void
    {
        $status = (string) $request->query('status', '');
        $sql = 'SELECT j.*, w.name ws_name, u.full_name requester FROM video_jobs j
                LEFT JOIN workspaces w ON w.id = j.workspace_id
                LEFT JOIN users u ON u.id = j.requested_by';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE j.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY j.created_at DESC LIMIT 100';
        $rows = DB::all($sql, $params);
        $queued = DB::all('SELECT * FROM job_queue ORDER BY priority DESC, id ASC LIMIT 50');
        $this->render('admin/jobs', compact('rows', 'queued', 'status') + ['title' => 'System jobs', 'layout' => 'admin']);
    }

    public function retry(Request $request, array $params): void
    {
        $job = VideoJob::find((int) $params['id']);
        if (!$job) {
            Response::fail('not_found', 'Job not found.', 404);
        }
        $result = JobService::retry($job, (int) Auth::id());
        flash_put($result['ok'] ? 'success' : 'error', $result['message'] ?? ($result['ok'] ? 'Job requeued.' : 'Retry rejected.'));
        Response::redirect('/admin/jobs');
    }
}
