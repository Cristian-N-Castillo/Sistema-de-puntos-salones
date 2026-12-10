<?php

namespace App\Contracts;

interface PlatformMetrics
{
    /**
     * Indicadores globales de Kora. Un valor null significa que no existe una fuente verificable,
     * a diferencia de un cero confirmado.
     *
     * @return array{
     *     businesses: int,
     *     activeBusinesses: int|null,
     *     users: int,
     *     revenue: int|null,
     *     recentBusinesses: list<array{id: int, name: string, published: bool, createdAt: string}>
     * }
     */
    public function summary(): array;
}
