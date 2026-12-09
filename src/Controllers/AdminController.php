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
            $where = 'WHERE email LIKE ? OR name LIKE ?';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params = [$like, $like];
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
            'users' => DB::all("SELECT id, email, name, role, status, email_verified_at, last_login_at, created_at,
                    (SELECT COUNT(*) FROM reports r WHERE r.user_id = users.id) AS reports
                    FROM users $where ORDER BY id DESC LIMIT 100", $params),
            'brokenLinks' => DB::all('SELECT slug, title, url, last_status, last_checked_at FROM resources WHERE is_active = 1 AND (last_status = 0 OR last_status >= 400) ORDER BY slug'),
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
