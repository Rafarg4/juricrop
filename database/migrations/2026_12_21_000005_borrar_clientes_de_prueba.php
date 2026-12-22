<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Limpieza de datos de prueba: borra todos los clientes con sus ventas, cuotas, pagos y
 * seguimientos, excepto Carmen Englert - Lider Truck (importada por la migración anterior).
 * No toca usuarios, lotes de Los Olivos ni artículos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $conservar = DB::table('clientes')
            ->where('documento', '1')
            ->where('nombre', 'Carmen')
            ->where('apellido', 'Englert - Lider Truck')
            ->value('id');

        // Si no está Lider Truck algo salió mal antes: no se borra nada.
        if (! $conservar) {
            throw new RuntimeException('No se encontró a Carmen Englert - Lider Truck: no se borró ningún cliente.');
        }

        DB::transaction(function () use ($conservar) {
            $clientes = DB::table('clientes')->where('id', '!=', $conservar)->pluck('id');
            $ventas = DB::table('ventas')->whereIn('cliente_id', $clientes)->pluck('id');
            $pagos = DB::table('pagos')->whereIn('venta_id', $ventas)->pluck('id');

            DB::table('pago_cuota')->whereIn('pago_id', $pagos)->delete();
            DB::table('pagos')->whereIn('id', $pagos)->delete();
            DB::table('seguimientos')->whereIn('venta_id', $ventas)->delete();
            DB::table('cuotas')->whereIn('venta_id', $ventas)->delete();
            DB::table('ventas')->whereIn('id', $ventas)->delete();
            DB::table('cliente_empresa')->whereIn('cliente_id', $clientes)->delete();
            DB::table('clientes')->whereIn('id', $clientes)->delete();
        });
    }

    public function down(): void
    {
        // Los datos borrados no se recuperan.
    }
};
