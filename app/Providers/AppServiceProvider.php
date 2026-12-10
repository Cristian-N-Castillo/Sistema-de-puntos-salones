<?php

namespace App\Providers;

use App\Contracts\PlatformMetrics;
use App\Services\PostgreSqlPlatformMetrics;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlatformMetrics::class, PostgreSqlPlatformMetrics::class);
    }

    public function boot(): void
    {
        // Permiso explícito de plataforma. bdsalon todavía no registra superadministradores,
        // así que nadie lo obtiene; los invitados nunca pasan esta comprobación.
        Gate::define('view-platform', fn (Authenticatable $user): bool => false);
    }
}
