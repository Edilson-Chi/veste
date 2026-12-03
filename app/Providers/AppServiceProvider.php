<?php

namespace App\Providers;

use App\Auth\VesteLoginRateLimiter;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthManager;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\LoginRateLimiter;

/**
 * App-wide setup that runs on every request: login lockout, remember-me length,
 * immutable dates, the password policy and safety for production databases.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Fortify uses Veste's failure-only login lockout instead of its own.
        $this->app->bind(LoginRateLimiter::class, VesteLoginRateLimiter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRememberMe();
    }

    /**
     * Cap the "Keep me logged in" cookie lifetime (FR008-LS008).
     */
    protected function configureRememberMe(): void
    {
        Auth::resolved(function (AuthManager $auth): void {
            $guard = $auth->guard('web');

            if ($guard instanceof SessionGuard) {
                $guard->setRememberDuration((int) config('veste.remember_days') * 24 * 60);
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        // Dates cannot be changed by accident; every change returns a new date.
        Date::use(CarbonImmutable::class);

        // Blocks commands like migrate:fresh that would wipe the production database.
        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // One password policy in every environment, matching FR004-LS004:
        // 8+ characters, upper and lower case, a number and a symbol.
        // resources/js/password-rules.js mirrors these checks for the
        // live checklist; keep the two in step.
        Password::defaults(fn (): Password => Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols(),
        );
    }
}
