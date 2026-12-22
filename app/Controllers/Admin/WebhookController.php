<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Database as DB;
use Core\Request;

final class WebhookController extends Controller
{
    public function index(Request $request): void
    {
        $rows = DB::all('SELECT * FROM webhook_events ORDER BY created_at DESC LIMIT 100');
        $this->render('admin/webhooks', ['rows' => $rows, 'title' => 'Webhook events', 'layout' => 'admin']);
    }
}
