<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cuenta y seguridad de la persona que administra la plataforma.
 * Las rutas exigen sesión, el permiso view-platform y auth.session, que invalida
 * las sesiones de otros equipos cuando cambia el hash de la contraseña.
 */
final class AccountController
{
    public function show(Request $request): Response
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();
        $acceso = $usuario->administracionesPlataforma()->vigentes()->first();

        return Inertia::render('Account', [
            'account' => [
                'name' => $usuario->nombre,
                'email' => $usuario->correo,
                'run' => $usuario->run,
                'role' => 'Superadministrador',
                'grantedAt' => $acceso?->otorgado_en?->toIso8601String(),
            ],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contrasena_actual' => ['required', 'string', 'current_password:web'],
            'contrasena' => ['required', 'string', 'max:255', 'confirmed', 'different:contrasena_actual',
                Password::min(10)->letters()->mixedCase()->numbers()],
        ], [
            'contrasena_actual.required' => 'Ingresa tu contraseña actual.',
            'contrasena_actual.current_password' => 'La contraseña actual no es correcta.',
            'contrasena.required' => 'Ingresa la nueva contraseña.',
            'contrasena.max' => 'La contraseña admite hasta 255 caracteres.',
            'contrasena.confirmed' => 'Las contraseñas nuevas no coinciden.',
            'contrasena.different' => 'La nueva contraseña debe ser distinta de la actual.',
            'contrasena.min' => 'La contraseña debe tener al menos 10 caracteres.',
            'contrasena.password.letters' => 'La contraseña debe incluir letras.',
            'contrasena.password.mixed' => 'La contraseña debe combinar mayúsculas y minúsculas.',
            'contrasena.password.numbers' => 'La contraseña debe incluir al menos un número.',
        ]);

        /** @var Usuario $usuario */
        $usuario = $request->user();
        // Un token de "recordar sesión" nuevo deja sin efecto los que tengan otros equipos.
        $usuario->forceFill(['contrasena' => $data['contrasena']])->setRememberToken(null);
        $usuario->save();

        $request->session()->regenerate();

        return to_route('cuenta')->with('status', 'Actualizaste tu contraseña. Se cerraron las sesiones de otros equipos.');
    }

    public function logoutOtherDevices(Request $request): RedirectResponse
    {
        // Nombre de campo propio para que sus errores no se mezclen con el formulario de contraseña.
        $request->validate(
            ['contrasena_confirmar' => ['required', 'string', 'current_password:web']],
            [
                'contrasena_confirmar.required' => 'Ingresa tu contraseña para confirmar.',
                'contrasena_confirmar.current_password' => 'La contraseña no es correcta.',
            ],
        );

        Auth::logoutOtherDevices($request->string('contrasena_confirmar')->value());
        $request->session()->regenerate();

        return to_route('cuenta')->with('status', 'Cerraste la sesión en los demás equipos.');
    }
}
