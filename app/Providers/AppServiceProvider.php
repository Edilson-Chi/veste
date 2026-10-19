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

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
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
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // One password policy in every environment, matching FR004-LS004:
        // 8+ characters, upper and lower case, a number and a symbol.
        // resources/js/lib/password-rules.ts mirrors these checks for the
        // live checklist; keep the two in step.
        Password::defaults(fn (): Password => Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols(),
        );
    }
}
