<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

// Toda la superadministración exige sesión y el permiso explícito de plataforma, validados en el servidor.
// auth.session cierra las sesiones de otros equipos cuando cambia la contraseña.
Route::middleware(['auth', 'auth.session', 'can:view-platform'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/negocios', [BusinessController::class, 'index'])->name('negocios');
    Route::get('/negocios/{negocio}', [BusinessController::class, 'show'])->whereNumber('negocio')->name('negocios.show');

    foreach (['usuarios', 'reservas', 'suscripciones', 'facturacion', 'sistema'] as $module) {
        Route::get('/'.$module, DashboardController::class)->defaults('module', $module)->name($module);
    }

    Route::get('/sistema/incidencias', DashboardController::class)
        ->defaults('module', 'sistema')->defaults('tab', 'incidencias')->name('sistema.incidencias');

    Route::get('/sistema/configuracion', DashboardController::class)
        ->defaults('module', 'sistema')->defaults('tab', 'configuracion')->name('sistema.configuracion');

    Route::get('/cuenta', [AccountController::class, 'show'])->name('cuenta');
    Route::put('/cuenta/contrasena', [AccountController::class, 'updatePassword'])
        ->middleware('throttle:6,1')->name('cuenta.contrasena');
    Route::delete('/cuenta/otras-sesiones', [AccountController::class, 'logoutOtherDevices'])
        ->middleware('throttle:6,1')->name('cuenta.sesiones');
});
