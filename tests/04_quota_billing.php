<?php
declare(strict_types=1);

use Core\Database as DB;
use Models\Plan;
use Services\AuthService;
use Services\CreditService;
use Services\PlanService;
use Services\QuotaService;

$free = Plan::freePlan();
T::assert($free && (float) $free['price_monthly'] === 0.0, 'free plan has zero price');

$reg = AuthService::register([
    'name' => 'Quota User',
    'email' => unique_email('quota'),
    'password' => 'StrongPass123!',
    'workspace_name' => 'Quota Studio',
]);
$wsId = (int) $reg['workspace_id'];
$ws = DB::one('SELECT w.*, p.slug plan_slug FROM workspaces w LEFT JOIN plans p ON p.id = w.plan_id WHERE w.id = ?', [$wsId]);
T::assert($ws !== null, 'workspace row loaded');

$limits = QuotaService::planLimits($ws);
T::assert($limits['max_projects'] >= 1, 'plan limit readable');
T::assert($limits['credits_monthly'] > 0, 'monthly credits defined');
T::eq(10, CreditService::balance($wsId), 'free workspace starts with 10 granted credits');

// Credit reserve → release lifecycle.
$start = CreditService::balance($wsId);
T::assert(CreditService::reserve($wsId, 3, 'test', 'usage_events', null, null), 'reserve succeeds with balance');
T::eq($start - 3, CreditService::balance($wsId), 'balance decremented by reservation');
CreditService::release($wsId, 3, 'test', 'usage_events', null, null);
T::eq($start, CreditService::balance($wsId), 'balance restored after release');

// Insufficient credits rejected without mutation.
T::assert(!CreditService::reserve($wsId, 1_000_000, 'test', 'usage_events', null, null), 'oversized reservation rejected');
T::eq($start, CreditService::balance($wsId), 'failed reservation changed nothing');

// Ledger rows recorded with correct signs.
$events = DB::all('SELECT * FROM usage_events WHERE workspace_id = ? ORDER BY id', [$wsId]);
T::assert(count($events) >= 2, 'reserve/release ledger entries recorded');
$reserve = null;
$release = null;
foreach ($events as $ev) {
    if ($ev['event_type'] === 'test.reserve') { $reserve = $ev; }
    if ($ev['event_type'] === 'test.release') { $release = $ev; }
}
T::assert($reserve !== null && (int) $reserve['credits_delta'] === -3, 'reserve ledger entry negative');
T::assert($release !== null && (int) $release['credits_delta'] === 3, 'release ledger entry positive');

// Plans listed for public pricing; checkout disabled until a gateway is configured.
T::assert(count(PlanService::plans()) >= 3, 'pricing plans available to public page');
T::assert(PlanService::checkoutEnabled() === false, 'checkout disabled until gateway configured');

// Free plan project cap enforced through quota helper.
for ($i = 0; $i < $limits['max_projects']; $i++) {
    \Services\ProjectService::create($wsId, (int) $reg['user_id'], ['title' => 'Cap ' . $i, 'aspect_ratio' => '16:9']);
}
T::assert(!QuotaService::canCreateProject($ws), 'free-plan project cap reached and blocks more projects');
