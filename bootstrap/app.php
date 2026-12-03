<?php

use App\Http\Middleware\EnsureEmailIsVerifiedWhenRequired;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\NormalizeIdentityInput;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// Builds the application: its routes, middleware and error handling.
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // GET /up answers "OK" when the app is running; Railway's health check uses it.
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway terminates HTTPS at its proxy; trust it so URLs, cookies
        // and redirects use https instead of http.
        $middleware->trustProxies(at: '*');

        // The theme cookie is read by JavaScript too, so it is left unencrypted.
        $middleware->encryptCookies(except: ['appearance']);

        // Signed-in users who open a guest-only page (login, sign up) go to Closet.
        $middleware->redirectUsersTo('/closet');

        // The gate can be switched on later with REQUIRE_EMAIL_VERIFICATION.
        $middleware->alias(['verified' => EnsureEmailIsVerifiedWhenRequired::class]);

        // Runs on every web request: lower-case email/username, then share the theme with views.
        $middleware->web(append: [
            NormalizeIdentityInput::class,
            HandleAppearance::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errors come back as JSON for API and fetch() requests, and as pages otherwise.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
