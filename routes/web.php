<?php

use App\Http\Controllers\ArticuloLeyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CobroJuridicoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\LiquidacionController;
use App\Http\Controllers\LoteamientoController;
use App\Http\Controllers\MoraController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PresupuestoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\SistemaController;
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

    Route::prefix('panel')->middleware('empresa.acceso')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        // Empresa seleccionada (La Reserva, Los Olivos, Jurídico, Tembiu).
        Route::post('empresa', [EmpresaController::class, 'cambiar'])->name('empresa.cambiar');

        // Clientes: en todas las empresas (Tembiu con su cartera aparte).
        Route::resource('clientes', ClienteController::class)->only(['index', 'create', 'store']);
        Route::resource('clientes', ClienteController::class)->only(['edit', 'update', 'destroy'])->middleware('editar');
        Route::post('clientes/{cliente}/vincular', [ClienteController::class, 'vincular'])->name('clientes.vincular');

        // Módulos de La Reserva.
        Route::middleware('empresa:'.Empresa::LA_RESERVA)->group(function () {
            // Ventas de lotes con su plan de cuotas.
            Route::resource('ventas', VentaController::class)->parameters(['ventas' => 'venta'])->only(['index', 'create', 'store', 'show']);
            Route::resource('ventas', VentaController::class)->parameters(['ventas' => 'venta'])->only(['edit', 'update', 'destroy'])->middleware('editar');
            Route::get('ventas/{venta}/extracto', [VentaController::class, 'extracto'])->name('ventas.extracto');

            // Seguimientos de la venta.
            Route::post('ventas/{venta}/seguimientos', [SeguimientoController::class, 'store'])->name('seguimientos.store');
            Route::delete('seguimientos/{seguimiento}', [SeguimientoController::class, 'destroy'])->name('seguimientos.destroy')->middleware('editar');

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

            // Liquidación de ventas por decaimiento de plazos (baja y refinanciación).
            Route::get('liquidaciones/buscar-ventas', [LiquidacionController::class, 'buscar'])->name('liquidaciones.buscar');
            Route::resource('liquidaciones', LiquidacionController::class)->parameters(['liquidaciones' => 'liquidacion'])->only(['index', 'create', 'store', 'show']);
            Route::delete('liquidaciones/{liquidacion}', [LiquidacionController::class, 'destroy'])->name('liquidaciones.destroy')->middleware('editar');
            Route::get('liquidaciones/{liquidacion}/imprimir', [LiquidacionController::class, 'imprimir'])->name('liquidaciones.imprimir');
        });

        // Módulos de Los Olivos.
        Route::middleware('empresa:'.Empresa::LOS_OLIVOS)->group(function () {
            // Loteamiento: lotes / viviendas del barrio.
            Route::resource('loteamientos', LoteamientoController::class)->only(['index', 'create', 'store', 'show']);
            Route::resource('loteamientos', LoteamientoController::class)->only(['edit', 'update', 'destroy'])->middleware('editar');
            Route::patch('loteamientos/{loteamiento}/estado', [LoteamientoController::class, 'estado'])->name('loteamientos.estado')->middleware('editar');
        });

        // Módulos de Jurídico.
        Route::middleware('empresa:'.Empresa::JURIDICO)->group(function () {
            // Artículos jurídicos con documento y comentarios del público.
            Route::resource('articulos', ArticuloLeyController::class)->parameters(['articulos' => 'articulo'])->only(['index', 'create', 'store', 'show']);
            Route::resource('articulos', ArticuloLeyController::class)->parameters(['articulos' => 'articulo'])->only(['edit', 'update', 'destroy'])->middleware('editar');
            Route::delete('comentarios/{comentario}', [ArticuloLeyController::class, 'destroyComentario'])->name('comentarios.destroy')->middleware('editar');

            // Presupuestos a clientes (imprimibles en PDF).
            Route::resource('presupuestos', PresupuestoController::class)->only(['index', 'create', 'store', 'show']);
            Route::resource('presupuestos', PresupuestoController::class)->only(['edit', 'update', 'destroy'])->middleware('editar');
            Route::get('presupuestos/{presupuesto}/imprimir', [PresupuestoController::class, 'imprimir'])->name('presupuestos.imprimir');
            Route::patch('presupuestos/{presupuesto}/estado', [PresupuestoController::class, 'estado'])->name('presupuestos.estado')->middleware('editar');

            // Pagos de clientes de Jurídico.
            Route::resource('pagos-clientes', CobroJuridicoController::class)->names('cobros')->parameters(['pagos-clientes' => 'cobro'])->only(['index', 'create', 'store']);
            Route::resource('pagos-clientes', CobroJuridicoController::class)->names('cobros')->parameters(['pagos-clientes' => 'cobro'])->only(['edit', 'update', 'destroy'])->middleware('editar');
        });

        // Configuraciones del sistema: solo desarrollador.
        Route::middleware('role:'.Role::DEVELOPER)->prefix('configuracion/sistema')->name('sistema.')->group(function () {
            Route::get('/', [SistemaController::class, 'index'])->name('index');
            Route::get('migraciones', [SistemaController::class, 'migraciones'])->name('migraciones');
            Route::post('migraciones/sql', [SistemaController::class, 'sql'])->name('migraciones.sql');
            Route::post('migraciones', [SistemaController::class, 'migrar'])->name('migraciones.migrar');
        });

        // Solo administradores (y desarrolladores) gestionan usuarios y roles.
        Route::middleware('role:'.Role::ADMIN)->group(function () {
            // Primer desarrollador del sistema: solo mientras no exista ninguno.
            Route::post('usuarios/hacerme-desarrollador', [UserController::class, 'hacermeDesarrollador'])->name('users.hacerme-desarrollador');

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
