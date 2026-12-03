<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Re-binds the `verified` alias so the gate can be switched on and off with
 * config('veste.require_email_verification') at request time, without
 * touching any route definitions.
 */
class EnsureEmailIsVerifiedWhenRequired extends EnsureEmailIsVerified
{
    /**
     * Lets the request through when verification is switched off; otherwise uses Laravel's check.
     */
    public function handle($request, Closure $next, $redirectToRoute = null): Response
    {
        if (! config('veste.require_email_verification')) {
            return $next($request);
        }

        return parent::handle($request, $next, $redirectToRoute);
    }
}
