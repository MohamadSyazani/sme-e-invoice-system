<?php

namespace App\Http\Controllers;

use App\Models\FailedLoginAttempt;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const ATTEMPT_WINDOW = 60;

    private const LOCKOUT_SECONDS = 60;

    private const LOCK_SESSION_KEY = 'login_lock_username';

    public function showLogin(Request $request)
    {
        $lockedUsername = $request->session()->get(self::LOCK_SESSION_KEY);
        $retryAfter = is_string($lockedUsername) && $lockedUsername !== ''
            ? $this->lockedSeconds($lockedUsername)
            : 0;

        if ($retryAfter === 0) {
            $request->session()->forget(self::LOCK_SESSION_KEY);
            $lockedUsername = null;
        }

        return view('auth.login', [
            'retryAfter' => $retryAfter,
            'lockedUsername' => $lockedUsername,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $rawUsername = (string) $credentials['username'];
        $normalisedUsername = $this->normalise($rawUsername);

        if ($this->lockedSeconds($normalisedUsername) > 0) {
            return $this->lockedResponse($request, $normalisedUsername);
        }

        $request->session()->forget(self::LOCK_SESSION_KEY);

        if (! Auth::attempt($credentials)) {
            $account = User::where('username', $rawUsername)->first();

            $this->recordFailure(
                $request,
                $rawUsername,
                $account,
                $account ? FailedLoginAttempt::REASON_WRONG_PASSWORD : FailedLoginAttempt::REASON_UNKNOWN_USERNAME
            );

            RateLimiter::hit($this->attemptsKey($normalisedUsername), self::ATTEMPT_WINDOW);

            if (RateLimiter::attempts($this->attemptsKey($normalisedUsername)) >= self::MAX_ATTEMPTS) {
                RateLimiter::clear($this->attemptsKey($normalisedUsername));
                RateLimiter::hit($this->lockKey($normalisedUsername), self::LOCKOUT_SECONDS);

                return $this->lockedResponse($request, $normalisedUsername);
            }

            return back()->withErrors([
                'username' => 'The provided credentials do not match our records.',
            ])->onlyInput('username');
        }

        $user = Auth::user();

        if ($user->status !== 'ACTIVE') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $this->recordFailure(
                $request,
                $rawUsername,
                $user,
                FailedLoginAttempt::REASON_INACTIVE_ACCOUNT
            );

            return back()->withErrors([
                'username' => 'This account has been deactivated.',
            ])->onlyInput('username');
        }

        RateLimiter::clear($this->attemptsKey($normalisedUsername));

        DB::table('user_login_logs')->insert([
            'user_id' => $user->id,
            'login_at' => Carbon::now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $request->session()->regenerate();

        if ($user->must_change_password) {
            return redirect()->route('profile.edit')
                ->with('warning', 'Please choose a new password before you continue.');
        }

        if ($user->role === 'OWNER') {
            return redirect()->route('dashboard');
        }

        return redirect()->route('pos');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function lockedResponse(Request $request, string $normalisedUsername): RedirectResponse
    {
        $request->session()->put(self::LOCK_SESSION_KEY, $normalisedUsername);

        return redirect()->route('login')->withInput($request->only('username'));
    }

    private function lockedSeconds(string $normalisedUsername): int
    {
        $key = $this->lockKey($normalisedUsername);

        return RateLimiter::tooManyAttempts($key, 1) ? RateLimiter::availableIn($key) : 0;
    }

    private function normalise(string $username): string
    {
        return Str::lower(trim($username));
    }

    private function attemptsKey(string $normalisedUsername): string
    {
        return 'login-attempts:'.sha1($normalisedUsername);
    }

    private function lockKey(string $normalisedUsername): string
    {
        return 'login-lock:'.sha1($normalisedUsername);
    }

    private function recordFailure(Request $request, string $username, ?User $account, string $reason): void
    {
        FailedLoginAttempt::create([
            'username' => Str::limit($username, 255, ''),
            'user_id' => $account?->id,
            'reason' => $reason,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'attempted_at' => Carbon::now(),
        ]);
    }
}
