<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las ventas con todas sus cuotas pagadas quedan con estado 'cancelada'.
 * Desde ahora se actualiza sola con cada pago (y vuelve a 'activa' si se anula el último).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ventas')
            ->where('estado', 'activa')
            ->whereExists(fn ($q) => $q->from('cuotas')->whereColumn('cuotas.venta_id', 'ventas.id'))
            ->whereNotExists(fn ($q) => $q->from('cuotas')->whereColumn('cuotas.venta_id', 'ventas.id')->where('cuotas.estado', '!=', 'pagada'))
            ->update(['estado' => 'cancelada']);
    }

    public function down(): void
    {
        DB::table('ventas')->where('estado', 'cancelada')->update(['estado' => 'activa']);
    }
};
