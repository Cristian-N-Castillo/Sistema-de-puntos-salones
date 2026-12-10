<?php

namespace Tests\Feature;

use App\Contracts\PlatformMetrics;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Navegación de una cuenta autorizada simulada. El permiso real se prueba en AuthenticationTest.
 */
final class PlatformNavigationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Gate::define('view-platform', fn (): bool => true);
        $this->app->instance(PlatformMetrics::class, new class implements PlatformMetrics {
            public function summary(): array
            {
                return ['businesses' => 0, 'activeBusinesses' => null, 'users' => 0, 'revenue' => null, 'recentBusinesses' => []];
            }
        });

        $admin = new Usuario(['nombre' => 'Superadministración', 'correo' => 'admin@kora.test']);
        $admin->id = 1;
        $this->actingAs($admin);
    }

    public static function modules(): array
    {
        return [
            'negocios' => ['/negocios', 'negocios', 'estado'],
            'usuarios' => ['/usuarios', 'usuarios', 'estado'],
            'reservas' => ['/reservas', 'reservas', 'estado'],
            'suscripciones' => ['/suscripciones', 'suscripciones', 'estado'],
            'facturacion' => ['/facturacion', 'facturacion', 'estado'],
            'sistema' => ['/sistema', 'sistema', 'estado'],
            'sistema incidencias' => ['/sistema/incidencias', 'sistema', 'incidencias'],
            'sistema configuracion' => ['/sistema/configuracion', 'sistema', 'configuracion'],
        ];
    }

    #[DataProvider('modules')]
    public function test_each_module_renders_for_an_authorized_account(string $uri, string $module, string $tab): void
    {
        $this->get($uri)->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('PlatformModule')
                ->where('module', $module)
                ->where('tab', $tab)
                ->where('user.name', 'Superadministración')
                ->where('user.email', 'admin@kora.test')
                ->missing('user.contrasena')
                ->has('notifications', 0)
                ->missing('metrics')
        );
    }

    public function test_route_parameters_cannot_choose_the_module_or_tab(): void
    {
        $this->get('/negocios?module=sistema&tab=configuracion')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->where('module', 'negocios')->where('tab', 'estado')
        );
    }

    public function test_unknown_routes_render_the_not_found_page(): void
    {
        foreach (['/sistema/otra', '/no-existe', '/negocios/1'] as $uri) {
            $this->get($uri)->assertNotFound()->assertInertia(
                fn (AssertableInertia $page) => $page->component('ErrorPage')->where('status', 404)
            );
        }
    }

    public function test_unknown_routes_return_json_when_requested(): void
    {
        $this->getJson('/no-existe')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_responses_include_security_headers(): void
    {
        foreach (['/', '/no-existe', '/up', '/login'] as $uri) {
            $this->get($uri)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function test_health_check_responds(): void
    {
        $this->get('/up')->assertOk();
    }
}
