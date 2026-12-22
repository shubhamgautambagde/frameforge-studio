<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Role extends Model
{
    protected static string $table = 'roles';

    public static function byName(string $name): ?array
    {
        return DB::one('SELECT * FROM roles WHERE name = ?', [$name]);
    }
}
