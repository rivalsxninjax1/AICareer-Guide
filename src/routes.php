<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AnalysisController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\PagesController;
use App\Controllers\PathController;
use App\Controllers\ProfileController;
use App\Controllers\PushController;
use App\Controllers\SettingsController;
use App\Controllers\TaskController;
use App\Core\Router;

$r = new Router();
$auth = ['auth' => true];
$guest = ['guest' => true];

// Public
$r->get('/', [PagesController::class, 'home']);
$r->get('/privacy', [PagesController::class, 'privacy']);
$r->get('/healthz', [PagesController::class, 'health']);

// Auth
$r->get('/login', [AuthController::class, 'showLogin'], $guest);
$r->post('/login', [AuthController::class, 'login'], $guest);
$r->get('/register', [AuthController::class, 'showRegister'], $guest);
$r->post('/register', [AuthController::class, 'register'], $guest);
$r->post('/logout', [AuthController::class, 'logout']);
$r->get('/verify-email', [AuthController::class, 'verify']);
$r->get('/auth/google', [AuthController::class, 'googleStart'], $guest);
$r->get('/auth/google/callback', [AuthController::class, 'googleCallback']);
$r->post('/verify-email/resend', [AuthController::class, 'resendVerification']);
$r->get('/forgot-password', [AuthController::class, 'showForgot'], $guest);
$r->post('/forgot-password', [AuthController::class, 'forgot'], $guest);
$r->get('/reset-password', [AuthController::class, 'showReset']);
$r->post('/reset-password', [AuthController::class, 'reset']);

// App
$r->get('/dashboard', [DashboardController::class, 'index'], $auth);
$r->get('/profile', [ProfileController::class, 'edit'], $auth);
$r->post('/profile', [ProfileController::class, 'update'], $auth);

$r->get('/analyze', [AnalysisController::class, 'create'], $auth);
$r->post('/analyze', [AnalysisController::class, 'store'], $auth);
$r->get('/reports', [AnalysisController::class, 'index'], $auth);
$r->get('/reports/{id}', [AnalysisController::class, 'show'], $auth);
$r->post('/reports/{id}/step', [AnalysisController::class, 'step'], $auth);
$r->post('/reports/{id}/start', [AnalysisController::class, 'start'], $auth);
$r->post('/reports/{id}/delete', [AnalysisController::class, 'delete'], $auth);

$r->get('/paths', [PathController::class, 'index'], $auth);
$r->get('/paths/{id}', [PathController::class, 'show'], $auth);
$r->post('/paths/{id}', [PathController::class, 'update'], $auth);
$r->post('/paths/{id}/reschedule', [PathController::class, 'reschedule'], $auth);
$r->post('/paths/{id}/delete', [PathController::class, 'delete'], $auth);
$r->post('/modules/{id}', [PathController::class, 'renameModule'], $auth);
$r->post('/units/{id}', [PathController::class, 'renameUnit'], $auth);
$r->post('/units/{id}/tasks', [TaskController::class, 'store'], $auth);
$r->post('/tasks/{id}/status', [TaskController::class, 'status'], $auth);
$r->post('/tasks/{id}', [TaskController::class, 'update'], $auth);
$r->post('/tasks/{id}/delete', [TaskController::class, 'delete'], $auth);
$r->post('/tasks/{id}/coach', [TaskController::class, 'coach'], $auth);

$r->get('/settings', [SettingsController::class, 'show'], $auth);
$r->post('/settings/notifications', [SettingsController::class, 'notifications'], $auth);
$r->post('/settings/password', [SettingsController::class, 'password'], $auth);
$r->get('/settings/export', [SettingsController::class, 'export'], $auth);
$r->post('/settings/delete', [SettingsController::class, 'delete'], $auth);
$r->post('/settings/calendar', [SettingsController::class, 'calendar'], $auth);
$r->get('/calendar.ics', [SettingsController::class, 'feed']); // token in query string

// Push notifications
$r->get('/push/key', [PushController::class, 'key'], $auth);
$r->post('/push/subscribe', [PushController::class, 'subscribe'], $auth);
$r->post('/push/unsubscribe', [PushController::class, 'unsubscribe'], $auth);
$r->post('/push/test', [PushController::class, 'test'], $auth);
$r->post('/push/pending', [PushController::class, 'pending'], ['csrf' => false]); // authenticated by secret endpoint
$r->get('/api/notifications', [PushController::class, 'inApp'], $auth);

// Admin
$r->get('/admin', [AdminController::class, 'index'], ['admin' => true]);
$r->get('/admin/users/{id}', [AdminController::class, 'showUser'], ['admin' => true]);
$r->post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUser'], ['admin' => true]);

return $r;
