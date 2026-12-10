<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;

final class SchemaCommandTest extends TestCase
{
    public function test_it_stops_before_connecting_without_credentials(): void
    {
        config(['database.connections.pgsql.username' => null]);

        $this->artisan('kora:esquema')
            ->expectsOutput('Configura DB_USERNAME y DB_PASSWORD en .env.')
            ->assertExitCode(1);
    }

    public function test_it_reports_a_connection_failure_without_exposing_details(): void
    {
        config([
            'database.connections.pgsql.username' => 'kora_prueba',
            'database.connections.pgsql.password' => 'no-es-real',
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => '1',
        ]);

        $this->artisan('kora:esquema')
            ->expectsOutput('No se pudo conectar con PostgreSQL. Revisa DB_HOST, DB_PORT y que el servicio esté activo.')
            ->doesntExpectOutputToContain('no-es-real')
            ->assertExitCode(1);
    }
}
