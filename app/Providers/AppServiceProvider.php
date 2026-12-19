<?php

namespace App\Providers;

use App\Listeners\RecordUserAuthEventListener;
use App\Models\User\Role;
use App\Models\User\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::before(fn (User $user, string $ability): ?bool => $user->hasRole(Role::SUPERADMIN) ? true : null);

        $this->configureRateLimiting();
        $this->configureDefaults();
        $this->registerAuthListeners();
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api-sensitive', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(5)->by($request->user()->id)
                : Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('auth.attempt', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('public.forms.submit', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function registerAuthListeners(): void
    {
        Event::listen([
            Login::class,
            Logout::class,
            Failed::class,
            Registered::class,
            PasswordReset::class,
            Lockout::class,
            TwoFactorAuthenticationEnabled::class,
            TwoFactorAuthenticationDisabled::class,
        ], RecordUserAuthEventListener::class);
    }
}
