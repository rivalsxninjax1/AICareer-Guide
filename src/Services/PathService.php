<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Learning paths (TryHackMe-style): path → modules (months) → units (weeks) → tasks.
 * Progress is weighted by estimated hours, so a 6-hour lab counts more than a 30-minute read.
 */
final class PathService
{
    // ── Dates ─────────────────────────────────────────────────────────────────────

    public static function tz(array $user): DateTimeZone
    {
        try {
            return new DateTimeZone($user['timezone'] ?: 'UTC');
        } catch (\Throwable) {
            return new DateTimeZone('UTC');
        }
    }

    public static function today(array $user): string
    {
        return (new DateTimeImmutable('now', self::tz($user)))->format('Y-m-d');
    }

    // ── Import ────────────────────────────────────────────────────────────────────

    /** One click: turn a finished report into an editable learning path with dated tasks. */
    public static function importReport(array $user, array $report, string $startDate): int
    {
        if ($report['status'] !== 'ready' || (int) $report['user_id'] !== (int) $user['id']) {
            throw new RuntimeException('This report is not ready yet.');
        }
        $out = json_decode((string) $report['result_json'], true);
        $start = new DateTimeImmutable($startDate);
        $months = count($out['roadmap']);
        $end = $start->modify('+' . ($months * 28 - 1) . ' days');
        $now = now_utc();

        return DB::transaction(static function () use ($user, $report, $out, $start, $end, $now): int {
            // One focused path at a time, like a "current path": pause the others.
            DB::run("UPDATE paths SET status = 'paused', updated_at = ? WHERE user_id = ? AND status = 'active'", [$now, $user['id']]);
            $pathId = DB::insert('paths', [
                'user_id' => $user['id'],
                'report_id' => $report['id'],
                'title' => $report['target_role'] . ' path',
                'target_role' => $report['target_role'],
                'status' => 'active',
                'baseline_score' => (int) $report['readiness_score'],
                'target_score' => (int) $report['projected_score'],
                'hours_per_week' => (int) $report['hours_per_week'],
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $weekNo = 0;
            foreach ($out['roadmap'] as $mi => $month) {
                $moduleId = DB::insert('modules', ['path_id' => $pathId, 'position' => $mi + 1, 'title' => $month['title'], 'goal' => $month['goal']]);
                foreach ($month['weeks'] as $wi => $week) {
                    $weekNo++;
                    $unitId = DB::insert('units', ['module_id' => $moduleId, 'path_id' => $pathId, 'position' => $wi + 1, 'title' => $week['title'], 'focus' => $week['focus']]);
                    $due = $start->modify('+' . ($weekNo * 7 - 1) . ' days')->format('Y-m-d');
                    foreach ($week['tasks'] ?? [] as $ti => $t) {
                        $taskId = DB::insert('tasks', [
                            'path_id' => $pathId,
                            'unit_id' => $unitId,
                            'user_id' => $user['id'],
                            'position' => $ti + 1,
                            'title' => $t['title'],
                            'description' => $t['description'],
                            'type' => $t['type'],
                            'estimated_hours' => $t['hours'],
                            'due_date' => $due,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        self::attachResources($taskId, $t['resources'] ?? [], $t['links'] ?? [], $t['search'] ?? $t['title'], $t['type']);
                    }
                }
            }
            self::log((int) $user['id'], $pathId, null, 'path_started', self::today($user));
            return $pathId;
        });
    }

    private static function attachResources(int $taskId, array $slugs, array $links, string $search, string $type = 'read'): void
    {
        $added = 0;
        foreach (array_slice($links, 0, 2) as $l) {
            if (!empty($l['url']) && WebLinks::trusted($l['url']) !== null) {
                DB::insert('task_resources', ['task_id' => $taskId, 'resource_id' => null, 'title' => mb_substr((string) ($l['title'] ?? $l['provider']), 0, 200), 'url' => $l['url'], 'provider' => mb_substr((string) ($l['provider'] ?? 'Free resource'), 0, 80), 'kind' => 'link']);
                $added++;
            }
        }
        foreach ($slugs as $slug) {
            $r = ResourceCatalog::find($slug);
            if ($r) {
                DB::insert('task_resources', ['task_id' => $taskId, 'resource_id' => $r['id'], 'title' => $r['title'], 'url' => $r['url'], 'provider' => $r['provider'], 'kind' => $r['kind']]);
                $added++;
            }
        }
        if ($added === 0 && !in_array($type, ['share', 'network', 'setup', 'apply'], true)) {
            foreach (array_slice(ResourceCatalog::searchLinks($search), 0, 1) as $l) {
                DB::insert('task_resources', ['task_id' => $taskId, 'resource_id' => null] + $l);
            }
        }
    }

    // ── Reading ───────────────────────────────────────────────────────────────────

    public static function find(int $userId, int $pathId): ?array
    {
        return DB::one('SELECT * FROM paths WHERE id = ? AND user_id = ?', [$pathId, $userId]);
    }

    public static function current(int $userId): ?array
    {
        return DB::one("SELECT * FROM paths WHERE user_id = ? AND status IN ('active','completed') ORDER BY status = 'active' DESC, COALESCE(last_activity_at, created_at) DESC LIMIT 1", [$userId]);
    }

    /** Full tree with progress at every level. */
    public static function tree(array $path): array
    {
        $modules = DB::all('SELECT * FROM modules WHERE path_id = ? ORDER BY position, id', [$path['id']]);
        $units = DB::all('SELECT * FROM units WHERE path_id = ? ORDER BY position, id', [$path['id']]);
        $tasks = DB::all('SELECT * FROM tasks WHERE path_id = ? ORDER BY position, id', [$path['id']]);
        $res = DB::all('SELECT tr.* FROM task_resources tr JOIN tasks t ON t.id = tr.task_id WHERE t.path_id = ? ORDER BY tr.id', [$path['id']]);

        $resByTask = [];
        foreach ($res as $r) {
            $resByTask[$r['task_id']][] = $r;
        }
        $tasksByUnit = [];
        foreach ($tasks as $t) {
            $t['resources'] = $resByTask[$t['id']] ?? [];
            $tasksByUnit[$t['unit_id']][] = $t;
        }
        $unitsByModule = [];
        foreach ($units as $u) {
            $u['tasks'] = $tasksByUnit[$u['id']] ?? [];
            $u['progress'] = self::progressOf($u['tasks']);
            $unitsByModule[$u['module_id']][] = $u;
        }
        foreach ($modules as &$m) {
            $m['units'] = $unitsByModule[$m['id']] ?? [];
            $all = array_merge(...array_map(static fn ($u) => $u['tasks'], $m['units'] ?: [['tasks' => []]]));
            $m['progress'] = self::progressOf($all);
        }
        unset($m);
        return $modules;
    }

    /** @param array<int,array> $tasks */
    public static function progressOf(array $tasks): array
    {
        $total = $done = 0.0;
        $count = $doneCount = 0;
        foreach ($tasks as $t) {
            $h = max(0.5, (float) $t['estimated_hours']);
            $total += $h;
            $count++;
            if ($t['status'] === 'done') {
                $done += $h;
                $doneCount++;
            }
        }
        return [
            'percent' => $total > 0 ? pct($done / $total * 100) : 0,
            'hours_total' => round($total, 1),
            'hours_done' => round($done, 1),
            'tasks_total' => $count,
            'tasks_done' => $doneCount,
        ];
    }

    public static function stats(array $path): array
    {
        $tasks = DB::all('SELECT estimated_hours, status FROM tasks WHERE path_id = ?', [$path['id']]);
        $p = self::progressOf($tasks);
        $p['readiness'] = (int) round($path['baseline_score'] + ($path['target_score'] - $path['baseline_score']) * $p['percent'] / 100);
        return $p;
    }

    /** "Where you left off": the last task you touched if unfinished, otherwise the next one in order. */
    public static function continueTask(array $path): ?array
    {
        if ($path['last_task_id']) {
            $t = DB::one("SELECT * FROM tasks WHERE id = ? AND path_id = ? AND status <> 'done'", [$path['last_task_id'], $path['id']]);
            if ($t) {
                return self::withContext($t);
            }
        }
        $next = self::upNext($path, 1);
        return $next[0] ?? null;
    }

    public static function upNext(array $path, int $limit = 3, ?int $excludeId = null): array
    {
        $rows = DB::all(
            "SELECT t.* FROM tasks t
               JOIN units u ON u.id = t.unit_id
               JOIN modules m ON m.id = u.module_id
              WHERE t.path_id = ? AND t.status <> 'done' AND t.id <> ?
              ORDER BY m.position, u.position, t.position, t.id
              LIMIT " . (int) $limit,
            [$path['id'], $excludeId ?? 0]
        );
        return array_map([self::class, 'withContext'], $rows);
    }

    private static function withContext(array $t): array
    {
        $ctx = DB::one('SELECT u.title AS unit_title, u.position AS unit_pos, m.title AS module_title, m.position AS module_pos FROM units u JOIN modules m ON m.id = u.module_id WHERE u.id = ?', [$t['unit_id']]);
        $t += $ctx ?: [];
        $t['resources'] = DB::all('SELECT * FROM task_resources WHERE task_id = ? ORDER BY id', [$t['id']]);
        return $t;
    }

    // ── Changes ───────────────────────────────────────────────────────────────────

    public static function task(int $userId, int $taskId): ?array
    {
        return DB::one('SELECT * FROM tasks WHERE id = ? AND user_id = ?', [$taskId, $userId]);
    }

    public static function setStatus(array $user, array $task, string $status): void
    {
        $now = now_utc();
        $fields = ['status' => $status, 'updated_at' => $now];
        if ($status === 'done') {
            $fields['completed_at'] = $now;
        } else {
            $fields['completed_at'] = null;
        }
        if ($status === 'in_progress' && !$task['started_at']) {
            $fields['started_at'] = $now;
        }
        DB::update('tasks', $fields, 'id = ? AND user_id = ?', [$task['id'], $user['id']]);
        DB::update('paths', ['last_task_id' => $task['id'], 'last_activity_at' => $now, 'updated_at' => $now], 'id = ?', [$task['path_id']]);
        self::log((int) $user['id'], (int) $task['path_id'], (int) $task['id'], $status === 'done' ? 'task_done' : 'task_' . $status, self::today($user));

        // Complete / re-open the path automatically.
        $open = (int) DB::value("SELECT COUNT(*) FROM tasks WHERE path_id = ? AND status <> 'done'", [$task['path_id']]);
        $path = DB::one('SELECT status FROM paths WHERE id = ?', [$task['path_id']]);
        if ($open === 0 && $path['status'] === 'active') {
            DB::update('paths', ['status' => 'completed'], 'id = ?', [$task['path_id']]);
            self::log((int) $user['id'], (int) $task['path_id'], null, 'path_completed', self::today($user));
        } elseif ($open > 0 && $path['status'] === 'completed') {
            DB::update('paths', ['status' => 'active'], 'id = ?', [$task['path_id']]);
        }
    }

    /** Spread remaining tasks over the coming weeks, starting from a date, using the weekly hour budget. */
    public static function reschedule(array $path, string $fromDate, int $hoursPerWeek): int
    {
        $hoursPerWeek = max(1, min(80, $hoursPerWeek));
        $tasks = DB::all(
            "SELECT t.id, t.estimated_hours FROM tasks t JOIN units u ON u.id = t.unit_id JOIN modules m ON m.id = u.module_id
              WHERE t.path_id = ? AND t.status <> 'done' ORDER BY m.position, u.position, t.position, t.id",
            [$path['id']]
        );
        $start = new DateTimeImmutable($fromDate);
        $perDay = $hoursPerWeek / 7;
        $cum = 0.0;
        $last = $start;
        foreach ($tasks as $t) {
            $cum += max(0.5, (float) $t['estimated_hours']);
            $days = max(0, (int) ceil($cum / $perDay) - 1);
            $last = $start->modify("+$days days");
            DB::update('tasks', ['due_date' => $last->format('Y-m-d'), 'updated_at' => now_utc()], 'id = ?', [$t['id']]);
        }
        DB::update('paths', ['hours_per_week' => $hoursPerWeek, 'end_date' => $last->format('Y-m-d'), 'updated_at' => now_utc()], 'id = ?', [$path['id']]);
        return count($tasks);
    }

    // ── Activity, streaks, reminders ──────────────────────────────────────────────

    public static function log(int $userId, ?int $pathId, ?int $taskId, string $action, string $localDate): void
    {
        DB::insert('activity_log', ['user_id' => $userId, 'path_id' => $pathId, 'task_id' => $taskId, 'action' => $action, 'local_date' => $localDate, 'created_at' => now_utc()]);
    }

    /** Consecutive days (ending today or yesterday) with at least one completed task. */
    public static function streak(array $user): int
    {
        $days = DB::all("SELECT DISTINCT local_date FROM activity_log WHERE user_id = ? AND action = 'task_done' AND local_date >= ? ORDER BY local_date DESC", [
            $user['id'],
            (new DateTimeImmutable(self::today($user)))->modify('-400 days')->format('Y-m-d'),
        ]);
        $set = array_flip(array_column($days, 'local_date'));
        $d = new DateTimeImmutable(self::today($user));
        if (!isset($set[$d->format('Y-m-d')])) {
            $d = $d->modify('-1 day');
        }
        $n = 0;
        while (isset($set[$d->format('Y-m-d')])) {
            $n++;
            $d = $d->modify('-1 day');
        }
        return $n;
    }

    /** Tasks completed per day for the last $days days (oldest first). */
    public static function activity(array $user, int $days = 14): array
    {
        $today = new DateTimeImmutable(self::today($user));
        $from = $today->modify('-' . ($days - 1) . ' days')->format('Y-m-d');
        $rows = DB::all("SELECT local_date, COUNT(*) c FROM activity_log WHERE user_id = ? AND action = 'task_done' AND local_date >= ? GROUP BY local_date", [$user['id'], $from]);
        $map = array_column($rows, 'c', 'local_date');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = $today->modify("-$i days");
            $out[] = ['date' => $d->format('Y-m-d'), 'label' => $d->format('D j'), 'count' => (int) ($map[$d->format('Y-m-d')] ?? 0)];
        }
        return $out;
    }

    public static function dueSummary(array $user): array
    {
        $today = self::today($user);
        $weekEnd = (new DateTimeImmutable($today))->modify('+6 days')->format('Y-m-d');
        $base = "FROM tasks t JOIN paths p ON p.id = t.path_id WHERE t.user_id = ? AND t.status <> 'done' AND p.status = 'active'";
        return [
            'overdue' => (int) DB::value("SELECT COUNT(*) $base AND t.due_date < ?", [$user['id'], $today]),
            'today' => DB::all("SELECT t.*, p.title AS path_title $base AND t.due_date = ? ORDER BY t.position LIMIT 10", [$user['id'], $today]),
            'week' => (int) DB::value("SELECT COUNT(*) $base AND t.due_date BETWEEN ? AND ?", [$user['id'], $today, $weekEnd]),
            'overdue_list' => DB::all("SELECT t.*, p.title AS path_title $base AND t.due_date < ? ORDER BY t.due_date LIMIT 5", [$user['id'], $today]),
        ];
    }
}
