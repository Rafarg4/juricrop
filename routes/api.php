<?php

use App\Http\Controllers\Api\LoteamientoPublicoController;
use Illuminate\Support\Facades\Route;

// API pública (solo lectura) para la web de Ruvicha: lotes de Los Olivos con su galería.
Route::middleware('throttle:120,1')->prefix('loteamientos')->name('api.loteamientos.')->group(function () {
    Route::get('/', [LoteamientoPublicoController::class, 'index'])->name('index');
    Route::get('{id}', [LoteamientoPublicoController::class, 'show'])->whereNumber('id')->name('show');
});
