<?php
declare(strict_types=1);

namespace App\Core;

/** Fixed-window rate limiter stored in the database (works on any host). */
final class RateLimiter
{
    /** Returns true if the action is allowed (and counts it). */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $k = substr(hash('sha256', $key), 0, 64);
        $now = time();
        $row = DB::one('SELECT hits, window_start FROM rate_limits WHERE rkey = ?', [$k]);
        if (!$row || $now - (int) $row['window_start'] >= $windowSeconds) {
            DB::run(
                'INSERT INTO rate_limits (rkey, hits, window_start) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE hits = 1, window_start = ?',
                [$k, $now, $now]
            );
            return true;
        }
        if ((int) $row['hits'] >= $max) {
            return false;
        }
        DB::run('UPDATE rate_limits SET hits = hits + 1 WHERE rkey = ?', [$k]);
        return true;
    }

    public static function tooMany(string $key, int $max, int $windowSeconds): bool
    {
        $k = substr(hash('sha256', $key), 0, 64);
        $row = DB::one('SELECT hits, window_start FROM rate_limits WHERE rkey = ?', [$k]);
        return $row && (time() - (int) $row['window_start'] < $windowSeconds) && (int) $row['hits'] >= $max;
    }

    public static function clear(string $key): void
    {
        DB::run('DELETE FROM rate_limits WHERE rkey = ?', [substr(hash('sha256', $key), 0, 64)]);
    }

    public static function prune(): void
    {
        DB::run('DELETE FROM rate_limits WHERE window_start < ?', [time() - 86400 * 2]);
    }
}
