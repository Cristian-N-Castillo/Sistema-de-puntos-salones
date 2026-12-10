<?php

namespace Tests\Feature;

use App\Models\AdministradorPlataforma;
use App\Models\Usuario;
use App\Support\Run;
use Illuminate\Foundation\Testing\TestCase;
use Tests\Support\UsesInMemoryAccounts;

final class SuperadminCommandTest extends TestCase
{
    use UsesInMemoryAccounts;

    private const PASSWORD = 'clave-de-prueba-segura';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInMemoryAccounts();
    }

    public function test_it_creates_the_account_and_grants_platform_access(): void
    {
        $this->artisan('kora:superadmin', ['--correo' => 'Admin@Kora.test'])
            ->expectsQuestion('Nombre completo', 'Persona Administradora')
            ->expectsQuestion('RUN (por ejemplo 12345678-5)', '12.345.678-5')
            ->expectsQuestion('Contraseña (no se mostrará)', self::PASSWORD)
            ->expectsQuestion('Repite la contraseña', self::PASSWORD)
            ->expectsOutput('admin@kora.test es ahora el superadministrador de Kora.')
            ->assertSuccessful();

        $usuario = Usuario::query()->where('correo', 'admin@kora.test')->sole();
        $this->assertSame('12345678-5', $usuario->run);
        $this->assertTrue(password_verify(self::PASSWORD, $usuario->getAuthPassword()));
        $this->assertTrue($usuario->esSuperadministrador());
    }

    public function test_it_rejects_an_invalid_run_without_saving(): void
    {
        $this->artisan('kora:superadmin', ['--correo' => 'admin@kora.test'])
            ->expectsQuestion('Nombre completo', 'Persona Administradora')
            ->expectsQuestion('RUN (por ejemplo 12345678-5)', '12345678-9')
            ->expectsOutput('El RUN no es válido.')
            ->assertFailed();

        $this->assertSame(0, Usuario::query()->count());
    }

    public function test_it_rejects_mismatched_passwords(): void
    {
        $this->artisan('kora:superadmin', ['--correo' => 'admin@kora.test'])
            ->expectsQuestion('Nombre completo', 'Persona Administradora')
            ->expectsQuestion('RUN (por ejemplo 12345678-5)', '12345678-5')
            ->expectsQuestion('Contraseña (no se mostrará)', self::PASSWORD)
            ->expectsQuestion('Repite la contraseña', 'otra-clave-distinta')
            ->expectsOutput('Las contraseñas no coinciden.')
            ->assertFailed();

        $this->assertSame(0, Usuario::query()->count());
    }

    public function test_it_recovers_access_by_resetting_the_password(): void
    {
        $usuario = $this->createAccount('admin@kora.test', 'clave-olvidada-123', superadmin: true);

        $this->artisan('kora:superadmin', ['--correo' => 'admin@kora.test'])
            ->expectsConfirmation('La cuenta admin@kora.test ya existe. ¿Quieres restablecer su contraseña?', 'yes')
            ->expectsQuestion('Contraseña (no se mostrará)', self::PASSWORD)
            ->expectsQuestion('Repite la contraseña', self::PASSWORD)
            ->expectsOutput('admin@kora.test ya es el superadministrador de Kora.')
            ->assertSuccessful();

        $this->assertTrue(password_verify(self::PASSWORD, $usuario->fresh()->getAuthPassword()));
    }

    public function test_replacing_the_superadmin_requires_confirmation(): void
    {
        $this->createAccount('admin@kora.test', self::PASSWORD, superadmin: true);
        $this->createAccount('nueva@kora.test', self::PASSWORD, run: '22222222-2');

        $this->artisan('kora:superadmin', ['--correo' => 'nueva@kora.test'])
            ->expectsConfirmation('La cuenta nueva@kora.test ya existe. ¿Quieres restablecer su contraseña?', 'no')
            ->expectsConfirmation('El superadministrador actual es admin@kora.test. ¿Revocarlo y asignar a nueva@kora.test?', 'no')
            ->expectsOutput('Operación cancelada. No se guardó ningún cambio.')
            ->assertFailed();
        $this->assertSame('admin@kora.test', AdministradorPlataforma::query()->vigentes()->sole()->usuario->correo);

        $this->artisan('kora:superadmin', ['--correo' => 'nueva@kora.test'])
            ->expectsConfirmation('La cuenta nueva@kora.test ya existe. ¿Quieres restablecer su contraseña?', 'no')
            ->expectsConfirmation('El superadministrador actual es admin@kora.test. ¿Revocarlo y asignar a nueva@kora.test?', 'yes')
            ->assertSuccessful();
        $this->assertSame('nueva@kora.test', AdministradorPlataforma::query()->vigentes()->sole()->usuario->correo);
        $this->assertSame(2, AdministradorPlataforma::query()->count());
    }

    public function test_run_validation_matches_bdsalon(): void
    {
        $this->assertTrue(Run::isValid('12345678-5'));
        $this->assertTrue(Run::isValid('11111111-1'));
        $this->assertFalse(Run::isValid('12345678-9'));
        $this->assertFalse(Run::isValid('012345678-5'));
        $this->assertSame('12345678-5', Run::normalize('12.345.678-5'));
        $this->assertSame('10000013-K', Run::normalize('10.000.013-k'));
    }
}
