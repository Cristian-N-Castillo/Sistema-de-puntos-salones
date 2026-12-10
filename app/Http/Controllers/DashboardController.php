<?php

namespace App\Http\Controllers;

use App\Contracts\PlatformMetrics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Las rutas ya exigen sesión y el permiso view-platform; aquí solo se arma la vista.
 */
final class DashboardController
{
    public function __invoke(Request $request, PlatformMetrics $metrics): Response
    {
        $module = $request->route('module');

        if ($module === null) {
            return Inertia::render('Dashboard', ['metrics' => $metrics->summary()]);
        }

        return Inertia::render('PlatformModule', [
            'module' => $module,
            'tab' => $request->route('tab', 'estado'),
        ]);
    }
}
