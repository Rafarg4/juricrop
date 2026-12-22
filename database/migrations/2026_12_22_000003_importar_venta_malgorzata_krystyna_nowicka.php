<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Migración de datos: carga la venta de Malgorzata Krystyna Nowicka (Mz 7, Lote 28) desde la planilla,
 * para poder hacerlo desde Configuración > Sistema > Migraciones, sin terminal.
 * Si el lote ya tiene una venta activa no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $yaCargada = DB::table('ventas')->where('estado', 'activa')->where('manzana', '7')->where('lote', '28')->exists();
        if ($yaCargada) {
            return;
        }

        $codigo = Artisan::call('ventas:importar', [
            'archivo' => database_path('migraciones/malgorzata-krystyna-nowicka-mz7-lote28.json'),
        ]);

        if ($codigo !== 0) {
            throw new RuntimeException('No se pudo importar la venta de Malgorzata Krystyna Nowicka: '.trim(Artisan::output()));
        }
    }

    public function down(): void
    {
        // Los datos importados se corrigen o eliminan desde el panel.
    }
};
