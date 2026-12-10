<?php

namespace Tests\Feature;

use App\Contracts\BusinessDirectory;
use App\Support\BusinessFilters;
use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Support\UsesInMemoryAccounts;

/**
 * Directorio de negocios: permiso real, filtros validados en el servidor y ficha enlazable.
 */
final class BusinessesTest extends TestCase
{
    use UsesInMemoryAccounts;

    private object $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->setUpInMemoryAccounts();

        $this->directory = new class implements BusinessDirectory {
            public ?BusinessFilters $lastFilters = null;
            public int $searches = 0;

            public function search(BusinessFilters $filters): array
            {
                $this->lastFilters = $filters;
                $this->searches++;

                return [
                    'items' => [$this->business()],
                    'total' => 1, 'page' => 1, 'pages' => 1,
                    'counts' => ['all' => 1, 'published' => 1, 'draft' => 0],
                ];
            }

            public function find(int $id): ?array
            {
                return $id === 7 ? [...$this->business(), 'description' => null, 'timezone' => 'America/Santiago',
                    'updatedAt' => '2026-12-10T10:00:00-03:00', 'members' => 2, 'owners' => [['name' => 'Ana', 'email' => 'ana@kora.test']]] : null;
            }

            private function business(): array
            {
                return ['id' => 7, 'name' => 'Salón Aurora', 'slug' => 'salon-aurora', 'published' => true,
                    'createdAt' => '2026-12-01T10:00:00-03:00', 'professionals' => 3, 'services' => 5, 'plan' => null, 'enabled' => null];
            }
        };
        $this->app->instance(BusinessDirectory::class, $this->directory);
    }

    public function test_guests_and_business_accounts_cannot_list_businesses(): void
    {
        $this->get('/negocios')->assertRedirect('/login');
        $this->get('/negocios/7')->assertRedirect('/login');

        $owner = $this->createAccount('negocio@kora.test', 'clave-de-prueba-segura');
        $this->actingAs($owner)->get('/negocios')->assertForbidden();
        $this->actingAs($owner)->get('/negocios/7')->assertForbidden();

        $this->assertSame(0, $this->directory->searches, 'Sin permiso no se consulta el directorio.');
    }

    public function test_superadmin_sees_the_directory_without_invented_plan_or_status(): void
    {
        $admin = $this->createAccount('admin@kora.test', 'clave-de-prueba-segura', superadmin: true);

        $this->actingAs($admin)->get('/negocios')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('Businesses')
                ->where('directory.items.0.name', 'Salón Aurora')
                ->where('directory.items.0.plan', null)
                ->where('directory.items.0.enabled', null)
                ->where('directory.counts.all', 1)
                ->where('filters', ['q' => '', 'estado' => 'todos', 'orden' => 'recientes', 'vista' => 'lista', 'pagina' => 1])
                ->where('selected', null)
        );
    }

    public function test_filters_are_validated_on_the_server(): void
    {
        $admin = $this->createAccount('admin@kora.test', 'clave-de-prueba-segura', superadmin: true);

        $this->actingAs($admin)->get('/negocios?q=%20Aurora%20&estado=publicados&orden=nombre&vista=galeria&pagina=2')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('filters', [
                'q' => 'Aurora', 'estado' => 'publicados', 'orden' => 'nombre', 'vista' => 'galeria', 'pagina' => 2,
            ]));

        $this->actingAs($admin)->get('/negocios?estado=activos&orden=drop&vista=x&pagina=-3&q[]=1')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('filters', [
                'q' => '', 'estado' => 'todos', 'orden' => 'recientes', 'vista' => 'lista', 'pagina' => 1,
            ]));

        $this->actingAs($admin)->get('/negocios?q='.str_repeat('a', 300))->assertOk();
        $this->assertSame(100, mb_strlen($this->directory->lastFilters->search));
    }

    public function test_business_profile_has_its_own_url(): void
    {
        $admin = $this->createAccount('admin@kora.test', 'clave-de-prueba-segura', superadmin: true);

        $this->actingAs($admin)->get('/negocios/7?vista=compacta')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('Businesses')
                ->where('selected.id', 7)
                ->where('selected.owners.0.email', 'ana@kora.test')
                ->where('filters.vista', 'compacta')
                ->has('directory.items', 1)
        );

        $this->actingAs($admin)->get('/negocios/999')->assertNotFound();
        $this->actingAs($admin)->get('/negocios/abc')->assertNotFound();
    }

    public function test_opening_a_profile_does_not_reload_the_list(): void
    {
        $admin = $this->createAccount('admin@kora.test', 'clave-de-prueba-segura', superadmin: true);
        $version = $this->actingAs($admin)->get('/negocios')->viewData('page')['version'];
        $this->directory->searches = 0;

        $this->actingAs($admin)->get('/negocios/7', [
            'X-Inertia' => 'true', 'X-Inertia-Version' => $version,
            'X-Inertia-Partial-Component' => 'Businesses', 'X-Inertia-Partial-Data' => 'selected',
        ])->assertOk()->assertJsonPath('props.selected.id', 7)->assertJsonMissingPath('props.directory');

        $this->assertSame(0, $this->directory->searches);
    }
}
