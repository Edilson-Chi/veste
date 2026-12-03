<?php

namespace App\Auth;

use Illuminate\Http\Request;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Failure-only login lockout: N failed logins for one email and IP lock that
 * pair for M minutes, counted from the Nth failure (FR010-LS010).
 *
 * Fortify's stock limiter locks for only 60 seconds. The starter kit's named
 * `login` limiter is worse for this spec: it counts every request, so five
 * successful logins in a minute would lock a user out.
 *
 * Fortify clears both keys on a successful login, which gives the "in a row"
 * behaviour.
 */
class VesteLoginRateLimiter extends LoginRateLimiter
{
    /**
     * Whether this email and IP pair is currently locked out.
     */
    public function tooManyAttempts(Request $request): bool
    {
        return $this->limiter->tooManyAttempts($this->lockKey($request), 1);
    }

    /**
     * Counts one failed login, and starts the lock once the limit is reached.
     */
    public function increment(Request $request): void
    {
        $window = $this->lockoutSeconds();

        $this->limiter->hit($this->throttleKey($request), $window);

        if ($this->limiter->attempts($this->throttleKey($request)) >= (int) config('veste.login_max_attempts')) {
            // The first hit on the lock key starts its timer, so the lock lasts
            // exactly the configured time from this failure.
            $this->limiter->hit($this->lockKey($request), $window);
        }
    }

    /**
     * Seconds left until the lock ends, shown in the login error message.
     */
    public function availableIn(Request $request): int
    {
        return $this->limiter->availableIn($this->lockKey($request));
    }

    /**
     * Resets the failure count and any lock, after a successful login.
     */
    public function clear(Request $request): void
    {
        $this->limiter->clear($this->throttleKey($request));
        $this->limiter->clear($this->lockKey($request));
    }

    /**
     * Cache key for the lock, kept separate from the failure counter.
     */
    private function lockKey(Request $request): string
    {
        return 'lock:'.$this->throttleKey($request);
    }

    /**
     * Lock length from config('veste.login_lockout_minutes'), in seconds.
     */
    private function lockoutSeconds(): int
    {
        return (int) config('veste.login_lockout_minutes') * 60;
    }
}
