<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Lock;
use App\Core\Logger;
use App\Core\RateLimiter;
use Throwable;

final class Cron
{
    /** Everything periodic. Safe to run every few minutes; a lock prevents overlaps. */
    public static function run(): array
    {
        if (!Lock::acquire('cron', 600)) {
            return ['skipped' => 'another run is in progress'];
        }
        $out = [];
        try {
            $out['reports_advanced'] = ReportBuilder::advanceStale(5);
            $out['reminders'] = Reminders::run();
            GitHubAnalyzer::pruneCache();
            RateLimiter::prune();
            DB::run('DELETE FROM user_tokens WHERE expires_at < ?', [gmdate('Y-m-d H:i:s', time() - 7 * 86400)]);
            DB::run('DELETE FROM ai_usage WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 180 * 86400)]);
            DB::run('DELETE FROM login_events WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 90 * 86400)]);
        } catch (Throwable $e) {
            $out['error'] = Logger::exception($e);
        } finally {
            Lock::release('cron');
        }
        return $out;
    }

    /** CRON_MODE=web: run at most every 10 minutes, after the response has been sent. */
    public static function maybeRunFromWeb(): void
    {
        if (env('CRON_MODE', 'cron') !== 'web') {
            return;
        }
        $due = DB::value('SELECT locked_until FROM app_locks WHERE name = ?', ['webcron-tick']);
        if ($due && strtotime($due . ' UTC') > time()) {
            return;
        }
        if (!Lock::acquire('webcron-tick', 600)) {
            return;
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        ignore_user_abort(true);
        @set_time_limit(120);
        self::run();
        // keep the tick lock until it expires so we run at most every 10 minutes
    }
}
