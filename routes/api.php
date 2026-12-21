<?php

use App\Http\Controllers\Api\ArticuloPublicoController;
use App\Http\Controllers\Api\LoteamientoPublicoController;
use Illuminate\Support\Facades\Route;

// API pública (solo lectura) para la web de Ruvicha: lotes de Los Olivos con su galería.
Route::middleware('throttle:120,1')->prefix('loteamientos')->name('api.loteamientos.')->group(function () {
    Route::get('/', [LoteamientoPublicoController::class, 'index'])->name('index');
    Route::get('{id}', [LoteamientoPublicoController::class, 'show'])->whereNumber('id')->name('show');
});

// Artículos jurídicos (solo los ACTIVOS) con sus comentarios.
Route::prefix('articulos')->name('api.articulos.')->group(function () {
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/', [ArticuloPublicoController::class, 'index'])->name('index');
        Route::get('{id}', [ArticuloPublicoController::class, 'show'])->whereNumber('id')->name('show');
    });
    // Cargar comentario: solo la web pública, con su clave (cabecera X-Api-Token).
    Route::post('{id}/comentarios', [ArticuloPublicoController::class, 'comentar'])->whereNumber('id')->middleware('throttle:30,1')->name('comentar');
});
