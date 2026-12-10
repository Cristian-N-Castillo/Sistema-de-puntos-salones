<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\Support\UsesInMemoryAccounts;

/**
 * Mi cuenta y Facturación: acceso permitido y denegado, cambio de contraseña y cierre de otras sesiones.
 */
final class AccountTest extends TestCase
{
    use UsesInMemoryAccounts;

    private const PASSWORD = 'Clave-actual-2026';
    private const NEW_PASSWORD = 'Nueva-clave-2027';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->setUpInMemoryAccounts();
    }

    private function superadmin(): Usuario
    {
        return $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);
    }

    public function test_guests_cannot_reach_account_or_billing(): void
    {
        $this->get('/cuenta')->assertRedirect('/login');
        $this->get('/facturacion')->assertRedirect('/login');
        $this->put('/cuenta/contrasena', [])->assertRedirect('/login');
        $this->delete('/cuenta/otras-sesiones', [])->assertRedirect('/login');
    }

    public function test_accounts_without_platform_permission_are_denied(): void
    {
        $owner = $this->createAccount('negocio@kora.test', self::PASSWORD);

        $this->actingAs($owner)->get('/cuenta')->assertForbidden();
        $this->actingAs($owner)->get('/facturacion')->assertForbidden();
        $this->actingAs($owner)->put('/cuenta/contrasena', [
            'contrasena_actual' => self::PASSWORD, 'contrasena' => self::NEW_PASSWORD, 'contrasena_confirmation' => self::NEW_PASSWORD,
        ])->assertForbidden();

        $this->assertTrue(Hash::check(self::PASSWORD, $owner->fresh()->contrasena));
    }

    public function test_superadmin_sees_their_profile_without_secrets(): void
    {
        $this->actingAs($this->superadmin())->get('/cuenta')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('Account')
                ->where('account.email', 'admin@kora.test')
                ->where('account.run', '11111111-1')
                ->where('account.role', 'Superadministrador')
                ->whereType('account.grantedAt', 'string')
                ->missing('account.contrasena')
                ->missing('account.token_recordar')
        );
    }

    public function test_billing_renders_without_invented_data(): void
    {
        $this->actingAs($this->superadmin())->get('/facturacion')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('PlatformModule')->where('module', 'facturacion')->missing('metrics')
        );
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)->from('/cuenta')->put('/cuenta/contrasena', [
            'contrasena_actual' => 'otra-clave', 'contrasena' => self::NEW_PASSWORD, 'contrasena_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect('/cuenta')->assertSessionHasErrors(['contrasena_actual' => 'La contraseña actual no es correcta.']);

        $this->assertTrue(Hash::check(self::PASSWORD, $admin->fresh()->contrasena));
    }

    public function test_password_change_enforces_the_rules(): void
    {
        $admin = $this->superadmin();
        $attempt = fn (string $new, ?string $confirmation = null) => $this->actingAs($admin)->from('/cuenta')->put('/cuenta/contrasena', [
            'contrasena_actual' => self::PASSWORD, 'contrasena' => $new, 'contrasena_confirmation' => $confirmation ?? $new,
        ]);

        $attempt('Corta-1')->assertSessionHasErrors(['contrasena' => 'La contraseña debe tener al menos 10 caracteres.']);
        $attempt('sinmayusculas-2026')->assertSessionHasErrors(['contrasena' => 'La contraseña debe combinar mayúsculas y minúsculas.']);
        $attempt('Sin-numeros-nunca')->assertSessionHasErrors(['contrasena' => 'La contraseña debe incluir al menos un número.']);
        $attempt(self::NEW_PASSWORD, 'Distinta-clave-2027')->assertSessionHasErrors(['contrasena' => 'Las contraseñas nuevas no coinciden.']);
        $attempt(self::PASSWORD)->assertSessionHasErrors(['contrasena' => 'La nueva contraseña debe ser distinta de la actual.']);

        $this->assertTrue(Hash::check(self::PASSWORD, $admin->fresh()->contrasena));
    }

    public function test_password_change_hashes_it_and_keeps_the_current_session(): void
    {
        $admin = $this->superadmin();
        $admin->forceFill(['token_recordar' => 'token-de-otro-equipo'])->save();

        $this->actingAs($admin)->put('/cuenta/contrasena', [
            'contrasena_actual' => self::PASSWORD, 'contrasena' => ' '.self::NEW_PASSWORD, 'contrasena_confirmation' => ' '.self::NEW_PASSWORD,
        ])->assertRedirect('/cuenta')->assertSessionHas('status');

        $stored = $admin->fresh();
        $this->assertNotSame(' '.self::NEW_PASSWORD, $stored->contrasena);
        $this->assertTrue(Hash::check(' '.self::NEW_PASSWORD, $stored->contrasena), 'Los espacios forman parte de la contraseña.');
        $this->assertNotSame('token-de-otro-equipo', $stored->token_recordar);

        $this->get('/cuenta')->assertOk();
        $this->assertAuthenticatedAs($stored);
    }

    public function test_sessions_with_the_old_password_are_closed(): void
    {
        $admin = $this->superadmin();
        $oldHash = $admin->contrasena;
        $admin->forceFill(['contrasena' => self::NEW_PASSWORD])->save();

        $this->actingAs($admin)->withSession(['password_hash_web' => $oldHash])->get('/cuenta')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_closing_other_sessions_requires_the_password(): void
    {
        $admin = $this->superadmin();
        $oldHash = $admin->contrasena;

        $this->actingAs($admin)->from('/cuenta')->delete('/cuenta/otras-sesiones', ['contrasena_confirmar' => 'otra-clave'])
            ->assertSessionHasErrors(['contrasena_confirmar' => 'La contraseña no es correcta.']);
        $this->assertSame($oldHash, $admin->fresh()->contrasena);

        $this->actingAs($admin)->delete('/cuenta/otras-sesiones', ['contrasena_confirmar' => self::PASSWORD])
            ->assertRedirect('/cuenta')->assertSessionHas('status', 'Cerraste la sesión en los demás equipos.');

        $stored = $admin->fresh();
        $this->assertNotSame($oldHash, $stored->contrasena, 'El nuevo hash invalida las sesiones de otros equipos.');
        $this->assertTrue(Hash::check(self::PASSWORD, $stored->contrasena));
        $this->get('/cuenta')->assertOk();
    }
}
