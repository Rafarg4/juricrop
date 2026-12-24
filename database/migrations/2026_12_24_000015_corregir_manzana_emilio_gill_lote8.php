<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrección de datos: la venta migrada de Emilio Gill Insfran (lote 8) es de la manzana 9, no de la 8.
 * Solo actúa si se cargó como Mz 8 y la Mz 9 lote 8 no tiene otra venta.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ocupado = DB::table('ventas')->whereIn('estado', ['activa', 'cancelada'])->where('manzana', '9')->where('lote', '8')->exists();
        if ($ocupado) {
            return;
        }

        DB::table('ventas')
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->where('ventas.migrado', true)
            ->where('ventas.manzana', '8')
            ->where('ventas.lote', '8')
            ->where('clientes.documento', '12')
            ->where('clientes.apellido', 'Gill Insfran')
            ->update([
                'ventas.manzana' => '9',
                'ventas.observaciones' => DB::raw("REPLACE(ventas.observaciones, 'se tomó lote 8 (como el nombre del archivo) y manzana 8; confirmar', 'lote 8 (como el nombre del archivo) y manzana 9 (confirmado)')"),
            ]);
    }

    public function down(): void
    {
        // Sin vuelta atrás: es una corrección de datos.
    }
};
