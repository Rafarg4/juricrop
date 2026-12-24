<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Migración de datos: carga la venta de Alan Enrique Nazareno Novais (Mz 17, lotes 1, 2 y 3, con refuerzos) desde la planilla,
 * para poder hacerlo desde Configuración > Sistema > Migraciones, sin terminal.
 * Si el lote ya tiene una venta (activa o cancelada) no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $yaCargada = DB::table('ventas')->whereIn('estado', ['activa', 'cancelada'])->where('manzana', '17')->where('lote', '1, 2 y 3')->exists();
        if ($yaCargada) {
            return;
        }

        $codigo = Artisan::call('ventas:importar', [
            'archivo' => database_path('migraciones/alan-enrique-nazareno-novais-mz17-lotes1-2-3.json'),
        ]);

        if ($codigo !== 0) {
            throw new RuntimeException('No se pudo importar la venta de Alan Enrique Nazareno Novais: '.trim(Artisan::output()));
        }
    }

    public function down(): void
    {
        // Los datos importados se corrigen o eliminan desde el panel.
    }
};
