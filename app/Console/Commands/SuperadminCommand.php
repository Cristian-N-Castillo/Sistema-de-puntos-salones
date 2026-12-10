<?php

namespace App\Console\Commands;

use App\Models\AdministradorPlataforma;
use App\Models\Usuario;
use App\Support\Run;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea o recupera la única cuenta de superadministración de Kora.
 * La contraseña se pide de forma oculta para que no quede en el historial ni en archivos.
 */
final class SuperadminCommand extends Command
{
    private const MIN_PASSWORD_LENGTH = 10;

    protected $signature = 'kora:superadmin {--correo= : Correo de la cuenta}';

    protected $description = 'Crea o recupera la cuenta de superadministración de Kora';

    public function handle(): int
    {
        $correo = Str::lower(trim((string) ($this->option('correo') ?: $this->ask('Correo de la cuenta'))));
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo no es válido.');
            return self::FAILURE;
        }

        try {
            return DB::transaction(fn (): int => $this->apply($correo));
        } catch (\DomainException $cancelled) {
            // Se revierte todo: ni la cuenta nueva ni la contraseña quedan guardadas.
            $this->warn($cancelled->getMessage());
            return self::FAILURE;
        }
    }

    private function apply(string $correo): int
    {
        $usuario = Usuario::query()->where('correo', $correo)->lockForUpdate()->first();

        if ($usuario === null) {
            $usuario = $this->createAccount($correo);
            if ($usuario === null) {
                return self::FAILURE;
            }
        } elseif ($this->confirm("La cuenta {$correo} ya existe. ¿Quieres restablecer su contraseña?", false)) {
            $password = $this->askPassword();
            if ($password === null) {
                return self::FAILURE;
            }
            $usuario->forceFill(['contrasena' => $password, 'token_recordar' => null])->save();
            $this->info('Contraseña restablecida.');
        }

        return $this->grantPlatformAccess($usuario);
    }

    private function createAccount(string $correo): ?Usuario
    {
        $nombre = trim((string) $this->ask('Nombre completo'));
        $run = Run::normalize((string) $this->ask('RUN (por ejemplo 12345678-5)'));

        if ($nombre === '' || mb_strlen($nombre) > 255) {
            $this->error('El nombre es obligatorio y admite hasta 255 caracteres.');
            return null;
        }
        if (! Run::isValid($run)) {
            $this->error('El RUN no es válido.');
            return null;
        }
        if (Usuario::query()->where('run', $run)->exists()) {
            $this->error('Ya existe una cuenta con ese RUN.');
            return null;
        }

        $password = $this->askPassword();
        if ($password === null) {
            return null;
        }

        $usuario = Usuario::query()->create([
            'nombre' => $nombre, 'run' => $run, 'correo' => $correo, 'contrasena' => $password,
        ]);
        $this->info("Cuenta {$correo} creada.");

        return $usuario;
    }

    private function askPassword(): ?string
    {
        $password = (string) $this->secret('Contraseña (no se mostrará)');
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $this->error('La contraseña debe tener al menos '.self::MIN_PASSWORD_LENGTH.' caracteres.');
            return null;
        }
        if (! hash_equals($password, (string) $this->secret('Repite la contraseña'))) {
            $this->error('Las contraseñas no coinciden.');
            return null;
        }

        return $password;
    }

    private function grantPlatformAccess(Usuario $usuario): int
    {
        $current = AdministradorPlataforma::query()->vigentes()->lockForUpdate()->with('usuario')->first();

        if ($current?->usuario_id === $usuario->id) {
            $this->info("{$usuario->correo} ya es el superadministrador de Kora.");
            return self::SUCCESS;
        }

        if ($current !== null) {
            if (! $this->confirm("El superadministrador actual es {$current->usuario->correo}. ¿Revocarlo y asignar a {$usuario->correo}?", false)) {
                throw new \DomainException('Operación cancelada. No se guardó ningún cambio.');
            }
            $current->forceFill(['revocado_en' => now()])->save();
        }

        AdministradorPlataforma::query()->create([
            'usuario_id' => $usuario->id,
            'rol' => AdministradorPlataforma::SUPERADMINISTRADOR,
            'otorgado_por' => $current?->usuario_id,
            'otorgado_en' => now(),
        ]);
        $this->info("{$usuario->correo} es ahora el superadministrador de Kora.");

        return self::SUCCESS;
    }
}
