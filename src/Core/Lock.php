<?php
declare(strict_types=1);

namespace App\Core;

/** Database-backed mutex (works without Redis / flock across PHP-FPM workers). */
final class Lock
{
    public static function acquire(string $name, int $ttlSeconds): bool
    {
        $now = now_utc();
        $until = gmdate('Y-m-d H:i:s', time() + $ttlSeconds);
        DB::run('INSERT IGNORE INTO app_locks (name, locked_until) VALUES (?, ?)', [$name, '1970-01-02 00:00:00']);
        return DB::run('UPDATE app_locks SET locked_until = ? WHERE name = ? AND locked_until < ?', [$until, $name, $now])->rowCount() === 1;
    }

    public static function release(string $name): void
    {
        DB::run('UPDATE app_locks SET locked_until = ? WHERE name = ?', ['1970-01-02 00:00:00', $name]);
    }
}
