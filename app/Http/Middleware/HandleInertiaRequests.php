<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Datos del layout comunes a todas las páginas.
     * Mientras no exista autenticación, ninguna petición recibe un usuario ni notificaciones.
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'user' => null,
            'notifications' => [],
        ];
    }
}
