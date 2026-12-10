<?php

use App\Services\PostgreSqlSchema;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;

Artisan::command('kora:esquema', function (PostgreSqlSchema $schema): int {
    if (! filled(config('database.connections.pgsql.username'))) {
        $this->error('Configura DB_USERNAME y DB_PASSWORD en .env.');
        return 1;
    }

    try {
        $catalog = $schema->inspect();
    } catch (Throwable $exception) {
        // Solo se informa la categoría del error: el mensaje del controlador puede incluir datos de conexión.
        $sqlState = $exception instanceof QueryException || $exception instanceof PDOException
            ? (string) ($exception->errorInfo[0] ?? $exception->getCode())
            : null;

        $this->error(match (true) {
            str_contains($exception->getMessage(), 'no password supplied') => 'PostgreSQL exige contraseña para este usuario. Completa DB_PASSWORD en .env.',
            $sqlState === '28P01', $sqlState === '28000',
            (bool) preg_match('/password authentication failed|autentificaci.n password/i', $exception->getMessage())
                => 'PostgreSQL rechazó el usuario o la contraseña configurados.',
            $sqlState === '3D000' => 'La base de datos configurada no existe.',
            $sqlState === '42501' => 'El usuario no tiene permiso de lectura sobre el catálogo.',
            $sqlState !== null && str_starts_with($sqlState, '08') => 'No se pudo conectar con PostgreSQL. Revisa DB_HOST, DB_PORT y que el servicio esté activo.',
            $exception instanceof RuntimeException && ! $exception instanceof PDOException => $exception->getMessage(),
            default => 'No se pudo inspeccionar bdsalon'.($sqlState ? " (SQLSTATE {$sqlState})." : '.'),
        });

        return 1;
    }

    $this->line(json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    return 0;
})->purpose('Inspecciona el esquema de bdsalon en una transacción de solo lectura');
