<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class User extends Model
{
    protected static string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return DB::one('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [mb_strtolower(trim($email))]);
    }

    public static function search(string $q, int $limit = 50): array
    {
        $like = '%' . $q . '%';
        return DB::all(
            'SELECT id, email, full_name, status, is_admin, last_login_at, created_at
             FROM users WHERE deleted_at IS NULL AND (email LIKE ? OR full_name LIKE ?)
             ORDER BY created_at DESC LIMIT ' . (int) $limit,
            [$like, $like]
        );
    }

    public static function list(int $offset = 0, int $limit = 50, string $status = ''): array
    {
        $sql = 'SELECT * FROM users WHERE deleted_at IS NULL';
        $params = [];
        if ($status !== '') {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY created_at DESC LIMIT 50 OFFSET ' . (int) $offset;
        return DB::all($sql, $params);
    }
}
