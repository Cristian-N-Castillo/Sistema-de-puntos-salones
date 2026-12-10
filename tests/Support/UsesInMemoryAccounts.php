<?php

namespace Tests\Support;

use App\Models\AdministradorPlataforma;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Réplica mínima de usuarios y administradores_plataforma en SQLite en memoria,
 * para probar autenticación y permisos sin tocar bdsalon.
 */
trait UsesInMemoryAccounts
{
    protected function setUpInMemoryAccounts(): void
    {
        config(['database.default' => 'sqlite']);
        DB::purge('sqlite');

        Schema::create('usuarios', function ($table): void {
            $table->id();
            $table->string('nombre');
            $table->string('run', 10)->unique();
            $table->string('correo')->unique();
            $table->timestampTz('correo_verificado_en')->nullable();
            $table->string('contrasena');
            $table->string('token_recordar', 100)->nullable();
            $table->timestampTz('creado_en')->nullable();
            $table->timestampTz('actualizado_en')->nullable();
        });

        Schema::create('administradores_plataforma', function ($table): void {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->string('rol')->default(AdministradorPlataforma::SUPERADMINISTRADOR);
            $table->foreignId('otorgado_por')->nullable()->constrained('usuarios');
            $table->timestampTz('otorgado_en');
            $table->timestampTz('revocado_en')->nullable();
        });

        DB::statement("CREATE UNIQUE INDEX un_superadministrador ON administradores_plataforma (rol) WHERE revocado_en IS NULL AND rol = 'superadministrador'");
    }

    protected function createAccount(string $correo, string $password, bool $superadmin = false, string $run = '11111111-1'): Usuario
    {
        $usuario = Usuario::query()->create([
            'nombre' => 'Cuenta '.$correo, 'run' => $run, 'correo' => $correo, 'contrasena' => $password,
        ]);

        if ($superadmin) {
            AdministradorPlataforma::query()->create(['usuario_id' => $usuario->id, 'otorgado_en' => now()]);
        }

        return $usuario;
    }
}
