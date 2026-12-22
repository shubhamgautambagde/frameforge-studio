<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Database as DB;
use Core\Request;

final class WorkspaceController extends Controller
{
    public function index(Request $request): void
    {
        $rows = DB::all(
            'SELECT w.*, p.name plan_name,
                    (SELECT COUNT(*) FROM workspace_members m WHERE m.workspace_id = w.id) member_count,
                    (SELECT COUNT(*) FROM video_projects pr WHERE pr.workspace_id = w.id AND pr.deleted_at IS NULL) project_count
             FROM workspaces w LEFT JOIN plans p ON p.id = w.plan_id
             ORDER BY w.created_at DESC LIMIT 100'
        );
        $this->render('admin/workspaces', ['rows' => $rows, 'title' => 'Workspaces', 'layout' => 'admin']);
    }
}
