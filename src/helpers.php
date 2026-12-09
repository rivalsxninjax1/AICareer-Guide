<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;
use App\Core\Session;

function env(string $key, ?string $default = null): ?string
{
    return Env::get($key, $default);
}

function env_bool(string $key, bool $default = false): bool
{
    $v = Env::get($key);
    if ($v === null) {
        return $default;
    }
    return in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true);
}

function env_int(string $key, int $default): int
{
    $v = Env::get($key);
    return ($v !== null && is_numeric($v)) ? (int) $v : $default;
}

/** HTML-escape for output. Use for every piece of user / AI / API data. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_name(): string
{
    return env('APP_NAME', 'AICareer Guide');
}

function app_url(string $path = ''): string
{
    return rtrim(env('APP_URL', ''), '/') . '/' . ltrim($path, '/');
}

/** Relative URL for links inside the app. */
function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '0';
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function old(string $key, string $default = ''): string
{
    $old = Session::get('_old_input', []);
    return (string) ($old[$key] ?? $default);
}

function flash(string $type): ?string
{
    return Session::pullFlash($type);
}

function is_https_url(string $url): bool
{
    return (bool) filter_var($url, FILTER_VALIDATE_URL) && str_starts_with(strtolower($url), 'https://');
}

function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** Human readable relative time, e.g. "3 days ago". */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return 'never';
    }
    $diff = time() - strtotime($datetime . ' UTC');
    if ($diff < 60) {
        return 'just now';
    }
    $units = [31536000 => 'year', 2592000 => 'month', 604800 => 'week', 86400 => 'day', 3600 => 'hour', 60 => 'minute'];
    foreach ($units as $secs => $name) {
        if ($diff >= $secs) {
            $n = intdiv($diff, $secs);
            return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

/** Format a Y-m-d date in a friendly way. */
function nice_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('M j, Y', $ts) : '—';
}

function pct(float $value): int
{
    return (int) max(0, min(100, round($value)));
}

function icon(string $name, string $class = 'icon'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true"><use href="/assets/img/icons.svg#' . e($name) . '"></use></svg>';
}
