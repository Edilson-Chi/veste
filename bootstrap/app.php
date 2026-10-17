<?php

use App\Http\Middleware\EnsureEmailIsVerifiedWhenRequired;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\NormalizeIdentityInput;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway terminates HTTPS at its proxy; trust it so URLs, cookies
        // and redirects use https instead of http.
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: ['appearance']);

        // Signed-in users who open a guest-only page (login, sign up) go to Closet.
        $middleware->redirectUsersTo('/closet');

        // The gate can be switched on later with REQUIRE_EMAIL_VERIFICATION.
        $middleware->alias(['verified' => EnsureEmailIsVerifiedWhenRequired::class]);

        $middleware->web(append: [
            NormalizeIdentityInput::class,
            HandleAppearance::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
