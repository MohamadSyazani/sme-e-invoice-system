<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects users flagged with must_change_password to their profile until password update.
 */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs('profile.edit', 'profile.update', 'profile.password', 'logout')) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Please choose a new password before you continue.',
                ], 403);
            }

            return redirect()->route('profile.edit')
                ->with('warning', 'Please choose a new password before you continue.');
        }

        return $next($request);
    }
}
