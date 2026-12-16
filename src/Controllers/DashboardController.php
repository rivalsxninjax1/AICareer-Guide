<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Response;
use App\Services\PathService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->user();
        $path = PathService::current((int) $user['id']);
        $continue = $path ? PathService::continueTask($path) : null;
        $latest = DB::one('SELECT id, status, target_role, readiness_score, projected_score, level, github_score, profile_score, created_at FROM reports WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$user['id']]);
        $history = DB::all("SELECT readiness_score, created_at FROM reports WHERE user_id = ? AND status = 'ready' ORDER BY id DESC LIMIT 6", [$user['id']]);

        $setup = [
            'profile' => !empty($user['github_username']) || mb_strlen((string) $user['profile_text']) >= 50 || mb_strlen((string) ($user['linkedin_text'] ?? '')) >= 50 || !empty($user['portfolio_url']) || !empty($user['target_role']),
            'analysis' => (bool) DB::value("SELECT 1 FROM reports WHERE user_id = ? AND status = 'ready' LIMIT 1", [$user['id']]),
            'path' => (bool) $path,
            'reminders' => (bool) DB::value('SELECT 1 FROM push_subscriptions WHERE user_id = ? LIMIT 1', [$user['id']]) || (int) $user['email_reminders'] === 1,
        ];

        Response::view('pages/dashboard', [
            'title' => 'Dashboard',
            'user' => $user,
            'path' => $path,
            'stats' => $path ? PathService::stats($path) : null,
            'modules' => $path ? PathService::tree($path) : [],
            'continue' => $continue,
            'next' => $path ? PathService::upNext($path, 3, $continue['id'] ?? null) : [],
            'due' => PathService::dueSummary($user),
            'streak' => PathService::streak($user),
            'activity' => PathService::activity($user, 14),
            'latest' => $latest,
            'history' => array_reverse($history),
            'setup' => $setup,
        ]);
    }
}
