<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Tiny router. Patterns use {id} for numeric params.
 * Options: auth (bool), admin (bool), csrf (bool, default true for non-GET), guest (bool).
 */
final class Router
{
    private array $routes = [];

    public function get(string $pattern, array $handler, array $opts = []): void { $this->add('GET', $pattern, $handler, $opts); }
    public function post(string $pattern, array $handler, array $opts = []): void { $this->add('POST', $pattern, $handler, $opts); }

    private function add(string $method, string $pattern, array $handler, array $opts): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d{1,10})', rtrim($pattern, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'opts');
    }

    public function dispatch(string $method, string $path): void
    {
        $allowed = [];
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            if ($r['method'] !== $method && !($method === 'HEAD' && $r['method'] === 'GET')) {
                $allowed[] = $r['method'];
                continue;
            }
            $opts = $r['opts'];
            if ($method === 'POST' && ($opts['csrf'] ?? true)) {
                Csrf::verify();
            }
            if (!empty($opts['guest']) && Auth::check()) {
                Response::redirect('/dashboard');
            }
            if (!empty($opts['auth']) || !empty($opts['admin'])) {
                Auth::requireUser();
            }
            if (!empty($opts['admin'])) {
                Auth::requireAdmin();
            }
            $params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $action] = $r['handler'];
            (new $class())->$action(...array_values($params));
            return;
        }
        if ($allowed) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            Response::abort(405);
        }
        Response::abort(404, 'The page you are looking for does not exist.');
    }
}
