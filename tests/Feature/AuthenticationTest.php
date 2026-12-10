<?php

namespace Tests\Feature;

use App\Contracts\PlatformMetrics;
use App\Models\AdministradorPlataforma;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;
use Tests\Support\UsesInMemoryAccounts;

/**
 * Flujo real de inicio de sesión y del permiso view-platform contra una réplica en memoria.
 */
final class AuthenticationTest extends TestCase
{
    use UsesInMemoryAccounts;

    private const PASSWORD = 'clave-de-prueba-segura';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->setUpInMemoryAccounts();
        RateLimiter::clear('admin@kora.test|127.0.0.1');

        $this->app->instance(PlatformMetrics::class, new class implements PlatformMetrics {
            public function summary(): array
            {
                return ['businesses' => 0, 'activeBusinesses' => null, 'users' => 2, 'revenue' => null, 'recentBusinesses' => []];
            }
        });
    }

    public function test_superadmin_signs_in_and_sees_the_overview(): void
    {
        $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);

        $this->post('/login', ['correo' => '  Admin@Kora.test ', 'contrasena' => self::PASSWORD])
            ->assertRedirect('/');
        $this->assertAuthenticated();

        $this->get('/')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('Dashboard')->where('metrics.users', 2)->where('user.email', 'admin@kora.test')
        );
    }

    public function test_wrong_password_gets_a_generic_error(): void
    {
        $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);

        $this->from('/login')->post('/login', ['correo' => 'admin@kora.test', 'contrasena' => 'otra-clave'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['correo' => 'El correo o la contraseña no son válidos.']);
        $this->assertGuest();

        $this->from('/login')->post('/login', ['correo' => 'nadie@kora.test', 'contrasena' => 'otra-clave'])
            ->assertSessionHasErrors(['correo' => 'El correo o la contraseña no son válidos.']);
    }

    public function test_business_accounts_can_sign_in_but_cannot_see_the_platform(): void
    {
        $this->createAccount('salon@kora.test', self::PASSWORD);

        $this->post('/login', ['correo' => 'salon@kora.test', 'contrasena' => self::PASSWORD])->assertRedirect('/');
        $this->get('/')->assertForbidden();
        $this->get('/negocios')->assertForbidden();
    }

    public function test_revoked_superadmins_lose_access(): void
    {
        $usuario = $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);
        AdministradorPlataforma::query()->where('usuario_id', $usuario->id)->update(['revocado_en' => now()]);

        $this->actingAs($usuario)->get('/')->assertForbidden();
    }

    public function test_only_one_active_superadmin_is_allowed(): void
    {
        $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);
        $second = $this->createAccount('otra@kora.test', self::PASSWORD, run: '22222222-2');

        $this->expectException(\Illuminate\Database\QueryException::class);
        AdministradorPlataforma::query()->create(['usuario_id' => $second->id, 'otorgado_en' => now()]);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['correo' => 'admin@kora.test', 'contrasena' => 'incorrecta']);
        }

        $this->post('/login', ['correo' => 'admin@kora.test', 'contrasena' => self::PASSWORD])
            ->assertSessionHasErrors('correo');
        $this->assertGuest();
    }

    public function test_signed_in_users_skip_the_login_and_can_sign_out(): void
    {
        $usuario = $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);

        $this->actingAs($usuario)->get('/login')->assertRedirect('/');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_empty_and_malformed_fields_get_spanish_messages(): void
    {
        $this->from('/login')->post('/login', ['correo' => '', 'contrasena' => ''])
            ->assertSessionHasErrors(['correo' => 'Ingresa tu correo.', 'contrasena' => 'Ingresa tu contraseña.']);

        $this->from('/login')->post('/login', ['correo' => 'no-es-un-correo', 'contrasena' => 'x'])
            ->assertSessionHasErrors(['correo' => 'Ingresa un correo válido, por ejemplo nombre@empresa.cl.']);

        $this->from('/login')->post('/login', ['correo' => 'admin@kora.test', 'contrasena' => str_repeat('a', 256)])
            ->assertSessionHasErrors('contrasena');
    }

    public function test_password_spaces_are_not_trimmed(): void
    {
        $this->createAccount('admin@kora.test', '  clave con espacios  ', superadmin: true);

        $this->post('/login', ['correo' => 'admin@kora.test', 'contrasena' => 'clave con espacios'])
            ->assertSessionHasErrors('correo');
        $this->assertGuest();

        $this->post('/login', ['correo' => 'admin@kora.test', 'contrasena' => '  clave con espacios  '])
            ->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_failed_attempts_take_a_constant_minimum_time(): void
    {
        $started = microtime(true);
        $this->post('/login', ['correo' => 'nadie@kora.test', 'contrasena' => 'incorrecta']);

        $this->assertGreaterThanOrEqual(0.39, microtime(true) - $started);
    }

    public function test_expired_forms_return_to_the_login_with_a_notice(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_prueba-419', fn () => abort(419));

        $this->from('/login')->post('/_prueba-419')->assertRedirect('/login')
            ->assertSessionHas('status', 'La sesión expiró por inactividad. Inténtalo nuevamente.');
    }

    public function test_signing_out_shows_a_confirmation(): void
    {
        $this->actingAs($this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true));

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page->where('status', 'Cerraste sesión correctamente.'));
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $usuario = $this->createAccount('admin@kora.test', self::PASSWORD);

        $this->assertNotSame(self::PASSWORD, $usuario->getAuthPassword());
        $this->assertTrue(password_verify(self::PASSWORD, $usuario->getAuthPassword()));
        $this->assertArrayNotHasKey('contrasena', $usuario->toArray());
    }
}
