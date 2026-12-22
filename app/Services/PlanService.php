<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\PaymentTransaction;
use Models\Plan;

final class PlanService
{
    public static function plans(): array
    {
        return Plan::active();
    }

    public static function checkoutEnabled(): bool
    {
        $driver = (string) (\Models\Setting::get(null, 'payment_driver') ?? env('PAYMENT_DRIVER', 'disabled'));
        return $driver !== 'disabled';
    }

    public static function summary(array $workspace): array
    {
        $limits = QuotaService::planLimits($workspace);
        $projectCount = QuotaService::activeProjectCount((int) $workspace['id']);
        $sceneCount = (int) DB::one('SELECT COUNT(*) c FROM scenes s JOIN video_projects p ON p.id = s.project_id WHERE p.workspace_id = ? AND s.deleted_at IS NULL', [$workspace['id']])['c'];
        $clipCount = (int) DB::one('SELECT COUNT(*) c FROM clips WHERE workspace_id = ? AND deleted_at IS NULL', [$workspace['id']])['c'];
        $jobCount = (int) DB::one('SELECT COUNT(*) c FROM video_jobs WHERE workspace_id = ? AND status IN ("queued","running")', [$workspace['id']])['c'];
        $month = \Models\UsageEvent::monthCredits((int) $workspace['id'], date('Y-m'));
        return [
            'plan' => $workspace['plan_name'] ?? 'Free',
            'credits_balance' => (int) $workspace['credits_balance'],
            'credits_monthly_grant' => $limits['credits_monthly'],
            'projects' => ['used' => $projectCount, 'max' => $limits['max_projects']],
            'scenes' => ['used' => $sceneCount, 'max_per_project' => $limits['max_scenes_per_project']],
            'clips' => $clipCount,
            'active_jobs' => $jobCount,
            'credits_consumed_this_month' => max(0, -$month),
        ];
    }

    public static function invoices(int $workspaceId): array
    {
        return PaymentTransaction::where(['workspace_id' => $workspaceId], 'id DESC', 50);
    }
}
