<?php
// Router for PHP's built-in dev server:  php -S 127.0.0.1:8080 -t public tests/router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = dirname(__DIR__) . '/public' . $path;
if ($path !== '/' && is_file($file)) {
    if (str_ends_with($file, '.mjs')) { header('Content-Type: text/javascript'); readfile($file); return true; }
    if (str_ends_with($file, '.webmanifest')) { header('Content-Type: application/manifest+json'); readfile($file); return true; }
    return false;
}
require dirname(__DIR__) . '/public/index.php';
