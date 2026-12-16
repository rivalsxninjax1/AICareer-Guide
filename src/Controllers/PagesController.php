<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Services\Careers;

final class PagesController extends Controller
{
    public function home(): void
    {
        if (Auth::check()) {
            Response::redirect('/dashboard');
        }
        Response::view('pages/home', ['title' => 'AI career roadmap for your first professional job', 'roles' => Careers::names()], 200, 'public');
    }

    public function privacy(): void
    {
        Response::view('pages/privacy', ['title' => 'Privacy'], 200, Auth::check() ? 'app' : 'public');
    }

    public function health(): void
    {
        try {
            DB::value('SELECT 1');
            Response::json(['ok' => true]);
        } catch (\Throwable) {
            Response::json(['ok' => false], 503);
        }
    }
}
