<?php

use App\Console\Commands\SuperadminCommand;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([SuperadminCommand::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [HandleInertiaRequests::class]);
        $middleware->append(SecurityHeaders::class);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
        // La contraseña se valida tal como se escribió: no se recortan sus espacios.
        $middleware->trimStrings(except: ['contrasena', 'contrasena_actual', 'contrasena_confirmation', 'contrasena_confirmar']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sin modo depuración, los errores HTTP se muestran con la interfaz de Kora y sin detalles internos.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            // Formulario con el token CSRF vencido: se vuelve a la página con un aviso en lugar de una pantalla de error.
            if ($status === 419 && ! $request->expectsJson()) {
                return back()->with('status', 'La sesión expiró por inactividad. Inténtalo nuevamente.');
            }

            if (config('app.debug') || $request->expectsJson() || ! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            return Inertia::render('ErrorPage', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })
    ->create();

// Conserva la carpeta pública del prototipo en sistemas sensibles a mayúsculas.
if (! is_dir($app->publicPath())) {
    $app->usePublicPath($app->basePath('Public'));
}

// Las migraciones viven en la carpeta Database existente del proyecto.
if (! is_dir($app->databasePath())) {
    $app->useDatabasePath($app->basePath('Database'));
}

return $app;
