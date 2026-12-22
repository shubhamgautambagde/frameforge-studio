<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class Setting extends Model
{
    protected static string $table = 'settings';

    public static function get(?int $workspaceId, string $key, $default = null)
    {
        $row = DB::one(
            'SELECT value_json FROM settings WHERE (workspace_id <=> ?) AND `key` = ?',
            [$workspaceId, $key]
        );
        if (!$row) {
            return $default;
        }
        return json_decode($row['value_json'], true) ?? $default;
    }

    public static function put(?int $workspaceId, string $key, $value): void
    {
        DB::exec(
            'INSERT INTO settings (workspace_id, `key`, value_json, updated_at) VALUES (?,?,?,NOW())
             ON DUPLICATE KEY UPDATE value_json = VALUES(value_json), updated_at = NOW()',
            [$workspaceId, $key, json_encode($value, JSON_UNESCAPED_UNICODE)]
        );
    }
}
