<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

foreach (['negocios', 'usuarios', 'reservas', 'suscripciones', 'sistema'] as $module) {
    Route::get('/'.$module, DashboardController::class)->defaults('module', $module)->name($module);
}

Route::get('/sistema/incidencias', DashboardController::class)
    ->defaults('module', 'sistema')->defaults('tab', 'incidencias')->name('sistema.incidencias');

Route::get('/sistema/configuracion', DashboardController::class)
    ->defaults('module', 'sistema')->defaults('tab', 'configuracion')->name('sistema.configuracion');
