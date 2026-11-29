<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce "expire on browser close" for sessions where the user did NOT
 * tick "Keep me signed in" at login.
 *
 * Laravel reads the session.expire_on_close config only once at boot, so we
 * re-apply it here on every authenticated request to keep the cookie's
 * expire attribute in sync.
 */
class EnforceSessionExpiry
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->get('expire_on_close')) {
            config(['session.expire_on_close' => true]);
        }

        return $next($request);
    }
}
