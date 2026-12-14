<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use DateTimeImmutable;

/**
 * Private iCalendar (.ics) feed: recurring study sessions on the user's study days
 * plus every unfinished task on its due date. Subscribe once in Google Calendar,
 * Apple Calendar or Outlook and it stays in sync.
 */
final class CalendarFeed
{
    private const DAYS = [1 => 'MO', 2 => 'TU', 3 => 'WE', 4 => 'TH', 5 => 'FR', 6 => 'SA', 7 => 'SU'];

    public static function studyDays(array $user): array
    {
        $days = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($user['study_days'] ?? ''))), static fn ($d) => $d >= 1 && $d <= 7)));
        sort($days);
        return $days ?: [1, 2, 3, 4, 5, 6, 7];
    }

    public static function build(array $user): string
    {
        $host = parse_url(app_url(), PHP_URL_HOST) ?: 'localhost';
        $tz = PathService::tz($user)->getName();
        $now = gmdate('Ymd\THis\Z');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//AICareer Guide//Learning Path//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::esc(app_name() . ' study plan'),
            'X-WR-TIMEZONE:' . $tz,
            'REFRESH-INTERVAL;VALUE=DURATION:PT6H',
            'X-PUBLISHED-TTL:PT6H',
        ];

        $path = PathService::current((int) $user['id']);
        if ($path && $path['status'] === 'active') {
            // Recurring study session = the "if-then plan": on these days, at this time, I study.
            $start = max($path['start_date'], PathService::today($user));
            $first = new DateTimeImmutable($start . sprintf(' %02d:00:00', (int) $user['reminder_hour']));
            $byday = implode(',', array_map(static fn ($d) => self::DAYS[$d], self::studyDays($user)));
            $until = (new DateTimeImmutable($path['end_date']))->format('Ymd') . 'T235959Z';
            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                'UID:study-' . $path['id'] . '@' . $host,
                'DTSTAMP:' . $now,
                'DTSTART;TZID=' . $tz . ':' . $first->format('Ymd\THis'),
                'DURATION:PT1H',
                'RRULE:FREQ=WEEKLY;BYDAY=' . $byday . ';UNTIL=' . $until,
                'SUMMARY:' . self::esc('Study: ' . $path['title']),
                'DESCRIPTION:' . self::esc('Open your next task: ' . app_url('/paths/' . $path['id'])),
                'URL:' . app_url('/paths/' . $path['id']),
                'END:VEVENT',
            ]);

            $tasks = DB::all(
                "SELECT t.* FROM tasks t WHERE t.path_id = ? AND t.status <> 'done' AND t.due_date IS NOT NULL ORDER BY t.due_date, t.id LIMIT 500",
                [$path['id']]
            );
            foreach ($tasks as $t) {
                $d = new DateTimeImmutable($t['due_date']);
                $links = array_map(static fn ($r) => $r['title'] . ': ' . $r['url'], DB::all('SELECT title, url FROM task_resources WHERE task_id = ? LIMIT 3', [$t['id']]));
                $desc = trim(($t['description'] ? $t['description'] . "\n\n" : '') . implode("\n", $links) . "\n\n" . app_url('/paths/' . $path['id'] . '#task-' . $t['id']));
                $lines = array_merge($lines, [
                    'BEGIN:VEVENT',
                    'UID:task-' . $t['id'] . '@' . $host,
                    'DTSTAMP:' . $now,
                    'DTSTART;VALUE=DATE:' . $d->format('Ymd'),
                    'DTEND;VALUE=DATE:' . $d->modify('+1 day')->format('Ymd'),
                    'SUMMARY:' . self::esc('Due: ' . $t['title'] . ' (' . rtrim(rtrim((string) $t['estimated_hours'], '0'), '.') . ' h)'),
                    'DESCRIPTION:' . self::esc($desc),
                    'URL:' . app_url('/paths/' . $path['id'] . '#task-' . $t['id']),
                    'TRANSP:TRANSPARENT',
                    'END:VEVENT',
                ]);
            }
        }
        $lines[] = 'END:VCALENDAR';
        return implode("\r\n", array_map([self::class, 'fold'], $lines)) . "\r\n";
    }

    /** RFC 5545 text escaping. */
    private static function esc(string $s): string
    {
        $s = str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', ''], $s);
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $s) ?? '';
    }

    /** Fold lines longer than 75 octets without splitting UTF-8 characters. */
    private static function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }
        $out = '';
        $cur = '';
        foreach (mb_str_split($line) as $ch) {
            if (strlen($cur) + strlen($ch) > ($out === '' ? 75 : 74)) {
                $out .= ($out === '' ? '' : "\r\n ") . $cur;
                $cur = '';
            }
            $cur .= $ch;
        }
        return $out . "\r\n " . $cur;
    }
}
