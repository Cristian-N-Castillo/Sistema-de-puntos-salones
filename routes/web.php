<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

// Toda la superadministración exige sesión y el permiso explícito de plataforma, validados en el servidor.
Route::middleware(['auth', 'can:view-platform'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    foreach (['negocios', 'usuarios', 'reservas', 'suscripciones', 'sistema'] as $module) {
        Route::get('/'.$module, DashboardController::class)->defaults('module', $module)->name($module);
    }

    Route::get('/sistema/incidencias', DashboardController::class)
        ->defaults('module', 'sistema')->defaults('tab', 'incidencias')->name('sistema.incidencias');

    Route::get('/sistema/configuracion', DashboardController::class)
        ->defaults('module', 'sistema')->defaults('tab', 'configuracion')->name('sistema.configuracion');
});
