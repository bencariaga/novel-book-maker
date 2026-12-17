<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(): RedirectResponse|View
    {
        return Auth::guard()->check()
            ? redirect()->route('dashboard')
            : view('pages.login');
    }
}
