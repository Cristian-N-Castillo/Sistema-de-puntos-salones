<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Datos del layout comunes a todas las páginas. Solo se comparte el nombre y el correo de la sesión.
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'user' => $user ? ['name' => $user->nombre, 'email' => $user->correo] : null,
            'notifications' => [],
        ];
    }
}
