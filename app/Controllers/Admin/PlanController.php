<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Models\Plan;
use Services\AuditLogger;

final class PlanController extends Controller
{
    public function index(Request $request): void
    {
        $plans = Plan::active();
        $all = DB::all('SELECT * FROM plans ORDER BY price_monthly ASC, id ASC');
        $this->render('admin/plans', compact('plans', 'all') + ['title' => 'Plans & entitlements', 'layout' => 'admin']);
    }

    public function save(Request $request): void
    {
        $id = (int) $request->input('id', 0);
        $data = [
            'name' => trim((string) $request->input('name', '')),
            'slug' => preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $request->input('slug', ''))) ?: 'plan',
            'price_monthly' => round((float) $request->input('price_monthly', 0), 2),
            'currency' => strtoupper(substr((string) $request->input('currency', 'INR'), 0, 3)),
            'render_credits_monthly' => max(0, (int) $request->input('render_credits_monthly', 0)),
            'max_projects' => max(1, (int) $request->input('max_projects', 1)),
            'max_scenes_per_project' => max(1, (int) $request->input('max_scenes_per_project', 1)),
            'max_upload_mb' => max(1, (int) $request->input('max_upload_mb', 10)),
            'status' => $request->input('status') === 'active' ? 'active' : 'inactive',
        ];
        if ($data['name'] === '') {
            flash_put('error', 'Plan name is required.');
            Response::redirect('/admin/plans');
        }
        if ($id > 0 && Plan::find($id)) {
            DB::exec(
                'UPDATE plans SET name=?, slug=?, price_monthly=?, currency=?, render_credits_monthly=?,
                 max_projects=?, max_scenes_per_project=?, max_upload_mb=?, status=?, updated_at=NOW() WHERE id=?',
                array_values($data) + [$id]
            );
            AuditLogger::log('admin.plan.update', 'plans', $id);
        } else {
            DB::insert(
                'INSERT INTO plans (slug,name,price_monthly,currency,render_credits_monthly,max_projects,max_scenes_per_project,max_upload_mb,status,created_at,updated_at)
                 VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())',
                [$data['slug'], $data['name'], $data['price_monthly'], $data['currency'],
                 $data['render_credits_monthly'], $data['max_projects'], $data['max_scenes_per_project'],
                 $data['max_upload_mb'], $data['status']]
            );
            AuditLogger::log('admin.plan.create', 'plans', null, $data);
        }
        flash_put('success', 'Plan saved. Prices and limits are enforced server-side.');
        Response::redirect('/admin/plans');
    }
}
