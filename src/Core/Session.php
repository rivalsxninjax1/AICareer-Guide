<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $lifetime = max(1, env_int('SESSION_LIFETIME_DAYS', 30)) * 86400;
        $secure = Request::isSecure() || str_starts_with((string) env('APP_URL'), 'https://');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) $lifetime);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '200');
        session_save_path(STORAGE_PATH . '/sessions');
        session_name($secure ? '__Host-cg_session' : 'cg_session');
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Rotate the id periodically to limit the value of a stolen cookie.
        $now = time();
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = $now;
        } elseif ($now - (int) $_SESSION['_created'] > 3600 * 6) {
            self::regenerate();
        }
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    public static function pullFlash(string $type): ?string
    {
        $m = $_SESSION['_flash'][$type] ?? null;
        unset($_SESSION['_flash'][$type]);
        return $m;
    }

    /** Keep form input (never passwords) so a failed form can be re-filled. */
    public static function flashInput(array $input): void
    {
        unset($input['password'], $input['password_confirmation'], $input['current_password'], $input['_token']);
        $_SESSION['_old_input'] = array_map(static fn ($v) => is_scalar($v) ? mb_substr((string) $v, 0, 20000) : '', $input);
    }

    /** Called once per request after rendering: old input lives for one request only. */
    public static function ageInput(): void
    {
        if (isset($_SESSION['_old_input_age'])) {
            unset($_SESSION['_old_input'], $_SESSION['_old_input_age']);
        } elseif (isset($_SESSION['_old_input'])) {
            $_SESSION['_old_input_age'] = 1;
        }
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $p['path'],
            'secure' => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_destroy();
    }
}
