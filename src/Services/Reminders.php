<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Mailer;
use App\Core\View;
use DateTimeImmutable;

/**
 * Daily study reminders at each user's chosen local hour:
 * in-app notification + browser push + (optional) email.
 */
final class Reminders
{
    public static function run(): array
    {
        $sent = ['checked' => 0, 'reminded' => 0, 'push' => 0, 'email' => 0];
        $users = DB::all(
            "SELECT DISTINCT u.* FROM users u JOIN paths p ON p.user_id = u.id AND p.status = 'active'
              WHERE u.status = 'active' AND u.reminders_enabled = 1"
        );
        foreach ($users as $user) {
            $sent['checked']++;
            $local = new DateTimeImmutable('now', PathService::tz($user));
            $today = $local->format('Y-m-d');
            if ((int) $local->format('G') < (int) $user['reminder_hour'] || $user['last_reminded_on'] === $today) {
                continue;
            }
            // Only on the days the user planned to study (their "if-then" plan).
            if (!in_array((int) $local->format('N'), CalendarFeed::studyDays($user), true)) {
                continue;
            }
            // Mark first so a crash or overlap never double-sends.
            $claimed = DB::run('UPDATE users SET last_reminded_on = ? WHERE id = ? AND (last_reminded_on IS NULL OR last_reminded_on <> ?)', [$today, $user['id'], $today])->rowCount();
            if ($claimed === 0) {
                continue;
            }
            $msg = self::message($user);
            if ($msg === null) {
                continue;
            }
            DB::insert('notifications', ['user_id' => $user['id'], 'title' => $msg['title'], 'body' => $msg['body'], 'url' => $msg['url'], 'created_at' => now_utc()]);
            $sent['reminded']++;
            $sent['push'] += WebPush::notifyUser((int) $user['id']);
            if ((int) $user['email_reminders'] === 1 && Mailer::enabled()) {
                $text = View::partial('emails/reminder', ['user' => $user, 'msg' => $msg]);
                if (Mailer::send($user['email'], $msg['title'], $text)) {
                    $sent['email']++;
                }
            }
        }
        DB::run('DELETE FROM notifications WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
        return $sent;
    }

    /** Build today's reminder text, or null if there is nothing worth saying. */
    public static function message(array $user): ?array
    {
        $path = PathService::current((int) $user['id']);
        if (!$path || $path['status'] !== 'active') {
            return null;
        }
        $due = PathService::dueSummary($user);
        $next = PathService::continueTask($path);
        $streak = PathService::streak($user);
        $todayCount = count($due['today']);

        if ($todayCount === 0 && $due['overdue'] === 0 && !$next) {
            return null;
        }
        $bits = [];
        if ($todayCount > 0) {
            $bits[] = $todayCount . ' task' . ($todayCount > 1 ? 's' : '') . ' due today';
        }
        if ($due['overdue'] > 0) {
            $bits[] = $due['overdue'] . ' overdue';
        }
        $title = $bits ? ucfirst(implode(', ', $bits)) : ($streak > 0 ? "Keep your $streak-day streak going" : 'Time for today\'s study session');
        $body = $next ? 'Next up: ' . mb_substr($next['title'], 0, 140) : 'Open your learning path to continue.';
        if ($streak > 0 && $bits) {
            $body .= " · 🔥 $streak-day streak";
        }
        return ['title' => mb_substr($title, 0, 120), 'body' => mb_substr($body, 0, 300), 'url' => '/paths/' . $path['id'] . ($next ? '#task-' . $next['id'] : '')];
    }

    /** Undelivered notifications for a user (used by the service worker and the open app). */
    public static function pending(int $userId, int $limit = 3): array
    {
        $rows = DB::all('SELECT id, title, body, url FROM notifications WHERE user_id = ? AND delivered_at IS NULL AND created_at > ? ORDER BY id DESC LIMIT ' . (int) $limit, [
            $userId, gmdate('Y-m-d H:i:s', time() - 2 * 86400),
        ]);
        if ($rows) {
            $ids = array_column($rows, 'id');
            DB::run('UPDATE notifications SET delivered_at = ? WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', [now_utc(), ...$ids]);
        }
        return array_map(static fn ($r) => ['title' => $r['title'], 'body' => $r['body'], 'url' => $r['url']], $rows);
    }
}
