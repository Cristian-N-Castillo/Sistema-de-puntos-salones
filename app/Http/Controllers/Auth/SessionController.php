<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class SessionController
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    /** Duración mínima de cada intento, para no revelar por el tiempo de respuesta si el correo existe. */
    private const MIN_RESPONSE_MICROSECONDS = 400_000;

    public function create(Request $request): Response
    {
        return Inertia::render('Login', ['status' => $request->session()->get('status')]);
    }

    public function store(Request $request, Timebox $timebox): RedirectResponse
    {
        $credentials = $request->validate([
            'correo' => ['required', 'string', 'email', 'max:255'],
            'contrasena' => ['required', 'string', 'max:255'],
            'recordar' => ['boolean'],
        ], [
            'correo.required' => 'Ingresa tu correo.',
            'correo.email' => 'Ingresa un correo válido, por ejemplo nombre@empresa.cl.',
            'correo.max' => 'El correo admite hasta 255 caracteres.',
            'contrasena.required' => 'Ingresa tu contraseña.',
            'contrasena.max' => 'La contraseña admite hasta 255 caracteres.',
        ]);

        $correo = Str::lower(trim($credentials['correo']));
        $throttleKey = 'login:'.sha1($correo.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'correo' => "Demasiados intentos. Vuelve a intentarlo en {$seconds} segundos.",
            ]);
        }

        $authenticated = $timebox->call(function (Timebox $timebox) use ($correo, $credentials, $request): bool {
            $valid = Auth::attempt(['correo' => $correo, 'password' => $credentials['contrasena']], $request->boolean('recordar'));
            if ($valid) {
                $timebox->returnEarly();
            }

            return $valid;
        }, self::MIN_RESPONSE_MICROSECONDS);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            // Mismo mensaje para correo inexistente y contraseña incorrecta.
            throw ValidationException::withMessages(['correo' => 'El correo o la contraseña no son válidos.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('status', 'Cerraste sesión correctamente.');
    }
}
