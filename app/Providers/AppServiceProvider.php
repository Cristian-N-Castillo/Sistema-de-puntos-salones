<?php

namespace App\Providers;

use App\Contracts\BusinessDirectory;
use App\Contracts\PlatformMetrics;
use App\Models\Usuario;
use App\Services\PostgreSqlBusinessDirectory;
use App\Services\PostgreSqlPlatformMetrics;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlatformMetrics::class, PostgreSqlPlatformMetrics::class);
        $this->app->singleton(BusinessDirectory::class, PostgreSqlBusinessDirectory::class);
    }

    public function boot(): void
    {
        // Permiso explícito de plataforma: solo una fila vigente en administradores_plataforma lo otorga.
        // Los invitados nunca pasan esta comprobación y la membresía en un negocio no la concede.
        Gate::define('view-platform', fn (Authenticatable $user): bool => $user instanceof Usuario && $user->esSuperadministrador());
    }
}
