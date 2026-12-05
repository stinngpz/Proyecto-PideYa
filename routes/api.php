<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ComercioController;
use App\Http\Controllers\Api\CiudadController;
use App\Http\Controllers\Api\TipoComercioController;
use App\Http\Controllers\Api\EspecialidadController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ComandaController;
use App\Http\Controllers\Api\OfertaController;

// prefijo api. para no chocar con las rutas web
Route::name('api.')->group(function () {
    Route::apiResource('comercios', ComercioController::class)->only(['index', 'show']);
    Route::get('comercios/{id}/menu', [ComercioController::class, 'menu'])->name('comercios.menu');
    Route::get('comercios/{id}/productos/{producto}', [ComercioController::class, 'producto'])->name('comercios.producto');
    Route::get('especialidades', [EspecialidadController::class, 'index'])->name('especialidades.index');
    Route::apiResource('ofertas', OfertaController::class)->only(['index']);
    Route::apiResource('ciudades', CiudadController::class)->only(['index', 'show']);
    Route::apiResource('tipos-comercio', TipoComercioController::class)->only(['index', 'show']);
});

// API de comandas para comercios: se entra con correo y contraseña y se usa el token como "Authorization: Bearer ..."
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.login');

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::apiResource('comandas', ComandaController::class)->only(['index', 'show', 'update']);
});
