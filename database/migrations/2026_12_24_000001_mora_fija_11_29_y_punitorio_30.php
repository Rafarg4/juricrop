<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La mora pasa a ser siempre 11,29% mensual y el punitorio el 30% de la mora.
 * Se guarda en los parámetros generales (las ventas nuevas la toman de ahí)
 * y se aplica a todas las ventas que ya existen. Días de gracia y tope quedan como estaban.
 */
return new class extends Migration
{
    private const TASA = 11.29;

    private const PUNITORIO = 30;

    public function up(): void
    {
        foreach (['mora_tasa_mensual' => self::TASA, 'mora_punitorio' => self::PUNITORIO] as $clave => $valor) {
            DB::table('ajustes')->insertOrIgnore(['clave' => $clave, 'valor' => null, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('ajustes')->where('clave', $clave)->update(['valor' => (string) $valor, 'updated_at' => now()]);
        }

        DB::table('ventas')->update([
            'mora_tasa' => self::TASA,
            'mora_punitorio' => self::PUNITORIO,
        ]);
    }

    public function down(): void
    {
        // No se puede volver a los valores anteriores de cada venta: se cambian desde «Parámetros de mora».
    }
};
