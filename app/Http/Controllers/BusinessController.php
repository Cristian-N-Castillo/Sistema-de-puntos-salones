<?php

namespace App\Http\Controllers;

use App\Contracts\BusinessDirectory;
use App\Support\BusinessFilters;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Directorio de negocios. Las rutas exigen sesión y el permiso view-platform.
 * La ficha se abre como panel sobre la misma página, con su propia URL enlazable.
 */
final class BusinessController
{
    public function index(Request $request, BusinessDirectory $directory): Response
    {
        return $this->render($request, $directory, null);
    }

    public function show(Request $request, BusinessDirectory $directory, int $negocio): Response
    {
        $selected = $directory->find($negocio);
        abort_if($selected === null, 404);

        return $this->render($request, $directory, $selected);
    }

    private function render(Request $request, BusinessDirectory $directory, ?array $selected): Response
    {
        $filters = BusinessFilters::fromRequest($request);

        return Inertia::render('Businesses', [
            // Closure: al abrir o cerrar la ficha con una recarga parcial no se vuelve a consultar la lista.
            'directory' => fn (): array => $directory->search($filters),
            'filters' => $filters->toArray(),
            'selected' => $selected,
        ]);
    }
}
