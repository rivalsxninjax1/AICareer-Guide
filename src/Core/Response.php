<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Response
{
    public static function redirect(string $to, int $status = 303): never
    {
        // Only allow local redirects (prevents open redirects).
        if (!str_starts_with($to, '/') || str_starts_with($to, '//')) {
            $to = '/';
        }
        header('Location: ' . $to, true, $status);
        exit;
    }

    public static function back(string $fallback = '/dashboard'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = parse_url(app_url(), PHP_URL_HOST);
        if ($ref && parse_url($ref, PHP_URL_HOST) === $host) {
            $path = parse_url($ref, PHP_URL_PATH) ?: $fallback;
            $q = parse_url($ref, PHP_URL_QUERY);
            self::redirect($path . ($q ? '?' . $q : ''));
        }
        self::redirect($fallback);
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function view(string $template, array $data = [], int $status = 200, string $layout = 'app'): never
    {
        http_response_code($status);
        echo View::render($template, $data, $layout);
        exit;
    }

    public static function abort(int $status, string $message = ''): never
    {
        if (Request::wantsJson()) {
            self::json(['ok' => false, 'error' => $message ?: 'Request failed'], $status);
        }
        $titles = [400 => 'Bad request', 403 => 'Forbidden', 404 => 'Page not found', 405 => 'Method not allowed', 419 => 'Session expired', 429 => 'Too many requests'];
        self::view('errors/error', [
            'status' => $status,
            'title' => $titles[$status] ?? 'Error',
            'message' => $message,
        ], $status, 'bare');
    }

    public static function serverError(string $id, ?Throwable $e = null): never
    {
        if (!headers_sent()) {
            http_response_code(500);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (Request::wantsJson()) {
            self::json(['ok' => false, 'error' => "Something went wrong (error id $id)."], 500);
        }
        $debug = env_bool('APP_DEBUG') && $e ? $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString() : null;
        try {
            echo View::render('errors/error', ['status' => 500, 'title' => 'Something went wrong', 'message' => "We logged the problem (error id $id). Please try again.", 'debug' => $debug], 'bare');
        } catch (Throwable) {
            echo 'Something went wrong (error id ' . e($id) . ').';
        }
        exit;
    }
}
