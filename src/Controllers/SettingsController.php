<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class SettingsController extends Controller
{
    public function show(): void
    {
        $user = $this->user();
        Response::view('settings/index', [
            'title' => 'Settings',
            'user' => $user,
            'devices' => DB::all('SELECT id, user_agent, created_at, last_used_at FROM push_subscriptions WHERE user_id = ? ORDER BY id DESC', [$user['id']]),
            'mailEnabled' => Mailer::enabled(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function notifications(): void
    {
        $user = $this->user();
        $tz = Request::str('timezone', 64);
        if (!in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $tz = 'UTC';
        }
        $hour = max(0, min(23, Request::int('reminder_hour', 19)));
        DB::update('users', [
            'timezone' => $tz,
            'reminder_hour' => $hour,
            'reminders_enabled' => Request::str('reminders_enabled') === '1' ? 1 : 0,
            'email_reminders' => Request::str('email_reminders') === '1' ? 1 : 0,
            // let today's reminder fire again if the time was moved later
            'last_reminded_on' => null,
            'updated_at' => now_utc(),
        ], 'id = ?', [$user['id']]);
        $this->ok('Reminder settings saved.', '/settings');
    }

    public function password(): void
    {
        $user = $this->user();
        $current = Request::str('current_password', 200);
        $new = Request::str('password', 200);
        if (!password_verify($current, $user['password_hash'])) {
            $this->back(['Your current password is incorrect.'], '/settings#security');
        }
        if ($p = Auth::passwordProblem($new, $user['email'])) {
            $this->back(['New password: ' . $p], '/settings#security');
        }
        if ($new !== Request::str('password_confirmation', 200)) {
            $this->back(['The two new passwords do not match.'], '/settings#security');
        }
        DB::run('UPDATE users SET password_hash = ?, session_version = session_version + 1, updated_at = ? WHERE id = ?', [Auth::hash($new), now_utc(), $user['id']]);
        Logger::info('Password changed', ['user' => $user['id']]);
        // keep this session signed in with the new session version
        Auth::login(DB::one('SELECT * FROM users WHERE id = ?', [$user['id']]));
        $this->ok('Password changed. Other devices have been signed out.', '/settings#security');
    }

    /** GDPR-style export of everything we store about the user. */
    public function export(): void
    {
        $user = $this->user();
        $u = $user;
        unset($u['password_hash'], $u['session_version']);
        $data = [
            'exported_at' => gmdate('c'),
            'user' => $u,
            'reports' => array_map(static function ($r) {
                $r['inputs'] = json_decode($r['inputs_json'], true);
                $r['result'] = json_decode((string) $r['result_json'], true);
                unset($r['inputs_json'], $r['result_json']);
                return $r;
            }, DB::all('SELECT * FROM reports WHERE user_id = ?', [$user['id']])),
            'paths' => DB::all('SELECT * FROM paths WHERE user_id = ?', [$user['id']]),
            'tasks' => DB::all('SELECT * FROM tasks WHERE user_id = ?', [$user['id']]),
            'activity' => DB::all('SELECT action, local_date, created_at FROM activity_log WHERE user_id = ?', [$user['id']]),
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="aicareer-guide-export-' . gmdate('Y-m-d') . '.json"');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function delete(): void
    {
        $user = $this->user();
        if (!password_verify(Request::str('password', 200), $user['password_hash'])) {
            $this->back(['Password incorrect: your account was not deleted.'], '/settings#danger');
        }
        if (Request::str('confirm') !== 'DELETE') {
            $this->back(['Type DELETE to confirm.'], '/settings#danger');
        }
        DB::run('DELETE FROM users WHERE id = ?', [$user['id']]); // cascades to everything else
        Logger::info('Account deleted', ['user' => $user['id']]);
        Auth::logout();
        Session::start();
        $this->ok('Your account and all its data were deleted.', '/');
    }
}
