<?php

namespace Tests\Feature;

use App\Contracts\PlatformMetrics;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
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

    public function test_guests_never_trigger_the_global_query(): void
    {
        $this->fakeMetrics(mustNotBeCalled: true);

        $this->get('/?role=superadmin&view-platform=1')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('Dashboard')->missing('metrics')
        );
    }

    public function test_signed_in_users_without_platform_permission_are_denied(): void
    {
        $this->fakeMetrics(mustNotBeCalled: true);

        $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Cuenta de negocio']))
            ->get('/')->assertOk()->assertInertia(
                fn (AssertableInertia $page) => $page->missing('metrics')
            );
    }

    public function test_platform_administrators_receive_verified_metrics(): void
    {
        $this->fakeMetrics();
        Gate::define('view-platform', fn (Authenticatable $user): bool => $user->getAuthIdentifier() === 99);

        $this->actingAs(new GenericUser(['id' => 99, 'name' => 'Superadministración']))
            ->get('/')->assertOk()->assertInertia(
                fn (AssertableInertia $page) => $page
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
        Gate::define('view-platform', fn (?Authenticatable $user = null): bool => true);

        $this->get('/negocios')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->missing('metrics'));
    }
}
