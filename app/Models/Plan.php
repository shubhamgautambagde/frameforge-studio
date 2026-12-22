<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Plan extends Model
{
    protected static string $table = 'plans';

    public static function active(): array
    {
        return DB::all('SELECT * FROM plans WHERE status = "active" ORDER BY price_monthly ASC, id ASC');
    }

    public static function freePlan(): ?array
    {
        return DB::one('SELECT * FROM plans WHERE status = "active" AND price_monthly = 0 ORDER BY id ASC LIMIT 1');
    }
}
