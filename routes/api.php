<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ComercioController;
use App\Http\Controllers\Api\CiudadController;
use App\Http\Controllers\Api\TipoComercioController;
use App\Http\Controllers\Api\EspecialidadController;

// prefijo api. para no chocar con las rutas web
Route::name('api.')->group(function () {
    Route::apiResource('comercios', ComercioController::class)->only(['index', 'show']);
    Route::get('comercios/{id}/menu', [ComercioController::class, 'menu'])->name('comercios.menu');
    Route::get('comercios/{id}/productos/{producto}', [ComercioController::class, 'producto'])->name('comercios.producto');
    Route::get('especialidades', [EspecialidadController::class, 'index'])->name('especialidades.index');
    Route::apiResource('ciudades', CiudadController::class)->only(['index', 'show']);
    Route::apiResource('tipos-comercio', TipoComercioController::class)->only(['index', 'show']);
});