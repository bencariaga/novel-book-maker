<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class DisableRememberedAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $recallerName = $guard->getRecallerName();

        if (! $request->cookies->has($recallerName)) {
            return $next($request);
        }

        $request->cookies->remove($recallerName);
        $response = $next($request);
        $response->headers->setCookie(Cookie::forget($recallerName));

        return $response;
    }
}
