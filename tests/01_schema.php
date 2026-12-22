<?php
declare(strict_types=1);

use Core\Database as DB;

$expected = [
    'users','workspaces','roles','permissions','role_permissions','workspace_members',
    'password_reset_tokens','sessions','auth_throttles','settings','audit_logs','notifications',
    'plans','subscriptions','usage_events','payment_transactions','webhook_events','job_queue',
    'video_projects','storyboards','scenes','video_jobs','clips','caption_tracks','caption_cues',
    'render_exports','schema_migrations',
];
$existing = DB::all('SHOW TABLES');
$existing = array_map(fn($r) => array_values($r)[0], $existing);
foreach ($expected as $table) {
    T::assert(in_array($table, $existing, true), "table $table exists");
}

$cols = fn(string $table) => array_column(DB::all('SHOW COLUMNS FROM ' . $table), 'Field');
T::assert(in_array('password_hash', $cols('users')), 'users.password_hash present');
T::assert(in_array('credits_balance', $cols('workspaces')), 'workspaces.credits_balance present');
T::assert(in_array('storage_path', $cols('clips')), 'clips.storage_path present');
T::assert(in_array('review_status', $cols('clips')), 'clips.review_status present');
T::assert(in_array('error_code', $cols('video_jobs')), 'video_jobs.error_code present');
T::assert(in_array('start_ms', $cols('caption_cues')), 'caption_cues.start_ms present');

$priceType = DB::one("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='plans' AND COLUMN_NAME='price_monthly'");
T::assert($priceType && str_contains($priceType['COLUMN_TYPE'], 'decimal'), 'plan price is DECIMAL, not float');

T::eq(5, (int) DB::one('SELECT COUNT(*) c FROM roles')['c'], 'five roles seeded');
T::assert((int) DB::one('SELECT COUNT(*) c FROM permissions')['c'] >= 25, 'permissions seeded');
T::eq(3, (int) DB::one('SELECT COUNT(*) c FROM plans WHERE status="active"')['c'], 'three active plans seeded');

// UTF8mb4 engine check on a core table.
$engine = DB::one("SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clips'");
T::assert($engine && $engine['ENGINE'] === 'InnoDB', 'clips table uses InnoDB');
T::assert($engine && str_contains($engine['TABLE_COLLATION'], 'utf8mb4'), 'clips table uses utf8mb4 collation');
