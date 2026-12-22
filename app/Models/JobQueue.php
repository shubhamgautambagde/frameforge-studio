<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class JobQueue extends Model
{
    protected static string $table = 'job_queue';

    public static function next(string $queue, int $limit = 5): array
    {
        return DB::all(
            'SELECT * FROM job_queue WHERE queue = ? AND status = "pending" AND run_after <= NOW()
             ORDER BY priority DESC, id ASC LIMIT ' . (int) $limit,
            [$queue]
        );
    }
}
