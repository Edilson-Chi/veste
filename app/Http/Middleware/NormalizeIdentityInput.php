<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lowercases `email` and `username` on every write request.
 *
 * Postgres unique indexes are case-sensitive, so without this "Sofia@x.com"
 * and "sofia@x.com" would be two accounts, and a user who types a capital
 * letter at login would not match the stored address. Laravel's TrimStrings
 * middleware already trims whitespace.
 */
class NormalizeIdentityInput
{
    /**
     * Lower-cases the fields on POST, PUT, PATCH and DELETE requests; GET requests are left alone.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            foreach (['email', 'username'] as $field) {
                if (is_string($request->input($field))) {
                    $request->merge([$field => Str::lower($request->input($field))]);
                }
            }
        }

        return $next($request);
    }
}
