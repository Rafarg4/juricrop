<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Interés punitorio: un % del interés moratorio (30% por defecto) que se suma a la mora.
 * Cada venta guarda su propio %; a las ventas que ya existen se les pone el general (30%).
 * En pagos, "mora" sigue siendo el recargo total cobrado y "punitorio" la parte punitoria.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ajustes')->insertOrIgnore([
            'clave' => 'mora_punitorio', 'valor' => '30', 'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('mora_punitorio', 6, 2)->default(0)->after('mora_tope'); // % del moratorio
        });

        // Las ventas que ya existen también llevan el punitorio general (solo este dato:
        // su tasa, días de gracia y tope quedan como estaban).
        $porcentaje = (float) DB::table('ajustes')->where('clave', 'mora_punitorio')->value('valor');
        DB::table('ventas')->update(['mora_punitorio' => $porcentaje]);

        Schema::table('pagos', function (Blueprint $table) {
            $table->decimal('punitorio', 15, 2)->default(0)->after('mora');
        });

        Schema::table('pago_cuota', function (Blueprint $table) {
            $table->decimal('punitorio', 15, 2)->default(0)->after('mora');
        });
    }

    public function down(): void
    {
        Schema::table('pago_cuota', fn (Blueprint $t) => $t->dropColumn('punitorio'));
        Schema::table('pagos', fn (Blueprint $t) => $t->dropColumn('punitorio'));
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn('mora_punitorio'));
        DB::table('ajustes')->where('clave', 'mora_punitorio')->delete();
    }
};
