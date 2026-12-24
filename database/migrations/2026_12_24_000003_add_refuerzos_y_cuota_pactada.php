<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Refuerzos: pagos extra (p. ej. anuales) que forman parte del plan de cuotas.
 * Cuota pactada: monto fijo de cuota acordado (en lugar de calcularla con la tasa).
 *
 * En cuotas, "numero" sigue siendo la posición en el cronograma (orden de pago);
 * "tipo" dice si es cuota o refuerzo y "orden" su número dentro de su tipo (cuota 12, 1° refuerzo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('cuota_pactada', 15, 2)->nullable()->after('tasa_interes');
            $table->unsignedSmallInteger('refuerzos_cantidad')->default(0)->after('fecha_primer_vencimiento');
            $table->decimal('refuerzo_monto', 15, 2)->default(0)->after('refuerzos_cantidad');
            $table->date('fecha_primer_refuerzo')->nullable()->after('refuerzo_monto');
            $table->unsignedSmallInteger('refuerzo_cada_meses')->default(12)->after('fecha_primer_refuerzo');
        });

        Schema::table('cuotas', function (Blueprint $table) {
            $table->string('tipo', 10)->default('cuota')->after('numero'); // cuota | refuerzo
            $table->unsignedSmallInteger('orden')->default(0)->after('tipo');
        });

        DB::table('cuotas')->update(['orden' => DB::raw('numero')]);
    }

    public function down(): void
    {
        Schema::table('cuotas', fn (Blueprint $t) => $t->dropColumn(['tipo', 'orden']));
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn(['cuota_pactada', 'refuerzos_cantidad', 'refuerzo_monto', 'fecha_primer_refuerzo', 'refuerzo_cada_meses']));
    }
};
