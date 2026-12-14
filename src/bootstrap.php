<?php
declare(strict_types=1);

/*
 * Application bootstrap: autoloader, environment, error handling.
 * Shared by the web front controller (public/index.php) and the CLI (bin/console).
 */

define('BASE_PATH', dirname(__DIR__));
define('STORAGE_PATH', BASE_PATH . '/storage');
define('VIEW_PATH', BASE_PATH . '/views');

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/src/helpers.php';

use App\Core\Env;
use App\Core\Logger;

Env::load(BASE_PATH . '/.env');

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-errors.log');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    $id = Logger::exception($e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Error [$id]: " . $e->getMessage() . "\n");
        if (env_bool('APP_DEBUG')) {
            fwrite(STDERR, $e->getTraceAsString() . "\n");
        }
        exit(1);
    }
    App\Core\Response::serverError($id, $e);
});

// Fatal errors (parse/compile errors, out of memory) bypass the exception handler: log them too.
register_shutdown_function(static function (): void {
    $err = error_get_last();
    if ($err === null || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    $id = bin2hex(random_bytes(4));
    Logger::error("[$id] Fatal: " . $err['message'], ['file' => $err['file'] . ':' . $err['line']]);
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        App\Core\Response::serverError($id);
    }
});
