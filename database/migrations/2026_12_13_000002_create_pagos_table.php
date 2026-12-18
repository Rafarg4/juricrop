<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id(); // también es el N° de recibo interno
            $table->foreignId('venta_id')->constrained('ventas')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->decimal('monto', 15, 2);
            $table->string('medio', 20);                 // efectivo | transferencia | deposito | cheque
            $table->string('banco', 60)->nullable();
            $table->string('comprobante', 60)->nullable(); // N° de depósito / recibo / cheque
            $table->string('observacion')->nullable();
            $table->timestamp('anulado_at')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_anulacion')->nullable();
            $table->timestamps();

            $table->index(['venta_id', 'fecha']);
        });

        // Cómo se repartió cada pago entre las cuotas.
        Schema::create('pago_cuota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->foreignId('cuota_id')->constrained('cuotas')->cascadeOnDelete();
            $table->decimal('monto', 15, 2);
            $table->timestamps();

            $table->unique(['pago_id', 'cuota_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pago_cuota');
        Schema::dropIfExists('pagos');
    }
};
