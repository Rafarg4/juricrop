<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La Reserva: liquidación de una venta por decaimiento de plazos (falta de pago).
 * Guarda el cálculo tal como se emitió: capital adeudado, pagos recibidos, interés moratorio y punitorio.
 * Al liquidarse, la venta pasa a estado 'liquidada' (de baja); luego puede refinanciarse con una venta nueva.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liquidaciones', function (Blueprint $table) {
            $table->id(); // también es el N° de liquidación
            $table->foreignId('venta_id')->constrained('ventas')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 20)->default('cancelacion'); // cancelacion | refinanciacion
            $table->date('fecha');          // liquidación al…
            $table->date('fecha_desde');    // inicio del período del interés moratorio
            $table->unsignedInteger('dias')->default(0);
            $table->string('moneda', 3);
            $table->json('capital');        // [{concepto, importe}]
            $table->decimal('capital_total', 15, 2);
            $table->json('pagos')->nullable(); // [{concepto, moneda, importe, tipo_cambio, equivalente}]
            $table->decimal('pagos_total', 15, 2)->default(0);
            $table->decimal('capital_pendiente', 15, 2);
            $table->decimal('tasa_moratorio', 6, 3);
            $table->decimal('interes_moratorio', 15, 2);
            $table->decimal('tasa_punitorio', 6, 2);
            $table->decimal('interes_punitorio', 15, 2);
            $table->decimal('saldo_total', 15, 2);
            $table->text('observaciones')->nullable();
            $table->string('estado_venta_anterior', 20)->default('activa');
            $table->timestamps();

            $table->index(['fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liquidaciones');
    }
};
