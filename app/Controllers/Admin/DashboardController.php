<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Database as DB;
use Core\Request;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $metrics = [
            'users' => (int) (DB::one('SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL')['c'] ?? 0),
            'workspaces' => (int) (DB::one('SELECT COUNT(*) c FROM workspaces WHERE status = "active"')['c'] ?? 0),
            'projects' => (int) (DB::one('SELECT COUNT(*) c FROM video_projects WHERE deleted_at IS NULL')['c'] ?? 0),
            'clips' => (int) (DB::one('SELECT COUNT(*) c FROM clips WHERE deleted_at IS NULL')['c'] ?? 0),
            'pending_reviews' => (int) (DB::one('SELECT COUNT(*) c FROM clips WHERE review_status = "pending" AND deleted_at IS NULL')['c'] ?? 0),
            'queued_jobs' => (int) (DB::one('SELECT COUNT(*) c FROM video_jobs WHERE status IN ("queued","running")')['c'] ?? 0),
            'failed_jobs' => (int) (DB::one('SELECT COUNT(*) c FROM video_jobs WHERE status = "failed"')['c'] ?? 0),
        ];
        $byStatus = DB::all('SELECT status, COUNT(*) c FROM video_jobs GROUP BY status');
        $recentJobs = DB::all('SELECT j.*, w.name ws_name, u.full_name requester FROM video_jobs j LEFT JOIN workspaces w ON w.id = j.workspace_id LEFT JOIN users u ON u.id = j.requested_by ORDER BY j.created_at DESC LIMIT 10');
        $recentAudit = DB::all('SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_user_id ORDER BY a.created_at DESC LIMIT 10');
        $this->render('admin/dashboard', compact('metrics', 'byStatus', 'recentJobs', 'recentAudit') + ['title' => 'Admin dashboard', 'layout' => 'admin']);
    }
}
