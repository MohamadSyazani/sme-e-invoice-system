<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Immediately terminates an authenticated session if the account has been deactivated.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== 'ACTIVE') {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Your account is inactive. Please contact the shop owner.',
                ], 403);
            }

            return redirect()->route('login')
                ->with('error', 'Your account is inactive. Please contact the shop owner.')
                ->withErrors(['username' => 'Your account is inactive. Please contact the shop owner.']);
        }

        return $next($request);
    }
}
