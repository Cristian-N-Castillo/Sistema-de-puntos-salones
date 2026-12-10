<?php

namespace App\Services;

use App\Contracts\PlatformMetrics;
use Illuminate\Support\Facades\DB;

/**
 * Lee los indicadores globales desde bdsalon en una transacción de solo lectura.
 */
final class PostgreSqlPlatformMetrics implements PlatformMetrics
{
    private const RECENT_LIMIT = 5;

    public function summary(): array
    {
        $connection = DB::connection('pgsql');

        return $connection->transaction(function () use ($connection): array {
            $connection->statement('SET TRANSACTION READ ONLY');
            $connection->statement("SET LOCAL statement_timeout = '5s'");

            $totals = $connection->selectOne(
                'SELECT (SELECT count(*) FROM negocios) AS businesses, (SELECT count(*) FROM usuarios) AS users'
            );

            $recent = $connection->select(
                'SELECT id, nombre, publicado, creado_en FROM negocios ORDER BY creado_en DESC, id DESC LIMIT ?',
                [self::RECENT_LIMIT]
            );

            return [
                'businesses' => (int) $totals->businesses,
                // Requiere un registro de habilitación por parte de Kora; la columna publicado no lo representa.
                'activeBusinesses' => null,
                'users' => (int) $totals->users,
                // Requiere registros de facturación propios de Kora; los pagos de reservas son ventas de los negocios.
                'revenue' => null,
                'recentBusinesses' => array_map(fn (object $row): array => [
                    'id' => (int) $row->id,
                    'name' => $row->nombre,
                    'published' => (bool) $row->publicado,
                    'createdAt' => (new \DateTimeImmutable($row->creado_en))->format(DATE_ATOM),
                ], $recent),
            ];
        });
    }
}
