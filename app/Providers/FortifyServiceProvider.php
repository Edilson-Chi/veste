<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\RegisterResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

/**
 * Connects Laravel Fortify (login, sign-up, password reset, email verification)
 * to Veste's own pages, actions, messages and rate limits.
 */
class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Veste's responses add a welcome toast after login and sign-up.
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('auth.login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
        ]));

        // Sign up lives at /signup. Keep Fortify's own GET /register working
        // for old links by sending it there.
        Fortify::registerView(fn () => redirect()->route('signup'));

        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView('auth.forgot-password');

        Fortify::verifyEmailView('auth.verify-email');

        Fortify::confirmPasswordView('auth.confirm-password');
    }

    /**
     * Configure rate limiting.
     *
     * Login lockout is handled by App\Auth\VesteLoginRateLimiter (failures
     * only, 15 minutes). `fortify.limiters.login` is left unset on purpose: a
     * named limiter would replace it and count successful logins too.
     */
    private function configureRateLimiting(): void
    {
        // At most 10 sign-up attempts per minute from one IP address.
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Fortify registers its routes itself, so attach the limiter once the
        // route table exists.
        $this->app->booted(function (): void {
            $routes = Route::getRoutes();
            $routes->refreshNameLookups();
            $routes->getByName('register.store')?->middleware('throttle:register');
        });
    }
}
