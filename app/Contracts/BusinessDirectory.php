<?php

namespace App\Contracts;

use App\Support\BusinessFilters;

/**
 * Directorio de negocios de Kora para la superadministración. Solo lectura.
 * Plan y habilitación por Kora no tienen fuente todavía: se informan como null, nunca inventados.
 *
 * @phpstan-type BusinessSummary array{
 *     id: int, name: string, slug: string, published: bool, createdAt: string,
 *     professionals: int, services: int, plan: null, enabled: null
 * }
 */
interface BusinessDirectory
{
    /**
     * @return array{
     *     items: list<BusinessSummary>,
     *     total: int,
     *     page: int,
     *     pages: int,
     *     counts: array{all: int, published: int, draft: int}
     * }
     */
    public function search(BusinessFilters $filters): array;

    /**
     * @return (BusinessSummary&array{
     *     description: string|null, timezone: string, updatedAt: string, members: int,
     *     owners: list<array{name: string, email: string}>
     * })|null
     */
    public function find(int $id): ?array;
}
