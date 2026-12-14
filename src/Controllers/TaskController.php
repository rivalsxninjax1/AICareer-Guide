<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AI\AiException;
use App\AI\AiManager;
use App\Core\DB;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Services\CareerAnalyzer;
use App\Services\PathService;
use App\Services\ResourceCatalog;
use DateTimeImmutable;

final class TaskController extends Controller
{
    /** AJAX: set status (todo | in_progress | done). Returns fresh progress numbers. */
    public function status(int $id): void
    {
        $user = $this->user();
        $task = $this->own($id, (int) $user['id']);
        $status = Request::str('status', 20);
        if (!in_array($status, ['todo', 'in_progress', 'done'], true)) {
            Response::json(['ok' => false, 'error' => 'Invalid status'], 422);
        }
        PathService::setStatus($user, $task, $status);
        $path = PathService::find((int) $user['id'], (int) $task['path_id']);
        $unitTasks = DB::all('SELECT estimated_hours, status FROM tasks WHERE unit_id = ?', [$task['unit_id']]);
        $moduleId = (int) DB::value('SELECT module_id FROM units WHERE id = ?', [$task['unit_id']]);
        $moduleTasks = DB::all('SELECT t.estimated_hours, t.status FROM tasks t JOIN units u ON u.id = t.unit_id WHERE u.module_id = ?', [$moduleId]);
        if (Request::wantsJson()) {
            Response::json([
                'ok' => true,
                'status' => $status,
                'path' => PathService::stats($path) + ['status' => $path['status']],
                'unit' => ['id' => (int) $task['unit_id']] + PathService::progressOf($unitTasks),
                'module' => ['id' => $moduleId] + PathService::progressOf($moduleTasks),
                'streak' => PathService::streak($user),
            ]);
        }
        Response::back('/paths/' . $task['path_id']);
    }

    public function update(int $id): void
    {
        $user = $this->user();
        $task = $this->own($id, (int) $user['id']);
        [$data, $errors] = $this->validated();
        if ($errors) {
            $this->back($errors, '/paths/' . $task['path_id'] . '#task-' . $id);
        }
        $data['notes'] = Request::str('notes', 5000) ?: null;
        // Optional: move the task to another week of the same path.
        $unitId = Request::int('unit_id', (int) $task['unit_id']);
        if ($unitId !== (int) $task['unit_id']) {
            $ok = DB::value('SELECT id FROM units WHERE id = ? AND path_id = ?', [$unitId, $task['path_id']]);
            if ($ok) {
                $data['unit_id'] = $unitId;
                $data['position'] = (int) DB::value('SELECT COALESCE(MAX(position), 0) + 1 FROM tasks WHERE unit_id = ?', [$unitId]);
            }
        }
        DB::update('tasks', $data + ['updated_at' => now_utc()], 'id = ? AND user_id = ?', [$id, $user['id']]);
        $this->ok('Task saved.', '/paths/' . $task['path_id'] . '#task-' . $id);
    }

    public function store(int $unitId): void
    {
        $user = $this->user();
        $unit = DB::one('SELECT u.* FROM units u JOIN paths p ON p.id = u.path_id WHERE u.id = ? AND p.user_id = ?', [$unitId, $user['id']]);
        if (!$unit) {
            Response::abort(404);
        }
        [$data, $errors] = $this->validated();
        if ($errors) {
            $this->back($errors, '/paths/' . $unit['path_id'] . '#unit-' . $unitId);
        }
        $pos = (int) DB::value('SELECT COALESCE(MAX(position), 0) + 1 FROM tasks WHERE unit_id = ?', [$unitId]);
        $taskId = DB::insert('tasks', $data + [
            'path_id' => $unit['path_id'],
            'unit_id' => $unitId,
            'user_id' => $user['id'],
            'position' => $pos,
            'is_custom' => 1,
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);
        $link = Request::str('link', 500);
        if ($link !== '' && is_https_url($link)) {
            DB::insert('task_resources', ['task_id' => $taskId, 'resource_id' => null, 'title' => mb_substr(parse_url($link, PHP_URL_HOST) ?: 'Link', 0, 200), 'url' => $link, 'provider' => 'Your link', 'kind' => 'article']);
        } elseif ($data['title'] !== '') {
            foreach (array_slice(ResourceCatalog::searchLinks($data['title']), 0, 1) as $l) {
                DB::insert('task_resources', ['task_id' => $taskId, 'resource_id' => null] + $l);
            }
        }
        DB::run("UPDATE paths SET status = 'active' WHERE id = ? AND status = 'completed'", [$unit['path_id']]);
        $this->ok('Task added.', '/paths/' . $unit['path_id'] . '#task-' . $taskId);
    }

    /** AI coach for one task (cached per task; regenerated only on request). */
    public function coach(int $id): void
    {
        $user = $this->user();
        $task = $this->own($id, (int) $user['id']);
        $fresh = Request::str('refresh') === '1';
        if ($task['coach_json'] && !$fresh) {
            Response::json(['ok' => true, 'coach' => json_decode($task['coach_json'], true), 'cached' => true]);
        }
        $limit = env_int('AI_DAILY_COACH_PER_USER', 25);
        if (!RateLimiter::hit('coach:' . $user['id'], $limit, 86400)) {
            Response::json(['ok' => false, 'error' => "You've used today's $limit coach answers. Try again tomorrow."], 429);
        }
        $ctx = DB::one('SELECT u.title AS unit_title, m.title AS module_title, p.target_role FROM units u JOIN modules m ON m.id = u.module_id JOIN paths p ON p.id = u.path_id WHERE u.id = ?', [$task['unit_id']]);
        $task['resources'] = DB::all('SELECT title, provider FROM task_resources WHERE task_id = ?', [$id]);
        [$system, $prompt] = CareerAnalyzer::coachPrompt($task, $ctx, $ctx['target_role']);
        @set_time_limit(120);
        try {
            $res = AiManager::json($system, $prompt, [CareerAnalyzer::class, 'validateCoach'], [
                'purpose' => 'coach', 'schema' => CareerAnalyzer::coachSchema(), 'max_tokens' => 1800, 'context' => [],
            ], (int) $user['id'], null);
        } catch (AiException $e) {
            $msg = $e->kind === 'rate_limit' ? 'The AI is busy right now. Try again in ' . ($e->retryAfter ?? 30) . ' seconds.' : $e->getMessage();
            Response::json(['ok' => false, 'error' => $msg], $e->kind === 'rate_limit' ? 429 : 503);
        }
        DB::update('tasks', ['coach_json' => json_encode($res['data'], JSON_UNESCAPED_UNICODE), 'coach_at' => now_utc()], 'id = ?', [$id]);
        Response::json(['ok' => true, 'coach' => $res['data'], 'cached' => false]);
    }

    public function delete(int $id): void
    {
        $user = $this->user();
        $task = $this->own($id, (int) $user['id']);
        DB::run('DELETE FROM tasks WHERE id = ? AND user_id = ?', [$id, $user['id']]);
        $this->ok('Task removed.', '/paths/' . $task['path_id'] . '#unit-' . $task['unit_id']);
    }

    private function validated(): array
    {
        $errors = [];
        $title = Request::str('title', 200);
        $type = Request::str('type', 20);
        $hours = (float) str_replace(',', '.', Request::str('estimated_hours', 6, '1'));
        $due = Request::str('due_date', 10);
        if (mb_strlen($title) < 2) {
            $errors[] = 'Give the task a title.';
        }
        if (!in_array($type, CareerAnalyzer::TASK_TYPES, true)) {
            $type = 'practice';
        }
        if ($hours < 0.5 || $hours > 100) {
            $errors[] = 'Estimated hours must be between 0.5 and 100.';
        }
        if ($due !== '') {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $due);
            if (!$d || $d->format('Y-m-d') !== $due) {
                $errors[] = 'Invalid due date.';
            }
        }
        return [[
            'title' => $title,
            'description' => Request::str('description', 2000) ?: null,
            'type' => $type,
            'estimated_hours' => round($hours * 2) / 2,
            'due_date' => $due !== '' ? $due : null,
        ], $errors];
    }

    private function own(int $id, int $userId): array
    {
        $t = PathService::task($userId, $id);
        if (!$t) {
            Response::abort(404, 'That task does not exist.');
        }
        return $t;
    }
}
