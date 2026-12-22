<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Database as DB;
use Core\Request;

final class AuditController extends Controller
{
    public function index(Request $request): void
    {
        $action = (string) $request->query('action', '');
        $sql = 'SELECT a.*, u.full_name, u.email, w.name ws_name FROM audit_logs a
                LEFT JOIN users u ON u.id = a.actor_user_id
                LEFT JOIN workspaces w ON w.id = a.workspace_id';
        $params = [];
        if ($action !== '') {
            $sql .= ' WHERE a.action LIKE ?';
            $params[] = $action . '%';
        }
        $sql .= ' ORDER BY a.created_at DESC LIMIT 100';
        $rows = DB::all($sql, $params);
        $this->render('admin/audit', compact('rows', 'action') + ['title' => 'Audit log', 'layout' => 'admin']);
    }
}
