<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AI\AiManager;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\Careers;
use App\Services\PathService;
use App\Services\ReportBuilder;
use App\Services\ResourceCatalog;
use DateTimeImmutable;

final class AnalysisController extends Controller
{
    public function create(): void
    {
        $user = $this->user();
        $usedToday = (int) DB::value('SELECT COUNT(*) FROM reports WHERE user_id = ? AND created_at >= ?', [$user['id'], gmdate('Y-m-d H:i:s', time() - 86400)]);
        $primary = AiManager::status()[0] ?? null;
        Response::view('reports/create', [
            'title' => 'New analysis',
            'user' => $user,
            'groups' => Careers::grouped(),
            'fields' => Careers::FIELDS,
            'links' => ReportBuilder::userLinks($user),
            'limit' => env_int('AI_DAILY_ANALYSES_PER_USER', 5),
            'usedToday' => $usedToday,
            'aiReady' => $primary && $primary['configured'],
        ]);
    }

    public function store(): void
    {
        $user = $this->user();
        [$role, $field, $roleError] = Careers::fromForm(Request::str('target_role', 80), Request::str('custom_role', 80), Request::str('career_field', 40));
        $months = Request::int('months', 3);
        $hours = Request::int('hours_per_week', (int) $user['hours_per_week']);
        $hasLinks = !empty($user['linkedin_url']) || !empty($user['portfolio_url']) || ReportBuilder::userLinks($user) !== [];
        $use = [
            'github' => Request::str('use_github') === '1' && !empty($user['github_username']),
            'cv' => Request::str('use_cv') === '1' && mb_strlen((string) $user['profile_text']) >= 50,
            'linkedin' => Request::str('use_linkedin') === '1' && mb_strlen((string) ($user['linkedin_text'] ?? '')) >= 50,
            'links' => Request::str('use_links') === '1' && $hasLinks,
        ];

        $errors = [];
        if ($role === null) {
            $errors[] = $roleError ?? 'Please choose a target role.';
        }
        if ($months < 1 || $months > 12) {
            $errors[] = 'Choose between 1 and 12 months.';
        }
        if ($hours < 1 || $hours > 60) {
            $errors[] = 'Hours per week must be between 1 and 60.';
        }
        $limit = env_int('AI_DAILY_ANALYSES_PER_USER', 5);
        $used = (int) DB::value('SELECT COUNT(*) FROM reports WHERE user_id = ? AND created_at >= ?', [$user['id'], gmdate('Y-m-d H:i:s', time() - 86400)]);
        if ($used >= $limit) {
            $errors[] = "You can run $limit analyses per 24 hours. Please try again later.";
        }
        $running = DB::value("SELECT id FROM reports WHERE user_id = ? AND status IN ('queued','building') AND created_at > ?", [$user['id'], gmdate('Y-m-d H:i:s', time() - 3600)]);
        if ($running) {
            Response::redirect('/reports/' . $running);
        }
        if ($errors) {
            $this->back($errors, '/analyze');
        }
        // Remember the chosen role/hours on the profile.
        DB::update('users', ['target_role' => $role, 'career_field' => $field, 'hours_per_week' => $hours, 'updated_at' => now_utc()], 'id = ?', [$user['id']]);
        $id = ReportBuilder::create($user, $role, $field, $months, $hours, $use);
        Response::redirect('/reports/' . $id);
    }

    public function index(): void
    {
        $user = $this->user();
        $reports = DB::all('SELECT id, status, target_role, months, readiness_score, projected_score, level, github_score, profile_score, created_at FROM reports WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$user['id']]);
        Response::view('reports/index', ['title' => 'Your analyses', 'reports' => $reports]);
    }

    public function show(int $id): void
    {
        $user = $this->user();
        $report = $this->own($id, (int) $user['id']);
        $path = DB::one('SELECT id FROM paths WHERE report_id = ? AND user_id = ?', [$id, $user['id']]);
        $prev = DB::one("SELECT readiness_score, created_at FROM reports WHERE user_id = ? AND id < ? AND status = 'ready' AND target_role = ? ORDER BY id DESC LIMIT 1", [$user['id'], $id, $report['target_role']]);
        Response::view('reports/show', [
            'title' => $report['target_role'] . ' analysis',
            'report' => $report,
            'inputs' => json_decode($report['inputs_json'], true),
            'result' => $report['result_json'] ? json_decode($report['result_json'], true) : null,
            'path' => $path,
            'previous' => $prev,
            'catalog' => ResourceCatalog::all(),
            'today' => PathService::today($user),
        ]);
    }

    /** Called repeatedly by the report page while it is being built. */
    public function step(int $id): void
    {
        $user = $this->user();
        $this->own($id, (int) $user['id']);
        @set_time_limit(150);
        Response::json(['ok' => true] + ReportBuilder::advance($id));
    }

    public function start(int $id): void
    {
        $user = $this->user();
        $report = $this->own($id, (int) $user['id']);
        $existing = DB::value('SELECT id FROM paths WHERE report_id = ? AND user_id = ?', [$id, $user['id']]);
        if ($existing) {
            Response::redirect('/paths/' . $existing);
        }
        $start = Request::str('start_date', 10);
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        if (!$d || $d->format('Y-m-d') !== $start) {
            $start = PathService::today($user);
        }
        $pathId = PathService::importReport($user, $report, $start);
        $this->ok('Your learning path is ready. Every task is editable: rename, re-date, add or remove anything.', '/paths/' . $pathId);
    }

    public function delete(int $id): void
    {
        $user = $this->user();
        $this->own($id, (int) $user['id']);
        DB::run('DELETE FROM reports WHERE id = ? AND user_id = ?', [$id, $user['id']]);
        $this->ok('Analysis deleted.', '/reports');
    }

    private function own(int $id, int $userId): array
    {
        $r = DB::one('SELECT * FROM reports WHERE id = ? AND user_id = ?', [$id, $userId]);
        if (!$r) {
            Response::abort(404, 'That analysis does not exist.');
        }
        return $r;
    }
}
