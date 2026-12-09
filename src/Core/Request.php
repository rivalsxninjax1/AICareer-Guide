<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private static ?array $json = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim(rawurldecode($path), '/');
        return $path;
    }

    public static function isJson(): bool
    {
        return str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
    }

    public static function wantsJson(): bool
    {
        return self::isJson() || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    public static function json(): array
    {
        if (self::$json === null) {
            $raw = file_get_contents('php://input', false, null, 0, 65536) ?: '';
            $data = json_decode($raw, true);
            self::$json = is_array($data) ? $data : [];
        }
        return self::$json;
    }

    /** String input from POST body (form or JSON), trimmed and length-limited. */
    public static function str(string $key, int $max = 1000, string $default = ''): string
    {
        $src = self::isJson() ? self::json() : $_POST;
        $v = $src[$key] ?? $default;
        if (!is_scalar($v)) {
            return $default;
        }
        $v = trim(str_replace("\0", '', (string) $v));
        return mb_substr($v, 0, $max);
    }

    public static function int(string $key, int $default = 0): int
    {
        $src = self::isJson() ? self::json() : $_POST;
        $v = $src[$key] ?? null;
        return is_numeric($v) ? (int) $v : $default;
    }

    public static function query(string $key, string $default = ''): string
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? mb_substr(trim($v), 0, 500) : $default;
    }

    public static function ip(): string
    {
        if (env_bool('TRUST_PROXY')) {
            $fwd = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
            $first = trim(explode(',', $fwd)[0]);
            if (filter_var($first, FILTER_VALIDATE_IP)) {
                return $first;
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function isSecure(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        return env_bool('TRUST_PROXY') && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}
