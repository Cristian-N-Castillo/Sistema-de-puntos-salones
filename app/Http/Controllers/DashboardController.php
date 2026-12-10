<?php

namespace App\Http\Controllers;

use App\Contracts\PlatformMetrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController
{
    public function __invoke(Request $request, PlatformMetrics $metrics): Response
    {
        $module = $request->route('module');

        if ($module === null) {
            // Los datos globales solo se consultan y se envían con el permiso explícito de plataforma.
            return Inertia::render('Dashboard', Gate::allows('view-platform')
                ? ['metrics' => $metrics->summary()]
                : []);
        }

        return Inertia::render('PlatformModule', [
            'module' => $module,
            'tab' => $request->route('tab', 'estado'),
        ]);
    }
}
