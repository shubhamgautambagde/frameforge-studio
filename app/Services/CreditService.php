<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;

/**
 * Credit ledger. Reservation deducts inside a row lock; release adds back on
 * failure/cancel; settlement records the charge. Balance mutations join any
 * caller-open transaction so jobs and credits stay consistent.
 */
final class CreditService
{
    public static function balance(int $workspaceId): int
    {
        $row = DB::one('SELECT credits_balance FROM workspaces WHERE id = ?', [$workspaceId]);
        return (int) ($row['credits_balance'] ?? 0);
    }

    public static function canReserve(int $workspaceId, int $credits): bool
    {
        return self::balance($workspaceId) >= $credits;
    }

    /** @return bool false when insufficient credits; no side effect on failure. */
    public static function reserve(int $workspaceId, int $credits, string $eventType, string $refType, ?int $refId, ?int $userId = null): bool
    {
        if ($credits <= 0) {
            return true;
        }
        $own = !DB::pdo()->inTransaction();
        if ($own) {
            DB::pdo()->beginTransaction();
        }
        try {
            $row = DB::one('SELECT credits_balance FROM workspaces WHERE id = ? FOR UPDATE', [$workspaceId]);
            if (!$row || (int) $row['credits_balance'] < $credits) {
                if ($own) {
                    DB::pdo()->rollBack();
                }
                return false;
            }
            DB::exec('UPDATE workspaces SET credits_balance = credits_balance - ? WHERE id = ?', [$credits, $workspaceId]);
            self::event($workspaceId, $userId, $eventType . '.reserve', -$credits, $refType, $refId);
            if ($own) {
                DB::pdo()->commit();
            }
            return true;
        } catch (\Throwable $e) {
            if ($own) {
                DB::pdo()->rollBack();
            }
            throw $e;
        }
    }

    public static function release(int $workspaceId, int $credits, string $eventType, string $refType, ?int $refId, ?int $userId = null): void
    {
        if ($credits <= 0) {
            return;
        }
        $own = !DB::pdo()->inTransaction();
        if ($own) {
            DB::pdo()->beginTransaction();
        }
        DB::exec('UPDATE workspaces SET credits_balance = credits_balance + ? WHERE id = ?', [$credits, $workspaceId]);
        self::event($workspaceId, $userId, $eventType . '.release', $credits, $refType, $refId);
        if ($own) {
            DB::pdo()->commit();
        }
    }

    public static function settle(int $workspaceId, int $credits, string $eventType, string $refType, ?int $refId, ?int $userId = null): void
    {
        self::event($workspaceId, $userId, $eventType . '.charge', 0, $refType, $refId);
    }

    public static function grant(int $workspaceId, int $credits, string $reason, ?int $userId = null): void
    {
        DB::transaction(function () use ($workspaceId, $credits, $reason, $userId) {
            DB::exec('UPDATE workspaces SET credits_balance = credits_balance + ? WHERE id = ?', [$credits, $workspaceId]);
            self::event($workspaceId, $userId, $reason, $credits, 'grant', null);
        });
    }

    private static function event(int $workspaceId, ?int $userId, string $type, int $delta, string $refType, ?int $refId): void
    {
        DB::insert(
            'INSERT INTO usage_events (workspace_id, user_id, event_type, credits_delta, minutes_delta, ref_type, ref_id, created_at)
             VALUES (?,?,?,?,0,?,?,NOW())',
            [$workspaceId, $userId, $type, $delta, $refType, $refId]
        );
    }
}
