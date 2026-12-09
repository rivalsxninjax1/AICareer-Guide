<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Services\Reminders;
use App\Services\WebPush;

final class PushController extends Controller
{
    public function key(): void
    {
        Response::json(['ok' => true, 'key' => WebPush::keys()['public']]);
    }

    public function subscribe(): void
    {
        $user = $this->user();
        $sub = Request::json()['subscription'] ?? null;
        $endpoint = is_array($sub) ? (string) ($sub['endpoint'] ?? '') : '';
        if (!WebPush::validEndpoint($endpoint)) {
            Response::json(['ok' => false, 'error' => 'This browser\'s push service is not supported.'], 422);
        }
        $count = (int) DB::value('SELECT COUNT(*) FROM push_subscriptions WHERE user_id = ?', [$user['id']]);
        if ($count >= 10) {
            DB::run('DELETE FROM push_subscriptions WHERE user_id = ? ORDER BY COALESCE(last_used_at, created_at) LIMIT 1', [$user['id']]);
        }
        $hash = hash('sha256', $endpoint);
        DB::run(
            'INSERT INTO push_subscriptions (user_id, endpoint, endpoint_hash, p256dh, auth_secret, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE user_id = ?, p256dh = ?, auth_secret = ?, user_agent = ?',
            [
                $user['id'], $endpoint, $hash,
                mb_substr((string) ($sub['keys']['p256dh'] ?? ''), 0, 255), mb_substr((string) ($sub['keys']['auth'] ?? ''), 0, 255),
                mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255), now_utc(),
                $user['id'], mb_substr((string) ($sub['keys']['p256dh'] ?? ''), 0, 255), mb_substr((string) ($sub['keys']['auth'] ?? ''), 0, 255), mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]
        );
        Response::json(['ok' => true]);
    }

    public function unsubscribe(): void
    {
        $user = $this->user();
        $endpoint = (string) (Request::json()['endpoint'] ?? '');
        $id = Request::int('id');
        if ($endpoint !== '') {
            DB::run('DELETE FROM push_subscriptions WHERE user_id = ? AND endpoint_hash = ?', [$user['id'], hash('sha256', $endpoint)]);
        } elseif ($id > 0) {
            DB::run('DELETE FROM push_subscriptions WHERE user_id = ? AND id = ?', [$user['id'], $id]);
        }
        if (Request::wantsJson()) {
            Response::json(['ok' => true]);
        }
        $this->ok('Device removed.', '/settings');
    }

    /** Send a test notification to all of this user's devices. */
    public function test(): void
    {
        $user = $this->user();
        if (!RateLimiter::hit('pushtest:' . $user['id'], 5, 3600)) {
            Response::json(['ok' => false, 'error' => 'Please wait a bit before sending another test.'], 429);
        }
        DB::insert('notifications', ['user_id' => $user['id'], 'title' => 'Notifications are on ✅', 'body' => 'This is how your daily study reminder will look.', 'url' => '/dashboard', 'created_at' => now_utc()]);
        $n = WebPush::notifyUser((int) $user['id']);
        Response::json(['ok' => true, 'sent' => $n]);
    }

    /**
     * Called by the service worker when a push arrives. Authenticated by the secret
     * subscription endpoint (no cookies needed, so it works even after the session expires).
     */
    public function pending(): void
    {
        $endpoint = (string) (Request::json()['endpoint'] ?? '');
        if (!RateLimiter::hit('pending:' . Request::ip(), 60, 600) || $endpoint === '') {
            Response::json(['ok' => false, 'notifications' => []], 429);
        }
        $sub = DB::one('SELECT user_id FROM push_subscriptions WHERE endpoint_hash = ?', [hash('sha256', $endpoint)]);
        if (!$sub) {
            Response::json(['ok' => false, 'notifications' => []], 404);
        }
        Response::json(['ok' => true, 'notifications' => Reminders::pending((int) $sub['user_id'])]);
    }

    /** While the app is open: show any reminders that were not delivered by push. */
    public function inApp(): void
    {
        $user = $this->user();
        Response::json(['ok' => true, 'notifications' => Reminders::pending((int) $user['id'])]);
    }
}
