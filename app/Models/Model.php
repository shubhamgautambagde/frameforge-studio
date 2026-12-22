<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

abstract class Model
{
    protected static string $table = '';

    public static function table(): string
    {
        return static::$table;
    }

    public static function find(int $id, ?int $workspaceId = null): ?array
    {
        $sql = 'SELECT * FROM ' . static::$table . ' WHERE id = ?';
        $params = [$id];
        if ($workspaceId !== null && static::hasWorkspaceColumn()) {
            $sql .= ' AND workspace_id = ?';
            $params[] = $workspaceId;
        }
        $sql .= ' LIMIT 1';
        return DB::one($sql, $params);
    }

    protected static function hasWorkspaceColumn(): bool
    {
        return in_array(static::$table, [
            'workspaces', 'video_projects', 'video_jobs', 'clips', 'render_exports',
            'usage_events', 'payment_transactions', 'subscriptions',
        ], true);
    }

    public static function where(array $conditions, string $orderBy = 'id DESC', ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT * FROM ' . static::$table;
        $params = [];
        if ($conditions) {
            $clauses = [];
            foreach ($conditions as $col => $val) {
                $clauses[] = $col . ' = ?';
                $params[] = $val;
            }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        // Whitelist order by column to avoid SQL injection via sort params.
        if ($orderBy !== '') {
            [$col, $dir] = array_pad(explode(' ', $orderBy), 2, 'DESC');
            $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
            if (!preg_match('/^[a-z_]+$/', $col)) {
                $col = 'id';
            }
            $sql .= ' ORDER BY ' . $col . ' ' . $dir;
        }
        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }
        return DB::all($sql, $params);
    }

    public static function create(array $data): int
    {
        $cols = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        return DB::insert(
            'INSERT INTO ' . static::$table . ' (' . $cols . ') VALUES (' . $marks . ')',
            array_values($data)
        );
    }

    public static function update(int $id, array $data): int
    {
        if (!$data) {
            return 0;
        }
        $sets = implode(', ', array_map(fn($c) => $c . ' = ?', array_keys($data)));
        $params = array_values($data);
        $params[] = $id;
        return DB::exec('UPDATE ' . static::$table . ' SET ' . $sets . ', updated_at = NOW() WHERE id = ?', $params);
    }

    public static function softDelete(int $id): int
    {
        return DB::exec('UPDATE ' . static::$table . ' SET deleted_at = NOW() WHERE id = ?', [$id]);
    }

    public static function count(array $conditions = []): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM ' . static::$table;
        $params = [];
        if ($conditions) {
            $clauses = [];
            foreach ($conditions as $col => $val) {
                $clauses[] = $col . ' = ?';
                $params[] = $val;
            }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $row = DB::one($sql, $params);
        return (int) ($row['c'] ?? 0);
    }
}
