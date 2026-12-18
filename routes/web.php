<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\MoraController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VentaController;
use App\Models\Role;
use App\Support\Empresa;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::prefix('panel')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        // Empresa seleccionada (La Reserva, Los Olivos, Jurídico, Tembiu).
        Route::post('empresa', [EmpresaController::class, 'cambiar'])->name('empresa.cambiar');

        // Clientes: en todas las empresas (Tembiu con su cartera aparte).
        Route::resource('clientes', ClienteController::class)->except('show');
        Route::post('clientes/{cliente}/vincular', [ClienteController::class, 'vincular'])->name('clientes.vincular');

        // Módulos de La Reserva.
        Route::middleware('empresa:'.Empresa::LA_RESERVA)->group(function () {
            // Ventas de lotes con su plan de cuotas.
            Route::resource('ventas', VentaController::class)->parameters(['ventas' => 'venta']);
            Route::get('ventas/{venta}/extracto', [VentaController::class, 'extracto'])->name('ventas.extracto');

            // Seguimientos de la venta.
            Route::post('ventas/{venta}/seguimientos', [SeguimientoController::class, 'store'])->name('seguimientos.store');
            Route::delete('seguimientos/{seguimiento}', [SeguimientoController::class, 'destroy'])->name('seguimientos.destroy');

            // Reportes.
            Route::prefix('reportes')->name('reportes.')->controller(ReporteController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('morosos', 'morosos')->name('morosos');
                Route::get('clientes', 'clientes')->name('clientes');
                Route::get('clientes/{cliente}', 'cliente')->name('cliente');
                Route::get('clientes/{cliente}/extracto', 'extractoCliente')->name('cliente.extracto');
            });

            // Pagos de cuotas.
            Route::get('pagos', [PagoController::class, 'index'])->name('pagos.index');
            Route::get('pagos/nuevo', [PagoController::class, 'nuevo'])->name('pagos.nuevo');
            Route::get('ventas/{venta}/pagos/create', [PagoController::class, 'create'])->name('pagos.create');
            Route::get('ventas/{venta}/pagos/mora', [PagoController::class, 'mora'])->name('pagos.mora');
            Route::post('ventas/{venta}/pagos', [PagoController::class, 'store'])->name('pagos.store');
            Route::get('pagos/{pago}/recibo', [PagoController::class, 'recibo'])->name('pagos.recibo');
            Route::post('pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');
        });

        // Solo administradores gestionan usuarios y roles.
        Route::middleware('role:'.Role::ADMIN)->group(function () {
            Route::resource('usuarios', UserController::class)
                ->except('show')
                ->parameters(['usuarios' => 'user'])
                ->names('users');

            Route::resource('roles', RoleController::class)->except('show');

            Route::middleware('empresa:'.Empresa::LA_RESERVA)->group(function () {
                Route::get('configuracion/mora', [MoraController::class, 'edit'])->name('mora.edit');
                Route::put('configuracion/mora', [MoraController::class, 'update'])->name('mora.update');
            });
        });
    });
});
