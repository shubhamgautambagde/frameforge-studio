<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Request;
use Models\Clip;
use Models\Notification;
use Models\VideoJob;
use Models\VideoProject;
use Services\PlanService;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $summary = PlanService::summary($ws);
        $projects = VideoProject::forWorkspace((int) $ws['id'], [], 0, 6);
        $jobs = VideoJob::forWorkspace((int) $ws['id'], [], 0, 8);
        $clips = Clip::forWorkspace((int) $ws['id'], [], 0, 8);
        $notifications = Notification::forUser((int) Auth::id(), false, 6);
        $this->render('dashboard/index', compact('summary', 'projects', 'jobs', 'clips', 'notifications') + ['title' => 'Dashboard']);
    }
}
