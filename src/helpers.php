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

/** "Chrome on Mac"-style label from a user-agent string (for admin display only). */
function device_label(?string $ua): string
{
    $ua = (string) $ua;
    if ($ua === '') {
        return 'Unknown device';
    }
    $browser = match (true) {
        str_contains($ua, 'Edg/') => 'Edge',
        str_contains($ua, 'OPR/') => 'Opera',
        str_contains($ua, 'Firefox/') => 'Firefox',
        str_contains($ua, 'Chrome/') => 'Chrome',
        str_contains($ua, 'Safari/') => 'Safari',
        str_contains($ua, 'curl') || str_contains($ua, 'python') => 'Script',
        default => 'Browser',
    };
    $os = match (true) {
        str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
        str_contains($ua, 'Android') => 'Android',
        str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'Mac',
        str_contains($ua, 'Windows') => 'Windows',
        str_contains($ua, 'Linux') => 'Linux',
        default => '',
    };
    return $browser . ($os !== '' ? " on $os" : '');
}

/** Avatar <img> (Google photo) or initials. */
function avatar(array $u, string $class = 'avatar'): string
{
    if (!empty($u['avatar_url']) && str_starts_with((string) $u['avatar_url'], 'https://lh3.googleusercontent.com/')) {
        return '<img class="' . e($class) . '" src="' . e($u['avatar_url']) . '" alt="" referrerpolicy="no-referrer" loading="lazy" data-initials="' . e(initials((string) ($u['name'] ?? '?'))) . '">';
    }
    $initials = initials((string) ($u['name'] ?? '?'));
    return '<span class="' . e($class) . '" aria-hidden="true">' . e($initials) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim(strip_tags($name))) ?: ['?'];
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '')) ?: '?';
}
