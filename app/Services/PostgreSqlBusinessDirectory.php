<?php

namespace App\Services;

use App\Contracts\BusinessDirectory;
use App\Support\BusinessFilters;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Lee negocios de bdsalon en transacciones de solo lectura y con tiempo límite.
 * Todos los valores de usuario van como parámetros enlazados.
 */
final class PostgreSqlBusinessDirectory implements BusinessDirectory
{
    public function search(BusinessFilters $filters): array
    {
        return $this->readOnly(function (Connection $db) use ($filters): array {
            [$searchSql, $bindings] = $this->searchClause($filters->search);

            $counts = $db->selectOne(
                "SELECT count(*) AS total, count(*) FILTER (WHERE n.publicado) AS published FROM negocios n WHERE {$searchSql}",
                $bindings,
            );

            $statusSql = match ($filters->status) {
                'publicados' => ' AND n.publicado',
                'borradores' => ' AND NOT n.publicado',
                default => '',
            };
            $orderSql = $filters->sort === 'nombre' ? 'lower(n.nombre), n.id' : 'n.creado_en DESC, n.id DESC';

            $total = match ($filters->status) {
                'publicados' => (int) $counts->published,
                'borradores' => (int) $counts->total - (int) $counts->published,
                default => (int) $counts->total,
            };
            $pages = max(1, (int) ceil($total / BusinessFilters::PER_PAGE));
            $page = min($filters->page, $pages);

            $rows = $db->select(
                "SELECT n.id, n.nombre, n.slug, n.publicado, n.creado_en,
                        (SELECT count(*) FROM profesionales p WHERE p.negocio_id = n.id AND p.activo) AS profesionales,
                        (SELECT count(*) FROM servicios s WHERE s.negocio_id = n.id AND s.activo) AS servicios
                   FROM negocios n
                  WHERE {$searchSql}{$statusSql}
                  ORDER BY {$orderSql}
                  LIMIT ? OFFSET ?",
                [...$bindings, BusinessFilters::PER_PAGE, ($page - 1) * BusinessFilters::PER_PAGE],
            );

            return [
                'items' => array_map($this->summary(...), $rows),
                'total' => $total,
                'page' => $page,
                'pages' => $pages,
                'counts' => [
                    'all' => (int) $counts->total,
                    'published' => (int) $counts->published,
                    'draft' => (int) $counts->total - (int) $counts->published,
                ],
            ];
        });
    }

    public function find(int $id): ?array
    {
        return $this->readOnly(function (Connection $db) use ($id): ?array {
            $row = $db->selectOne(
                "SELECT n.id, n.nombre, n.slug, n.descripcion, n.zona_horaria, n.publicado, n.creado_en, n.actualizado_en,
                        (SELECT count(*) FROM profesionales p WHERE p.negocio_id = n.id AND p.activo) AS profesionales,
                        (SELECT count(*) FROM servicios s WHERE s.negocio_id = n.id AND s.activo) AS servicios,
                        (SELECT count(*) FROM miembros_negocio m WHERE m.negocio_id = n.id AND m.activo) AS miembros
                   FROM negocios n
                  WHERE n.id = ?",
                [$id],
            );

            if ($row === null) {
                return null;
            }

            $owners = $db->select(
                "SELECT u.nombre, u.correo
                   FROM miembros_negocio m
                   JOIN roles r ON r.id = m.rol_id AND r.codigo = 'propietario'
                   JOIN usuarios u ON u.id = m.usuario_id
                  WHERE m.negocio_id = ? AND m.activo
                  ORDER BY u.nombre",
                [$id],
            );

            return [
                ...$this->summary($row),
                'description' => $row->descripcion,
                'timezone' => $row->zona_horaria,
                'updatedAt' => self::iso($row->actualizado_en),
                'members' => (int) $row->miembros,
                'owners' => array_map(fn (object $owner): array => ['name' => $owner->nombre, 'email' => $owner->correo], $owners),
            ];
        });
    }

    /** @return array{0: string, 1: list<string>} */
    private function searchClause(string $search): array
    {
        if ($search === '') {
            return ['TRUE', []];
        }

        $like = '%'.addcslashes($search, '\\%_').'%';

        return ["(n.nombre ILIKE ? ESCAPE '\\' OR n.slug ILIKE ? ESCAPE '\\')", [$like, $like]];
    }

    private function summary(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'name' => $row->nombre,
            'slug' => $row->slug,
            'published' => (bool) $row->publicado,
            'createdAt' => self::iso($row->creado_en),
            'professionals' => (int) $row->profesionales,
            'services' => (int) $row->servicios,
            // Sin tablas de planes ni de habilitación por Kora: se informa la ausencia de fuente.
            'plan' => null,
            'enabled' => null,
        ];
    }

    private static function iso(string $timestamp): string
    {
        return (new \DateTimeImmutable($timestamp))->format(DATE_ATOM);
    }

    /**
     * @template T
     * @param  callable(Connection): T  $callback
     * @return T
     */
    private function readOnly(callable $callback): mixed
    {
        $db = DB::connection('pgsql');

        return $db->transaction(function () use ($db, $callback) {
            $db->statement('SET TRANSACTION READ ONLY');
            $db->statement("SET LOCAL statement_timeout = '5s'");

            return $callback($db);
        });
    }
}
