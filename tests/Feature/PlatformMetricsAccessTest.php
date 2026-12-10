<?php

namespace Tests\Feature;

use App\Contracts\PlatformMetrics;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;
use RuntimeException;

final class PlatformMetricsAccessTest extends TestCase
{
    private const SUMMARY = [
        'businesses' => 3,
        'activeBusinesses' => null,
        'users' => 0,
        'revenue' => null,
        'recentBusinesses' => [
            ['id' => 7, 'name' => 'Salón de prueba', 'published' => true, 'createdAt' => '2026-12-01T10:00:00-03:00'],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function fakeMetrics(bool $mustNotBeCalled = false): void
    {
        $this->app->instance(PlatformMetrics::class, new class($mustNotBeCalled, self::SUMMARY) implements PlatformMetrics {
            public function __construct(private bool $mustNotBeCalled, private array $summary) {}

            public function summary(): array
            {
                if ($this->mustNotBeCalled) {
                    throw new RuntimeException('Los datos globales no deben consultarse sin permiso.');
                }

                return $this->summary;
            }
        });
    }

    private function account(int $id): Usuario
    {
        $usuario = new Usuario(['nombre' => "Cuenta {$id}", 'correo' => "cuenta{$id}@kora.test"]);
        $usuario->id = $id;

        return $usuario;
    }

    public function test_guests_never_trigger_the_global_query(): void
    {
        $this->fakeMetrics(mustNotBeCalled: true);

        $this->get('/?role=superadmin&view-platform=1')->assertRedirect('/login');
    }

    public function test_accounts_without_platform_permission_are_denied(): void
    {
        $this->fakeMetrics(mustNotBeCalled: true);
        Gate::define('view-platform', fn (Usuario $user): bool => false);

        $this->actingAs($this->account(1))->get('/')->assertForbidden()->assertInertia(
            fn (AssertableInertia $page) => $page->component('ErrorPage')->where('status', 403)->missing('metrics')
        );
    }

    public function test_platform_administrators_receive_verified_metrics(): void
    {
        $this->fakeMetrics();
        Gate::define('view-platform', fn (Usuario $user): bool => $user->id === 99);

        $this->actingAs($this->account(99))->get('/')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('metrics.businesses', 3)
                ->where('metrics.users', 0)
                ->where('metrics.activeBusinesses', null)
                ->where('metrics.revenue', null)
                ->where('metrics.recentBusinesses.0.name', 'Salón de prueba')
        );
    }

    public function test_module_pages_do_not_query_global_metrics(): void
    {
        $this->fakeMetrics(mustNotBeCalled: true);
        Gate::define('view-platform', fn (): bool => true);

        $this->actingAs($this->account(99))->get('/usuarios')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->missing('metrics'));
    }
}
