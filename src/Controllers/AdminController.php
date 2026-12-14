<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AI\AiManager;
use App\Core\DB;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

final class AdminController extends Controller
{
    public function index(): void
    {
        $since = gmdate('Y-m-d H:i:s', time() - 86400);
        $since30 = gmdate('Y-m-d H:i:s', time() - 30 * 86400);
        $q = Request::query('q');
        $params = [];
        $where = '';
        if ($q !== '') {
            $where = 'WHERE u.email LIKE ? OR u.name LIKE ? OR u.github_username LIKE ?';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params = [$like, $like, $like];
        }
        Response::view('admin/index', [
            'title' => 'Admin',
            'q' => $q,
            'stats' => [
                'users' => (int) DB::value('SELECT COUNT(*) FROM users'),
                'new_30d' => (int) DB::value('SELECT COUNT(*) FROM users WHERE created_at >= ?', [$since30]),
                'active_paths' => (int) DB::value("SELECT COUNT(*) FROM paths WHERE status = 'active'"),
                'reports_24h' => (int) DB::value('SELECT COUNT(*) FROM reports WHERE created_at >= ?', [$since]),
                'ai_calls_24h' => (int) DB::value('SELECT COUNT(*) FROM ai_usage WHERE created_at >= ?', [$since]),
                'ai_fail_24h' => (int) DB::value('SELECT COUNT(*) FROM ai_usage WHERE created_at >= ? AND success = 0', [$since]),
                'tokens_24h' => (int) DB::value('SELECT COALESCE(SUM(prompt_tokens + completion_tokens), 0) FROM ai_usage WHERE created_at >= ?', [$since]),
                'push_devices' => (int) DB::value('SELECT COUNT(*) FROM push_subscriptions'),
            ],
            'providers' => AiManager::status(),
            'errors' => DB::all('SELECT provider, model, error, created_at FROM ai_usage WHERE success = 0 ORDER BY id DESC LIMIT 8'),
            'users' => DB::all("SELECT u.id, u.email, u.name, u.role, u.status, u.email_verified_at, u.last_login_at, u.created_at,
                    u.google_sub, u.avatar_url, u.github_username, u.target_role, u.login_count,
                    (SELECT COUNT(*) FROM reports r WHERE r.user_id = u.id) AS reports
                    FROM users u $where ORDER BY COALESCE(u.last_login_at, u.created_at) DESC LIMIT 100", $params),
            'signins' => DB::all('SELECT e.method, e.ip, e.user_agent, e.created_at, u.id AS user_id, u.name, u.email, u.avatar_url
                    FROM login_events e JOIN users u ON u.id = e.user_id ORDER BY e.id DESC LIMIT 25'),
            'signins24' => (int) DB::value('SELECT COUNT(DISTINCT user_id) FROM login_events WHERE created_at >= ?', [$since]),
            'googleUsers' => (int) DB::value('SELECT COUNT(*) FROM users WHERE google_sub IS NOT NULL'),
            'brokenLinks' => DB::all('SELECT slug, title, url, last_status, last_checked_at FROM resources WHERE is_active = 1 AND (last_status = 0 OR last_status >= 400) ORDER BY slug'),
        ]);
    }

    /** Read-only profile of one user: public details, progress and sign-in history. */
    public function showUser(int $id): void
    {
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
        if (!$u) {
            Response::abort(404, 'No such user.');
        }
        $path = \App\Services\PathService::current($id);
        Response::view('admin/user', [
            'title' => $u['name'] . ' (admin)',
            'u' => $u,
            'reports' => DB::all('SELECT id, status, target_role, months, readiness_score, github_score, profile_score, provider, created_at FROM reports WHERE user_id = ? ORDER BY id DESC LIMIT 10', [$id]),
            'path' => $path,
            'stats' => $path ? \App\Services\PathService::stats($path) : null,
            'streak' => \App\Services\PathService::streak($u),
            'signins' => DB::all('SELECT method, ip, user_agent, created_at FROM login_events WHERE user_id = ? ORDER BY id DESC LIMIT 30', [$id]),
            'devices' => (int) DB::value('SELECT COUNT(*) FROM push_subscriptions WHERE user_id = ?', [$id]),
            'aiCalls' => (int) DB::value('SELECT COUNT(*) FROM ai_usage WHERE user_id = ?', [$id]),
        ]);
    }

    public function toggleUser(int $id): void
    {
        $admin = $this->user();
        if ($id === (int) $admin['id']) {
            $this->back(['You cannot disable your own account.'], '/admin');
        }
        $u = DB::one('SELECT status, email FROM users WHERE id = ?', [$id]);
        if (!$u) {
            Response::abort(404);
        }
        $new = $u['status'] === 'active' ? 'disabled' : 'active';
        // bump session_version so a disabled user is signed out immediately
        DB::run('UPDATE users SET status = ?, session_version = session_version + 1 WHERE id = ?', [$new, $id]);
        Logger::info('Admin changed user status', ['admin' => $admin['id'], 'user' => $id, 'status' => $new]);
        $this->ok("Account {$u['email']} is now $new.", '/admin');
    }
}
