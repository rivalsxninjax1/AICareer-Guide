<?php
declare(strict_types=1);

namespace App\Core;

/** Synchronizer-token CSRF protection, plus an Origin check as a second layer. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && $origin !== 'null') {
            $expected = parse_url(app_url(), PHP_URL_SCHEME) . '://' . parse_url(app_url(), PHP_URL_HOST) . (parse_url(app_url(), PHP_URL_PORT) ? ':' . parse_url(app_url(), PHP_URL_PORT) : '');
            if (!hash_equals(strtolower($expected), strtolower($origin))) {
                Response::abort(403, 'Cross-site request blocked.');
            }
        }
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_token'] ?? (Request::json()['_token'] ?? ''));
        if (!is_string($sent) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $sent)) {
            Response::abort(419, 'Your session expired or the form was open too long. Please go back, refresh the page and try again.');
        }
    }
}
