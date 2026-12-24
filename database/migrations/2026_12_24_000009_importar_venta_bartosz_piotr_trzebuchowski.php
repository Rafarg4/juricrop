<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Migración de datos: carga la venta de Bartosz Piotr Trzebuchowski (Mz 9, Lotes 18 y 19) desde la planilla,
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

        $yaCargada = DB::table('ventas')->whereIn('estado', ['activa', 'cancelada'])->where('manzana', '9')->where('lote', '18 y 19')->exists();
        if ($yaCargada) {
            return;
        }

        $codigo = Artisan::call('ventas:importar', [
            'archivo' => database_path('migraciones/bartosz-piotr-trzebuchowski-mz9-lotes18-19.json'),
        ]);

        if ($codigo !== 0) {
            throw new RuntimeException('No se pudo importar la venta de Bartosz Piotr Trzebuchowski: '.trim(Artisan::output()));
        }
    }

    public function down(): void
    {
        // Los datos importados se corrigen o eliminan desde el panel.
    }
};
