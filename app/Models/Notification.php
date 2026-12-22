<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Notification extends Model
{
    protected static string $table = 'notifications';

    public static function forUser(int $userId, bool $unreadOnly = false, int $limit = 30): array
    {
        $sql = 'SELECT * FROM notifications WHERE user_id = ?';
        if ($unreadOnly) {
            $sql .= ' AND read_at IS NULL';
        }
        $sql .= ' ORDER BY created_at DESC LIMIT ' . (int) $limit;
        return DB::all($sql, [$userId]);
    }
}
