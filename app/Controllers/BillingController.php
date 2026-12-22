<?php
declare(strict_types=1);

namespace Controllers;

use Core\Request;
use Services\PlanService;

final class BillingController extends Controller
{
    public function plans(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $plans = PlanService::plans();
        $summary = PlanService::summary($ws);
        $this->render('billing/plans', compact('plans', 'summary') + [
            'title' => 'Plans & credits',
            'checkoutEnabled' => PlanService::checkoutEnabled(),
        ]);
    }

    public function portal(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $summary = PlanService::summary($ws);
        $invoices = PlanService::invoices((int) $ws['id']);
        $this->render('billing/portal', compact('summary', 'invoices') + [
            'title' => 'Billing portal',
            'checkoutEnabled' => PlanService::checkoutEnabled(),
        ]);
    }
}
