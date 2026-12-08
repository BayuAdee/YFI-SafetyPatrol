<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('superadmin', function (User $user): bool {
            return $user->role === 'superadmin';
        });

        // Sesi habis bila token tidak dipakai 8 jam (satu shift), sudah 12 jam sejak login, atau akunnya nonaktif
        // (aturan sama dengan portal Safety dan Security).
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid
                && $token->tokenable?->active
                && $token->created_at->gt(now()->subHours(12))
                && ($token->last_used_at ?? $token->created_at)->gt(now()->subHours(8))
        );
    }
}
