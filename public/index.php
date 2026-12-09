<?php
declare(strict_types=1);

/*
 * Front controller. The web server's document root must point at this public/ folder,
 * so config (.env), source code and storage are never reachable from the web.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Request;
use App\Core\Security;
use App\Core\Session;
use App\Services\Cron;

Security::sendHeaders();
header('Cache-Control: no-store, private');

if (!is_file(BASE_PATH . '/.env')) {
    http_response_code(503);
    exit('Not configured: copy .env.example to .env and fill it in.');
}

App\Core\Migrator::autoRun();
Session::start();
$router = require BASE_PATH . '/src/routes.php';

register_shutdown_function(static function (): void {
    Session::ageInput();
    try {
        Cron::maybeRunFromWeb();
    } catch (Throwable) {
        // never let background work break a page
    }
});

$router->dispatch(Request::method(), Request::path());
