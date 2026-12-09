<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\CareerAnalyzer;
use App\Services\PathService;
use DateTimeImmutable;

final class PathController extends Controller
{
    public function index(): void
    {
        $user = $this->user();
        $paths = DB::all("SELECT * FROM paths WHERE user_id = ? ORDER BY FIELD(status, 'active','paused','completed','archived'), updated_at DESC", [$user['id']]);
        foreach ($paths as &$p) {
            $p['stats'] = PathService::stats($p);
        }
        unset($p);
        Response::view('paths/index', ['title' => 'Learning paths', 'paths' => $paths]);
    }

    public function show(int $id): void
    {
        $user = $this->user();
        $path = $this->own($id, (int) $user['id']);
        $continue = PathService::continueTask($path);
        Response::view('paths/show', [
            'title' => $path['title'],
            'user' => $user,
            'path' => $path,
            'stats' => PathService::stats($path),
            'modules' => PathService::tree($path),
            'continue' => $continue,
            'next' => PathService::upNext($path, 3, $continue['id'] ?? null),
            'today' => PathService::today($user),
            'streak' => PathService::streak($user),
            'types' => CareerAnalyzer::TASK_TYPES,
        ]);
    }

    public function update(int $id): void
    {
        $user = $this->user();
        $path = $this->own($id, (int) $user['id']);
        $title = Request::str('title', 160);
        $status = Request::str('status', 20);
        $data = ['updated_at' => now_utc()];
        if ($title !== '') {
            $data['title'] = $title;
        }
        if (in_array($status, ['active', 'paused', 'archived'], true)) {
            if ($status === 'active') {
                DB::run("UPDATE paths SET status = 'paused' WHERE user_id = ? AND status = 'active' AND id <> ?", [$user['id'], $id]);
            }
            $data['status'] = $status;
        }
        DB::update('paths', $data, 'id = ? AND user_id = ?', [$path['id'], $user['id']]);
        $this->ok('Path updated.', '/paths/' . $id);
    }

    public function reschedule(int $id): void
    {
        $user = $this->user();
        $path = $this->own($id, (int) $user['id']);
        $from = Request::str('from_date', 10);
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        if (!$d || $d->format('Y-m-d') !== $from) {
            $from = PathService::today($user);
        }
        $hours = Request::int('hours_per_week', (int) $path['hours_per_week']);
        $n = PathService::reschedule($path, $from, $hours);
        $this->ok("Rescheduled $n remaining tasks at $hours h/week starting " . nice_date($from) . '.', '/paths/' . $id);
    }

    public function delete(int $id): void
    {
        $user = $this->user();
        $this->own($id, (int) $user['id']);
        DB::run('DELETE FROM paths WHERE id = ? AND user_id = ?', [$id, $user['id']]);
        $this->ok('Learning path deleted.', '/paths');
    }

    public function renameModule(int $id): void
    {
        $user = $this->user();
        $m = DB::one('SELECT m.* FROM modules m JOIN paths p ON p.id = m.path_id WHERE m.id = ? AND p.user_id = ?', [$id, $user['id']]);
        if (!$m) {
            Response::abort(404);
        }
        $title = Request::str('title', 160);
        if ($title !== '') {
            DB::update('modules', ['title' => $title, 'goal' => Request::str('goal', 500)], 'id = ?', [$id]);
        }
        $this->ok('Module updated.', '/paths/' . $m['path_id'] . '#module-' . $id);
    }

    public function renameUnit(int $id): void
    {
        $user = $this->user();
        $u = DB::one('SELECT u.* FROM units u JOIN paths p ON p.id = u.path_id WHERE u.id = ? AND p.user_id = ?', [$id, $user['id']]);
        if (!$u) {
            Response::abort(404);
        }
        $title = Request::str('title', 160);
        if ($title !== '') {
            DB::update('units', ['title' => $title, 'focus' => Request::str('focus', 500)], 'id = ?', [$id]);
        }
        $this->ok('Week updated.', '/paths/' . $u['path_id'] . '#unit-' . $id);
    }

    private function own(int $id, int $userId): array
    {
        $p = PathService::find($userId, $id);
        if (!$p) {
            Response::abort(404, 'That learning path does not exist.');
        }
        return $p;
    }
}
