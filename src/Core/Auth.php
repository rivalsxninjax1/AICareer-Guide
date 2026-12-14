<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int) Session::get('user_id', 0);
            if ($id > 0) {
                $u = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
                // Invalidate the session if the account was disabled or the password changed elsewhere.
                if ($u && $u['status'] === 'active' && hash_equals((string) $u['session_version'], (string) Session::get('session_version'))) {
                    self::$user = $u;
                } else {
                    Session::forget('user_id');
                }
            }
        }
        return self::$user;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    /** Sign the user in and record the sign-in (method: password | google). */
    public static function signIn(array $user, string $method): void
    {
        // Emails listed in ADMIN_EMAILS become admins automatically (verified addresses only).
        $admins = array_filter(array_map(static fn ($e) => strtolower(trim($e)), explode(',', (string) env('ADMIN_EMAILS', ''))));
        if ($user['role'] !== 'admin' && in_array(strtolower($user['email']), $admins, true) && ($user['email_verified_at'] || $method === 'google')) {
            DB::run("UPDATE users SET role = 'admin' WHERE id = ?", [$user['id']]);
            Logger::info('Promoted to admin via ADMIN_EMAILS', ['user' => $user['id']]);
        }
        DB::insert('login_events', [
            'user_id' => $user['id'],
            'method' => $method,
            'ip' => mb_substr(Request::ip(), 0, 45),
            'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'created_at' => now_utc(),
        ]);
        DB::run('UPDATE users SET login_count = login_count + 1 WHERE id = ?', [$user['id']]);
        self::login($user);
    }

    public static function login(array $user): void
    {
        Session::regenerate(); // prevents session fixation
        Session::set('user_id', (int) $user['id']);
        Session::set('session_version', (string) $user['session_version']);
        unset($_SESSION['_csrf']);
        DB::run('UPDATE users SET last_login_at = ? WHERE id = ?', [now_utc(), $user['id']]);
        self::$user = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
    }

    public static function requireUser(): void
    {
        if (!self::check()) {
            if (Request::wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Please sign in again.'], 401);
            }
            if (Request::method() === 'GET') {
                Session::set('intended', Request::path());
            }
            Session::flash('info', 'Please sign in to continue.');
            Response::redirect('/login');
        }
    }

    public static function requireAdmin(): void
    {
        if (!self::isAdmin()) {
            Response::abort(403, 'You do not have access to this page.');
        }
    }

    /** Argon2id where available, otherwise bcrypt. */
    public static function hash(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    /** Returns an error message, or null when the password is acceptable. */
    public static function passwordProblem(string $password, string $email = ''): ?string
    {
        $len = mb_strlen($password);
        if ($len < 10) {
            return 'Use at least 10 characters.';
        }
        if ($len > 128) {
            return 'Use at most 128 characters.';
        }
        if (!defined('PASSWORD_ARGON2ID') && strlen($password) > 72) {
            return 'Use at most 72 bytes.';
        }
        $lower = mb_strtolower($password);
        if ($email !== '' && str_contains($lower, mb_strtolower(explode('@', $email)[0]))) {
            return 'Your password must not contain your email name.';
        }
        if (count(array_unique(mb_str_split($password))) < 5) {
            return 'That password is too repetitive.';
        }
        $common = BASE_PATH . '/database/common-passwords.txt';
        if (is_file($common)) {
            $list = file($common, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            if (in_array($lower, $list, true)) {
                return 'That password is too common. Pick something unique.';
            }
        }
        return null;
    }
}
