<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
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
