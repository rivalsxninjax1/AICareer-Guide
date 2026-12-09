<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\Session;

abstract class Controller
{
    protected function user(): array
    {
        $u = Auth::user();
        if (!$u) {
            Response::redirect('/login');
        }
        return $u;
    }

    /** Re-show a form with errors and the user's input. */
    protected function back(array $errors, string $to, array $input = []): never
    {
        Session::flashInput($input ?: $_POST);
        Session::flash('error', implode(' ', $errors));
        Response::redirect($to);
    }

    protected function ok(string $message, string $to): never
    {
        Session::flash('success', $message);
        Response::redirect($to);
    }
}
